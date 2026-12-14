<?php

namespace App\Services;

use App\Models\VlCustomerGeo;
use App\Support\Http;
use App\Support\OfficerIdentity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Daftar customer milik user beserta titiknya.
 * Sumber titik: API geo ppi-dist (resmi), lalu titik hasil tandai di
 * Visit Light (menunggu persetujuan admin) bila API belum punya titik.
 */
class CustomerGeoService
{
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = deg2rad($lat2 - $lat1);
        $dl = deg2rad($lng2 - $lng1);
        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    public function mine(string $username, string $userLink): array
    {
        $isAdmin = OfficerIdentity::isAdminPenjualan($username, $userLink);
        $keys = $isAdmin ? [] : OfficerIdentity::scopeKeys($username, $userLink);

        if (!$isAdmin && $keys === []) {
            return [];
        }

        $cacheKey = 'vl_geo_list:' . md5(implode(',', $keys) . ($isAdmin ? ':admin' : ''));

        $rows = Cache::remember($cacheKey, now()->addSeconds((int) config('visit_light.geo_cache_seconds', 300)), function () use ($keys) {
            return $this->fetch($keys);
        });

        $local = VlCustomerGeo::query()
            ->whereIn('status', ['pending', 'approved'])
            ->orderBy('id')
            ->get()
            ->keyBy('customer_id');

        foreach ($rows as &$row) {
            if (!$row['has_geo'] && isset($local[$row['id']])) {
                $row['lat'] = (float) $local[$row['id']]->latitude;
                $row['lng'] = (float) $local[$row['id']]->longitude;
                $row['has_geo'] = true;
                $row['geo_source'] = 'visit_' . $local[$row['id']]->status;
            }
        }
        unset($row);

        return $rows;
    }

    private function fetch(array $keys): array
    {
        $base = rtrim((string) config('services.customer_api.base_url', ''), '/');
        $key = (string) config('services.customer_api.key', '');

        if ($base === '' || $key === '') {
            return [];
        }

        $params = $keys !== [] ? ['pic' => implode(',', $keys)] : [];

        $res = Http::getJson(
            $base . '/customers/geo/list',
            ['Accept' => 'application/json', 'X-API-KEY' => $key],
            $params,
            15,
            5
        );

        if (!is_array($res['json']) || empty($res['json']['customers'])) {
            Log::warning('Visit Light gagal mengambil titik customer', ['status' => $res['status'], 'error' => $res['error']]);

            return [];
        }

        return array_values(array_map(function ($c) {
            $has = !empty($c['has_geo']) && $c['lat'] !== null && $c['lng'] !== null;

            return [
                'id' => (string) $c['id'],
                'name' => (string) ($c['nama'] ?? ''),
                'address' => (string) ($c['address'] ?? ''),
                'city' => (string) ($c['city'] ?? ''),
                'lat' => $has ? (float) $c['lat'] : null,
                'lng' => $has ? (float) $c['lng'] : null,
                'has_geo' => $has,
                'geo_source' => $has ? 'master' : null,
            ];
        }, $res['json']['customers']));
    }

    /**
     * Toko terdekat dari titik, urut jarak, hanya yang punya titik.
     */
    public function nearby(array $rows, float $lat, float $lng, int $radius, int $limit): array
    {
        $out = [];

        foreach ($rows as $row) {
            if (!$row['has_geo']) {
                continue;
            }

            $d = self::distance($lat, $lng, $row['lat'], $row['lng']);

            if ($d <= $radius) {
                $row['distance'] = (int) round($d);
                $out[] = $row;
            }
        }

        usort($out, function ($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });

        return array_slice($out, 0, $limit);
    }
}
