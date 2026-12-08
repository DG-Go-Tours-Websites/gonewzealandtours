<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Server-side reCAPTCHA v2 verification. Fails CLOSED: any error means "not verified". */
class Recaptcha
{
    public static function siteKey(): ?string
    {
        return SiteSetting::get('recaptcha_site_key') ?: config('nz.recaptcha.site_key');
    }

    private static function secret(): ?string
    {
        return SiteSetting::secret('recaptcha_secret_key') ?: config('nz.recaptcha.secret_key');
    }

    public static function verify(?string $token, ?string $ip = null): bool
    {
        $secret = self::secret();
        if (! $token || ! $secret) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret, 'response' => $token, 'remoteip' => $ip,
            ]);

            return $response->successful() && $response->json('success') === true;
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA verification unreachable: '.$e->getMessage());

            return false; // Google unreachable: fail closed
        }
    }
}
