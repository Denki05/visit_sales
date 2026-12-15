@extends('layouts.app')

@section('title', 'Konfirmasi Lokasi — Mobile Visit')
@section('hide-nav', true)

@push('head')
<style>
    .shopcard{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px;margin-bottom:12px}
    .shopcard .nm{font-size:19px;font-weight:800;letter-spacing:-.3px;line-height:1.3}
    .shopcard .ad{font-size:13px;color:var(--muted);margin-top:5px;line-height:1.5}
    .note-box{border-radius:14px;padding:12px 14px;font-size:13px;line-height:1.55;margin-bottom:14px;
        background:#f1f5f9;color:#334155}
    .note-box.ok{background:#f0fdf4;color:#166534}
    .note-box.warn{background:#fffbeb;color:#92400e}
    .note-box.bad{background:#fef2f2;color:#991b1b}
</style>
@endpush

@section('content')
@php
    $plan = $checkin['plan'];
    $planId = $planId ?? ($plan->id ?? null);
    $backUrl = $plan
        ? route('plan.show', $plan->id)
        : route('visit.create', ($visitRef ?? null) ? ['ref' => $visitRef] : []);
@endphp
<div class="topbar">
    <a class="back" href="{{ $backUrl }}" aria-label="{{ $plan ? 'Kembali ke rute' : 'Kembali ke pilih toko' }}">
        <i class="bi bi-arrow-left"></i>
    </a>
    <div>
        <h1>Konfirmasi Lokasi</h1>
        <div class="sub">Langkah 2 dari 3{{ $plan ? ' · toko ' . $checkin['step'] . ' dari ' . $checkin['total'] : '' }}</div>
    </div>
</div>

<form method="GET" action="{{ route('visit.form') }}" id="checkinForm">
    <input type="hidden" name="customer_id" value="{{ $customerId }}">
    <input type="hidden" name="customer_name" value="{{ $customerName }}">
    <input type="hidden" name="source" value="{{ $source }}">
    <input type="hidden" name="plan_item_id" value="{{ $planItemId }}">
    <input type="hidden" name="plan_id" value="{{ $planId }}">
    <input type="hidden" name="ref" value="{{ $visitRef ?? '' }}">
    <input type="hidden" name="visit_mode" value="{{ $visitMode }}">
    <input type="hidden" name="is_extra" value="{{ $isExtra ? 1 : 0 }}">
    <input type="hidden" name="step" value="form">
    <input type="hidden" name="gps_latitude" id="gpsLat" value="">
    <input type="hidden" name="gps_longitude" id="gpsLng" value="">
    <input type="hidden" name="gps_accuracy" id="gpsAcc" value="">

    <div class="page has-sticky" style="padding-top:0">
        <div class="ask">Anda di toko ini?</div>
        <div class="asksub">Periksa nama toko dan hasil lokasi sebelum melanjutkan.</div>

        <div class="shopcard">
            <div class="nm">{{ $customerName }}</div>
            <div class="ad" id="shopAddress">
                @if($checkin['item'])
                    {{ $checkin['item']->address }}
                @elseif($checkin['target'])
                    {{ trim(($checkin['target']['address'] ?? '') . ' ' . ($checkin['target']['city'] ?? '')) }}
                @else
                    Toko ini belum punya lokasi tersimpan.
                @endif
            </div>
            <div class="pills" id="pills">
                <span class="pillx info" id="pillDist"><i class="bi bi-geo-alt"></i> Mengukur jarak...</span>
                <span class="pillx" id="pillAcc"><i class="bi bi-broadcast"></i> Ketepatan -</span>
            </div>
        </div>

        <div class="note-box" id="verdict" role="status" aria-live="polite">Sedang membaca lokasi Anda. Tetap di tempat sebentar.</div>

        <a class="btn btn-plain" href="{{ $backUrl }}">
            <i class="bi bi-arrow-left-right"></i> {{ $plan ? 'Kembali ke rute' : 'Bukan toko ini, ganti toko' }}
        </a>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit" id="goBtn" disabled>
            <i class="bi bi-check2-circle"></i> Ya, saya di toko ini
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var URL_DIST = @json(route('visit.checkin.distance'));
    var CUSTOMER = @json($customerId);
    var pillDist = document.getElementById('pillDist');
    var pillAcc = document.getElementById('pillAcc');
    var verdict = document.getElementById('verdict');
    var goBtn = document.getElementById('goBtn');
    var latInput = document.getElementById('gpsLat');
    var lngInput = document.getElementById('gpsLng');
    var accInput = document.getElementById('gpsAcc');

    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : m + ' m'; }

    function setPill(el, cls, text) {
        el.className = 'pillx ' + cls;
        el.innerHTML = text;
    }

    function ready() {
        goBtn.disabled = false;
    }

    function saveCoords(coords) {
        latInput.value = Number(coords.latitude).toFixed(7);
        lngInput.value = Number(coords.longitude).toFixed(7);
        accInput.value = Math.round(coords.accuracy);
    }

    function measure() {
        if (!navigator.geolocation) {
            setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> Lokasi tidak tersedia');
            verdict.className = 'note-box warn';
            verdict.textContent = 'Perangkat ini tidak bisa membaca lokasi. Kunjungan tetap bisa dilanjutkan tanpa lokasi.';
            ready();
            return;
        }

        navigator.geolocation.getCurrentPosition(function (p) {
            saveCoords(p.coords);
            setPill(pillAcc, p.coords.accuracy <= 100 ? 'ok' : 'warn',
                '<i class="bi bi-broadcast"></i> Ketepatan ± ' + Math.round(p.coords.accuracy) + ' m');

            fetch(URL_DIST + '?customer_id=' + encodeURIComponent(CUSTOMER)
                + '&lat=' + p.coords.latitude + '&lng=' + p.coords.longitude, {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d.has_geo) {
                    setPill(pillDist, 'info', '<i class="bi bi-geo-alt"></i> Lokasi toko belum ada');
                    verdict.className = 'note-box';
                    verdict.textContent = 'Toko ini belum punya lokasi tersimpan. Lokasi kunjungan Anda tetap tercatat.';
                    ready();
                    return;
                }

                var m = d.distance;
                if (d.level === 'green') {
                    setPill(pillDist, 'ok', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari lokasi toko');
                    verdict.className = 'note-box ok';
                    verdict.innerHTML = '<i class="bi bi-check-circle"></i> Lokasi Anda cocok dengan lokasi toko. Lanjutkan untuk mencatat kunjungan.';
                } else if (d.level === 'yellow') {
                    setPill(pillDist, 'warn', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari lokasi toko');
                    verdict.className = 'note-box warn';
                    verdict.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Jarak ' + fmt(m) + ' dari lokasi toko. Pastikan Anda memang di toko ini.';
                } else {
                    setPill(pillDist, 'bad', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari lokasi toko');
                    verdict.className = 'note-box bad';
                    verdict.innerHTML = '<i class="bi bi-exclamation-octagon"></i> Jarak ' + fmt(m) + ' dari lokasi toko. Kunjungan tetap bisa disimpan, tetapi akan diperiksa oleh manajer.';
                }
                ready();
            }).catch(function () {
                setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> Jarak tidak terbaca');
                verdict.className = 'note-box warn';
                verdict.textContent = 'Jarak ke toko tidak bisa dihitung. Kunjungan tetap bisa dilanjutkan.';
                ready();
            });
        }, function (e) {
            setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> Lokasi ditolak');
            setPill(pillAcc, 'warn', '<i class="bi bi-broadcast"></i> Ketepatan -');
            verdict.className = 'note-box warn';
            verdict.textContent = e && e.code === 1
                ? 'Akses lokasi ditolak. Aktifkan izin lokasi di pengaturan browser, atau lanjutkan tanpa lokasi.'
                : 'Lokasi tidak terbaca. Pindah ke tempat terbuka lalu muat ulang, atau lanjutkan tanpa lokasi.';
            ready();
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    measure();
})();
</script>
@endpush
