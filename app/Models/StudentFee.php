<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFee extends Model
{
    protected $fillable = [
        'enrollment_id',
        'total_fee',
        'status',
        'late_fee_rules',
    ];

    protected function casts(): array
    {
        return [
            'total_fee'      => 'decimal:2',
            'late_fee_rules' => 'array',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class, 'student_fee_id')->orderBy('installment_no');
    }
}
