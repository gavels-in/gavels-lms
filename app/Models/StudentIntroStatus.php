<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentIntroStatus extends Model
{
    public $timestamps = false;

    protected $table = 'student_intro_status';

    protected $fillable = [
        'student_id',
        'panchayat_id',
        'watched_at',
    ];

    protected function casts(): array
    {
        return [
            'watched_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function panchayat(): BelongsTo
    {
        return $this->belongsTo(Panchayat::class, 'panchayat_id');
    }
}
