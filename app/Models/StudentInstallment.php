<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class StudentInstallment extends Model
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

    protected $table = 'student_installments';

    public $timestamps = false;

    protected $fillable = [
        'institute_id',
        'admin_id',
        'student_fee_id',
        'installment_no',
        'amount',
        'base_amount',
        'due_date',
        'status',
        'paid_amount',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'base_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date'    => 'date',
            'paid_at'     => 'datetime',
        ];
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id', 'id');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->dueState() === 'overdue';
    }

    public function dueState(): string
    {
        if ($this->due_date === null) {
            return 'unknown';
        }

        $due = $this->due_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($due->lt($today)) {
            return 'overdue';
        }

        if ($due->eq($today)) {
            return 'due_today';
        }

        return 'upcoming';
    }
}