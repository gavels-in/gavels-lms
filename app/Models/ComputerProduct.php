<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ComputerProduct extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'institute_id',
        'admin_id',
        'course_id',
        'price',
        'student_price',
        'deposit_amount',
        'installment_months',
        'installment_amount',
        'total_installments',
        'terms_text',
        'eligibility_rule',
        'is_active',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'student_price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'installment_months' => 'integer',
            'installment_amount' => 'decimal:2',
            'total_installments' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $product): void {
            $price = max(0, (float) ($product->price ?? 0));
            $studentPrice = max(0, (float) ($product->student_price ?? $price));
            $deposit = max(0, (float) ($product->deposit_amount ?? 0));
            $installmentMonths = max(1, (int) ($product->installment_months ?? $product->total_installments ?? 1));
            $remaining = max(0, $studentPrice - $deposit);
            $installmentAmount = $installmentMonths > 0
                ? round($remaining / $installmentMonths, 2)
                : round($remaining, 2);

            $product->installment_months = $installmentMonths;
            $product->installment_amount = $installmentAmount;
            $product->total_installments = $installmentMonths;

            if ((float) ($product->student_price ?? 0) <= 0) {
                $product->student_price = $studentPrice;
            }
        });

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

            $user = auth()->user();
            if (!$user) {
                return;
            }

            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                $table = $builder->getModel()->getTable();
                $builder->where("{$table}.admin_id", (int) $user->id);
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ComputerRequest::class, 'computer_product_id', 'id');
    }
}
