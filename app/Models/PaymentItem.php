<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class PaymentItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'institute_id',
        'admin_id',
        'payment_id',
        'type',
        'direction',
        'reference_id',
        'amount',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'reference_id' => 'integer',
            'direction' => 'string',
            'amount' => 'decimal:2',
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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
