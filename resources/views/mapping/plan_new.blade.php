@extends('layouts.app')

@section('title', 'Buat Rute — Mobile Visit')
@section('hide-nav', true)

@push('head')
<style>
    .start{display:flex;gap:12px;align-items:center;padding:14px;border-radius:15px;background:#fff;
           border:1.5px solid var(--line);margin-bottom:10px}
    .start .ic{width:42px;height:42px;border-radius:13px;flex:0 0 42px;background:var(--cyan-soft);
               color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:19px}
    .start .t{font-size:14px;font-weight:800;line-height:1.25}
    .start .s{font-size:12px;color:var(--muted);margin-top:3px;line-height:1.4}
    .start .chg{border:0;background:none;color:var(--cyan);font-size:13px;font-weight:800;
                font-family:inherit;min-width:44px;min-height:44px;padding:6px;cursor:pointer;white-space:nowrap}
    .alt{display:none;gap:7px;margin:-4px 0 14px}
    .alt.show{display:flex}
    .alt button{flex:1;border:1.5px solid var(--line);background:#fff;border-radius:11px;padding:10px 6px;
                font-size:12.5px;font-weight:700;color:#475569;font-family:inherit;cursor:pointer}
    .alt button.on{border-color:var(--cyan);background:#f0fdff;color:var(--cyan-dark)}
    .alt button:disabled{opacity:.45}
    .picklist{max-height:46vh;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;
              border-radius:13px;padding-right:2px;margin-right:-2px}
    .picklist::-webkit-scrollbar{width:4px}
    .picklist::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:99px}
    .pick{display:flex;gap:11px;align-items:center;width:100%;min-height:56px;padding:10px 12px;border:1.5px solid var(--line);
          border-radius:13px;background:#fff;margin-bottom:8px;cursor:pointer;text-align:left;font-family:inherit;color:var(--ink)}
    .pick.on{border-color:var(--cyan);background:#f0fdff}
    .pick .nm{font-size:13.5px;font-weight:700;line-height:1.3}
    .pick .ad{font-size:12px;color:var(--muted);margin-top:2px}
    .pick .tag{font-size:11.5px;font-weight:800;padding:3px 7px;border-radius:7px;background:#fef3c7;color:#92400e;white-space:nowrap}
    .pick .tag.ok{background:#dcfce7;color:#15803d}
    .pick .tag.new{background:#e0f2fe;color:#0369a1}
    .pick .tick{width:22px;height:22px;border-radius:50%;border:1.5px solid #cbd5e1;flex:0 0 22px;
                display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px}
    .pick.on .tick{background:var(--cyan);border-color:var(--cyan)}
    .step{font-size:12px;font-weight:800;color:var(--cyan-dark);letter-spacing:.4px;text-transform:uppercase;margin:0 4px 8px}
    .addnew{border:1.5px dashed #cbd5e1;background:rgba(255,255,255,.65);border-radius:15px;
            padding:14px;margin-top:12px}
    .addnew .t{font-size:13.5px;font-weight:800}
    .addnew .s{font-size:12px;color:var(--muted);margin-top:3px;line-height:1.45}
    .newform{display:none;margin-top:12px}
    .newform.show{display:block}
    .newform label{font-size:12px;font-weight:700;color:#475569;display:block;margin:10px 0 5px}
    .newform .input{font-size:13.5px;padding:11px 12px}
    .empty{padding:22px 16px}
    .empty i{font-size:32px;margin-bottom:8px}
    .subnote{font-size:12px;color:var(--muted);background:#f8fafc;border:1px dashed #cbd5e1;
             border-radius:12px;padding:10px 12px;margin-bottom:10px;line-height:1.5}
</style>
@endpush

@section('content')
@php
    $activePlan = $activePlan ?? null;
@endphp
<div class="topbar">
    <a class="back" href="{{ $backUrl ?? route('home') }}" aria-label="{{ $backLabel ?? 'Kembali ke beranda' }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Buat Rute</h1>
        <div class="sub">Lokasi awal otomatis dari posisi Anda</div>
    </div>
</div>

<form method="POST" action="{{ route('plan.store') }}" id="planForm" data-active-plan="{{ $activePlan ? $activePlan->id : '' }}">
    @csrf
    <input type="hidden" name="start_lat" id="startLat">
    <input type="hidden" name="start_lng" id="startLng">
    <input type="hidden" name="start_kind" id="startKind" value="current">

    <div class="page has-sticky" style="padding-top:0">
        @if(isset($errors) && $errors->any())
            <div class="alert-soft alert-err"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
        @endif

        @if($activePlan)
            <div class="alert-soft alert-info">
                <i class="bi bi-info-circle me-1"></i>
                Masih ada rute aktif hari ini. Membuat rute baru akan menutup rute lama.
                <a href="{{ route('plan.show', $activePlan->id) }}" style="font-weight:800">Buka rute</a>
            </div>
        @endif

        <div class="start">
            <div class="ic"><i class="bi bi-crosshair"></i></div>
            <div style="flex:1;min-width:0">
                <div class="t" id="startTitle">Lokasi saya sekarang</div>
                <div class="s" id="startNote">Membaca lokasi...</div>
            </div>
            <button class="chg" type="button" id="startChange">Ubah</button>
        </div>

        <div class="alt" id="startAlt">
            <button type="button" data-kind="current" class="on">Lokasi saya</button>
            <button type="button" data-kind="office">Kantor</button>
            <button type="button" data-kind="home" {{ $places['home'] ? '' : 'disabled' }}>Rumah</button>
        </div>

        <div class="step">Pilih toko yang mau dikunjungi</div>
        <p class="tiny muted" style="margin:0 4px 8px">Urutan dibuat otomatis dari lokasi awal. Toko yang belum punya lokasi ditaruh di akhir.</p>

        <label class="search" for="q" style="margin-bottom:10px">
            <i class="bi bi-search"></i>
            <input type="text" id="q" aria-label="Cari nama toko atau kota" placeholder="Cari nama toko atau kota..." autocomplete="off">
        </label>

        <div class="tiny muted" id="pickInfo" style="margin:0 4px 8px">Memuat daftar toko Anda...</div>

        <div id="picks" class="picklist"></div>

        <div class="addnew">
            <div class="t"><i class="bi bi-shop-window me-1"></i> Toko belum ada di daftar?</div>
            <div class="s">Tambahkan toko baru ke rute ini. Setelah dikunjungi, datanya tercatat sebagai calon prospek.</div>
            <button class="btn btn-soft" type="button" id="newToggle" style="margin-top:11px;padding:11px;font-size:13px">
                <i class="bi bi-plus-lg"></i> Tambah toko baru ke rute
            </button>

            <div class="newform" id="newForm">
                <label for="newName">Nama toko</label>
                <input class="input" type="text" id="newName" placeholder="Contoh: Parfum Sinar Jaya" maxlength="255">

                <label for="newAddr">Alamat (opsional)</label>
                <input class="input" type="text" id="newAddr" placeholder="Jalan, kelurahan, kota" maxlength="255">

                <div style="display:flex;gap:8px;margin-top:12px">
                    <button class="btn btn-ghost" type="button" id="newGps" style="padding:11px;font-size:12.5px">
                        <i class="bi bi-geo-alt"></i> Pakai lokasi saya
                    </button>
                    <button class="btn btn-primary" type="button" id="newAdd" style="padding:11px;font-size:12.5px">
                        <i class="bi bi-plus-lg"></i> Tambahkan
                    </button>
                </div>
                <div class="tiny muted" id="newNote" role="status" aria-live="polite" style="margin-top:8px"></div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:8px;margin-top:14px">
            <a class="btn btn-plain" href="{{ route('nearby', ['ref' => 'new']) }}">
                <i class="bi bi-geo-alt"></i> Lihat toko di sekitar saya
            </a>
            <a class="btn btn-plain" href="{{ route('plan.index', ['ref' => 'new']) }}">
                <i class="bi bi-clock-history"></i> Lihat semua rute
            </a>
        </div>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit" id="submitBtn" disabled>
            <i class="bi bi-signpost-split"></i> <span id="submitLabel">Pilih toko dulu</span>
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var URL_CUSTOMERS = @json(route('plan.customers'));
    var OFFICE = { lat: {{ $places['office']['lat'] }}, lng: {{ $places['office']['lng'] }}, label: 'Kantor' };
    var HOME = @json($places['home']);
    var MAX_SHOWN = 60;

    var rows = [];
    var picked = @json(old('customers', []));
    var prospects = @json(old('prospects', []));
    var boxes = document.getElementById('picks');
    var info = document.getElementById('pickInfo');
    var btn = document.getElementById('submitBtn');
    var label = document.getElementById('submitLabel');
    var q = document.getElementById('q');
    var kindInput = document.getElementById('startKind');
    var latInput = document.getElementById('startLat');
    var lngInput = document.getElementById('startLng');
    var startTitle = document.getElementById('startTitle');
    var startNote = document.getElementById('startNote');
    var current = null;

    function fmt(n) { return Number(n).toFixed(6); }

    function setStart(kind) {
        kindInput.value = kind;
        Array.prototype.forEach.call(document.querySelectorAll('#startAlt button'), function (b) {
            b.classList.toggle('on', b.dataset.kind === kind);
        });

        if (kind === 'office') {
            latInput.value = OFFICE.lat; lngInput.value = OFFICE.lng;
            startTitle.textContent = 'Mulai dari Kantor';
            startNote.textContent = 'Lokasi awal dari Pengaturan';
        } else if (kind === 'home' && HOME) {
            latInput.value = HOME.lat; lngInput.value = HOME.lng;
            startTitle.textContent = 'Mulai dari Rumah';
            startNote.textContent = 'Lokasi awal dari Pengaturan';
        } else {
            kindInput.value = 'current';
            if (current) {
                latInput.value = current.lat; lngInput.value = current.lng;
                startTitle.textContent = 'Lokasi saya sekarang';
                startNote.textContent = 'Dari posisi Anda sekarang · ketepatan ±' + Math.round(current.acc) + ' m';
            } else {
                latInput.value = ''; lngInput.value = '';
                startTitle.textContent = 'Lokasi saya sekarang';
                startNote.textContent = 'Lokasi belum terbaca. Tekan Ubah untuk memilih Kantor.';
            }
        }
    }

    function locate() {
        if (!navigator.geolocation) {
            if (kindInput.value === 'current') startNote.textContent = 'Lokasi tidak tersedia di perangkat ini. Pilih Kantor lewat tombol Ubah.';
            return;
        }
        navigator.geolocation.getCurrentPosition(function (p) {
            current = { lat: p.coords.latitude.toFixed(7), lng: p.coords.longitude.toFixed(7), acc: p.coords.accuracy };
            if (kindInput.value === 'current') setStart('current');
        }, function () {
            if (kindInput.value === 'current') startNote.textContent = 'Lokasi belum terbaca. Tekan Ubah untuk memilih Kantor.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    document.getElementById('startChange').addEventListener('click', function () {
        document.getElementById('startAlt').classList.toggle('show');
    });

    document.getElementById('startAlt').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) return;
        setStart(b.dataset.kind);
        this.classList.remove('show');
    });

    function render() {
        boxes.innerHTML = '';
        var term = q.value.trim().toLowerCase();
        var shown = 0;
        var matches = 0;

        rows.forEach(function (c) {
            if (term && (c.name + ' ' + c.city).toLowerCase().indexOf(term) === -1) return;
            matches++;
            if (shown >= MAX_SHOWN) return;
            shown++;

            var on = picked.indexOf(c.id) !== -1;
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'pick' + (on ? ' on' : '');
            el.dataset.customerId = c.id;
            el.setAttribute('aria-pressed', on ? 'true' : 'false');

            var tick = document.createElement('div');
            tick.className = 'tick';
            tick.innerHTML = on ? '<i class="bi bi-check-lg"></i>' : '';

            var nm = document.createElement('div');
            nm.style.cssText = 'flex:1;min-width:0';
            var t = document.createElement('div'); t.className = 'nm'; t.textContent = c.name;
            var a = document.createElement('div'); a.className = 'ad'; a.textContent = (c.address + ' ' + c.city).trim();
            nm.appendChild(t); nm.appendChild(a);

            var tag = document.createElement('span');
            tag.className = 'tag' + (c.has_geo ? ' ok' : '');
            tag.textContent = c.has_geo ? 'Ada lokasi' : 'Belum ada lokasi';

            el.appendChild(tick); el.appendChild(nm); el.appendChild(tag);
            el.addEventListener('click', function () {
                var i = picked.indexOf(c.id);
                if (i === -1 && picked.length >= 40) {
                    info.textContent = 'Maksimal 40 toko terdaftar dalam satu rute.';
                    return;
                }
                if (i === -1) picked.push(c.id); else picked.splice(i, 1);
                render();
                sync();
                Array.prototype.some.call(boxes.children, function (item) {
                    if (item.dataset.customerId !== c.id) return false;
                    item.focus();
                    return true;
                });
            });
            boxes.appendChild(el);
        });

        if (matches > MAX_SHOWN) {
            var note = document.createElement('div');
            note.className = 'subnote';
            note.textContent = 'Menampilkan ' + MAX_SHOWN + ' dari ' + matches + ' toko yang cocok. Persempit kata kunci untuk menemukan toko lain.';
            boxes.appendChild(note);
        }

        prospects.forEach(function (p, idx) {
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'pick on';
            el.setAttribute('aria-label', 'Hapus toko baru ' + p.name + ' dari rencana');
            var tick = document.createElement('div');
            tick.className = 'tick';
            tick.innerHTML = '<i class="bi bi-check-lg"></i>';
            var nm = document.createElement('div');
            nm.style.cssText = 'flex:1;min-width:0';
            var t = document.createElement('div'); t.className = 'nm'; t.textContent = p.name;
            var a = document.createElement('div'); a.className = 'ad'; a.textContent = p.address || 'Toko baru';
            nm.appendChild(t); nm.appendChild(a);
            var tag = document.createElement('span');
            tag.className = 'tag new';
            tag.textContent = 'Hapus';
            el.appendChild(tick); el.appendChild(nm); el.appendChild(tag);
            el.addEventListener('click', function () {
                prospects.splice(idx, 1);
                render();
                sync();
            });
            boxes.appendChild(el);
        });

        if (!shown && !prospects.length) {
            var empty = document.createElement('div');
            empty.className = 'card empty';
            empty.innerHTML = '<i class="bi bi-shop"></i><div style="font-weight:700;color:#475569">Toko tidak ditemukan</div><div class="tiny">Coba kata kunci lain, atau tambahkan toko baru di bawah.</div>';
            boxes.appendChild(empty);
        }
    }

    function sync() {
        Array.prototype.forEach.call(document.querySelectorAll('.dyn'), function (n) { n.remove(); });
        var form = document.getElementById('planForm');

        picked.forEach(function (id) {
            var h = document.createElement('input');
            h.type = 'hidden'; h.name = 'customers[]'; h.value = id; h.className = 'dyn';
            form.appendChild(h);
        });

        prospects.forEach(function (p, i) {
            [['name', p.name], ['address', p.address], ['lat', p.lat], ['lng', p.lng]].forEach(function (pair) {
                if (pair[1] === null || pair[1] === undefined || pair[1] === '') return;
                var h = document.createElement('input');
                h.type = 'hidden'; h.name = 'prospects[' + i + '][' + pair[0] + ']'; h.value = pair[1]; h.className = 'dyn';
                form.appendChild(h);
            });
        });

        var total = picked.length + prospects.length;
        btn.disabled = total === 0;
        label.textContent = total ? 'Buat Rute (' + total + ' toko)' : 'Pilih toko dulu';
    }

    fetch(URL_CUSTOMERS, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            rows = d.customers || [];
            var geo = rows.filter(function (c) { return c.has_geo; }).length;
            info.textContent = rows.length + ' toko terdaftar · ' + geo + ' sudah punya lokasi.';
            render();
        })
        .catch(function () {
            info.textContent = 'Gagal memuat daftar toko. Periksa koneksi lalu muat ulang halaman.';
        });

    q.addEventListener('input', render);

    document.getElementById('newToggle').addEventListener('click', function () {
        document.getElementById('newForm').classList.toggle('show');
        document.getElementById('newName').focus();
    });

    var newLat = null;
    var newLng = null;

    document.getElementById('newGps').addEventListener('click', function () {
        var note = document.getElementById('newNote');
        if (!navigator.geolocation) {
            note.textContent = 'Lokasi tidak tersedia di perangkat ini. Toko tetap bisa ditambahkan tanpa lokasi.';
            return;
        }
        note.textContent = 'Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(function (p) {
            newLat = p.coords.latitude.toFixed(7);
            newLng = p.coords.longitude.toFixed(7);
            note.textContent = 'Lokasi toko tersimpan · ketepatan ±' + Math.round(p.coords.accuracy) + ' m.';
        }, function () {
            note.textContent = 'Lokasi toko belum tersimpan. Toko tetap bisa ditambahkan tanpa lokasi.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });

    document.getElementById('newAdd').addEventListener('click', function () {
        var name = document.getElementById('newName').value.trim();
        var addr = document.getElementById('newAddr').value.trim();
        var note = document.getElementById('newNote');

        if (name.length < 2) {
            note.textContent = 'Nama toko wajib diisi minimal 2 huruf.';
            return;
        }
        if (prospects.length >= 5) {
            note.textContent = 'Maksimal 5 toko baru dalam satu rute.';
            return;
        }

        prospects.push({ name: name, address: addr, lat: newLat, lng: newLng });
        document.getElementById('newName').value = '';
        document.getElementById('newAddr').value = '';
        newLat = null; newLng = null;
        note.textContent = 'Toko baru ditambahkan ke rute.';
        render();
        sync();
    });

    // Peringatan rute aktif: konfirmasi dulu sebelum menutup rute lama.
    var form = document.getElementById('planForm');
    form.addEventListener('submit', function (e) {
        var active = form.dataset.activePlan;
        if (!active || form.dataset.ok === '1') return;
        e.preventDefault();
        if (typeof window.vlConfirm !== 'function') {
            if (!window.confirm('Masih ada rute aktif hari ini. Membuat rute baru akan menutup rute lama. Lanjutkan?')) return;
            form.dataset.ok = '1';
            form.submit();
            return;
        }
        window.vlConfirm('Buat rute baru?', 'Rute aktif hari ini akan ditutup dan diganti dengan rute baru ini.',
            { okLabel: 'Buat rute baru', cancelLabel: 'Batal' })
            .then(function (yes) {
                if (!yes) return;
                form.dataset.ok = '1';
                form.submit();
            });
    });

    setStart(@json(old('start_kind', 'current')));
    locate();
    sync();
})();
</script>
@endpush
