<?php

namespace App\Support;

/**
 * Jenis akun yang boleh masuk ke Visit Light.
 *
 * AO   : verifikasi lewat API superusers AO (perilaku lama).
 * APM  : verifikasi lewat tabel users di database APM.
 *
 * Nilai ini disimpan di session('account_type') dan dipakai untuk
 * menandai tampilan serta membatasi route yang belum tersedia untuk APM.
 */
class AccountType
{
    public const AO = 'ao';
    public const APM = 'apm';

    public static function current(): string
    {
        $type = (string) session('account_type');

        return $type === self::APM ? self::APM : self::AO;
    }

    public static function isApm(): bool
    {
        return self::current() === self::APM;
    }

    public static function label(?string $type = null): string
    {
        return ($type ?: self::current()) === self::APM ? 'APM' : 'AO';
    }
}
