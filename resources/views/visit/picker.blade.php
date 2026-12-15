@extends('layouts.app')

@section('title', 'Pilih Toko — Mobile Visit')
@section('hide-nav', true)

@push('head')
<style>
    .spin-run{display:inline-block;animation:vlspin 1s linear infinite}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ $backUrl ?? route('home') }}" aria-label="{{ $backLabel ?? 'Kembali ke beranda' }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Pilih Toko</h1>
        <div class="sub">Langkah 1 dari 3 · pilih toko yang dikunjungi</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="search">
        <i class="bi bi-search"></i>
        <input type="text" id="q" aria-label="Cari nama toko atau kota" placeholder="Cari nama toko atau kota..." autocomplete="off">
        <span id="spinner" style="display:none;color:#0891b2" aria-hidden="true"><i class="bi bi-arrow-repeat spin-run"></i></span>
    </div>

    <div class="seg" id="modeSeg">
        <button type="button" data-mode="existing" class="on" aria-pressed="true">Customer Terdaftar</button>
        <button type="button" data-mode="prospek" aria-pressed="false">Prospek</button>
    </div>

    <div id="results">
        <div class="card empty">
            <i class="bi bi-search"></i>
            <div id="emptyTitle" style="font-weight:700;color:#475569;margin-bottom:4px">Cari toko</div>
            <div class="tiny" id="emptyHint">Ketik minimal 2 huruf untuk mencari toko terdaftar di akun Anda.</div>
        </div>
    </div>

    <a class="card" href="{{ route('visit.manual', ['ref' => $ref ?? 'home']) }}"
       style="display:flex;flex-direction:row;align-items:center;gap:12px;padding:14px;margin-top:14px;
              border:1.5px dashed #cbd5e1;background:rgba(255,255,255,.6)">
        <div style="width:40px;height:40px;border-radius:12px;background:#fff;border:1px solid var(--line);
                    display:flex;align-items:center;justify-content:center;color:var(--cyan);font-size:18px">
            <i class="bi bi-shop"></i>
        </div>
        <div style="flex:1">
            <div style="font-size:13px;font-weight:800">Calon Prospek</div>
            <div class="tiny muted" style="margin-top:2px">Toko belum terdaftar? Catat toko baru di sini.</div>
        </div>
        <i class="bi bi-chevron-right muted"></i>
    </a>

    <p class="tiny muted" style="text-align:center;margin:14px 0 4px;line-height:1.6">
        Hanya toko yang terdaftar di akun Anda yang ditampilkan.
    </p>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('q');
    var results = document.getElementById('results');
    var spinner = document.getElementById('spinner');
    var mode = 'existing';
    var timer = null;
    var seq = 0;
    var formBase = @json(route('visit.form'));
    var manualBase = @json(route('visit.manual'));
    var REF = @json($ref ?? 'home');
    var KEY_Q = 'vl_picker_q';
    var KEY_MODE = 'vl_picker_mode';

    function hintText() {
        return mode === 'prospek'
            ? 'Ketik minimal 2 huruf untuk mencari data prospek di akun Anda.'
            : 'Ketik minimal 2 huruf untuk mencari toko terdaftar di akun Anda.';
    }

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function saveState() {
        try {
            sessionStorage.setItem(KEY_Q, input.value);
            sessionStorage.setItem(KEY_MODE, mode);
        } catch (e) {}
    }

    function showEmpty(text, hint, withNew) {
        var html = '<div class="card empty"><i class="bi bi-inbox"></i>' +
            '<div style="font-weight:700;color:#475569;margin-bottom:4px">' + esc(text) + '</div>' +
            '<div class="tiny">' + esc(hint) + '</div>';
        if (withNew) {
            html += '<a class="btn btn-soft" style="margin-top:14px" href="' + esc(manualBase) + '">' +
                '<i class="bi bi-plus-lg"></i> Catat sebagai calon prospek</a>';
        }
        results.innerHTML = html + '</div>';
    }

    function render(rows) {
        if (!rows.length) {
            showEmpty('Tidak ditemukan', 'Coba kata kunci lain, atau catat toko baru sebagai calon prospek.', true);
            return;
        }

        var html = '';
        rows.forEach(function (row) {
            var initials = (row.name || '?').trim().split(/\s+/).slice(0, 2)
                .map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
            var url = formBase + '?customer_id=' + encodeURIComponent(row.id) +
                '&customer_name=' + encodeURIComponent(row.name) +
                '&source=' + encodeURIComponent(mode === 'prospek' ? 'prospect' : 'existing') +
                '&ref=' + encodeURIComponent(REF);

            html += '<a class="card list-item" href="' + esc(url) + '">' +
                '<div style="width:44px;height:44px;border-radius:12px;flex:0 0 44px;background:#e0f2fe;' +
                'color:#0e7490;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px">' +
                esc(initials) + '</div>' +
                '<div class="li-body"><div class="li-title">' + esc(row.name) + '</div>' +
                '<div class="li-meta"><i class="bi bi-geo"></i> ' + esc(row.city || 'Kota belum diisi') + '</div></div>' +
                '<div class="chev"><i class="bi bi-chevron-right"></i></div></a>';
        });

        results.innerHTML = html;
    }

    function setMode(next) {
        mode = next === 'prospek' ? 'prospek' : 'existing';
        document.querySelectorAll('#modeSeg button').forEach(function (b) {
            var on = b.dataset.mode === mode;
            b.classList.toggle('on', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    function load() {
        var q = input.value.trim();
        saveState();

        if (q.length < 2) {
            showEmpty('Cari toko', hintText(), false);
            spinner.style.display = 'none';
            return;
        }

        var current = ++seq;
        spinner.style.display = 'inline-block';

        fetch('{{ route('customers.search') }}?q=' + encodeURIComponent(q) + '&mode=' + mode, {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (res) { return res.json(); })
        .then(function (body) {
            if (current !== seq) return;
            render((body && body.data) ? body.data : []);
        })
        .catch(function () {
            if (current !== seq) return;
            showEmpty('Gagal memuat', 'Periksa koneksi lalu coba lagi.', false);
        })
        .finally(function () {
            if (current === seq) spinner.style.display = 'none';
        });
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        seq++;
        saveState();
        timer = setTimeout(load, 350);
    });

    document.querySelectorAll('#modeSeg button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            clearTimeout(timer);
            seq++;
            setMode(btn.dataset.mode);
            saveState();
            load();
        });
    });

    // Pulihkan pencarian & tab saat kembali dari layar konfirmasi.
    try {
        var savedQ = sessionStorage.getItem(KEY_Q) || '';
        var savedMode = sessionStorage.getItem(KEY_MODE) || 'existing';
        setMode(savedMode);
        if (savedQ !== '') {
            input.value = savedQ;
            load();
        }
    } catch (e) {
        setMode('existing');
    }
})();
</script>
@endpush
