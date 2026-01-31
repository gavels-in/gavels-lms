<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class StudentFee extends Model
{
    protected $table = 'student_fees';

    protected $fillable = [
        'student_id',
        'course_id',
        'enrollment_id',
        'total_fee',
        'status',
    ];

    protected $casts = [
        'total_fee' => 'decimal:2',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function course(): HasOneThrough
    {
        return $this->hasOneThrough(
            Course::class,
            Enrollment::class,
            'id',
            'id',
            'enrollment_id',
            'course_id'
        );
    }

    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class, 'student_fee_id')
            ->orderBy('installment_no');
    }
}
