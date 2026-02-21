<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Payment extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::addGlobalScope('institute_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static ())->getTable(), 'institute_id')) {
                return;
            }

            $user = auth()->user();
            if (!$user) {
                return;
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return;
            }

            $instituteId = (int)($user->institute_id ?? 0);
            $table = $builder->getModel()->getTable();

            if ($instituteId > 0) {
                $builder->where("{$table}.institute_id", $instituteId);
            }
            else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::addGlobalScope('admin_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static ())->getTable(), 'admin_id')) {
                return;
            }

            $user = auth()->user();
            if ($user && $user->isAdmin()) {
                $table = $builder->getModel()->getTable();
                $builder->where("{$table}.admin_id", (int)$user->id);
            }
        });
    }

    protected $fillable = [
        'institute_id',
        'admin_id',
        'user_id',
        'installment_id',
        'paid_at',
        'amount',
        'razorpay_payment_id',
        'razorpay_order_id',
        'source',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(StudentInstallment::class , 'installment_id', 'id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaymentItem::class , 'payment_id', 'id');
    }
}
