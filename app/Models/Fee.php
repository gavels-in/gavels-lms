<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'course_id',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // NOTE: Installments now belong to StudentFee, not Fee

    /**
     * Backward compatibility accessor for legacy code
     * @deprecated Use total_fee instead
     */
    public function getTotalAmountAttribute()
    {
        return $this->attributes['total_amount'] ?? null;
    }

    /**
     * Backward compatibility: expose total_fee as alias to total_amount.
     */
    public function getTotalFeeAttribute()
    {
        return $this->attributes['total_amount'] ?? null;
    }

    /**
     * Backward compatibility: allow setting total_fee (writes to total_amount).
     */
    public function setTotalFeeAttribute($value): void
    {
        $this->attributes['total_amount'] = $value;
    }
    // Access installments through StudentFee model instead
    // public function installments(): HasMany
    // {
    //     return $this->hasMany(Installment::class)->orderBy('installment_no');
    // }
}
