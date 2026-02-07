<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseLateFeeRule extends Model
{
    protected $fillable = [
        'course_id',
        'plan',
        'from_days',
        'to_days',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'from_days' => 'integer',
            'to_days'   => 'integer',
            'amount'    => 'decimal:2',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
