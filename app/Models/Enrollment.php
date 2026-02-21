<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Enrollment extends Model
{
    use HasFactory;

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

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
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

        static::addGlobalScope('admin_tenant', function (Builder $builder) {
            if (!auth()->check()) {
                return;
            }

            if (!Schema::hasColumn((new static())->getTable(), 'admin_id')) {
                return;
            }

            $user = auth()->user();
            if ($user && $user->isAdmin()) {
                $table = $builder->getModel()->getTable();
                $builder->where("{$table}.admin_id", (int) $user->id);
            }
        });
    }

    public $timestamps = false;

    protected $fillable = [
        'institute_id',
        'admin_id',
        'user_id',
        'course_id',
        'status',
        'access_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'access_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function studentFee(): HasOne
    {
        return $this->hasOne(StudentFee::class)->latest('id');
    }
}
