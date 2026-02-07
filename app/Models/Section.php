<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['name'];

    public function timetableSlots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class, 'section_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'section_id');
    }

    public function attendanceMarks(): HasMany
    {
        return $this->hasMany(AttendanceMark::class, 'section_id');
    }
}
