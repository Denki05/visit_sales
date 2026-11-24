<?php

namespace App\Services;

use App\Support\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Detail customer dari API yang sama dengan AO.
 *
 * Dipakai untuk mengisi file_doctor_headers, sehingga kunjungan Visit Light
 * muncul di AO File Doctor -> Review dengan filter PIC dan tanggal yang sama.
 */
class CustomerDetailService
{
    /**
     * @return array|null id, name, city, kategori_id, kategori, pic, phone, address
     */
    public function find(string $customerId, string $officer = ''): ?array
    {
        $customerId = trim($customerId);
        if ($customerId === '') {
            return null;
        }

        $cacheKey = 'vl_customer_detail:' . md5($customerId . '|' . strtolower($officer));

        return Cache::remember($cacheKey, now()->addSeconds(300), function () use ($customerId, $officer) {
            return $this->fetch($customerId, $officer);
        });
    }

    private function fetch(string $customerId, string $officer): ?array
    {
        $base = rtrim((string) config('services.customer_api.base_url', 'https://lssoft88.xyz/api'), '/');
        $key = (string) config('services.customer_api.key', '');

        if ($base === '' || $key === '') {
            Log::warning('Customer API belum dikonfigurasi untuk detail customer');
            return null;
        }

        $headers = [
            'Accept' => 'application/json',
            'X-API-KEY' => $key,
        ];

        if ($officer !== '') {
            $headers['X-USER-PIC'] = strtolower($officer);
        }

        $res = Http::getJson(
            $base . '/customers/show/' . rawurlencode($customerId),
            $headers,
            [],
            12,
            3
        );

        $json = $res['json'];
        $c = is_array($json) ? ($json['customer'] ?? null) : null;

        if (!is_array($c)) {
            Log::warning('Visit Light gagal mengambil detail customer', [
                'customer_id' => $customerId,
                'status' => $res['status'],
                'error' => $res['error'],
            ]);

            return null;
        }

        return [
            'id' => (string) ($c['id'] ?? $customerId),
            'name' => (string) ($c['nama'] ?? ($c['name'] ?? '')),
            'city' => (string) ($c['city'] ?? ''),
            'kategori_id' => $c['kategori_id'] ?? null,
            'kategori' => (string) ($c['kategori'] ?? ''),
            'pic' => strtolower(trim((string) ($c['pic'] ?? ''))),
            'phone' => (string) ($c['phone'] ?? ''),
            'address' => (string) ($c['address'] ?? ''),
        ];
    }
}
