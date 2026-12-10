<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SiteSetting extends Model
{
    protected $guarded = [];

    /** Cached key/value lookup used by the settings() helper. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = cache()->rememberForever('site_settings', fn () => static::pluck('value', 'key')->all());
        return $all[$key] ?? $default;
    }

    /** A secret saved from the admin (stored encrypted). Empty string when unset or unreadable. */
    public static function secret(string $key): string
    {
        $value = (string) static::get($key);
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // Values saved before encryption stay readable; ciphertext from another APP_KEY does not.
            return str_starts_with($value, 'eyJ') ? '' : $value;
        }
    }

    public static function putSecret(string $key, ?string $value): void
    {
        static::put($key, filled($value) ? Crypt::encryptString($value) : null);
    }

    /** Legal company name used in the consent text. Falls back to the brand name, then a constant, so it is never empty. */
    public static function companyName(): string
    {
        return static::get('company_name') ?: (static::get('brand_name') ?: 'Go New Zealand Tours');
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        cache()->forget('site_settings');
        \App\Support\PageCache::flush();
    }
}
