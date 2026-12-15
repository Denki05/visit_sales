@extends('layouts.app')

@section('title', 'Rute Hari Ini — Mobile Visit')

@push('head')
<style>
    .prog{display:flex;align-items:center;gap:10px;margin:2px 2px 14px}
    .prog .bar{flex:1;height:7px;border-radius:99px;background:#e2e8f0;overflow:hidden}
    .prog .bar i{display:block;height:100%;background:linear-gradient(90deg,#0891b2,#22d3ee)}
    .prog .txt{font-size:11.5px;font-weight:800;color:#475569}
    .nowcard{background:linear-gradient(145deg,#0891b2,#0e7490);border-radius:20px;padding:18px;color:#fff;
        box-shadow:0 14px 28px rgba(8,145,178,.32);margin-bottom:14px}
    .nowcard .lbl{font-size:10.5px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:#bae6fd}
    .nowcard .nm{font-size:20px;font-weight:800;margin-top:7px;line-height:1.25;letter-spacing:-.3px}
    .nowcard .ad{font-size:12px;color:#cffafe;margin-top:5px;line-height:1.45}
    .nowcard .meta{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
    .pill{background:rgba(255,255,255,.18);border-radius:999px;padding:5px 10px;font-size:10.5px;font-weight:700}
    .bigact{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px}
    .bigact .btn{padding:16px 8px;font-size:14px}
    .bigact .btn.white{background:#fff;color:var(--cyan-dark);border:1.5px solid var(--line);box-shadow:none}
    .nextlist{background:#fff;border:1px solid var(--line);border-radius:16px;padding:6px 14px;margin-bottom:12px}
    .nextlist .r{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px dashed var(--line)}
    .nextlist .r:last-child{border-bottom:0}
    .nextlist .n{width:22px;height:22px;border-radius:50%;background:#e2e8f0;color:#475569;font-size:11px;
        font-weight:800;display:flex;align-items:center;justify-content:center;flex:0 0 22px}
    .nextlist .nm{font-size:12.5px;font-weight:700}
    .nextlist .st{font-size:10px;color:var(--muted);margin-top:1px}
    .nextlist .r.done .n{background:#dcfce7;color:#15803d}
    .nextlist .r.skip{opacity:.55}
    .sheet{position:fixed;left:50%;transform:translateX(-50%) translateY(100%);bottom:0;width:100%;max-width:480px;
        background:#fff;border-radius:22px 22px 0 0;box-shadow:0 -12px 30px rgba(15,23,42,.18);
        padding:8px 16px 16px;z-index:60;max-height:78%;display:flex;flex-direction:column;
        transition:transform .25s ease}
    .sheet.show{transform:translateX(-50%) translateY(0)}
    .grab{width:44px;height:5px;border-radius:99px;background:#cbd5e1;margin:4px auto 12px}
    .sheet h3{font-size:15px;margin:0 0 3px;font-weight:800}
    .sheet .sub{font-size:11.5px;color:var(--muted);margin-bottom:12px}
    .sheet .scroll{overflow:auto;flex:1}
    .dim{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:59;display:none}
    .dim.show{display:block}
    .shop{display:flex;align-items:center;gap:12px;background:#fff;border:1.5px solid var(--line);
        border-radius:14px;padding:13px;margin-bottom:9px;cursor:pointer}
    .shop.on{border-color:var(--cyan);background:#f0fdff}
    .shop .box{width:24px;height:24px;border-radius:8px;border:1.5px solid #cbd5e1;flex:0 0 24px;
        display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px}
    .shop.on .box{background:var(--cyan);border-color:var(--cyan)}
    .shop .nm{font-size:14px;font-weight:700;line-height:1.3}
    .shop .ad{font-size:11.5px;color:var(--muted);margin-top:2px;line-height:1.35}
    .shop .km{font-size:11px;font-weight:800;color:var(--cyan-dark);white-space:nowrap}
    .shop .tagx{font-size:9.5px;font-weight:800;background:#e0f2fe;color:#0369a1;border-radius:999px;padding:3px 7px}
</style>
@endpush

@section('content')
@php
    $next = $summary['next'];
    $total = $summary['total'];
    $done = $summary['done'];
@endphp

<div class="topbar">
    <a class="back" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Rute Hari Ini</h1>
        <div class="sub">Mulai dari {{ $plan->start_label }}</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="prog">
        <div class="bar"><i style="width:{{ $summary['progress'] }}%"></i></div>
        <div class="txt">{{ $done }} dari {{ $total }}</div>
    </div>

    @if($next)
        <div class="nowcard">
            <div class="lbl">Toko berikutnya</div>
            <div class="nm">{{ $next->customer_name }}</div>
            <div class="ad">{{ $next->address }}</div>
            <div class="meta">
                <span class="pill" id="distPill"><i class="bi bi-geo"></i> Menghitung jarak...</span>
                <span class="pill"><i class="bi bi-signpost"></i> Urutan {{ $next->position }}</span>
            </div>
        </div>

        <div class="bigact">
            <a class="btn white" target="_blank" rel="noopener"
               href="https://www.google.com/maps/dir/?api=1&travelmode=driving&destination={{ $next->hasGeo() ? $next->latitude . ',' . $next->longitude : urlencode(trim($next->customer_name . ' ' . $next->address)) }}">
                <i class="bi bi-sign-turn-right"></i> Buka Peta
            </a>
            @if($next->isProspect())
                <a class="btn btn-primary" style="box-shadow:none"
                   href="{{ route('visit.manual', ['nama' => $next->customer_name, 'alamat' => $next->address, 'plan_item_id' => $next->id, 'visit_mode' => $plan->mode]) }}">
                    <i class="bi bi-check2-circle"></i> Sudah Sampai
                </a>
            @else
                <a class="btn btn-primary" style="box-shadow:none"
                   href="{{ route('visit.form', ['customer_id' => $next->customer_id, 'customer_name' => $next->customer_name, 'source' => 'existing', 'plan_item_id' => $next->id, 'visit_mode' => $plan->mode]) }}">
                    <i class="bi bi-check2-circle"></i> Sudah Sampai
                </a>
            @endif
        </div>

        <button class="btn btn-soft" type="button" id="nearbyBtn" style="margin-bottom:14px;padding:13px;font-size:13.5px">
            <i class="bi bi-geo-alt"></i> Mampir di sekitar sini
        </button>
    @else
        <div class="card empty" style="margin-bottom:14px">
            <i class="bi bi-flag"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Semua toko sudah dikunjungi</div>
            <div class="tiny">Tekan Selesaikan rute untuk menutup hari ini.</div>
        </div>
    @endif

    <div style="font-size:12.5px;font-weight:800;margin:0 2px 8px">Sisa rute</div>
    <div class="nextlist">
        @foreach($plan->items as $item)
            <div class="r {{ $item->status === 'visited' ? 'done' : '' }} {{ $item->status === 'skipped' ? 'skip' : '' }}">
                <div class="n">
                    @if($item->status === 'visited')
                        <i class="bi bi-check-lg"></i>
                    @else
                        {{ $item->position }}
                    @endif
                </div>
                <div style="flex:1;min-width:0">
                    <div class="nm">{{ $item->customer_name }}</div>
                    <div class="st">
                        @if($item->status === 'visited') Sudah dikunjungi
                        @elseif($item->status === 'skipped') Dilewati
                        @elseif($item->isProspect()) Toko baru
                        @else {{ $next && $next->id === $item->id ? 'Sekarang' : 'Menunggu' }}
                        @endif
                    </div>
                </div>
                @if($item->status === 'visited' && $item->visit_id)
                    <a href="{{ route('visit.show', $item->visit_id) }}" class="tiny" style="font-weight:700">Lihat</a>
                @endif
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('plan.finish', $plan->id) }}" style="margin-top:12px">
        @csrf
        <button class="btn btn-plain" type="submit"><i class="bi bi-flag"></i> Selesaikan rute hari ini</button>
    </form>
</div>

<div class="dim" id="dim"></div>
<div class="sheet" id="sheet" aria-hidden="true">
    <div class="grab"></div>
    <h3>Toko di sekitar sini</h3>
    <div class="sub" id="sheetSub">Mencari toko terdekat dari posisi Anda...</div>
    <div class="scroll" id="sheetList"></div>
    <div style="padding-top:12px">
        <button class="btn btn-primary" type="button" id="insertBtn" disabled>
            <i class="bi bi-plus-lg"></i> Mampir ke toko terpilih
        </button>
        <button class="btn btn-plain" type="button" id="closeSheet">Tutup</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var PLAN = {{ $plan->id }};
    var URL_NEARBY = @json(route('plan.nearby', $plan->id));
    var URL_INSERT = @json(route('plan.insert', $plan->id));
    var CSRF = document.querySelector('meta[name="csrf-token"]').content;
    var NEXT = @json($next ? ['lat' => $next->latitude, 'lng' => $next->longitude, 'has' => $next->hasGeo()] : null);

    var distPill = document.getElementById('distPill');
    var sheet = document.getElementById('sheet');
    var dim = document.getElementById('dim');
    var list = document.getElementById('sheetList');
    var sub = document.getElementById('sheetSub');
    var insertBtn = document.getElementById('insertBtn');
    var selected = null;

    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : m + ' m'; }

    function haversine(a, b, c, d) {
        var R = 6371000, p1 = a * Math.PI / 180, p2 = c * Math.PI / 180;
        var dp = (c - a) * Math.PI / 180, dl = (d - b) * Math.PI / 180;
        var x = Math.sin(dp / 2) * Math.sin(dp / 2) + Math.cos(p1) * Math.cos(p2) * Math.sin(dl / 2) * Math.sin(dl / 2);
        return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
    }

    // Jarak ke toko berikutnya, langsung di perangkat.
    if (NEXT && NEXT.has && distPill && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (p) {
            var m = Math.round(haversine(p.coords.latitude, p.coords.longitude, NEXT.lat, NEXT.lng));
            distPill.innerHTML = '<i class="bi bi-geo"></i> ' + fmt(m);
        }, function () {
            distPill.innerHTML = '<i class="bi bi-geo"></i> Jarak tidak terbaca';
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
    } else if (distPill) {
        distPill.innerHTML = '<i class="bi bi-geo"></i> Titik toko belum ada';
    }

    function closeSheet() {
        sheet.classList.remove('show');
        dim.classList.remove('show');
        sheet.setAttribute('aria-hidden', 'true');
    }

    function pick(el, row) {
        Array.prototype.forEach.call(list.children, function (c) { c.classList.remove('on'); c.querySelector('.box').innerHTML = ''; });
        el.classList.add('on');
        el.querySelector('.box').innerHTML = '<i class="bi bi-check-lg"></i>';
        selected = row;
        insertBtn.disabled = false;
    }

    function render(rows) {
        list.innerHTML = '';
        if (!rows.length) {
            list.innerHTML = '<div class="card empty" style="padding:20px"><i class="bi bi-shop"></i>'
                + '<div style="font-weight:700;color:#475569">Tidak ada toko terdekat</div>'
                + '<div class="tiny">Toko Anda mungkin belum punya titik lokasi.</div></div>';
            return;
        }

        rows.forEach(function (r) {
            var el = document.createElement('div');
            el.className = 'shop';
            var box = document.createElement('div'); box.className = 'box';
            var mid = document.createElement('div'); mid.style.cssText = 'flex:1;min-width:0';
            var nm = document.createElement('div'); nm.className = 'nm'; nm.textContent = r.name;
            var ad = document.createElement('div'); ad.className = 'ad'; ad.textContent = (r.address + ' ' + r.city).trim();
            mid.appendChild(nm); mid.appendChild(ad);
            var right = document.createElement('div');
            right.style.cssText = 'text-align:right';
            var km = document.createElement('div'); km.className = 'km'; km.textContent = fmt(r.distance);
            right.appendChild(km);
            if (r.in_plan) {
                var tag = document.createElement('div'); tag.className = 'tagx'; tag.textContent = 'Sudah di rute';
                tag.style.marginTop = '4px'; tag.style.display = 'inline-block';
                right.appendChild(tag);
            }
            el.appendChild(box); el.appendChild(mid); el.appendChild(right);
            el.addEventListener('click', function () { pick(el, r); });
            list.appendChild(el);
        });
    }

    document.getElementById('nearbyBtn') && document.getElementById('nearbyBtn').addEventListener('click', function () {
        selected = null;
        insertBtn.disabled = true;
        sub.textContent = 'Mencari toko terdekat dari posisi Anda...';
        list.innerHTML = '';
        sheet.classList.add('show');
        dim.classList.add('show');
        sheet.setAttribute('aria-hidden', 'false');

        if (!navigator.geolocation) {
            sub.textContent = 'Perangkat tidak mendukung GPS.';
            return;
        }

        navigator.geolocation.getCurrentPosition(function (p) {
            fetch(URL_NEARBY + '?lat=' + p.coords.latitude + '&lng=' + p.coords.longitude, {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (d) {
                var rows = d.customers || [];
                sub.textContent = rows.length
                    ? rows.length + ' toko terdekat dari posisi Anda sekarang'
                    : 'Tidak ada toko terdekat dalam radius ini';
                render(rows);
            }).catch(function () {
                sub.textContent = 'Gagal memuat toko terdekat. Coba lagi.';
            });
        }, function () {
            sub.textContent = 'Lokasi tidak terbaca. Aktifkan izin lokasi lalu coba lagi.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });

    document.getElementById('closeSheet').addEventListener('click', closeSheet);
    dim.addEventListener('click', closeSheet);

    insertBtn.addEventListener('click', function () {
        if (!selected) return;
        insertBtn.disabled = true;
        insertBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Menambahkan...';

        fetch(URL_INSERT, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF
            },
            credentials: 'same-origin',
            body: JSON.stringify({ customer_id: selected.id })
        }).then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
          .then(function (res) {
              if (res.ok && res.body.success) {
                  window.location.reload();
                  return;
              }
              sub.textContent = (res.body && res.body.message) || 'Gagal menambahkan toko.';
              insertBtn.disabled = false;
              insertBtn.innerHTML = '<i class="bi bi-plus-lg"></i> Mampir ke toko terpilih';
          })
          .catch(function () {
              sub.textContent = 'Koneksi terputus. Coba lagi.';
              insertBtn.disabled = false;
              insertBtn.innerHTML = '<i class="bi bi-plus-lg"></i> Mampir ke toko terpilih';
          });
    });
})();
</script>
@endpush
