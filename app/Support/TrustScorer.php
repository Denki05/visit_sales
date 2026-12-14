<?php

namespace App\Support;

use App\Models\VlVisit;
use App\Services\CustomerGeoService;
use Carbon\Carbon;

/**
 * Skor kepercayaan lokasi check-in.
 *
 * Browser tidak bisa mendeteksi aplikasi mock location, jadi hasilnya
 * indikator (hijau/kuning/merah) untuk ditinjau, bukan pemblokir.
 */
class TrustScorer
{
    public const GREEN = 'green';
    public const YELLOW = 'yellow';
    public const RED = 'red';

    /**
     * @param array $in lat,lng,accuracy,samples[],client_time_ms,photo_meta[],distance,username,customer_id
     * @return array{score:int,level:string,flags:array}
     */
    public static function evaluate(array $in): array
    {
        $score = 100;
        $flags = [];

        $lat = $in['lat'] ?? null;
        $lng = $in['lng'] ?? null;

        if ($lat === null || $lng === null) {
            return ['score' => 40, 'level' => self::RED, 'flags' => ['Lokasi tidak terkirim']];
        }

        $accuracy = $in['accuracy'] ?? null;
        $maxAcc = (float) config('visit_light.max_sample_accuracy_m', 100);

        if ($accuracy !== null && $accuracy > $maxAcc) {
            $score -= 25;
            $flags[] = 'Akurasi GPS rendah (±' . round($accuracy) . ' m)';
        }

        if ($accuracy !== null && $accuracy > 0 && $accuracy == floor($accuracy) && $accuracy >= 1 && $accuracy <= 3) {
            // Akurasi bulat sangat kecil tanpa variasi sering dari aplikasi mock.
            $samples = $in['samples'] ?? [];
            $accs = array_unique(array_map(function ($s) {
                return round((float) ($s['acc'] ?? 0), 1);
            }, $samples));

            if (count($samples) >= 3 && count($accs) === 1) {
                $score -= 20;
                $flags[] = 'Akurasi GPS terlalu seragam';
            }
        }

        $samples = $in['samples'] ?? [];
        if (is_array($samples) && count($samples) >= 3) {
            $lats = array_map(function ($s) { return (float) $s['lat']; }, $samples);
            $lngs = array_map(function ($s) { return (float) $s['lng']; }, $samples);

            if (count(array_unique($lats)) === 1 && count(array_unique($lngs)) === 1) {
                $score -= 25;
                $flags[] = 'Titik GPS tidak bergerak sama sekali antar sampel';
            }
        } else {
            $score -= 10;
            $flags[] = 'Sampel GPS kurang dari 3';
        }

        $clientMs = $in['client_time_ms'] ?? null;
        if ($clientMs) {
            $diff = abs(Carbon::now()->getTimestamp() - (int) round($clientMs / 1000));

            if ($diff > 300) {
                $score -= 20;
                $flags[] = 'Jam perangkat berbeda ' . round($diff / 60) . ' menit dari server';
            }
        }

        foreach (($in['photo_meta'] ?? []) as $meta) {
            if (($meta['source'] ?? '') === 'gallery') {
                $score -= 10;
                $flags[] = 'Foto dari galeri';

                if (($meta['age_min'] ?? 0) > 60) {
                    $score -= 10;
                    $flags[] = 'Foto galeri lebih lama dari 1 jam';
                }
                break;
            }
        }

        $distance = $in['distance'] ?? null;
        if ($distance !== null) {
            $green = (int) config('visit_light.checkin_green_m', 100);
            $yellow = (int) config('visit_light.checkin_yellow_m', 300);

            if ($distance > $yellow) {
                $score -= 35;
                $flags[] = 'Jarak ke titik toko ' . self::meters($distance);
            } elseif ($distance > $green) {
                $score -= 15;
                $flags[] = 'Jarak ke titik toko ' . self::meters($distance);
            }
        }

        $prev = VlVisit::query()
            ->where('username', (string) ($in['username'] ?? ''))
            ->whereNotNull('gps_latitude')
            ->where('status', '!=', VlVisit::STATUS_CANCELLED)
            ->orderByDesc('id')
            ->first();

        if ($prev && $prev->created_at) {
            $hours = max(1 / 60, $prev->created_at->diffInSeconds(Carbon::now()) / 3600);
            $km = CustomerGeoService::distance((float) $prev->gps_latitude, (float) $prev->gps_longitude, (float) $lat, (float) $lng) / 1000;

            if ($km > 2 && ($km / $hours) > (float) config('visit_light.teleport_kmh', 120)) {
                $score -= 30;
                $flags[] = 'Perpindahan tidak wajar dari kunjungan sebelumnya (' . round($km, 1) . ' km)';
            }
        }

        $dup = VlVisit::query()
            ->where('gps_latitude', round($lat, 7))
            ->where('gps_longitude', round($lng, 7))
            ->where('status', '!=', VlVisit::STATUS_CANCELLED)
            ->when(!empty($in['customer_id']), function ($q) use ($in) {
                $q->where('customer_id', '!=', $in['customer_id']);
            })
            ->exists();

        if ($dup) {
            $score -= 20;
            $flags[] = 'Koordinat sama persis dengan customer lain';
        }

        $score = max(0, min(100, $score));
        $level = $score >= 80 ? self::GREEN : ($score >= 50 ? self::YELLOW : self::RED);

        return ['score' => $score, 'level' => $level, 'flags' => $flags];
    }

    public static function meters($m): string
    {
        return $m >= 1000 ? round($m / 1000, 1) . ' km' : round($m) . ' m';
    }
}
