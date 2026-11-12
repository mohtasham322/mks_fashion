<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Grouped settings stored as JSON. Keys in use:
 *   store       – store name, contact, currency, prefixes, payments, bank details, notifications
 *   print_only  – print-only builder rules (paths, dimension unit, transfers, meter, arrangement)
 *   quote_rules – maxInstantQty, quoteOnlyOptionIds
 *   tax_note    – string
 *   home        – announcement, hero, featuredProducts (slugs)
 *
 * Usage: Setting::get('store.currencySymbol', 'Rs'), Setting::put('home', $array)
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    private const CACHE_KEY = 'settings.all';

    /** @return array<string, mixed> */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
    }

    /** Dot notation: first segment is the setting key, the rest walks into its JSON. */
    public static function get(string $path, mixed $default = null): mixed
    {
        return Arr::get(static::allCached(), $path, $default);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
