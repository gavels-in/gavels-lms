<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AdmissionSubmission extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'admission_submissions';

    protected $fillable = [
        'institute_id',
        'course_id',
        'student_id',
        'programme_name',
        'candidate_name',
        'father_or_husband_name',
        'mother_name',
        'date_of_birth',
        'gender',
        'category',
        'marital_status',
        'nationality',
        'personal_state',
        'qualification',
        'main_subjects',
        'year_of_passing',
        'division',
        'percentage_of_marks',
        'city',
        'district',
        'contact_state',
        'pin_code',
        'mobile',
        'email',
        'disability',
        'disability_type',
        'employment_status',
        'family_income',
        'bpl',
        'status',
        'personal_details',
        'fields',
        'documents',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'personal_details' => 'array',
            'fields' => 'array',
            'documents' => 'array',
            'created_at' => 'datetime',
            'date_of_birth' => 'date',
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

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
