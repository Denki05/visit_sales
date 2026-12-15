@extends('layouts.app')

@section('title', 'Buat Rencana — Mobile Visit')

@push('head')
<style>
    .start{display:flex;gap:12px;align-items:center;padding:14px;border-radius:15px;background:#fff;
           border:1.5px solid var(--line);margin-bottom:10px}
    .start .ic{width:42px;height:42px;border-radius:13px;flex:0 0 42px;background:var(--cyan-soft);
               color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:19px}
    .start .t{font-size:14px;font-weight:800;line-height:1.25}
    .start .s{font-size:11.5px;color:var(--muted);margin-top:3px;line-height:1.4}
    .start .chg{border:0;background:none;color:var(--cyan);font-size:12px;font-weight:800;
                font-family:inherit;padding:6px 2px;cursor:pointer;white-space:nowrap}
    .alt{display:none;gap:7px;margin:-4px 0 14px}
    .alt.show{display:flex}
    .alt button{flex:1;border:1.5px solid var(--line);background:#fff;border-radius:11px;padding:10px 6px;
                font-size:12px;font-weight:700;color:#475569;font-family:inherit;cursor:pointer}
    .alt button.on{border-color:var(--cyan);background:#f0fdff;color:var(--cyan-dark)}
    .alt button:disabled{opacity:.45}
    .pick{display:flex;gap:11px;align-items:center;padding:12px;border:1.5px solid var(--line);
          border-radius:13px;background:#fff;margin-bottom:8px;cursor:pointer}
    .pick.on{border-color:var(--cyan);background:#f0fdff}
    .pick .nm{font-size:13.5px;font-weight:700;line-height:1.3}
    .pick .ad{font-size:11.5px;color:var(--muted);margin-top:2px}
    .pick .tag{font-size:10px;font-weight:800;padding:3px 7px;border-radius:7px;background:#fef3c7;color:#92400e;white-space:nowrap}
    .pick .tag.ok{background:#dcfce7;color:#15803d}
    .pick .tag.new{background:#e0f2fe;color:#0369a1}
    .pick .tick{width:22px;height:22px;border-radius:50%;border:1.5px solid #cbd5e1;flex:0 0 22px;
                display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px}
    .pick.on .tick{background:var(--cyan);border-color:var(--cyan)}
    .step{font-size:11px;font-weight:800;color:var(--cyan-dark);letter-spacing:.4px;text-transform:uppercase;margin:0 4px 8px}
    .addnew{border:1.5px dashed #cbd5e1;background:rgba(255,255,255,.65);border-radius:15px;
            padding:14px;margin-top:12px}
    .addnew .t{font-size:13.5px;font-weight:800}
    .addnew .s{font-size:11.5px;color:var(--muted);margin-top:3px;line-height:1.45}
    .newform{display:none;margin-top:12px}
    .newform.show{display:block}
    .newform label{font-size:11.5px;font-weight:700;color:#475569;display:block;margin:10px 0 5px}
    .newform .input{font-size:13.5px;padding:11px 12px}
    .switch{display:flex;gap:12px;align-items:flex-start;padding:14px;border-radius:15px;background:#fff;
            border:1.5px solid var(--line);margin:16px 0 0;cursor:pointer}
    .switch input{width:20px;height:20px;margin:1px 0 0;accent-color:var(--cyan);flex:0 0 20px}
    .switch .t{display:block;font-size:13.5px;font-weight:800}
    .switch .s{display:block;font-size:11.5px;color:var(--muted);margin-top:3px;line-height:1.45}
    .selbar{position:fixed;left:50%;transform:translateX(-50%);bottom:72px;width:100%;max-width:480px;
            padding:10px 16px 12px;background:linear-gradient(to top,#fff 78%,rgba(255,255,255,0));
            z-index:39}
    .selbar .btn{margin:0}
    .selbar .btn:disabled{background:#cbd5e1;color:#fff;box-shadow:none}
    body.pwa-open .selbar{bottom:150px}
    .empty{padding:22px 16px}
    .empty i{font-size:32px;margin-bottom:8px}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Buat Rencana</h1>
        <div class="sub">Titik awal otomatis dari lokasi Anda</div>
    </div>
</div>

<form method="POST" action="{{ route('plan.store') }}" id="planForm">
    @csrf
    <input type="hidden" name="start_lat" id="startLat">
    <input type="hidden" name="start_lng" id="startLng">
    <input type="hidden" name="start_kind" id="startKind" value="current">

    <div class="page" style="padding-top:0;padding-bottom:210px">
        @if(isset($errors) && $errors->any())
            <div class="alert-soft alert-err"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
        @endif

        <div class="start">
            <div class="ic"><i class="bi bi-crosshair"></i></div>
            <div style="flex:1;min-width:0">
                <div class="t" id="startTitle">Lokasi saya sekarang</div>
                <div class="s" id="startNote">Membaca GPS...</div>
            </div>
            <button class="chg" type="button" id="startChange">Ubah</button>
        </div>

        <div class="alt" id="startAlt">
            <button type="button" data-kind="current" class="on">Lokasi saya</button>
            <button type="button" data-kind="office">Kantor</button>
            <button type="button" data-kind="home" {{ $places['home'] ? '' : 'disabled' }}>Rumah</button>
        </div>

        <div class="step">Pilih toko yang mau dikunjungi</div>

        <div class="search" style="margin-bottom:10px">
            <i class="bi bi-search"></i>
            <input type="text" id="q" placeholder="Cari nama toko atau kota..." autocomplete="off">
        </div>

        <div class="tiny muted" id="pickInfo" style="margin:0 4px 8px">Memuat daftar toko Anda...</div>

        <div id="picks"></div>

        <div class="addnew">
            <div class="t"><i class="bi bi-shop-window me-1"></i> Toko belum ada di daftar?</div>
            <div class="s">Tambahkan toko baru ke rute ini. Setelah dikunjungi, datanya masuk sebagai prospek AO.</div>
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
                <div class="tiny muted" id="newNote" style="margin-top:8px"></div>
            </div>
        </div>

        <label class="switch">
            <input type="checkbox" name="allow_extra" value="1" id="allowExtra">
            <span>
                <span class="t">Boleh sisipkan toko lain di jalan</span>
                <span class="s">Rencana tetap berjalan, tapi Anda boleh mampir ke toko lain yang ditemui. Sisipan tetap tercatat di laporan.</span>
            </span>
        </label>
    </div>

    <div class="selbar">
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

    var rows = [];
    var picked = [];
    var prospects = [];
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
            startNote.textContent = fmt(OFFICE.lat) + ', ' + fmt(OFFICE.lng);
        } else if (kind === 'home' && HOME) {
            latInput.value = HOME.lat; lngInput.value = HOME.lng;
            startTitle.textContent = 'Mulai dari Rumah';
            startNote.textContent = fmt(HOME.lat) + ', ' + fmt(HOME.lng);
        } else {
            kindInput.value = 'current';
            if (current) {
                latInput.value = current.lat; lngInput.value = current.lng;
                startTitle.textContent = 'Lokasi saya sekarang';
                startNote.textContent = fmt(current.lat) + ', ' + fmt(current.lng) + ' · akurasi ±' + Math.round(current.acc) + ' m';
            } else {
                latInput.value = ''; lngInput.value = '';
                startTitle.textContent = 'Lokasi saya sekarang';
                startNote.textContent = 'GPS belum terbaca. Tekan Ubah untuk memilih Kantor.';
            }
        }
    }

    function locate() {
        if (!navigator.geolocation) {
            startNote.textContent = 'Perangkat tidak mendukung GPS. Pilih Kantor lewat tombol Ubah.';
            return;
        }
        navigator.geolocation.getCurrentPosition(function (p) {
            current = { lat: p.coords.latitude.toFixed(7), lng: p.coords.longitude.toFixed(7), acc: p.coords.accuracy };
            if (kindInput.value === 'current') setStart('current');
        }, function () {
            startNote.textContent = 'Lokasi tidak terbaca. Pilih Kantor lewat tombol Ubah.';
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

        rows.forEach(function (c) {
            if (term && (c.name + ' ' + c.city).toLowerCase().indexOf(term) === -1) return;
            if (shown >= 60) return;
            shown++;

            var on = picked.indexOf(c.id) !== -1;
            var el = document.createElement('div');
            el.className = 'pick' + (on ? ' on' : '');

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
            tag.textContent = c.has_geo ? 'Ada titik' : 'Tanpa titik';

            el.appendChild(tick); el.appendChild(nm); el.appendChild(tag);
            el.addEventListener('click', function () {
                var i = picked.indexOf(c.id);
                if (i === -1) picked.push(c.id); else picked.splice(i, 1);
                render();
                sync();
            });
            boxes.appendChild(el);
        });

        prospects.forEach(function (p, idx) {
            var el = document.createElement('div');
            el.className = 'pick on';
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
            tag.textContent = 'Toko baru';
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
        label.textContent = total ? 'Buat Rencana (' + total + ' toko)' : 'Pilih toko dulu';
    }

    fetch(URL_CUSTOMERS, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            rows = d.customers || [];
            var geo = rows.filter(function (c) { return c.has_geo; }).length;
            info.textContent = rows.length + ' toko milik Anda · ' + geo + ' sudah punya titik lokasi.';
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
        note.textContent = 'Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(function (p) {
            newLat = p.coords.latitude.toFixed(7);
            newLng = p.coords.longitude.toFixed(7);
            note.textContent = 'Titik toko terkunci: ' + fmt(newLat) + ', ' + fmt(newLng) + ' · akurasi ±' + Math.round(p.coords.accuracy) + ' m';
        }, function () {
            note.textContent = 'Lokasi gagal dibaca. Toko tetap bisa ditambahkan tanpa titik.';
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

        prospects.push({ name: name, address: addr, lat: newLat, lng: newLng });
        document.getElementById('newName').value = '';
        document.getElementById('newAddr').value = '';
        newLat = null; newLng = null;
        note.textContent = 'Toko baru ditambahkan ke rute.';
        render();
        sync();
    });

    setStart('current');
    locate();
    sync();
})();
</script>
@endpush
