<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ExamForm extends Model
{
    use HasFactory;

    protected $table = 'exam_forms';

    protected $fillable = [
        'institute_id',
        'course_id',
        'start_date',
        'end_date',
        'open_mode_fee',
        'center_mode_fee',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'open_mode_fee' => 'integer',
            'center_mode_fee' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('institute_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static())->getTable(), 'institute_id')) {
                return;
            }

            $user = auth()->user();
            if (!$user) {
                return;
            }

            $instituteId = (int) ($user->institute_id ?? 0);
            $table = $builder->getModel()->getTable();

            if ($instituteId > 0) {
                $builder->where("{$table}.institute_id", $instituteId);
            } else {
                $builder->whereRaw('1 = 0');
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ExamSubmission::class, 'exam_form_id');
    }
}
