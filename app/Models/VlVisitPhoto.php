<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VlVisitPhoto extends Model
{
    protected $table = 'vl_visit_photos';

    protected $fillable = [
        'visit_id',
        'file',
        'gps_latitude',
        'gps_longitude',
        'taken_at',
    ];

    protected $casts = [
        'taken_at' => 'datetime',
        'gps_latitude' => 'float',
        'gps_longitude' => 'float',
    ];

    public function visit()
    {
        return $this->belongsTo(VlVisit::class, 'visit_id');
    }

    /**
     * URL foto untuk halaman Visit Light sendiri. Memakai host request saat
     * ini supaya tetap benar di subdomain maupun di path lokal, tanpa
     * bergantung pada VISIT_LIGHT_URL (konfigurasi itu untuk AO).
     */
    public function getUrlAttribute(): string
    {
        $file = ltrim((string) $this->file, '/');

        if ($file === '') {
            return '';
        }

        $url = url($file);

        // Bila APP_URL https (produksi di balik proxy TLS), request bisa
        // terbaca http; naikkan skema agar foto tidak diblokir mixed content.
        if (stripos((string) config('app.url'), 'https://') === 0) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }

        return $url;
    }
}
