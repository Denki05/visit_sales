<?php

return [

    // Folder fisik foto kunjungan. Isi dengan path absolut yang dapat diakses
    // lewat URL (contoh: /home/user/visit.lsfragrance.id/uploads).
    // Kosong = deteksi otomatis dari document root + base path aplikasi.
    'upload_root' => env('VISIT_LIGHT_UPLOAD_ROOT'),

    // Path font TTF untuk watermark foto. Kosong = public/fonts/ARIALBD.TTF.
    'watermark_font' => env('VISIT_LIGHT_WATERMARK_FONT'),

    // Titik kantor bawaan (dipakai bila user belum menyimpan titik sendiri).
    'office' => [
        'label' => env('VISIT_OFFICE_LABEL', 'Kantor'),
        'lat' => (float) env('VISIT_OFFICE_LAT', -7.302030),
        'lng' => (float) env('VISIT_OFFICE_LNG', 112.785199),
    ],

    // Batas jarak check-in (meter) dan akurasi GPS.
    'checkin_green_m' => 100,
    'checkin_yellow_m' => 300,
    'max_sample_accuracy_m' => 100,
    'geotag_max_accuracy_m' => 50,

    // Nearby.
    'nearby_default_m' => 500,
    'nearby_options_m' => [200, 500, 1000, 2000],
    'nearby_max' => 10,

    // Kecepatan mustahil antar dua check-in (km/jam).
    'teleport_kmh' => 120,

    // Daftar titik customer dari API geo ppi-dist (detik).
    'geo_cache_seconds' => 300,

];
