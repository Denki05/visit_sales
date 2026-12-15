@extends('layouts.app')

@section('title', 'Catat Kunjungan — Mobile Visit')
@section('hide-nav', true)

@section('content')
@php
    $planId = $planId ?? ($checkin['plan']->id ?? null);
    $backParams = [
        'customer_id' => $customerId,
        'customer_name' => $customerName,
        'source' => $source,
        'plan_item_id' => $planItemId,
        'plan_id' => $planId,
        'visit_mode' => $visitMode,
        'is_extra' => $isExtra ? 1 : 0,
    ];
    if (!empty($visitRef)) {
        $backParams['ref'] = $visitRef;
    }
    $backUrl = $checkin['plan']
        ? route('plan.show', $checkin['plan']->id)
        : route('visit.form', $backParams);
@endphp
<div class="topbar">
    <a class="back" href="{{ $backUrl }}" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Catat Kunjungan</h1>
        <div class="sub">Langkah 3 dari 3 · foto &amp; keterangan</div>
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
    <input type="hidden" name="plan_id" value="{{ $planId }}">
    <input type="hidden" name="is_extra" value="{{ $isExtra ? 1 : 0 }}">
    <input type="hidden" name="ref" value="{{ $visitRef ?? '' }}">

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
                @if(!empty($checkin['address']))
                    <div class="li-meta"><i class="bi bi-geo"></i> {{ $checkin['address'] }}</div>
                @endif
            </div>
        </div>

        <div style="margin-top:14px">
            @include('partials.capture-fields', [
                'gpsAuto' => $visitMode !== 'cepat',
                'gpsPrefill' => $gpsPrefill ?? [],
            ])
        </div>

        <div class="card" id="readyCard" style="padding:13px;display:none;flex-direction:row;gap:11px;align-items:center;margin-top:14px">
            <div style="width:38px;height:38px;border-radius:12px;flex:0 0 38px;background:#dcfce7;color:#15803d;
                        display:flex;align-items:center;justify-content:center;font-size:17px">
                <i class="bi bi-check-lg"></i>
            </div>
            <div style="flex:1;min-width:0">
                <div style="font-size:13px;font-weight:800">Siap disimpan</div>
                <div class="tiny muted" id="readyNote" style="margin-top:2px">Foto dan lokasi sudah terisi</div>
            </div>
        </div>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit">
            <i class="bi bi-cloud-arrow-up"></i> Simpan Kunjungan
        </button>
    </div>
</form>

@include('partials.done-screen')
@endsection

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
})();
</script>
@endpush
