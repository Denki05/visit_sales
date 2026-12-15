@extends('layouts.app')

@section('title', 'Visit Baru — Mobile Visit')
@section('hide-nav', true)

@section('content')
<div class="topbar">
    <a class="back" href="{{ route('visit.create') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Visit Baru</h1>
        <div class="sub">Langkah 2 dari 2 · foto &amp; keterangan</div>
    </div>
</div>

<form method="POST" action="{{ route('visit.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="mode" value="customer">
    <input type="hidden" name="customer_id" value="{{ $customerId }}">
    <input type="hidden" name="customer_name" value="{{ $customerName }}">
    <input type="hidden" name="customer_source" value="{{ $source }}">
    <input type="hidden" name="visit_mode" value="{{ $visitMode }}">
    <input type="hidden" name="plan_item_id" value="{{ $planItemId }}">
    <input type="hidden" name="is_extra" value="{{ $isExtra ? 1 : 0 }}">

    <div class="page has-sticky" style="padding-top:0">
        @if($errors->any())
            <div class="alert-soft alert-err">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="card list-item" style="border-left:4px solid var(--cyan)">
            <div style="width:44px;height:44px;border-radius:12px;flex:0 0 44px;background:#e0f2fe;
                        color:#0e7490;display:flex;align-items:center;justify-content:center;font-weight:800">
                <i class="bi bi-shop"></i>
            </div>
            <div class="li-body">
                <div class="li-title">{{ $customerName }}</div>
                <div class="li-meta"><i class="bi bi-upc-scan"></i> {{ $customerId }}</div>
            </div>
            <span class="badge-soft b-info">Visit</span>
        </div>

        <div style="margin-top:14px">
            @include('partials.capture-fields', ['gpsAuto' => $visitMode !== 'cepat'])
        </div>

        <div class="card" id="readyCard" style="padding:13px;display:none;gap:11px;align-items:center;margin-top:14px">
            <div style="width:38px;height:38px;border-radius:12px;flex:0 0 38px;background:#dcfce7;color:#15803d;
                        display:flex;align-items:center;justify-content:center;font-size:17px">
                <i class="bi bi-check-lg"></i>
            </div>
            <div style="flex:1;min-width:0">
                <div style="font-size:12.5px;font-weight:800">Siap disimpan</div>
                <div class="tiny muted" id="readyNote" style="margin-top:2px">Foto dan lokasi sudah terisi</div>
            </div>
        </div>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit">
            <i class="bi bi-cloud-arrow-up"></i> Simpan Visit
        </button>
    </div>
</form>

{{-- Layar selesai: muncul setelah tersimpan, tanpa memutus alur rute --}}
<div class="done-screen" id="doneScreen" aria-hidden="true">
    <div class="done-inner">
        <div class="done-check"><i class="bi bi-check-lg"></i></div>
        <div class="done-title">Kunjungan tersimpan</div>
        <div class="done-sub" id="doneSub">{{ $customerName }} · lokasi dan foto sudah ikut tersimpan.</div>

        <div class="done-next" id="doneNext" style="display:none">
            <div class="ic"><i class="bi bi-signpost-split"></i></div>
            <div style="flex:1;min-width:0">
                <div class="t">Toko berikutnya</div>
                <div class="s" id="doneNextName"></div>
            </div>
            <div class="p" id="doneNextProgress"></div>
        </div>

        <a class="btn btn-primary" id="doneContinue" href="{{ route('visit.show', 0) }}" style="margin-bottom:10px;display:none">
            <i class="bi bi-arrow-right"></i> Lanjut ke toko berikutnya
        </a>
        <a class="btn btn-ghost" id="donePlan" href="#" style="margin-bottom:10px;display:none">
            <i class="bi bi-list-check"></i> Kembali ke rute
        </a>
        <a class="btn btn-plain" id="doneDetail" href="{{ route('visit.show', 0) }}">Lihat detail kunjungan</a>
        <a class="btn btn-plain" href="{{ route('home') }}">Selesai untuk hari ini</a>
    </div>
</div>
@endsection

@push('head')
<style>
    .done-screen{position:fixed;inset:0;z-index:120;background:var(--bg);display:none;
        align-items:center;justify-content:center;padding:24px}
    .done-screen.show{display:flex}
    .done-inner{width:100%;max-width:420px;text-align:center}
    .done-check{width:84px;height:84px;border-radius:50%;background:#dcfce7;color:#16a34a;margin:0 auto 18px;
        display:flex;align-items:center;justify-content:center;font-size:40px}
    .done-title{font-size:21px;font-weight:800;letter-spacing:-.4px}
    .done-sub{font-size:12px;color:var(--muted);margin-top:7px;line-height:1.6}
    .done-next{display:flex;gap:11px;align-items:center;background:#fff;border:1px solid var(--line);
        border-radius:16px;padding:13px;margin:18px 0 16px;text-align:left}
    .done-next .ic{width:38px;height:38px;border-radius:12px;flex:0 0 38px;background:var(--cyan-soft);
        color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:17px}
    .done-next .t{font-size:12.5px;font-weight:800}
    .done-next .s{font-size:11px;color:var(--muted);margin-top:2px}
    .done-next .p{font-size:11px;font-weight:800;color:var(--cyan-dark)}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var readyCard = document.getElementById('readyCard');
    var readyNote = document.getElementById('readyNote');
    var grid = document.getElementById('photoGrid');
    var lat = document.getElementById('gpsLat');

    function refreshReady() {
        var photos = grid ? grid.querySelectorAll('.photo-slot').length : 0;
        var hasGps = lat && lat.value !== '';
        if (!photos) { readyCard.style.display = 'none'; return; }
        readyCard.style.display = 'flex';
        readyNote.textContent = photos + ' foto' + (hasGps ? ' · lokasi sudah terekam' : ' · tanpa lokasi');
    }

    var observer = new MutationObserver(refreshReady);
    if (grid) observer.observe(grid, { childList: true });
    if (lat) observer.observe(lat, { attributes: true, attributeFilter: ['value'] });
    setInterval(refreshReady, 1200);

    window.vlShowDone = function (next) {
        var screen = document.getElementById('doneScreen');
        var sub = document.getElementById('doneSub');
        var box = document.getElementById('doneNext');
        var name = document.getElementById('doneNextName');
        var prog = document.getElementById('doneNextProgress');
        var cont = document.getElementById('doneContinue');
        var plan = document.getElementById('donePlan');

        sub.textContent = @json($customerName) + ' · lokasi dan foto sudah ikut tersimpan.';

        if (next && next.next_name) {
            box.style.display = 'flex';
            name.textContent = next.next_name + (next.next_label ? ' · ' + next.next_label.toLowerCase() : '');
            prog.textContent = next.done + '/' + next.total;
            cont.style.display = 'flex';
            cont.href = next.plan_url;
            plan.style.display = 'flex';
            plan.href = next.plan_url;
        } else if (next) {
            box.style.display = 'flex';
            name.textContent = 'Semua toko di rute sudah dikunjungi';
            prog.textContent = next.done + '/' + next.total;
            plan.style.display = 'flex';
            plan.href = next.plan_url;
        }

        screen.classList.add('show');
        screen.setAttribute('aria-hidden', 'false');
        window.scrollTo(0, 0);
    };
})();
</script>
@endpush
