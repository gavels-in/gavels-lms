<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'session_name',
        'start_date',
        'end_date',
        'late_fee_after_days',
        'late_admission_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'late_fee_after_days' => 'integer',
            'late_admission_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'admission_session_id');
    }
}
