<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceMark extends Model
{
    protected $fillable = [
        'section_id',
        'date',
        'period_number',
        'student_id',
        'status',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'period_number' => 'integer',
        ];
    }

    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function markedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function scopeForStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeInDateRange($query, $from, $to)
    {
        return $query->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
    }
}
