<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class Course extends Model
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

            $user = auth()->user();
            if (!$user) {
                return;
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return;
            }

            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                $builder->where('created_by', (int) $user->id);
                return;
            }

            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $adminId = (int) ($user->admin_id ?? 0);
                if ($adminId > 0) {
                    $builder->where('created_by', $adminId);
                } else {
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    protected $fillable = [
        'institute_id',
        'title',
        'description',
        'price',
        'admission_fee',
        'status',
        'duration_months',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'admission_fee' => 'decimal:2',
            'duration_months' => 'integer',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function fee(): HasOne
    {
        return $this->hasOne(Fee::class);
    }
}
