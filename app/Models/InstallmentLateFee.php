<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallmentLateFee extends Model
{
    protected $table = 'installment_late_fees';

    protected $fillable = [
        'installment_id',
        'days_from',
        'days_to',
        'late_amount',
    ];

    protected $casts = [
        'days_from'   => 'integer',
        'days_to'     => 'integer',
        'late_amount' => 'float',
    ];

    public $timestamps = false;

    public function installment(): BelongsTo
    {
        return $this->belongsTo(StudentInstallment::class, 'installment_id');
    }
}