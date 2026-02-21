<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ExamSubmission extends Model
{
    use HasFactory;

    protected $table = 'exam_submissions';

    protected $fillable = [
        'institute_id',
        'exam_form_id',
        'course_id',
        'student_id',
        'exam_mode',
        'aadhaar',
        'student_name',
        'student_name_norm',
        'father_name',
        'father_name_norm',
        'mother_name',
        'mother_name_norm',
        'photo_path',
        'signature_path',
        'exam_fee',
        'status',
        'exam_login_id',
        'exam_login_password',
        'exam_link',
        'credentials_released',
    ];

    protected function casts(): array
    {
        return [
            'exam_fee' => 'integer',
            'credentials_released' => 'boolean',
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

    public function form(): BelongsTo
    {
        return $this->belongsTo(ExamForm::class, 'exam_form_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExamFormPayment::class, 'exam_submission_id');
    }
}
