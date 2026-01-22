<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Panchayat extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'admin_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'panchayat_id')->where('role', 'student');
    }
}
