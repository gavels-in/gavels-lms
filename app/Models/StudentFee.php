<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StudentFee extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('institute_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static())->getTable(), 'institute_id')) {
                return;
            }

            $user = auth()->user();
            if (!$user) {
                return;
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return;
            }

            $instituteId = (int) ($user->institute_id ?? 0);
            $table = $builder->getModel()->getTable();

            if ($instituteId > 0) {
                $builder->where("{$table}.institute_id", $instituteId);
            } else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::addGlobalScope('admin_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static())->getTable(), 'admin_id')) {
                return;
            }

            $user = auth()->user();
            if ($user && $user->isAdmin()) {
                $table = $builder->getModel()->getTable();
                $builder->where("{$table}.admin_id", (int) $user->id);
            }
        });
    }

    protected $table = 'student_fees';

    // 🔴 MUST MATCH DB (NOT NULL columns included)
    protected $fillable = [
        'institute_id',
        'admin_id',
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
        return $this->hasMany(StudentInstallment::class, 'student_fee_id', 'id')
            ->orderBy('installment_no');
    }

    public function additionalFees(): HasMany
    {
        return $this->hasMany(AdditionalFee::class, 'student_fee_id', 'id');
    }

    public function additionalFeeTotal(?Collection $fees = null): float
    {
        if ($fees !== null) {
            return (float) $fees->sum(function ($fee) {
                return (float) ($fee->amount ?? 0);
            });
        }

        return (float) $this->additionalFees()->sum('amount');
    }

    public function payableTotal(?Collection $fees = null): float
    {
        $baseTotal = max(0, (float) ($this->total_fee ?? 0));
        return round($baseTotal + $this->additionalFeeTotal($fees), 2);
    }
}