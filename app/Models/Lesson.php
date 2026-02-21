<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'course_id',
        'title',
        'type',
        'content_url',
        'allow_download',
        'youtube_url',
        'video_duration_seconds',
        'order',
        'is_free',
    ];

    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
            'allow_download' => 'boolean',
            'order' => 'integer',
            'video_duration_seconds' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
