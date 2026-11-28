<?php

namespace App\Support;

/**
 * Bypass login khusus shortcut owner/manajer.
 *
 * Terpisah dari SSO portal (ModuleSso): memakai kunci sendiri
 * BYPASS_LOGIN_KEY, route sendiri, dan hanya menerima akun yang
 * diizinkan di BYPASS_LOGIN_USERS.
 *
 * Token: base64url(payload).hmac_sha256(payload, BYPASS_LOGIN_KEY)
 */
class BypassLogin
{
    public static function sign(array $payload): ?string
    {
        $key = self::key();

        if ($key === '') {
            return null;
        }

        $body = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $body . '.' . hash_hmac('sha256', $body, $key);
    }

    public static function validate($token): ?array
    {
        $key = self::key();

        if ($key === '' || !is_string($token) || substr_count($token, '.') !== 1) {
            return null;
        }

        list($body, $signature) = explode('.', $token, 2);

        if (!hash_equals(hash_hmac('sha256', $body, $key), $signature)) {
            return null;
        }

        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);

        if (!is_array($payload)) {
            return null;
        }

        $exp = $payload['exp'] ?? null;

        if ($exp !== null && (int) $exp < time()) {
            return null;
        }

        if (!self::isAllowed((string) ($payload['username'] ?? ''))) {
            return null;
        }

        return $payload;
    }

    /**
     * Bypass hanya untuk username yang terdaftar di BYPASS_LOGIN_USERS.
     */
    public static function isAllowed(string $username): bool
    {
        $username = strtolower(trim($username));

        if ($username === '') {
            return false;
        }

        return in_array($username, self::allowedUsers(), true);
    }

    /**
     * @return string[] daftar username yang boleh memakai bypass
     */
    public static function allowedUsers(): array
    {
        $raw = (string) config('services.bypass_login.users', '');

        return array_values(array_filter(array_map(function ($v) {
            return strtolower(trim($v));
        }, explode(',', $raw))));
    }

    private static function key(): string
    {
        return trim((string) config('services.bypass_login.key', ''));
    }

    public static function base64UrlEncode($value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
