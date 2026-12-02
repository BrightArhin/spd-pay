<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Application settings stored as key/value pairs.
 */
class Setting extends Model
{
    public $table = 'settings';

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'app.settings';

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever(self::CACHE_KEY, function () {
            return static::query()->pluck('value', 'key')->all();
        });

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function put(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }
}
