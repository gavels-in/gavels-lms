<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LateFee extends Model
{
    protected $fillable = [
        'installment_id',
        'days_late',
        'late_amount',
    ];

    protected function casts(): array
    {
        return [
            'late_amount' => 'decimal:2',
        ];
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }
}
