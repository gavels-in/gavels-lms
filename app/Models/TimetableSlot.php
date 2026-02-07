<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSlot extends Model
{
    protected $fillable = [
        'day',
        'period_number',
        'subject_id',
        'teacher_id',
        'section_id',
        'room',
        'mode',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'period_number' => 'integer',
        ];
    }

    public const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function getDayNameAttribute(): string
    {
        return self::DAYS[$this->day] ?? '—';
    }
}
