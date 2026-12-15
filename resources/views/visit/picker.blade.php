@extends('layouts.app')

@section('title', 'Pilih Customer — Mobile Visit')

@section('content')
<div class="topbar">
    <a class="back" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Pilih Customer</h1>
        <div class="sub">Jenis kegiatan: Visit</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <div class="search">
        <i class="bi bi-search"></i>
        <input type="text" id="q" placeholder="Cari nama toko atau kota..." autocomplete="off" autofocus>
        <span id="spinner" style="display:none;color:#0891b2"><i class="bi bi-arrow-repeat"></i></span>
    </div>

    <div class="seg" id="modeSeg">
        <button type="button" data-mode="existing" class="on">Existing</button>
        <button type="button" data-mode="prospek">Prospek</button>
    </div>

    <div id="results">
        <div class="card empty">
            <i class="bi bi-search"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Cari customer</div>
            <div class="tiny">Ketik minimal 2 huruf. Data diambil dari server yang sama dengan AO.</div>
        </div>
    </div>

    <a class="card" href="{{ route('visit.manual') }}"
       style="display:flex;align-items:center;gap:12px;padding:14px;margin-top:14px;
              border:1.5px dashed #cbd5e1;background:rgba(255,255,255,.6)">
        <div style="width:40px;height:40px;border-radius:12px;background:#fff;border:1px solid var(--line);
                    display:flex;align-items:center;justify-content:center;color:var(--cyan);font-size:18px">
            <i class="bi bi-shop"></i>
        </div>
        <div style="flex:1">
            <div style="font-size:13px;font-weight:800">Customer belum terdaftar</div>
            <div class="tiny muted" style="margin-top:2px">Input cepat, tersimpan sebagai prospek AO</div>
        </div>
        <i class="bi bi-chevron-right muted"></i>
    </a>

    <p class="tiny muted" style="text-align:center;margin:14px 0 4px;line-height:1.6">
        Data customer mengikuti akun AO Anda.<br>Customer milik AO lain tidak ditampilkan.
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

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function showEmpty(text, hint) {
        results.innerHTML = '<div class="card empty"><i class="bi bi-inbox"></i>' +
            '<div style="font-weight:700;color:#475569;margin-bottom:4px">' + esc(text) + '</div>' +
            '<div class="tiny">' + esc(hint) + '</div></div>';
    }

    function render(rows) {
        if (!rows.length) {
            showEmpty('Tidak ditemukan', 'Coba kata kunci lain atau input customer baru.');
            return;
        }

        var html = '';
        rows.forEach(function (row) {
            var initials = (row.name || '?').trim().split(/\s+/).slice(0, 2)
                .map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
            var url = formBase + '?customer_id=' + encodeURIComponent(row.id) +
                '&customer_name=' + encodeURIComponent(row.name) +
                '&source=' + encodeURIComponent(mode);

            html += '<a class="card list-item" href="' + esc(url) + '">' +
                '<div style="width:44px;height:44px;border-radius:12px;flex:0 0 44px;background:#e0f2fe;' +
                'color:#0e7490;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px">' +
                esc(initials) + '</div>' +
                '<div class="li-body"><div class="li-title">' + esc(row.name) + '</div>' +
                '<div class="li-meta"><i class="bi bi-geo"></i> ' + esc(row.city || 'Kota belum diisi') +
                '<span>·</span> ' + esc(row.id) + '</div></div>' +
                '<div class="chev"><i class="bi bi-chevron-right"></i></div></a>';
        });

        results.innerHTML = html;
    }

    function load() {
        var q = input.value.trim();

        if (q.length < 2) {
            showEmpty('Cari customer', 'Ketik minimal 2 huruf.');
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
            showEmpty('Gagal memuat', 'Periksa koneksi lalu coba lagi.');
        })
        .finally(function () {
            if (current === seq) spinner.style.display = 'none';
        });
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(load, 350);
    });

    document.querySelectorAll('#modeSeg button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#modeSeg button').forEach(function (b) { b.classList.remove('on'); });
            btn.classList.add('on');
            mode = btn.dataset.mode;
            if (input.value.trim().length >= 2) load();
        });
    });
})();
</script>
@endpush
