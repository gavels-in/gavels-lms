<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RazorpaySetting extends Model
{
    protected $fillable = [
        'admin_id',
        'key_id',
        'key_secret',
        'webhook_secret',
    ];

    protected $hidden = [
        'key_secret',
        'webhook_secret',
    ];

    public static function getSettings()
    {
        $adminId = (int) (auth()->id() ?? 0);
        if ($adminId <= 0) {
            return null;
        }

        return static::getForAdmin($adminId);
    }

    public static function getForAdmin(int $adminId): ?self
    {
        return static::where('admin_id', $adminId)->first();
    }
}
