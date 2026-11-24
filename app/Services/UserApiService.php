<?php

namespace App\Services;

use App\Support\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Login memakai API user yang sama dengan modul AO.
 *
 * AO tidak punya tabel user lokal: daftar superuser diambil dari
 * GET {USER_API_URL}/superusers, lalu password diverifikasi dengan
 * password_verify(). Visit Light menyalin perilaku itu agar akun,
 * alias officer, dan pembatasan akses tetap identik.
 */
class UserApiService
{
    private function config(): array
    {
        return [
            'url' => rtrim((string) config('services.user_api.url', ''), '/'),
            'key' => (string) config('services.user_api.key', ''),
            'timeout' => (int) config('services.user_api.timeout', 5),
            'connect_timeout' => (int) config('services.user_api.connect_timeout', 3),
            'cache_ttl' => (int) config('services.user_api.cache_ttl', 30),
        ];
    }

    public function configured(): bool
    {
        $cfg = $this->config();

        return $cfg['url'] !== '' && $cfg['key'] !== '';
    }

    /**
     * @return array data user dari API (termasuk hash password)
     * @throws RuntimeException
     */
    public function fetchSuperusers(): array
    {
        $cfg = $this->config();

        if (!$this->configured()) {
            throw new RuntimeException('Konfigurasi USER_API_URL / AGENDA_TOKEN belum lengkap.');
        }

        $cacheKey = 'vl_user_api_fallback';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $res = Http::getJson(
                $cfg['url'] . '/superusers',
                [
                    'X-API-KEY' => $cfg['key'],
                    'Accept' => 'application/json',
                ],
                [],
                $cfg['timeout'],
                $cfg['connect_timeout']
            );

            $isTransient = $res['status'] === 0 || $res['status'] >= 500;

            if (!$isTransient && is_array($res['json'])) {
                Cache::put($cacheKey, $res['json'], now()->addMinutes($cfg['cache_ttl']));

                return $res['json'];
            }

            if (!$isTransient) {
                throw new RuntimeException('API user menolak permintaan (HTTP ' . $res['status'] . ').');
            }

            if ($attempt === 1) {
                usleep(300000);
            }
        }

        $fallback = Cache::get($cacheKey);

        if ($fallback) {
            Log::warning('Visit Light login: memakai cache user karena API gagal');

            return $fallback;
        }

        Log::error('Visit Light login: API user gagal dan tidak ada cache', [
            'error' => $res['error'] ?? null,
            'status' => $res['status'] ?? null,
        ]);

        throw new RuntimeException('Server user tidak dapat dihubungi.');
    }
}
