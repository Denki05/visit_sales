<?php

namespace App\Support;

/**
 * Penentu kunci officer (session user_link) Visit Light.
 *
 * Disalin dari modul AO agar identitas pengguna konsisten:
 * username dipetakan ke nama officer lewat ALIASES, sehingga filter
 * customer dan kepemilikan visit memakai kunci yang sama.
 */
class OfficerIdentity
{
    private const ALIASES = [
        'eric' => 'erick',
        'nia'  => 'kantor',
    ];

    private const ADMIN_PENJUALAN = [
        'nia',
        'nia agretina',
        'kantor',
        'putri',
        'putri munika',
    ];

    public static function link(?string $username, ?string $name): string
    {
        $username = strtolower(trim((string) $username));

        if ($username !== '' && isset(self::ALIASES[$username])) {
            return self::ALIASES[$username];
        }

        $name = strtolower(trim((string) $name));

        return $name !== '' ? $name : $username;
    }

    public static function variants(?string $pic): array
    {
        $p = strtolower(trim((string) $pic));

        if ($p === '') {
            return [];
        }

        $out = [$p];

        if (isset(self::ALIASES[$p])) {
            $out[] = self::ALIASES[$p];
        }

        foreach (self::ALIASES as $from => $to) {
            if ($p === $to) {
                $out[] = $from;
            }
        }

        return array_values(array_unique($out));
    }

    public static function isAdminPenjualan(?string $username, ?string $userLink = null): bool
    {
        foreach ([$username, $userLink] as $value) {
            $value = strtolower(trim((string) $value));

            if ($value !== '' && in_array($value, self::ADMIN_PENJUALAN, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Semua kunci pencocokan untuk user: username + user_link + alias.
     */
    public static function scopeKeys(?string $username, ?string $userLink): array
    {
        $keys = [];

        foreach ([$username, $userLink] as $value) {
            foreach (self::variants($value) as $variant) {
                if (!in_array($variant, $keys, true)) {
                    $keys[] = $variant;
                }
            }
        }

        return $keys;
    }
}
