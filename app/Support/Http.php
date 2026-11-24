<?php

namespace App\Support;

/**
 * Klien HTTP minimal berbasis cURL.
 *
 * Visit Light sengaja tidak bergantung pada Guzzle karena paket itu tidak
 * tersedia di sebagian instalasi. Hanya butuh GET JSON sederhana.
 */
class Http
{
    /**
     * @return array{status:int,json:mixed,error:?string}
     */
    public static function getJson(string $url, array $headers = [], array $query = [], int $timeout = 12, int $connectTimeout = 5): array
    {
        if ($query !== []) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $ch = curl_init($url);
        $headerLines = [];

        foreach ($headers as $key => $value) {
            $headerLines[] = $key . ': ' . $value;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => $headerLines,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $raw === false ? (curl_error($ch) ?: 'Koneksi gagal') : null;

        curl_close($ch);

        return [
            'status' => $status,
            'json' => $raw === false ? null : json_decode((string) $raw, true),
            'error' => $error,
        ];
    }
}
