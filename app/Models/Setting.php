<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Get a setting value from the cache or database.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        return Cache::rememberForever(
            static::cacheKey($key),
            fn () => static::query()->where('key', $key)->value('value') ?? $default
        );
    }

    /**
     * Create or update a setting value.
     */
    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget(static::cacheKey($key));
    }

    /**
     * Build the cache key for a setting.
     */
    protected static function cacheKey(string $key): string
    {
        return 'app.settings.' . $key;
    }
}
