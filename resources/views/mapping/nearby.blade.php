@extends('layouts.app')

@section('title', 'Toko di Sekitar — Mobile Visit')

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
    #nearMap{height:230px;border-radius:16px;border:1px solid var(--line);margin-bottom:12px;z-index:0}
    .chips{display:flex;gap:8px;margin-bottom:12px;overflow-x:auto}
    .chip{flex:0 0 auto;min-height:44px;border:1.5px solid var(--line);background:#fff;border-radius:999px;padding:9px 14px;
          font-size:13px;font-weight:700;color:#475569}
    .chip.on{background:var(--cyan);border-color:var(--cyan);color:#fff}
    .near-card{padding:14px;margin-bottom:10px}
    .near-name{font-size:15px;font-weight:800;line-height:1.3}
    .near-addr{font-size:12.5px;color:var(--muted);margin-top:3px;line-height:1.45}
    .near-dist{font-size:13px;font-weight:800;color:var(--cyan-dark);white-space:nowrap}
    .near-actions{display:flex;gap:8px;margin-top:12px}
    .near-actions .btn{padding:12px 8px;font-size:13.5px}
    .info-box{border-radius:14px;padding:12px 14px;font-size:13px;line-height:1.55;margin-bottom:12px;
              background:#f1f5f9;color:#334155}
    .info-box.warn{background:#fef3c7;color:#92400e}
    .leaflet-touch .leaflet-bar a,.leaflet-bar a{width:44px!important;height:44px!important;line-height:44px!important;font-size:20px!important}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ $backUrl ?? route('home') }}" aria-label="{{ $backLabel ?? 'Kembali ke beranda' }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Toko di Sekitar Saya</h1>
        <div class="sub">Toko terdekat dari lokasi Anda saat ini</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="info-box" id="status">Mengambil lokasi Anda... Izinkan akses lokasi bila diminta.</div>

    <div class="tiny muted" style="margin:0 2px 6px;font-weight:700">Cari dalam jarak:</div>
    <div class="chips" id="chips">
        @foreach($options as $m)
            <button type="button" class="chip {{ $m == $default ? 'on' : '' }}" data-r="{{ $m }}" aria-pressed="{{ $m == $default ? 'true' : 'false' }}">
                {{ $m >= 1000 ? ($m / 1000) . ' km' : $m . ' m' }}
            </button>
        @endforeach
    </div>

    <div id="nearMap"></div>

    <div id="list"></div>

    <button class="btn btn-ghost" type="button" id="refresh" style="margin-top:6px">
        <i class="bi bi-arrow-repeat"></i> Perbarui lokasi
    </button>

    <a class="btn btn-soft" style="margin-top:10px"
       href="{{ route('visit.manual', array_filter(['plan_id' => $planId, 'is_extra' => $planId ? 1 : null, 'visit_mode' => $planId ? 'longgar' : 'cepat'])) }}">
        <i class="bi bi-shop"></i> Toko belum ada di daftar? Catat toko baru
    </a>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    var PLAN = @json($planId ? (int) $planId : null);
    var DATA_URL = @json(route('nearby.data'));
    var FORM_URL = @json(route('visit.form'));
    var radius = {{ (int) $default }};
    var pos = null;
    var statusBox = document.getElementById('status');
    var list = document.getElementById('list');

    var map = L.map('nearMap', { zoomControl: true }).setView([-7.30203, 112.785199], 14);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    var layer = L.layerGroup().addTo(map);

    function say(text, warn) {
        statusBox.className = 'info-box' + (warn ? ' warn' : '');
        statusBox.textContent = text;
    }

    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : m + ' m'; }

    function mapsUrl(c) {
        var dest = (c.has_geo && c.lat !== null) ? c.lat + ',' + c.lng : (c.name + ' ' + c.address + ' ' + c.city);
        return 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' + encodeURIComponent(dest);
    }

    function visitUrl(c) {
        var q = {
            customer_id: c.id, customer_name: c.name, source: 'existing',
            visit_mode: PLAN ? 'longgar' : 'bebas', is_extra: PLAN ? 1 : 0,
            plan_id: PLAN || ''
        };
        return FORM_URL + '?' + Object.keys(q).filter(function (k) { return q[k] !== '' && q[k] !== null; })
            .map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(q[k]); }).join('&');
    }

    function card(c) {
        var el = document.createElement('div');
        el.className = 'card near-card';

        var top = document.createElement('div');
        top.style.cssText = 'display:flex;gap:10px;justify-content:space-between;align-items:flex-start';
        var left = document.createElement('div');
        var name = document.createElement('div'); name.className = 'near-name'; name.textContent = c.name;
        var addr = document.createElement('div'); addr.className = 'near-addr'; addr.textContent = (c.address + ' ' + c.city).trim();
        left.appendChild(name); left.appendChild(addr);
        var dist = document.createElement('div'); dist.className = 'near-dist'; dist.textContent = fmt(c.distance);
        top.appendChild(left); top.appendChild(dist);
        el.appendChild(top);

        var act = document.createElement('div'); act.className = 'near-actions';
        var nav = document.createElement('a'); nav.className = 'btn btn-ghost'; nav.target = '_blank'; nav.rel = 'noopener';
        nav.href = mapsUrl(c); nav.innerHTML = '<i class="bi bi-sign-turn-right"></i> Navigasi';
        var go = document.createElement('a'); go.className = 'btn btn-primary';
        go.href = visitUrl(c); go.innerHTML = '<i class="bi bi-check2-circle"></i> Saya di sini';
        act.appendChild(nav); act.appendChild(go);
        el.appendChild(act);
        return el;
    }

    function load() {
        if (!pos) return;
        say('Mencari toko dalam jarak ' + fmt(radius) + '...');

        fetch(DATA_URL + '?lat=' + pos.lat + '&lng=' + pos.lng + '&radius=' + radius, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (d) {
            list.innerHTML = '';
            layer.clearLayers();
            L.circleMarker([pos.lat, pos.lng], { radius: 9, color: '#0e7490', fillColor: '#22d3ee', fillOpacity: .9 })
                .bindTooltip('Posisi Anda').addTo(layer);
            L.circle([pos.lat, pos.lng], { radius: d.radius, color: '#0891b2', weight: 1, fillOpacity: .05 }).addTo(layer);

            var pts = [[pos.lat, pos.lng]];
            d.customers.forEach(function (c, i) {
                L.marker([c.lat, c.lng]).bindTooltip((i + 1) + '. ' + c.name).addTo(layer);
                pts.push([c.lat, c.lng]);
                list.appendChild(card(c));
            });
            if (pts.length > 1) map.fitBounds(pts, { padding: [24, 24], maxZoom: 17 });
            else map.setView([pos.lat, pos.lng], 15);

            var msg;
            if (!d.customers.length) {
                msg = 'Tidak ada toko Anda yang punya lokasi tersimpan dalam jarak ini.';
            } else if (d.widened) {
                msg = 'Tidak ada toko pada jarak sebelumnya. Pencarian diperluas ke 2 km: ' + d.customers.length + ' toko terdekat ditemukan.';
            } else {
                msg = d.customers.length + ' toko terdekat dari lokasi Anda.';
            }
            if (d.no_geo > 0) {
                msg += ' ' + d.no_geo + ' dari ' + d.total + ' toko belum punya lokasi tersimpan, jadi tidak muncul di sini. Kunjungan dengan lokasi akurat membantu menyimpan lokasi toko.';
            }
            say(msg, !d.customers.length);
        }).catch(function () {
            say('Gagal memuat daftar toko. Periksa koneksi lalu tekan Perbarui lokasi.', true);
        });
    }

    function locate() {
        if (!navigator.geolocation) { say('Lokasi tidak tersedia di perangkat ini.', true); return; }
        say('Mengambil lokasi Anda...');
        navigator.geolocation.getCurrentPosition(function (p) {
            pos = { lat: p.coords.latitude.toFixed(6), lng: p.coords.longitude.toFixed(6) };
            if (p.coords.accuracy > 100) {
                say('Sinyal lokasi lemah (ketepatan ±' + Math.round(p.coords.accuracy) + ' m). Hasil bisa kurang tepat; pindah ke tempat terbuka lalu perbarui.', true);
            }
            load();
        }, function (e) {
            say(e && e.code === 1 ? 'Akses lokasi ditolak. Aktifkan izin lokasi di pengaturan browser.' : 'Lokasi tidak bisa dibaca. Coba lagi di tempat terbuka.', true);
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    document.getElementById('chips').addEventListener('click', function (e) {
        var b = e.target.closest('.chip');
        if (!b) return;
        radius = parseInt(b.dataset.r, 10);
        Array.prototype.forEach.call(this.children, function (c) {
            c.classList.toggle('on', c === b);
            c.setAttribute('aria-pressed', c === b ? 'true' : 'false');
        });
        load();
    });
    document.getElementById('refresh').addEventListener('click', locate);
    locate();
})();
</script>
@endpush
