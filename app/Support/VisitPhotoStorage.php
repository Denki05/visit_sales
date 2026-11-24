<?php

namespace App\Support;

/**
 * Penentuan folder fisik foto kunjungan.
 *
 * Foto harus ditulis ke folder yang benar-benar menjadi root URL (tempat
 * file statis dilayani web server), bukan selalu public_path(). Di hosting
 * tertentu folder project (mis. visit_sales) berada di dalam document root,
 * sehingga public_path() tidak dapat diakses lewat url() dan foto berakhir 404.
 */
class VisitPhotoStorage
{
    public const RELATIVE_DIR = 'uploads/visit-light';

    public static function root(): string
    {
        $configured = trim((string) config('visit_light.upload_root', ''));

        if ($configured !== '') {
            return self::normalize($configured);
        }

        $public = self::normalize(public_path());

        if (app()->runningInConsole()) {
            return $public;
        }

        $docRoot = !empty($_SERVER['DOCUMENT_ROOT'])
            ? realpath($_SERVER['DOCUMENT_ROOT'])
            : false;

        if (!$docRoot) {
            return $public;
        }

        $docRoot = self::normalize($docRoot);
        $realPublic = realpath($public);

        // Kasus normal: document root sama dengan public/.
        if ($realPublic !== false && self::normalize($realPublic) === $docRoot) {
            return $public;
        }

        // Kasus hosting: project berada di subfolder document root. File harus
        // ditulis di document root + base path request agar URL url() cocok.
        $request = app()->bound('request') ? app('request') : null;
        $base = $request ? trim((string) $request->getBasePath(), '/') : '';

        $candidate = $docRoot
            . ($base !== '' ? DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $base) : '');

        if (!is_dir($candidate)) {
            return $public;
        }

        return $candidate;
    }

    public static function absolute(string $relative): string
    {
        return self::root() . DIRECTORY_SEPARATOR
            . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relative, '/\\'));
    }

    public static function normalize(string $path): string
    {
        return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}
