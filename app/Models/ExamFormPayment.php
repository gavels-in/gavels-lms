<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ExamFormPayment extends Model
{
    use HasFactory;

    protected $table = 'exam_form_payments';

    protected $fillable = [
        'institute_id',
        'exam_submission_id',
        'student_id',
        'admin_id',
        'amount',
        'razorpay_order_id',
        'razorpay_payment_id',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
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

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ExamSubmission::class, 'exam_submission_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
