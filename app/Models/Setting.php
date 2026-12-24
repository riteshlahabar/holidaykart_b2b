<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function get($key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        if ($setting) {
            $value = $setting->value;
            $decoded = json_decode($value, true);

            return (json_last_error() === JSON_ERROR_NONE && ! is_numeric($value)) ? $decoded : $value;
        }

        return $default;
    }

    public static function set($key, $value)
    {
        $val = (is_array($value) || is_object($value)) ? json_encode($value) : $value;

        return static::updateOrCreate(['key' => $key], ['value' => $val]);
    }
}
