<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ComputerRequest extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const ACTIVE_STATUSES = [
        'pending',
        'approved',
        'issued',
        'delivered',
        'return_requested',
        'return_approved',
        'returned',
        'refund_completed',
        'forfeited',
    ];

    protected $fillable = [
        'institute_id',
        'admin_id',
        'student_id',
        'computer_product_id',
        'status',
        'deposit_paid',
        'issue_date',
        'expected_delivery_date',
        'delivery_mode',
        'delivery_address',
        'courier_tracking_id',
        'return_requested_at',
        'return_deadline',
        'return_completed_at',
        'refund_amount',
        'refund_transaction_ref',
        'deposit_forfeited',
        'forfeited_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'deposit_paid' => 'boolean',
            'issue_date' => 'datetime',
            'expected_delivery_date' => 'datetime',
            'delivery_mode' => 'string',
            'delivery_address' => 'string',
            'courier_tracking_id' => 'string',
            'return_requested_at' => 'datetime',
            'return_deadline' => 'datetime',
            'return_completed_at' => 'datetime',
            'refund_amount' => 'decimal:2',
            'deposit_forfeited' => 'boolean',
            'forfeited_at' => 'datetime',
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

        static::addGlobalScope('admin_or_student_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            $user = auth()->user();
            if (!$user) {
                return;
            }

            $table = $builder->getModel()->getTable();
            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                $builder->where("{$table}.admin_id", (int) $user->id);
                return;
            }

            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $builder->where("{$table}.student_id", (int) $user->id);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ComputerProduct::class, 'computer_product_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(ComputerInstallment::class, 'request_id', 'id')->orderBy('installment_number');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ComputerRequestStatusLog::class, 'computer_request_id', 'id')->orderByDesc('id');
    }
}
