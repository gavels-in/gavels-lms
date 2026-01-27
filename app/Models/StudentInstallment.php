<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentInstallment extends Model
{
    // ✅ IMPORTANT: actual table name
    protected $table = 'installments';

    public $timestamps = false;

    protected $fillable = [
        'student_fee_id',
        'installment_no',
        'amount',
        'due_date',
        'status',
        'paid_amount',
        'paid_at',
        'late_fee',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'paid_amount'  => 'decimal:2',
            'late_fee'     => 'decimal:2',
            'due_date'     => 'date',
            'paid_at'      => 'datetime',
        ];
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id');
    }

    // ---------- HELPERS ----------

    public function isOverdue(): bool
    {
        return $this->status === 'pending'
            && $this->due_date
            && $this->due_date->isPast();
    }

    public function getDaysLate(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }

        return $this->due_date->diffInDays(now());
    }
}
