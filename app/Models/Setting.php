<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;
    protected $fillable = ['setting_key', 'value'];

    /**
     * Get a setting value by key. Returns default if key missing or invalid.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $row = static::where('setting_key', $key)->first();

        return $row !== null && $row->value !== null ? $row->value : $default;
    }

    /**
     * Set a setting value by key (creates or updates).
     */
    public static function set(string $key, string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['value' => $value]);
    }
}
