<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Panchayat extends Model
{
    public $timestamps = false;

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

            $table = $builder->getModel()->getTable();

            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                $builder->where("{$table}.admin_id", (int) $user->id);
                return;
            }

            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $adminId = (int) ($user->admin_id ?? 0);
                if ($adminId > 0) {
                    $builder->where("{$table}.admin_id", $adminId);
                } else {
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    protected $fillable = [
        'name',
        'admin_id',
        'institute_id',
        'intro_video_url',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'panchayat_id')->where('role', 'student');
    }

    public function introStatuses(): HasMany
    {
        return $this->hasMany(StudentIntroStatus::class, 'panchayat_id');
    }
}
