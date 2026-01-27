<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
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
    // Access installments through StudentFee model instead
    // public function installments(): HasMany
    // {
    //     return $this->hasMany(Installment::class)->orderBy('installment_no');
    // }
}
