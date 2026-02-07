<?php

/**
 * Pure PHP late fee calculation. No DB, no global state, no session, no models.
 *
 * @param string $dueDate   Due date in Y-m-d format
 * @param string $todayDate  Reference date in Y-m-d format
 * @param bool   $isPaid    Whether the installment is paid
 * @param array  $slabs     Array of slabs: [['from_day' => int, 'to_day' => int, 'amount' => float], ...]
 * @return array{days_late: int|null, slab_label: string|null, late_fee: float}
 */
function calculateLateFee(string $dueDate, string $todayDate, bool $isPaid, array $slabs): array
{
    if ($isPaid) {
        return [
            'days_late'       => null,
            'slab_label'      => null,
            'late_fee'        => 0.0,
        ];
    }

    $due = (new \DateTimeImmutable($dueDate))->setTime(0, 0, 0);
    $today = (new \DateTimeImmutable($todayDate))->setTime(0, 0, 0);

    $daysLate = $today <= $due ? 0 : (int) $due->diff($today)->days;

    if ($daysLate <= 0) {
        return [
            'days_late'       => 0,
            'slab_label'      => null,
            'late_fee'        => 0.0,
        ];
    }

    foreach ($slabs as $slab) {
        $from = (int) ($slab['from_day'] ?? 0);
        $to = (int) ($slab['to_day'] ?? 0);
        $amount = (float) ($slab['amount'] ?? 0);

        if ($daysLate >= $from && $daysLate <= $to) {
            $slabLabel = $to >= 999
                ? $from . '+ days'
                : $from . '–' . $to . ' days';

            return [
                'days_late'       => $daysLate,
                'slab_label'      => $slabLabel,
                'late_fee'        => round($amount, 2),
            ];
        }
    }

    return [
        'days_late'       => $daysLate,
        'slab_label'      => null,
        'late_fee'        => 0.0,
    ];
}

/*
 * INLINE TEST EXAMPLES:
 *
 * 1. Paid installment:
 *    calculateLateFee('2025-01-15', '2025-01-25', true, [['from_day'=>1,'to_day'=>999,'amount'=>100]])
 *    => ['days_late' => null, 'slab_label' => null, 'late_fee' => 0]
 *
 * 2. 2 days late:
 *    calculateLateFee('2025-01-20', '2025-01-22', false, [
 *        ['from_day'=>1,'to_day'=>3,'amount'=>100],
 *        ['from_day'=>4,'to_day'=>7,'amount'=>200],
 *        ['from_day'=>8,'to_day'=>999,'amount'=>300]
 *    ])
 *    => ['days_late' => 2, 'slab_label' => '1–3 days', 'late_fee' => 100]
 *
 * 3. 9 days late:
 *    calculateLateFee('2025-01-15', '2025-01-24', false, [
 *        ['from_day'=>1,'to_day'=>3,'amount'=>100],
 *        ['from_day'=>4,'to_day'=>7,'amount'=>200],
 *        ['from_day'=>8,'to_day'=>999,'amount'=>300]
 *    ])
 *    => ['days_late' => 9, 'slab_label' => '8+ days', 'late_fee' => 300]
 */
