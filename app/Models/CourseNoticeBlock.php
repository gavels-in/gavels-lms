<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class CourseNoticeBlock extends Model
{
    use HasFactory;

    protected $table = 'course_notice_blocks';

    protected $fillable = [
        'institute_id',
        'admin_id',
        'course_id',
        'block_position',
        'title',
        'short_description',
        'bg_color',
        'text_color',
        'status',
        'is_deleted',
    ];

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

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
