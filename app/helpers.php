<?php

use App\Models\Setting;

/*
 * Small view helpers ported from frontend/assets/js/core/format.js.
 * Autoloaded via composer.json → autoload.files.
 */

if (! function_exists('money')) {
    /** 1250 → "Rs 1,250" (rounded, like MKS.fmt.money). */
    function money(float|int|string|null $amount, bool $plus = false): string
    {
        $v = (int) round((float) $amount);
        $out = Setting::get('store.currencySymbol', 'Rs').' '.number_format(abs($v));
        if ($v < 0) {
            return '− '.$out;
        }

        return $plus && $v > 0 ? '+ '.$out : $out;
    }
}

if (! function_exists('fmt_number')) {
    function fmt_number(float|int|string|null $n): string
    {
        return number_format((int) round((float) $n));
    }
}

if (! function_exists('fmt_qty')) {
    /** Trim trailing zeros from decimals: 2.50 → "2.5", 12.00 → "12". */
    function fmt_qty(float|int|string|null $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ','), '0'), '.');
    }
}

if (! function_exists('plural')) {
    function plural(int|float $n, string $one, ?string $many = null): string
    {
        return fmt_qty($n).' '.((float) $n === 1.0 ? $one : ($many ?? $one.'s'));
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = array_slice(preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY), 0, 2);

        return $parts ? implode('', array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), $parts)) : '?';
    }
}

if (! function_exists('setting')) {
    /** setting('store.contact.phone') — dot path into the grouped settings. */
    function setting(string $path, mixed $default = null): mixed
    {
        return Setting::get($path, $default);
    }
}

if (! function_exists('photo_url')) {
    /**
     * Photo reference (as stored on products / home content) → public URL.
     * "products/…" = uploaded in the admin (public disk, needs `php artisan storage:link`);
     * anything else = a bundled studio photo filename.
     */
    function photo_url(string $file): string
    {
        $file = ltrim($file, '/');

        return str_starts_with($file, 'products/')
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($file)
            : asset('assets/img/photos/'.$file);
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * WhatsApp click-to-chat link from a number as staff type it ("0300 1234567", "+92 300…", "0092…").
     * Local Pakistani numbers (leading 0) get the 92 country code. Null when the number is unusable.
     */
    function whatsapp_url(?string $number, ?string $text = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '92'.substr($digits, 1);
        }
        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return 'https://wa.me/'.$digits.(($text = trim((string) $text)) !== '' ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('site_url')) {
    /** Internal links stored in settings ("/customize") → absolute URL; external links unchanged. */
    function site_url(?string $link): string
    {
        if (! $link) {
            return url('/');
        }

        return preg_match('#^(https?:)?//#', $link) ? $link : url($link);
    }
}
