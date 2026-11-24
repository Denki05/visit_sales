<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Verifikasi token SSO yang dibuat portal ppi-dist.
 * Token: base64url(payload).hmac_sha256(payload, MODULE_SSO_KEY)
 *
 * Disalin dari modul AO dengan kode modul "VST" (Visit Light).
 */
class ModuleSso
{
    public static function validate($token, $expectedModule = null)
    {
        $expectedModule = $expectedModule ?: config('services.module_sso.module', 'VST');

        if (!is_string($token) || substr_count($token, '.') !== 1) {
            return null;
        }

        list($body, $signature) = explode('.', $token, 2);

        $keys = self::keys();

        if ($keys === []) {
            return null;
        }

        $signed = false;

        foreach ($keys as $key) {
            if (hash_equals(hash_hmac('sha256', $body, $key), $signature)) {
                $signed = true;
                break;
            }
        }

        if (!$signed) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($body), true);

        if (!is_array($payload)) {
            return null;
        }

        if (($payload['module'] ?? null) !== strtoupper((string) $expectedModule)) {
            return null;
        }

        $now = time();
        $leeway = max(0, (int) config('services.module_sso.leeway', 60));
        $exp = (int) ($payload['exp'] ?? 0);
        $iat = (int) ($payload['iat'] ?? 0);

        if ($exp < $now - $leeway) {
            return null;
        }

        if ($iat > $now + $leeway) {
            return null;
        }

        $nonce = trim((string) ($payload['nonce'] ?? ''));

        if ($nonce !== '' && !self::consumeNonce($nonce, $exp, $now)) {
            return null;
        }

        return $payload;
    }

    private static function keys()
    {
        $current = trim((string) config('services.module_sso.key', ''));

        if ($current === '') {
            return [];
        }

        $keys = [$current];
        $previous = trim((string) config('services.module_sso.previous_key', ''));

        if ($previous !== '' && $previous !== $current) {
            $keys[] = $previous;
        }

        return $keys;
    }

    private static function consumeNonce($nonce, $exp, $now)
    {
        $ttl = $exp > $now ? $exp - $now : 1;

        return Cache::add('module-sso:nonce:' . hash('sha256', $nonce), 1, now()->addSeconds($ttl));
    }

    public static function base64UrlDecode($value)
    {
        $value = strtr($value, '-_', '+/');
        $padding = strlen($value) % 4;

        if ($padding) {
            $value .= str_repeat('=', 4 - $padding);
        }

        return base64_decode($value);
    }
}
