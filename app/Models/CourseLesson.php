<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class CourseLesson extends Model
{
    use HasFactory;

    protected $table = 'course_lessons';

    protected $fillable = [
        'course_id',
        'course_section_id',
        'title',
        'type',
        'youtube_url',
        'content_url',
        'duration',
        'youtube_video_id',
        'video_duration_seconds',
        'publish_at',
        'status',
        'sort_order',
        'is_free',
        'allow_download',
    ];

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime',
            'sort_order' => 'integer',
            'duration' => 'integer',
            'video_duration_seconds' => 'integer',
            'is_free' => 'boolean',
            'allow_download' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function scopeVisibleForStudent(Builder $query): Builder
    {
        return $query
            ->whereIn('status', ['published', 'active'])
            ->where(function (Builder $q) {
                $q->whereNull('publish_at')
                    ->orWhere('publish_at', '<=', now());
            });
    }
}
