<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('additional_fees') || !Schema::hasTable('student_fees') || !Schema::hasTable('users')) {
            return;
        }

        $studentFees = DB::table('student_fees')
            ->join('users', 'users.id', '=', 'student_fees.student_id')
            ->leftJoin('student_installments as first_installment', function ($join) {
                $join->on('first_installment.student_fee_id', '=', 'student_fees.id')
                    ->where('first_installment.installment_no', '=', 1);
            })
            ->select([
                'student_fees.id as student_fee_id',
                'student_fees.student_id',
                'student_fees.institute_id',
                'student_fees.admin_id',
                'student_fees.total_fee',
                'users.late_admission_fee',
                'first_installment.status as first_installment_status',
                'first_installment.amount as first_installment_amount',
                'first_installment.base_amount as first_installment_base_amount',
            ])
            ->where('users.late_admission_fee', '>', 0)
            ->orderBy('student_fees.id')
            ->get();

        foreach ($studentFees as $row) {
            $lateFee = round((float) ($row->late_admission_fee ?? 0), 2);
            if ($lateFee <= 0) {
                continue;
            }

            $firstAmount = round((float) ($row->first_installment_amount ?? 0), 2);
            $firstBaseAmount = round((float) ($row->first_installment_base_amount ?? 0), 2);
            $firstInstallmentIncludesLate = $firstBaseAmount > 0
                && abs(($firstAmount - $firstBaseAmount) - $lateFee) <= 0.01;

            if ($firstInstallmentIncludesLate) {
                $normalizedTotal = max(0, round((float) ($row->total_fee ?? 0) - $lateFee, 2));
                DB::table('student_fees')
                    ->where('id', (int) $row->student_fee_id)
                    ->update(['total_fee' => $normalizedTotal]);
            }

            $status = ($row->first_installment_status ?? '') === 'paid' ? 'paid' : 'pending';

            DB::table('additional_fees')->updateOrInsert(
                [
                    'student_fee_id' => (int) $row->student_fee_id,
                    'fee_type' => 'admission_late_fee',
                ],
                [
                    'institute_id' => (int) ($row->institute_id ?? 0) ?: null,
                    'admin_id' => (int) ($row->admin_id ?? 0) ?: null,
                    'student_id' => (int) $row->student_id,
                    'amount' => $lateFee,
                    'status' => $status,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('additional_fees')) {
            return;
        }

        DB::table('additional_fees')
            ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
            ->delete();
    }
};
