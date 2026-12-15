@extends('layouts.app')

@section('title', 'Rute Hari Ini — Mobile Visit')

@push('head')
<style>
    .prog{display:flex;flex-direction:column;gap:7px;margin:2px 2px 14px}
    .prog .bar{width:100%;height:7px;border-radius:99px;background:#e2e8f0;overflow:hidden}
    .prog .bar i{display:block;height:100%;background:linear-gradient(90deg,#0891b2,#22d3ee)}
    .prog .txt{font-size:12px;font-weight:800;color:#475569}
    .nowcard{background:linear-gradient(145deg,#0891b2,#0e7490);border-radius:20px;padding:18px;color:#fff;
        box-shadow:0 14px 28px rgba(8,145,178,.32);margin-bottom:14px}
    .nowcard .lbl{font-size:11px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:#bae6fd}
    .nowcard .nm{font-size:20px;font-weight:800;margin-top:7px;line-height:1.25;letter-spacing:-.3px}
    .nowcard .ad{font-size:13px;color:#cffafe;margin-top:5px;line-height:1.45}
    .nowcard .meta{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
    .pill{background:rgba(255,255,255,.18);border-radius:999px;padding:5px 10px;font-size:11.5px;font-weight:700}
    .bigact{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px}
    .bigact .btn{padding:16px 8px;font-size:14px}
    .bigact .btn.white{background:#fff;color:var(--cyan-dark);border:1.5px solid var(--line);box-shadow:none}
    .nextlist{background:#fff;border:1px solid var(--line);border-radius:16px;padding:4px 14px;margin-bottom:12px}
    .nextlist .r{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px dashed var(--line)}
    .nextlist .r:last-child{border-bottom:0}
    .nextlist .n{width:24px;height:24px;border-radius:50%;background:#e2e8f0;color:#475569;font-size:12px;
        font-weight:800;display:flex;align-items:center;justify-content:center;flex:0 0 24px}
    .nextlist .nm{font-size:13.5px;font-weight:700;line-height:1.3}
    .nextlist .st{font-size:11.5px;color:var(--muted);margin-top:1px}
    .nextlist .r.done .n{background:#dcfce7;color:#15803d}
    .nextlist .r.skip .n{background:#f1f5f9;color:#94a3b8}
    .nextlist .r.skip .nm{color:#94a3b8;text-decoration:line-through}
    .nextlist .r.now{background:#f0fdff;border-radius:11px;margin:0 -14px;padding-left:14px;padding-right:14px}
    .nextlist .r.now .st{color:var(--cyan-dark);font-weight:800}
    .rowacts{display:flex;align-items:center;gap:2px;flex:0 0 auto}
    .rowact{border:0;background:none;color:var(--cyan);font-family:inherit;font-size:12.5px;font-weight:800;
        min-height:44px;padding:0 8px;cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:4px}
    .rowact.mutedact{color:#64748b;font-weight:700}
    .sheet{position:fixed;left:50%;transform:translateX(-50%) translateY(100%);bottom:0;width:100%;max-width:480px;
        background:#fff;border-radius:22px 22px 0 0;box-shadow:0 -12px 30px rgba(15,23,42,.18);
        padding:8px 16px calc(16px + env(safe-area-inset-bottom));z-index:60;max-height:85%;display:flex;flex-direction:column;
        visibility:hidden;transition:transform .25s ease,visibility .25s}
    .sheet.show{transform:translateX(-50%) translateY(0);visibility:visible}
    .grab{width:44px;height:5px;border-radius:99px;background:#cbd5e1;margin:4px auto 12px}
    .sheet h3{font-size:16px;margin:0 0 3px;font-weight:800}
    .sheet .sub{font-size:12px;color:var(--muted);margin-bottom:12px;line-height:1.45}
    .sheet .scroll{overflow:auto;flex:1;min-height:0}
    .dim{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:59;display:none}
    .dim.show{display:block}
    .shop{display:flex;align-items:center;gap:12px;width:100%;min-height:56px;background:#fff;border:1.5px solid var(--line);
        border-radius:14px;padding:11px;margin-bottom:9px;cursor:pointer;text-align:left;font-family:inherit;color:var(--ink)}
    .shop:disabled{opacity:.6;cursor:not-allowed}
    .shop .box{width:24px;height:24px;border-radius:8px;border:1.5px solid #cbd5e1;flex:0 0 24px;
        display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px}
    .shop .nm{font-size:14px;font-weight:700;line-height:1.3}
    .shop .ad{font-size:12px;color:var(--muted);margin-top:2px;line-height:1.35}
    .shop .km{font-size:12px;font-weight:800;color:var(--cyan-dark);white-space:nowrap}
    .shop .tagx{font-size:11px;font-weight:800;background:#e0f2fe;color:#0369a1;border-radius:999px;padding:3px 7px}
    .otherpanel{display:none}
    .otherpanel.on{display:block}
    .otherlist .card{padding:11px 12px;margin-bottom:8px;display:flex;flex-direction:row;align-items:center;gap:10px}
    .otherlist .nm{font-size:13.5px;font-weight:700;line-height:1.3}
    .otherlist .ad{font-size:12px;color:var(--muted);margin-top:2px;line-height:1.35}
</style>
@endpush

@section('content')
@php
    $next = $summary['next'];
    $total = $summary['total'];
    $done = $summary['done'];
    $active = $plan->status === 'active';
@endphp

<div class="topbar">
    <a class="back" href="{{ $backUrl ?? route('home') }}" aria-label="{{ $backLabel ?? 'Kembali ke beranda' }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>{{ $active ? 'Rute Hari Ini' : 'Rute' }}</h1>
        <div class="sub">{{ $plan->plan_date_label }} · Mulai dari {{ $plan->start_label }}</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="prog">
        <div class="txt">{{ $done }} dari {{ $total }} toko dikunjungi</div>
        <div class="bar"><i style="width:{{ $summary['progress'] }}%"></i></div>
    </div>

    @if($next)
        <div class="nowcard">
            <div class="lbl">Toko berikutnya</div>
            <div class="nm">{{ $next->customer_name }}</div>
            <div class="ad">{{ $next->address }}</div>
            <div class="meta">
                <span class="pill" id="distPill"><i class="bi bi-geo"></i> Menghitung jarak...</span>
                <span class="pill"><i class="bi bi-signpost"></i> Urutan ke-{{ $next->position }}</span>
            </div>
        </div>

        <div class="bigact">
            <a class="btn white" target="_blank" rel="noopener"
               href="https://www.google.com/maps/dir/?api=1&travelmode=driving&destination={{ $next->hasGeo() ? $next->latitude . ',' . $next->longitude : urlencode(trim($next->customer_name . ' ' . $next->address)) }}">
                <i class="bi bi-sign-turn-right"></i> Buka Peta
            </a>
            @if($next->isProspect())
                <a class="btn btn-primary" style="box-shadow:none"
                   href="{{ route('visit.manual', ['nama' => $next->customer_name, 'alamat' => $next->address, 'plan_item_id' => $next->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">
                    <i class="bi bi-check2-circle"></i> Catat Kunjungan
                </a>
            @else
                <a class="btn btn-primary" style="box-shadow:none"
                   href="{{ route('visit.form', ['customer_id' => $next->customer_id, 'customer_name' => $next->customer_name, 'source' => 'existing', 'plan_item_id' => $next->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">
                    <i class="bi bi-check2-circle"></i> Catat Kunjungan
                </a>
            @endif
        </div>

        <button class="btn btn-soft" type="button" id="otherBtn" style="margin-bottom:14px;padding:13px;font-size:13.5px">
            <i class="bi bi-plus-circle"></i> Catat toko lain
        </button>
    @elseif($active)
        <div class="card empty" style="margin-bottom:14px">
            <i class="bi bi-flag"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Tidak ada toko yang menunggu</div>
            <div class="tiny">Tekan Selesaikan rute untuk menutup rute ini.</div>
        </div>
        <button class="btn btn-soft" type="button" id="otherBtn" style="margin-bottom:14px;padding:13px;font-size:13.5px">
            <i class="bi bi-plus-circle"></i> Catat toko lain
        </button>
    @else
        <div class="card empty" style="margin-bottom:14px">
            <i class="bi bi-check2-circle"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Rute sudah selesai</div>
            <div class="tiny">{{ $done }} dari {{ $total }} toko dikunjungi.</div>
        </div>
    @endif

    <div class="section-head" style="margin-top:4px">
        <span class="t">Toko di rute ini</span>
        <span class="n"><a href="{{ route('plan.index', ['ref' => 'show', 'id' => $plan->id]) }}">Semua rute</a></span>
    </div>
    <div class="nextlist">
        @foreach($plan->items as $item)
            <div class="r {{ $item->status === 'visited' ? 'done' : '' }} {{ $item->status === 'skipped' ? 'skip' : '' }} {{ $next && $next->id === $item->id ? 'now' : '' }}">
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
                        @elseif($next && $next->id === $item->id) Sekarang
                        @elseif($item->isProspect()) Toko baru
                        @else Menunggu
                        @endif
                    </div>
                </div>
                <div class="rowacts">
                    @if($item->status === 'visited' && $item->visit_id)
                        <a href="{{ route('visit.show', ['id' => $item->visit_id, 'from_plan' => $plan->id]) }}"
                           class="rowact">Lihat</a>
                    @elseif($active && $item->status === 'pending')
                        @if($item->isProspect())
                            <a class="rowact"
                               href="{{ route('visit.manual', ['nama' => $item->customer_name, 'alamat' => $item->address, 'plan_item_id' => $item->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">Catat</a>
                        @else
                            <a class="rowact"
                               href="{{ route('visit.form', ['customer_id' => $item->customer_id, 'customer_name' => $item->customer_name, 'source' => 'existing', 'plan_item_id' => $item->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">Catat</a>
                        @endif
                        <form method="POST" action="{{ route('plan.skip', [$plan->id, $item->id]) }}" class="skipForm"
                              data-name="{{ $item->customer_name }}" style="display:inline">
                            @csrf
                            <button type="submit" class="rowact mutedact">Lewati</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if($active)
        <form method="POST" action="{{ route('plan.finish', $plan->id) }}" class="finishForm" style="margin-top:12px"
              data-pending="{{ $next ? '1' : '0' }}" data-total="{{ $total }}" data-done="{{ $done }}">
            @csrf
            <button class="btn btn-plain" type="submit"><i class="bi bi-flag"></i> Selesaikan rute</button>
        </form>
    @else
        <a class="btn btn-ghost" href="{{ route('plan.new', ['ref' => 'show', 'id' => $plan->id]) }}"><i class="bi bi-signpost-split"></i> Buat Rute</a>
    @endif
</div>

<div class="dim" id="dim"></div>
<div class="sheet" id="otherSheet" role="dialog" aria-modal="true" aria-labelledby="sheetTitle" aria-hidden="true">
    <div class="grab"></div>
    <h3 id="sheetTitle" tabindex="-1">Catat toko lain</h3>
    <div class="sub">Kunjungan di luar urutan rute tetap tercatat di rute ini.</div>

    <div class="seg" id="otherTabs" role="tablist" aria-label="Cara memilih toko">
        <button type="button" class="on" data-tab="search" role="tab" aria-selected="true">Cari toko</button>
        <button type="button" data-tab="new" role="tab" aria-selected="false">Toko baru</button>
        <button type="button" data-tab="nearby" role="tab" aria-selected="false">Sekitar</button>
    </div>

    <div class="scroll">
        <div class="otherpanel on" id="panel-search" role="tabpanel">
            <div class="search" style="margin-bottom:10px">
                <i class="bi bi-search"></i>
                <input type="text" id="otherQ" aria-label="Cari toko terdaftar" placeholder="Cari nama toko atau kota..." autocomplete="off">
            </div>
            <div class="otherlist" id="otherResults">
                <div class="card empty" style="padding:20px 14px">
                    <i class="bi bi-search"></i>
                    <div class="tiny">Ketik minimal 2 huruf untuk mencari toko terdaftar Anda.</div>
                </div>
            </div>
        </div>

        <div class="otherpanel" id="panel-new" role="tabpanel">
            <div class="field">
                <label for="otherName">Nama toko</label>
                <input class="input" type="text" id="otherName" placeholder="Contoh: Parfum Sinar Jaya" maxlength="255">
            </div>
            <div class="field">
                <label for="otherAddr">Alamat <span class="muted" style="font-weight:500">(opsional)</span></label>
                <input class="input" type="text" id="otherAddr" placeholder="Jalan, kelurahan, kota" maxlength="255">
            </div>
            <div class="tiny muted" id="otherNewNote" role="status" aria-live="polite" style="margin-bottom:10px">
                Toko baru akan dicatat sebagai calon prospek.
            </div>
            <button class="btn btn-primary" type="button" id="otherNewGo">
                <i class="bi bi-arrow-right"></i> Lanjut isi data toko
            </button>
        </div>

        <div class="otherpanel" id="panel-nearby" role="tabpanel">
            <div class="tiny muted" id="otherNearNote" role="status" aria-live="polite" style="margin-bottom:10px">
                Cari toko terdaftar di sekitar posisi Anda saat ini.
            </div>
            <button class="btn btn-soft" type="button" id="otherNearGo" style="margin-bottom:10px">
                <i class="bi bi-geo-alt"></i> Cari toko di sekitar saya
            </button>
            <div class="otherlist" id="otherNearResults"></div>
        </div>
    </div>

    <div style="padding-top:12px">
        <button class="btn btn-plain" type="button" id="closeSheet">Tutup</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var PLAN = {{ $plan->id }};
    var PLAN_MODE = @json($plan->mode);
    var URL_NEARBY = @json(route('plan.nearby', $plan->id));
    var URL_SEARCH = @json(route('customers.search'));
    var URL_FORM = @json(route('visit.form'));
    var URL_MANUAL = @json(route('visit.manual'));
    var NEXT = @json($next ? ['lat' => $next->latitude, 'lng' => $next->longitude, 'has' => $next->hasGeo()] : null);

    var distPill = document.getElementById('distPill');
    var sheet = document.getElementById('otherSheet');
    var dim = document.getElementById('dim');
    var otherBtn = document.getElementById('otherBtn');
    var otherQ = document.getElementById('otherQ');
    var otherResults = document.getElementById('otherResults');
    var nearList = document.getElementById('otherNearResults');
    var nearNote = document.getElementById('otherNearNote');
    var newNote = document.getElementById('otherNewNote');
    var searchTimer = null;
    var searchSeq = 0;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : Math.round(m) + ' m'; }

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
        distPill.innerHTML = NEXT && NEXT.has
            ? '<i class="bi bi-geo"></i> Lokasi perangkat tidak tersedia'
            : '<i class="bi bi-geo"></i> Lokasi toko belum ada';
    }

    function openSheet() {
        sheet.classList.add('show');
        dim.classList.add('show');
        sheet.setAttribute('aria-hidden', 'false');
        document.getElementById('sheetTitle').focus();
    }

    function closeSheet() {
        sheet.classList.remove('show');
        dim.classList.remove('show');
        sheet.setAttribute('aria-hidden', 'true');
        if (otherBtn) otherBtn.focus();
    }

    if (otherBtn) otherBtn.addEventListener('click', openSheet);
    document.getElementById('closeSheet').addEventListener('click', closeSheet);
    dim.addEventListener('click', closeSheet);
    sheet.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeSheet(); return; }
        if (event.key !== 'Tab') return;
        var controls = sheet.querySelectorAll('button:not([disabled]), a[href], input');
        var visible = Array.prototype.filter.call(controls, function (c) {
            return c.offsetParent !== null;
        });
        if (!visible.length) return;
        var first = visible[0];
        var last = visible[visible.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement.id === 'sheetTitle')) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    // Tab panel
    document.getElementById('otherTabs').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-tab]');
        if (!b) return;
        Array.prototype.forEach.call(this.children, function (btn) {
            var on = btn === b;
            btn.classList.toggle('on', on);
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        Array.prototype.forEach.call(document.querySelectorAll('.otherpanel'), function (p) {
            p.classList.toggle('on', p.id === 'panel-' + b.dataset.tab);
        });
        if (b.dataset.tab === 'search') otherQ.focus();
        if (b.dataset.tab === 'new') document.getElementById('otherName').focus();
    });

    function formUrl(row) {
        var q = {
            customer_id: row.id,
            customer_name: row.name,
            source: 'existing',
            plan_id: PLAN,
            visit_mode: PLAN_MODE,
            is_extra: 1,
            step: 'form'
        };
        return URL_FORM + '?' + Object.keys(q).map(function (k) {
            return encodeURIComponent(k) + '=' + encodeURIComponent(q[k]);
        }).join('&');
    }

    function renderSearch(rows) {
        if (!rows.length) {
            otherResults.innerHTML = '<div class="card empty" style="padding:20px 14px"><i class="bi bi-inbox"></i>' +
                '<div class="tiny">Tidak ditemukan. Coba kata kunci lain atau pakai tab Toko Baru.</div></div>';
            return;
        }
        var html = '';
        rows.forEach(function (row) {
            html += '<a class="card" href="' + esc(formUrl(row)) + '">' +
                '<div style="flex:1;min-width:0"><div class="nm">' + esc(row.name) + '</div>' +
                '<div class="ad">' + esc(row.city || 'Kota belum diisi') + '</div></div>' +
                '<i class="bi bi-chevron-right muted"></i></a>';
        });
        otherResults.innerHTML = html;
    }

    otherQ.addEventListener('input', function () {
        clearTimeout(searchTimer);
        var q = otherQ.value.trim();
        if (q.length < 2) {
            searchSeq++;
            otherResults.innerHTML = '<div class="card empty" style="padding:20px 14px"><i class="bi bi-search"></i>' +
                '<div class="tiny">Ketik minimal 2 huruf untuk mencari toko terdaftar Anda.</div></div>';
            return;
        }
        searchTimer = setTimeout(function () {
            var current = ++searchSeq;
            fetch(URL_SEARCH + '?q=' + encodeURIComponent(q) + '&mode=existing', {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (body) {
                if (current !== searchSeq) return;
                renderSearch((body && body.data) ? body.data : []);
            }).catch(function () {
                if (current !== searchSeq) return;
                otherResults.innerHTML = '<div class="card empty" style="padding:20px 14px"><i class="bi bi-wifi-off"></i>' +
                    '<div class="tiny">Gagal memuat toko. Periksa koneksi lalu coba lagi.</div></div>';
            });
        }, 350);
    });

    // Toko baru → form calon prospek dengan konteks rute
    document.getElementById('otherNewGo').addEventListener('click', function () {
        var name = document.getElementById('otherName').value.trim();
        var addr = document.getElementById('otherAddr').value.trim();
        if (name.length < 2) {
            newNote.textContent = 'Nama toko wajib diisi minimal 2 huruf.';
            document.getElementById('otherName').focus();
            return;
        }
        var q = {
            nama: name,
            alamat: addr,
            plan_id: PLAN,
            visit_mode: PLAN_MODE,
            is_extra: 1
        };
        window.location.href = URL_MANUAL + '?' + Object.keys(q).map(function (k) {
            return encodeURIComponent(k) + '=' + encodeURIComponent(q[k]);
        }).join('&');
    });

    // Sekitar → toko terdekat dari posisi sekarang
    var nearLoaded = false;
    document.getElementById('otherNearGo').addEventListener('click', function () {
        if (!navigator.geolocation) {
            nearNote.textContent = 'Lokasi tidak tersedia di perangkat ini. Gunakan tab Cari toko.';
            return;
        }
        nearNote.textContent = 'Mengambil lokasi dan mencari toko terdekat...';
        nearList.innerHTML = '';
        navigator.geolocation.getCurrentPosition(function (p) {
            fetch(URL_NEARBY + '?lat=' + p.coords.latitude + '&lng=' + p.coords.longitude, {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (d) {
                nearLoaded = true;
                var rows = d.customers || [];
                renderNear(rows);
            }).catch(function () {
                nearNote.textContent = 'Gagal memuat toko terdekat. Coba lagi.';
            });
        }, function () {
            nearNote.textContent = 'Lokasi tidak terbaca. Aktifkan izin lokasi lalu coba lagi, atau gunakan tab Cari Toko.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
    });

    function renderNear(rows) {
        if (!rows.length) {
            nearNote.textContent = 'Tidak ada toko terdaftar dengan lokasi di sekitar Anda. Gunakan tab Cari toko atau Toko baru.';
            nearList.innerHTML = '';
            return;
        }
        nearNote.textContent = rows.length + ' toko terdekat dari posisi Anda sekarang.';
        var html = '';
        rows.forEach(function (r) {
            var blocked = r.plan_status === 'pending' || r.plan_status === 'visited';
            var addr = (r.address + ' ' + r.city).trim();
            if (blocked) {
                html += '<div class="card" style="opacity:.6">' +
                    '<div style="flex:1;min-width:0"><div class="nm">' + esc(r.name) + '</div>' +
                    '<div class="ad">' + esc(addr) + '</div></div>' +
                    '<span style="font-size:11px;font-weight:800;background:#e0f2fe;color:#0369a1;border-radius:999px;padding:3px 7px;white-space:nowrap">Sudah di rute</span></div>';
            } else {
                html += '<a class="card" href="' + esc(formUrl(r)) + '">' +
                    '<div style="flex:1;min-width:0"><div class="nm">' + esc(r.name) + '</div>' +
                    '<div class="ad">' + esc(addr) + ' · ' + fmt(r.distance) + '</div></div>' +
                    '<i class="bi bi-chevron-right muted"></i></a>';
            }
        });
        nearList.innerHTML = html;
    }

    // Konfirmasi non-blocking untuk lewati & selesaikan rute
    Array.prototype.forEach.call(document.querySelectorAll('.skipForm'), function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.ok === '1') return;
            e.preventDefault();
            var name = form.dataset.name || 'Toko ini';
            window.vlConfirm('Lewati toko ini?', name + ' akan ditandai dilewati. Anda masih bisa mencatatnya lewat tombol Catat toko lain.',
                { okLabel: 'Lewati', cancelLabel: 'Batal', danger: true })
                .then(function (yes) {
                    if (!yes) return;
                    form.dataset.ok = '1';
                    form.submit();
                });
        });
    });

    var finishForm = document.querySelector('.finishForm');
    if (finishForm) {
        finishForm.addEventListener('submit', function (e) {
            if (finishForm.dataset.ok === '1') return;
            e.preventDefault();
            var pending = finishForm.dataset.pending === '1';
            var msg = pending
                ? 'Masih ada toko yang menunggu di rute ini. Rute yang selesai tidak bisa dilanjutkan lagi.'
                : 'Tidak ada toko yang menunggu. Tutup rute ini?';
            window.vlConfirm('Selesaikan rute?', msg, { okLabel: 'Selesaikan', cancelLabel: 'Batal' })
                .then(function (yes) {
                    if (!yes) return;
                    finishForm.dataset.ok = '1';
                    finishForm.submit();
                });
        });
    }
})();
</script>
@endpush
