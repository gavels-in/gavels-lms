<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::addGlobalScope('institute_tenant', function (Builder $builder) {
            // IMPORTANT: Avoid calling Auth::check()/auth()->user() here.
            // This model is used by Laravel's auth provider; calling Auth::check()
            // can recursively trigger another User query and exhaust memory.
            if (!Auth::hasUser()) {
                return;
            }

            if (!Schema::hasColumn((new static())->getTable(), 'institute_id')) {
                return;
            }

            $user = Auth::user();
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
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'institute_id',
        'role',
        'panchayat_id',
        'admin_id',
        'admission_session_id',
        'late_admission_fee',
        'razorpay_key_id',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'late_admission_fee' => 'decimal:2',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class, 'student_id');
    }

    public function additionalFees(): HasMany
    {
        return $this->hasMany(AdditionalFee::class, 'student_id');
    }

    public function introStatuses(): HasMany
    {
        return $this->hasMany(StudentIntroStatus::class, 'student_id');
    }

    public function panchayat(): BelongsTo
    {
        return $this->belongsTo(Panchayat::class);
    }

    public function admissionSession(): BelongsTo
    {
        return $this->belongsTo(AdmissionSession::class, 'admission_session_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPanchayat(): bool
    {
        return $this->role === 'panchayat';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === ROLE_SUPER_ADMIN;
    }
}