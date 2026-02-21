<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ComputerInstallment extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'institute_id',
        'admin_id',
        'request_id',
        'installment_number',
        'amount',
        'due_date',
        'paid_at',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'installment_number' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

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
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ComputerRequest::class, 'request_id');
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
