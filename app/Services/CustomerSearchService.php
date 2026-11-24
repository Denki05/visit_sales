<?php

namespace App\Services;

use App\Support\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Sumber customer Visit Light = sumber yang sama dengan AO.
 *
 * Endpoint: GET {CUSTOMER_API}/customers/search/name?q=&pic=&area=
 * - existing : jenis "existing"
 * - prospek  : jenis "prospek" / kosong, milik sendiri atau belum ber-PIC
 *
 * Tidak ada akses tulis ke DB transaksi (ppi_unifra).
 */
class CustomerSearchService
{
    /**
     * @return array daftar customer siap tampil
     */
    public function search(string $query, string $username, string $userLink, string $division = '', string $mode = 'existing'): array
    {
        $query = trim($query);
        $mode = $mode === 'prospek' ? 'prospek' : 'existing';

        $cacheKey = 'vl_customer:' . md5(json_encode([$query, $username, $userLink, $division, $mode]));

        return Cache::remember($cacheKey, now()->addSeconds(60), function () use ($query, $username, $userLink, $division, $mode) {
            return $this->fetch($query, $username, $userLink, $division, $mode);
        });
    }

    private function fetch(string $query, string $username, string $userLink, string $division, string $mode): array
    {
        $base = rtrim((string) config('services.customer_api.base_url', 'https://lssoft88.xyz/api'), '/');
        $key = (string) config('services.customer_api.key', '');

        if ($base === '' || $key === '') {
            Log::warning('Customer API belum dikonfigurasi untuk Visit Light');
            return [];
        }

        $isAdmin = \App\Support\OfficerIdentity::isAdminPenjualan($username, $userLink);

        $picKeys = [];
        $areaKeys = [];

        if (!$isAdmin) {
            $picKeys = \App\Support\OfficerIdentity::scopeKeys($username, $userLink);

            // Sales Manager (division "sales") memakai kolom sm/am seperti AO.
            if (strtolower(trim($division)) === 'sales') {
                $areaKeys = $picKeys;
            }
        }

        $params = ['q' => $query];

        if ($mode === 'existing' && $picKeys !== []) {
            $params['pic'] = implode(',', $picKeys);
        }
        if ($areaKeys !== []) {
            $params['area'] = implode(',', $areaKeys);
        }

        $res = Http::getJson(
            $base . '/customers/search/name',
            ['Accept' => 'application/json', 'X-API-KEY' => $key],
            $params,
            12,
            5
        );

        if (!is_array($res['json'])) {
            Log::warning('Visit Light gagal mengambil customer', [
                'mode' => $mode,
                'query' => $query,
                'status' => $res['status'],
                'error' => $res['error'],
            ]);

            return [];
        }

        $data = $res['json'];
        $customers = $data['customers'] ?? ($data['data'] ?? []);

        if (!is_array($customers)) {
            return [];
        }

        $rows = array_map(function ($c) {
            return [
                'id' => (string) ($c['id'] ?? ''),
                'name' => (string) ($c['nama'] ?? ($c['name'] ?? '')),
                'city' => (string) ($c['city'] ?? ($c['text_kota'] ?? '')),
                'address' => (string) ($c['address'] ?? ($c['alamat'] ?? '')),
                'phone' => (string) ($c['phone'] ?? ''),
                'pic' => strtolower(trim((string) ($c['pic'] ?? ($c['officer'] ?? '')))),
                'sm' => strtolower(trim((string) ($c['sm'] ?? ''))),
                'jenis' => strtolower(trim((string) ($c['jenis'] ?? ($c['type'] ?? '')))),
            ];
        }, $customers);

        if ($mode === 'existing') {
            $rows = array_values(array_filter($rows, function ($c) {
                return $c['jenis'] === '' || $c['jenis'] === 'existing';
            }));

            if (!$isAdmin && ($picKeys !== [] || $areaKeys !== [])) {
                $rows = array_values(array_filter($rows, function ($c) use ($picKeys, $areaKeys) {
                    if ($c['pic'] !== '' && in_array($c['pic'], $picKeys, true)) {
                        return true;
                    }

                    return $c['sm'] !== '' && $areaKeys !== [] && in_array($c['sm'], $areaKeys, true);
                }));
            }
        } else {
            $rows = array_values(array_filter($rows, function ($c) {
                return in_array($c['jenis'], ['prospek', ''], true);
            }));

            if (!$isAdmin) {
                $rows = array_values(array_filter($rows, function ($c) use ($picKeys) {
                    return $c['pic'] === '' || in_array($c['pic'], $picKeys, true);
                }));
            }
        }

        // Buang baris tanpa identitas.
        return array_values(array_filter($rows, function ($c) {
            return $c['id'] !== '' && $c['name'] !== '';
        }));
    }
}
