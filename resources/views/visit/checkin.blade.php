@extends('layouts.app')

@section('title', 'Check-in — Mobile Visit')
@section('hide-nav', true)

@push('head')
<style>
    .shopcard{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px;margin-bottom:12px}
    .shopcard .nm{font-size:19px;font-weight:800;letter-spacing:-.3px;line-height:1.3}
    .shopcard .ad{font-size:12.5px;color:var(--muted);margin-top:5px;line-height:1.5}
    .pills{display:flex;gap:8px;margin-top:13px;flex-wrap:wrap}
    .pillx{border-radius:999px;padding:5px 10px;font-size:10.5px;font-weight:800;background:#f1f5f9;color:#475569}
    .pillx.ok{background:#dcfce7;color:#15803d}
    .pillx.warn{background:#fef3c7;color:#b45309}
    .pillx.bad{background:#fee2e2;color:#b91c1c}
    .pillx.info{background:#e0f2fe;color:#0369a1}
    .note-box{border-radius:14px;padding:12px 14px;font-size:13px;line-height:1.55;margin-bottom:14px;
        background:#f1f5f9;color:#334155}
    .note-box.ok{background:#f0fdf4;color:#166534}
    .note-box.warn{background:#fffbeb;color:#92400e}
    .note-box.bad{background:#fef2f2;color:#991b1b}
    .ask{font-size:19px;font-weight:800;letter-spacing:-.4px;margin:6px 2px 4px}
    .asksub{font-size:12.5px;color:var(--muted);margin:0 2px 16px;line-height:1.5}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ $checkin['plan'] ? route('plan.show', $checkin['plan']->id) : route('visit.create') }}">
        <i class="bi bi-arrow-left"></i>
    </a>
    <div>
        <h1>Check-in</h1>
        <div class="sub">Langkah 1 dari 3{{ $checkin['plan'] ? ' · toko ' . $checkin['step'] . ' dari ' . $checkin['total'] : '' }}</div>
    </div>
</div>

<form method="GET" action="{{ route('visit.form') }}" id="checkinForm">
    <input type="hidden" name="customer_id" value="{{ $customerId }}">
    <input type="hidden" name="customer_name" value="{{ $customerName }}">
    <input type="hidden" name="source" value="{{ $source }}">
    <input type="hidden" name="plan_item_id" value="{{ $planItemId }}">
    <input type="hidden" name="visit_mode" value="{{ $visitMode }}">
    <input type="hidden" name="is_extra" value="{{ $isExtra ? 1 : 0 }}">
    <input type="hidden" name="step" value="form">
    <input type="hidden" name="step" value="form">

    <div class="page has-sticky" style="padding-top:0">
        <div class="ask">Anda di toko ini?</div>
        <div class="asksub">Lokasi sudah dicek otomatis. Tidak perlu mengetik apa pun.</div>

        <div class="shopcard">
            <div class="nm">{{ $customerName }}</div>
            <div class="ad" id="shopAddress">
                @if($checkin['item'])
                    {{ $checkin['item']->address }}
                @elseif($checkin['target'])
                    {{ trim($checkin['target']['address'] . ' ' . $checkin['target']['city']) }}
                @else
                    Toko ini belum punya titik lokasi.
                @endif
            </div>
            <div class="pills" id="pills">
                <span class="pillx info" id="pillDist"><i class="bi bi-geo-alt"></i> Mengukur jarak...</span>
                <span class="pillx" id="pillAcc"><i class="bi bi-broadcast"></i> Akurasi -</span>
            </div>
        </div>

        <div class="note-box" id="verdict">Sedang membaca lokasi Anda. Tetap di tempat sebentar.</div>

        <a class="btn btn-plain" href="{{ $checkin['plan'] ? route('plan.show', $checkin['plan']->id) : route('visit.create') }}">
            <i class="bi bi-arrow-left-right"></i> Bukan toko ini, ganti toko
        </a>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit" id="goBtn">
            <i class="bi bi-check2-circle"></i> Ya, saya di sini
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

    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : m + ' m'; }

    function setPill(el, cls, text) {
        el.className = 'pillx ' + cls;
        el.innerHTML = text;
    }

    function measure() {
        if (!navigator.geolocation) {
            setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> GPS tidak tersedia');
            verdict.className = 'note-box warn';
            verdict.textContent = 'Perangkat ini tidak bisa membaca lokasi. Kunjungan tetap bisa dilanjutkan.';
            return;
        }

        navigator.geolocation.getCurrentPosition(function (p) {
            setPill(pillAcc, p.coords.accuracy <= 100 ? 'ok' : 'warn',
                '<i class="bi bi-broadcast"></i> Akurasi ± ' + Math.round(p.coords.accuracy) + ' m');

            fetch(URL_DIST + '?customer_id=' + encodeURIComponent(CUSTOMER)
                + '&lat=' + p.coords.latitude + '&lng=' + p.coords.longitude, {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d.has_geo) {
                    setPill(pillDist, 'info', '<i class="bi bi-geo-alt"></i> Titik toko belum ada');
                    verdict.className = 'note-box';
                    verdict.textContent = 'Toko ini belum punya titik lokasi. Lokasi Anda akan ikut tersimpan saat kunjungan disimpan.';
                    return;
                }

                var m = d.distance;
                if (d.level === 'green') {
                    setPill(pillDist, 'ok', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari titik toko');
                    verdict.className = 'note-box ok';
                    verdict.innerHTML = '<i class="bi bi-check-circle"></i> Lokasi Anda cocok dengan titik toko. Check-in bisa dilanjutkan.';
                } else if (d.level === 'yellow') {
                    setPill(pillDist, 'warn', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari titik toko');
                    verdict.className = 'note-box warn';
                    verdict.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Jarak ' + fmt(m) + ' dari titik toko. Pastikan Anda memang di toko ini.';
                } else {
                    setPill(pillDist, 'bad', '<i class="bi bi-geo-alt-fill"></i> ' + fmt(m) + ' dari titik toko');
                    verdict.className = 'note-box bad';
                    verdict.innerHTML = '<i class="bi bi-exclamation-octagon"></i> Jarak ' + fmt(m) + ' dari titik toko. Kunjungan tetap bisa disimpan, tetapi akan ditinjau manajer.';
                }
            }).catch(function () {
                setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> Jarak tidak terbaca');
                verdict.className = 'note-box warn';
                verdict.textContent = 'Jarak ke toko tidak bisa dihitung. Kunjungan tetap bisa dilanjutkan.';
            });
        }, function (e) {
            setPill(pillDist, 'warn', '<i class="bi bi-geo-alt"></i> Lokasi ditolak');
            setPill(pillAcc, 'warn', '<i class="bi bi-broadcast"></i> Akurasi -');
            verdict.className = 'note-box warn';
            verdict.textContent = e && e.code === 1
                ? 'Akses lokasi ditolak. Aktifkan izin lokasi di pengaturan browser, atau lanjutkan tanpa lokasi.'
                : 'Lokasi tidak terbaca. Pindah ke tempat terbuka lalu muat ulang halaman ini.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    measure();
})();
</script>
@endpush
