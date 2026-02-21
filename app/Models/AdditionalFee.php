<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AdditionalFee extends Model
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

    protected $fillable = [
        'institute_id',
        'admin_id',
        'student_id',
        'enrollment_id',
        'student_fee_id',
        'fee_type',
        'installment_no',
        'due_date',
        'amount',
        'status',
        'reference',
        'notes',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id', 'id');
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id', 'id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id', 'id');
    }
}
