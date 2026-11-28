<?php

namespace App\Support;

/**
 * Pembuat URL login cepat (bypass form login) untuk manajer/owner.
 *
 * Token ditandatangani dengan MODULE_SSO_KEY dan divalidasi oleh
 * ModuleSso::validate(), jadi hanya bisa dibuat dari server ini
 * (lewat artisan visit:quick-login) dan punya masa berlaku.
 */
class QuickLogin
{
    public static function sign(array $payload): ?string
    {
        $key = trim((string) config('services.module_sso.key', ''));

        if ($key === '') {
            return null;
        }

        $body = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $body . '.' . hash_hmac('sha256', $body, $key);
    }

    public static function url(array $payload): ?string
    {
        $token = self::sign($payload);

        if ($token === null) {
            return null;
        }

        return route('module.sso', ['sso_token' => $token]);
    }

    public static function base64UrlEncode($value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
