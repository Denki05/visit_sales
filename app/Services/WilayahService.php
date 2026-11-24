<?php

namespace App\Services;

use App\Support\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Proxy wilayah Indonesia (EMSIFA) untuk form customer baru.
 * Domain tetap dan hasil di-cache 24 jam, sama seperti AO.
 */
class WilayahService
{
    private const MAP = [
        'provinsi' => 'provinces.json',
        'kota' => 'regencies/%s.json',
        'kecamatan' => 'districts/%s.json',
        'kelurahan' => 'villages/%s.json',
    ];

    public function get(string $level, string $parent = ''): array
    {
        $level = strtolower(trim($level));

        if (!isset(self::MAP[$level]) || ($level !== 'provinsi' && $parent === '')) {
            return [];
        }

        $path = $level === 'provinsi'
            ? self::MAP[$level]
            : sprintf(self::MAP[$level], rawurlencode($parent));

        $url = 'https://www.emsifa.com/api-wilayah-indonesia/api/' . $path;

        return Cache::remember('vl_wilayah:' . md5($url), now()->addDay(), function () use ($url) {
            $res = Http::getJson($url, ['Accept' => 'application/json'], [], 10, 5);

            if (!is_array($res['json'])) {
                Log::warning('Visit Light proxy wilayah gagal', [
                    'url' => $url,
                    'status' => $res['status'],
                    'error' => $res['error'],
                ]);

                return [];
            }

            return array_map(function ($row) {
                return [
                    'id' => (string) ($row['id'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                ];
            }, $res['json']);
        });
    }
}
