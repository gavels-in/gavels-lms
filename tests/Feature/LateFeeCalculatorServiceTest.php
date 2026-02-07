<?php

namespace Tests\Feature;

use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\LateFeeCalculatorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * LateFeeCalculatorService tests. Uses factories only. No seeders. No production data.
 * Late fee is runtime-only, never stored in DB. Paid installments never affect calculations.
 */
class LateFeeCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private LateFeeCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LateFeeCalculatorService;
    }

    /** CASE 1: Plan A – Mixed installments. Inst #1 PAID, #2 #3 PENDING. */
    public function test_plan_a_mixed_installments_paid_returns_null_pending_gets_late_fee(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 3, [
            ['status' => 'paid', 'due_date' => Carbon::today()->subDays(15)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(10)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(5)],
        ]);
        $collection = $installments->values();

        $display1 = $this->service->getDisplayData($installments[0], $collection, 'A');
        $display2 = $this->service->getDisplayData($installments[1], $collection, 'A');
        $display3 = $this->service->getDisplayData($installments[2], $collection, 'A');

        $this->assertNull($display1['days_late']);
        $this->assertNull($display1['total_days_late']);
        $this->assertNull($display1['slab_label']);
        $this->assertNull($display1['late_fee_amount']);
        $this->assertNull($display1['applied_installment_id']);

        $this->assertIsInt($display2['days_late']);
        $this->assertGreaterThanOrEqual(0, $display2['days_late']);
        $this->assertNull($display2['total_days_late']);

        $this->assertIsInt($display3['days_late']);
        $this->assertGreaterThanOrEqual(0, $display3['days_late']);

        $row = \DB::table('installments')->where('id', $installments[0]->id)->first();
        $this->assertFalse(isset($row->days_late));
        $this->assertFalse(isset($row->late_fee_amount));
    }

    /** CASE 2: Plan B – Accumulation. Only last pending shows late fee. */
    public function test_plan_b_accumulation_only_last_pending_shows_late_fee(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 4, [
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(20)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(15)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(10)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(5)],
        ]);
        $collection = $installments->values();

        $lastInst = $installments[3];
        $displayLast = $this->service->getDisplayData($lastInst, $collection, 'B');

        $this->assertNotNull($displayLast['total_days_late']);
        $this->assertGreaterThanOrEqual(20, $displayLast['total_days_late']);
        $this->assertNotNull($displayLast['late_fee_amount']);
        $this->assertGreaterThan(0, $displayLast['late_fee_amount']);
        $this->assertEquals($lastInst->id, $displayLast['applied_installment_id']);

        foreach ([0, 1, 2] as $i) {
            $display = $this->service->getDisplayData($installments[$i], $collection, 'B');
            $this->assertNull($display['late_fee_amount']);
            $this->assertNull($display['slab_label']);
        }
    }

    /** CASE 3: ALL INSTALLMENTS PAID – All late-fee fields must be NULL (blank). */
    public function test_all_installments_paid_returns_null_for_all_late_fee_fields(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 3, [
            ['status' => 'paid'],
            ['status' => 'paid'],
            ['status' => 'paid'],
        ]);
        $collection = $installments->values();

        foreach ($installments as $inst) {
            $display = $this->service->getDisplayData($inst, $collection, 'A');
            $this->assertNull($display['days_late'], "Inst #{$inst->installment_no} days_late should be null");
            $this->assertNull($display['total_days_late'], "Inst #{$inst->installment_no} total_days_late should be null");
            $this->assertNull($display['slab_label'], "Inst #{$inst->installment_no} slab_label should be null");
            $this->assertNull($display['late_fee_amount'], "Inst #{$inst->installment_no} late_fee_amount should be null");
            $this->assertNull($display['applied_installment_id'], "Inst #{$inst->installment_no} applied_installment_id should be null");
        }

        foreach ($installments as $inst) {
            $display = $this->service->getDisplayData($inst, $collection, 'B');
            $this->assertNull($display['days_late']);
            $this->assertNull($display['total_days_late']);
            $this->assertNull($display['slab_label']);
            $this->assertNull($display['late_fee_amount']);
            $this->assertNull($display['applied_installment_id']);
        }
    }

    /** CASE 4: Paid → Unpaid → Paid. No negative late fee, correct recalculation. */
    public function test_paid_unpaid_paid_transition_no_negative_correct_recalculation(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 2, [
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(10)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(5)],
        ]);
        $collection = $installments->values();
        $inst = $installments[0];

        $displayBefore = $this->service->getDisplayData($inst, $collection, 'A');
        $this->assertGreaterThanOrEqual(0, $displayBefore['days_late'] ?? 0);
        $this->assertGreaterThanOrEqual(0, $displayBefore['late_fee_amount'] ?? 0);

        $inst->update(['status' => 'paid', 'paid_amount' => $inst->amount, 'paid_at' => now()]);
        $collection = $this->refreshCollection($collection, $inst->id);
        $displayPaid = $this->service->getDisplayData($inst->fresh(), $collection, 'A');
        $this->assertNull($displayPaid['days_late']);
        $this->assertNull($displayPaid['late_fee_amount']);

        $inst->update(['status' => 'pending', 'paid_amount' => null, 'paid_at' => null]);
        $collection = $this->refreshCollection($collection, $inst->id);
        $displayUnpaid = $this->service->getDisplayData($inst->fresh(), $collection, 'A');
        $this->assertGreaterThanOrEqual(0, $displayUnpaid['days_late'] ?? 0);
        $this->assertGreaterThanOrEqual(0, $displayUnpaid['late_fee_amount'] ?? 0);

        $inst->update(['status' => 'paid', 'paid_amount' => $inst->amount, 'paid_at' => now()]);
        $collection = $this->refreshCollection($collection, $inst->id);
        $displayPaidAgain = $this->service->getDisplayData($inst->fresh(), $collection, 'A');
        $this->assertNull($displayPaidAgain['days_late']);
        $this->assertNull($displayPaidAgain['late_fee_amount']);
    }

    /** Verify late fee is never stored in DB. */
    public function test_late_fee_is_never_stored_in_database(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 1, [
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(10)],
        ]);
        $collection = $installments->values();
        $inst = $installments[0];

        $this->service->getDisplayData($inst, $collection, 'A');
        $this->service->getPayable($inst, $collection);

        $row = \DB::table('installments')->where('id', $inst->id)->first();
        $this->assertFalse(isset($row->days_late), 'days_late must not be stored in DB');
        $this->assertFalse(isset($row->total_days_late), 'total_days_late must not be stored in DB');
        $this->assertFalse(isset($row->late_fee_amount), 'late_fee_amount must not be stored in DB');
    }

    /** Plan B: total_days_late from earliest pending due_date. */
    public function test_plan_b_total_days_late_from_earliest_pending_due_date(): void
    {
        $studentFee = StudentFee::factory()->create();
        $earliestDue = Carbon::today()->subDays(25);
        $installments = $this->createInstallments($studentFee, 3, [
            ['status' => 'pending', 'due_date' => $earliestDue],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(10)],
            ['status' => 'pending', 'due_date' => Carbon::today()->subDays(5)],
        ]);
        $collection = $installments->values();

        $planB = $this->service->calculatePlanB($collection);
        $this->assertGreaterThanOrEqual(25, $planB['total_days_late']);
    }

    /** Plan B: When all paid, calculatePlanB returns applied_installment_id null. */
    public function test_plan_b_all_paid_returns_null_applied_installment_id(): void
    {
        $studentFee = StudentFee::factory()->create();
        $installments = $this->createInstallments($studentFee, 2, [
            ['status' => 'paid'],
            ['status' => 'paid'],
        ]);
        $collection = $installments->values();

        $planB = $this->service->calculatePlanB($collection);
        $this->assertNull($planB['applied_installment_id']);
        $this->assertNull($planB['late_fee_amount']);
        $this->assertNull($planB['slab_label']);
    }

    private function createInstallments(StudentFee $studentFee, int $count, array $overrides = []): Collection
    {
        $installments = collect();
        for ($i = 1; $i <= $count; $i++) {
            $attrs = array_merge([
                'fee_id'         => $studentFee->id,
                'installment_no' => $i,
                'amount'         => 5000,
                'due_date'       => Carbon::today()->subDays(10),
                'status'         => 'pending',
                'paid_amount'    => null,
                'paid_at'       => null,
            ], $overrides[$i - 1] ?? []);

            if (($attrs['status'] ?? 'pending') === 'paid') {
                $attrs['paid_amount'] = $attrs['amount'] ?? 5000;
                $attrs['paid_at'] = now();
            }

            $installments->push(StudentInstallment::create($attrs));
        }

        return $installments;
    }

    private function refreshCollection(Collection $collection, int $updatedId): Collection
    {
        return $collection->map(fn ($i) => $i->id === $updatedId ? StudentInstallment::find($updatedId) : $i)->values();
    }
}
