<?php

namespace Database\Factories;

use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentInstallmentFactory extends Factory
{
    protected $model = StudentInstallment::class;

    public function definition(): array
    {
        $studentFee = StudentFee::factory()->create();

        return [
            'fee_id'         => $studentFee->id,
            'installment_no' => 1,
            'amount'         => 5000,
            'due_date'       => Carbon::today()->subDays(10),
            'status'         => 'pending',
            'paid_amount'    => null,
            'paid_at'       => null,
        ];
    }

    /**
     * For an existing StudentFee. Uses fee_id (installments.fee_id → student_fees.id).
     */
    public function forStudentFee(StudentFee $studentFee, int $installmentNo = 1): static
    {
        return $this->state(fn () => [
            'fee_id'         => $studentFee->id,
            'installment_no' => $installmentNo,
        ]);
    }

    public function paid(): static
    {
        return $this->state(function (array $attributes) {
            $amount = $attributes['amount'] ?? 5000;
            return [
                'status'      => 'paid',
                'paid_amount' => $amount,
                'paid_at'     => now(),
            ];
        });
    }

    public function overdue(int $daysOverdue = 5): static
    {
        return $this->state(fn () => [
            'due_date' => Carbon::today()->subDays($daysOverdue),
        ]);
    }
}
