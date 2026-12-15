@extends('layouts.app')

@section('title', 'Pengaturan — Mobile Visit')

@push('head')
<style>
    .setrow{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--line);
        border-radius:14px;padding:14px;margin-bottom:9px}
    .setrow .ic{width:38px;height:38px;border-radius:12px;background:var(--cyan-soft);color:var(--cyan-dark);
        display:flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 38px}
    .setrow .t{font-size:13.5px;font-weight:800}
    .setrow .s{font-size:11px;color:var(--muted);margin-top:2px}
    .setrow .ch{margin-left:auto;color:#cbd5e1;font-size:14px}
    .setrow button.val{margin-left:auto;border:0;background:var(--cyan-soft);color:var(--cyan-dark);
        font-family:inherit;font-size:11.5px;font-weight:800;border-radius:9px;padding:8px 11px;cursor:pointer}
    .setrow button.val:disabled{opacity:.5}
    .hint{background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:11px 12px;
        font-size:11.5px;color:#475569;line-height:1.5;margin:4px 0 12px}
    .sec{font-size:12.5px;font-weight:800;margin:20px 2px 9px}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Pengaturan</h1>
        <div class="sub">{{ session('name') }} · {{ session('username') }}</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="sec" style="margin-top:4px">Titik awal rute</div>

    <div class="setrow">
        <div class="ic"><i class="bi bi-building"></i></div>
        <div>
            <div class="t">Kantor</div>
            <div class="s" id="officeVal">{{ number_format($places['office']['lat'], 6, '.', '') }}, {{ number_format($places['office']['lng'], 6, '.', '') }}</div>
        </div>
        <button class="val" type="button" data-kind="office">Ubah</button>
    </div>

    <div class="setrow">
        <div class="ic"><i class="bi bi-house"></i></div>
        <div>
            <div class="t">Rumah</div>
            <div class="s" id="homeVal">
                {{ $places['home'] ? number_format($places['home']['lat'], 6, '.', '') . ', ' . number_format($places['home']['lng'], 6, '.', '') : 'Belum disimpan' }}
            </div>
        </div>
        <button class="val" type="button" data-kind="home">Simpan</button>
    </div>

    <div class="hint">
        <i class="bi bi-info-circle"></i> Berdiri di titik yang mau disimpan, lalu tekan tombolnya.
        Cukup sekali, dipakai setiap membuat rute.
    </div>

    <div class="sec">Lainnya</div>

    <div class="setrow">
        <div class="ic"><i class="bi bi-person"></i></div>
        <div><div class="t">Akun</div><div class="s">{{ session('username') }} · {{ session('division') ?? 'AO' }}</div></div>
    </div>

    <div class="setrow">
        <div class="ic"><i class="bi bi-shield-check"></i></div>
        <div><div class="t">Izin lokasi</div><div class="s" id="permVal">Memeriksa izin browser...</div></div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="setrow" type="submit" style="width:100%;font-family:inherit;cursor:pointer;text-align:left">
            <div class="ic"><i class="bi bi-box-arrow-right"></i></div>
            <div><div class="t">Keluar</div><div class="s">Akhiri sesi di perangkat ini</div></div>
            <i class="bi bi-chevron-right ch"></i>
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var URL_SAVE = @json(route('place.save'));
    var CSRF = document.querySelector('meta[name="csrf-token"]').content;

    Array.prototype.forEach.call(document.querySelectorAll('button.val'), function (btn) {
        btn.addEventListener('click', function () {
            var kind = btn.dataset.kind;
            var target = document.getElementById(kind === 'home' ? 'homeVal' : 'officeVal');
            var old = btn.textContent;
            btn.disabled = true;
            btn.textContent = '...';

            navigator.geolocation.getCurrentPosition(function (p) {
                fetch(URL_SAVE, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        kind: kind,
                        lat: p.coords.latitude.toFixed(7),
                        lng: p.coords.longitude.toFixed(7)
                    })
                }).then(function (r) { return r.json(); }).then(function (d) {
                    btn.disabled = false;
                    btn.textContent = 'Ubah';
                    if (d.success) {
                        target.textContent = p.coords.latitude.toFixed(6) + ', ' + p.coords.longitude.toFixed(6)
                            + ' · akurasi ±' + Math.round(p.coords.accuracy) + ' m';
                    } else {
                        target.textContent = 'Gagal menyimpan titik.';
                    }
                }).catch(function () {
                    btn.disabled = false;
                    btn.textContent = old;
                    target.textContent = 'Gagal menyimpan. Periksa koneksi.';
                });
            }, function () {
                btn.disabled = false;
                btn.textContent = old;
                target.textContent = 'Lokasi ditolak atau gagal dibaca.';
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        });
    });

    var perm = document.getElementById('permVal');
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(function (r) {
            perm.textContent = r.state === 'granted'
                ? 'Aktif · lokasi bisa dibaca'
                : (r.state === 'denied' ? 'Diblokir · aktifkan di pengaturan browser' : 'Belum diizinkan · akan diminta saat visit');
        }).catch(function () { perm.textContent = 'Tidak bisa diperiksa di perangkat ini'; });
    } else {
        perm.textContent = 'Tidak bisa diperiksa di perangkat ini';
    }
})();
</script>
@endpush
