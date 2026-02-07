<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class StudentFee extends Model
{
    use HasFactory;

    protected $table = 'student_fees';

    // 🔴 MUST MATCH DB (NOT NULL columns included)
    protected $fillable = [
        'enrollment_id',
        'student_id',
        'course_id',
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

    /**
     * Course via enrollment
     */
    public function course(): HasOneThrough
    {
        return $this->hasOneThrough(
            Course::class,
            Enrollment::class,
            'id',        // FK on enrollments
            'id',        // FK on courses
            'enrollment_id',
            'course_id'
        );
    }

    /**
     * Installments created manually later
     */
    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class, 'fee_id', 'id')
            ->orderBy('installment_no');
    }
}