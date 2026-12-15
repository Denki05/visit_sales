@extends('layouts.app')

@section('title', 'Detail Visit — Mobile Visit')

@push('head')
<style>
    .detail-title-row{display:flex;align-items:flex-start;gap:12px}
    .detail-avatar{width:46px;height:46px;border-radius:14px;flex:0 0 46px;background:var(--cyan-soft);
        color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:20px}
    .detail-name{font-size:17px;font-weight:800;letter-spacing:-.3px;line-height:1.25}
    .chip-row{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
    .chip{display:inline-flex;align-items:center;gap:4px;font-size:11px;color:#475569;
        background:#f1f5f9;border-radius:999px;padding:4px 9px}
    .section-head{display:flex;align-items:center;justify-content:space-between;margin:16px 2px 8px}
    .section-head .t{font-size:12.5px;font-weight:800;color:#334155}
    .section-head .n{font-size:11px;color:var(--muted)}

    .hero-gallery{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;
        padding:2px 0 6px;-webkit-overflow-scrolling:touch}
    .hero-gallery::-webkit-scrollbar{display:none}
    .hero-photo{flex:0 0 88%;scroll-snap-align:center;aspect-ratio:4/3;border-radius:18px;
        overflow:hidden;position:relative;background:linear-gradient(145deg,#0e7490,#155e75);
        border:1px solid var(--line)}
    .hero-gallery.single .hero-photo{flex-basis:100%}
    .hero-photo img{width:100%;height:100%;object-fit:cover;display:block;position:relative;z-index:1}
    .hero-photo .ph{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;
        justify-content:center;gap:6px;color:#e0f2fe;font-size:11.5px;font-weight:700}
    .hero-photo .ph i{font-size:26px}
    .hero-photo .count{position:absolute;top:10px;right:10px;z-index:2;background:rgba(15,23,42,.55);
        color:#fff;font-size:10.5px;font-weight:700;padding:4px 9px;border-radius:999px}
    .hero-photo .zoom{position:absolute;bottom:10px;right:10px;z-index:2;background:rgba(255,255,255,.92);
        color:var(--cyan-dark);width:30px;height:30px;border-radius:50%;display:flex;align-items:center;
        justify-content:center;font-size:13px}

    .note-card{display:flex;gap:10px;align-items:flex-start}
    .note-card i{color:var(--cyan);font-size:16px;margin-top:1px}
    .note-card .txt{font-size:13.5px;line-height:1.65;color:#334155;white-space:pre-line;flex:1}
    .gps-row{display:flex;align-items:center;gap:11px;padding:13px 14px}
    .gps-row .ic{width:38px;height:38px;border-radius:12px;background:#dcfce7;color:#16a34a;
        display:flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 38px}
    .saved-card{display:flex;gap:10px;align-items:center;background:#ecfdf5;border:1px solid #bbf7d0;
        border-radius:16px;padding:12px 13px;margin-bottom:14px}
    .saved-card .ic{width:34px;height:34px;border-radius:50%;background:#dcfce7;color:#16a34a;
        display:flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 34px}
    .saved-card .txt{flex:1;font-size:12px;line-height:1.5;color:#166534}
    .saved-card .x{background:none;border:0;color:#4d7c5f;font-size:14px;padding:4px;cursor:pointer}
    .action-stack{display:grid;gap:10px;margin-top:18px}
    .btn-danger-soft{background:#fef2f2;color:#b91c1c;border:1.5px solid #fecaca}
</style>
@endpush

@section('content')
<div class="topbar">
    <a class="back" href="{{ route('visit.index') }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Detail Visit</h1>
        <div class="sub">{{ $visit->visit_date_label }}@if($visit->time_label) · {{ $visit->time_label }}@endif</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    @if($errors->any())
        <div class="alert-soft alert-err">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
    @endif

    @if($visit->is_cancelled)
        <div class="alert-soft alert-err">
            <i class="bi bi-x-circle me-1"></i>
            @if($visit->prospect && $visit->prospect->trashed())
                <strong>Dibatalkan di AO.</strong> Draft prospek dihapus, laporan kunjungan disimpan untuk audit.
            @else
                <strong>Kunjungan dibatalkan.</strong>
            @endif
        </div>
    @endif

    @if($saved && !$visit->is_cancelled)
        <div class="saved-card" id="savedBanner">
            <span class="ic"><i class="bi bi-check-lg"></i></span>
            <div class="txt">
                <strong>Visit tersimpan.</strong>
                @if($visit->customer_source === \App\Models\VlVisit::SOURCE_MANUAL)
                    Laporan masuk ke AO &rarr; Input Prospek.
                @else
                    Kunjungan tercatat di File Doctor AO.
                @endif
            </div>
            <button type="button" class="x" aria-label="Tutup"
                    onclick="document.getElementById('savedBanner').remove()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <div class="card" style="padding:14px;border-left:4px solid var(--cyan)">
        <div class="detail-title-row">
            <div class="detail-avatar"><i class="bi bi-shop"></i></div>
            <div style="flex:1;min-width:0">
                <div class="detail-name">{{ $visit->customer_name }}</div>
                <div class="chip-row">
                    <span class="chip"><i class="bi bi-tag"></i> {{ $visit->source_label }}</span>
                    @if($visit->customer_id)
                        <span class="chip"><i class="bi bi-upc-scan"></i> {{ $visit->customer_id }}</span>
                    @endif
                </div>
            </div>
            @if($visit->is_cancelled)
                <span class="badge-soft" style="background:#fee2e2;color:#b91c1c">Dibatalkan</span>
            @elseif($visit->customer_source === \App\Models\VlVisit::SOURCE_MANUAL)
                @if($visit->prospect && $visit->prospect->status === \App\Models\AoFastProspect::STATUS_DIAJUKAN)
                    <span class="badge-soft b-ok">Diajukan</span>
                @else
                    <span class="badge-soft b-draft">Draft AO</span>
                @endif
            @else
                <span class="badge-soft b-ok">Tersimpan</span>
            @endif
        </div>
    </div>

    @if($visit->photos->count())
        <div class="section-head">
            <span class="t">Foto kunjungan</span>
            <span class="n">{{ $visit->photos->count() }} foto</span>
        </div>
        <div class="hero-gallery {{ $visit->photos->count() === 1 ? 'single' : '' }}">
            @foreach($visit->photos as $photo)
                <a class="hero-photo" href="{{ $photo->url }}" target="_blank" rel="noopener">
                    <span class="ph"><i class="bi bi-image"></i> Foto tidak dapat dimuat</span>
                    <img src="{{ $photo->url }}" alt="Foto kunjungan {{ $loop->iteration }}"
                         loading="lazy" onerror="this.style.display='none'">
                    <span class="count">{{ $loop->iteration }}/{{ $visit->photos->count() }}</span>
                    <span class="zoom"><i class="bi bi-arrows-fullscreen"></i></span>
                </a>
            @endforeach
        </div>
    @endif

    <div class="section-head">
        <span class="t">Keterangan</span>
    </div>
    <div class="card note-card" style="padding:13px 14px">
        <i class="bi bi-chat-left-text"></i>
        <div class="txt">{{ $visit->note ?: 'Tidak ada keterangan.' }}</div>
    </div>

    @if($visit->gps_latitude && $visit->gps_longitude)
        <div class="section-head">
            <span class="t">Lokasi</span>
        </div>
        <a class="card gps-row" href="https://www.google.com/maps?q={{ $visit->gps_latitude }},{{ $visit->gps_longitude }}"
           target="_blank" rel="noopener">
            <span class="ic"><i class="bi bi-geo-alt-fill"></i></span>
            <div style="flex:1;min-width:0">
                <div style="font-size:12px;font-weight:800;color:#166534">Titik kunjungan</div>
                <div class="tiny" style="color:#4d7c5f;margin-top:2px">
                    {{ $visit->gps_latitude }}, {{ $visit->gps_longitude }}
                    @if($visit->gps_accuracy) · ±{{ (int) $visit->gps_accuracy }} m @endif
                </div>
            </div>
            <i class="bi bi-box-arrow-up-right" style="color:#16a34a;font-size:14px"></i>
        </a>
    @endif

    @if($visit->customer_source === \App\Models\VlVisit::SOURCE_MANUAL)
        <div class="alert-soft alert-info" style="margin-top:16px">
            <i class="bi bi-info-circle me-1"></i>
            Laporan ini tampil di <strong>AO &rarr; Customer &rarr; Input Prospek</strong>.
            Setelah diverifikasi, ajukan ke MIS dari modul AO agar data customer ikut terbawa.
        </div>
    @endif

    <div class="action-stack">
        <a class="btn btn-primary" href="{{ route('visit.create') }}">
            <i class="bi bi-plus-lg"></i> Visit Lagi
        </a>
        <a class="btn btn-ghost" href="{{ route('visit.index') }}">
            <i class="bi bi-list-ul"></i> Lihat Daftar Visit
        </a>
    </div>

    @if($canCancel)
        <div style="margin-top:12px">
            <button type="button" class="btn btn-danger-soft" id="cancelBtn">
                <i class="bi bi-trash3"></i> Batalkan kunjungan
            </button>
            <div id="cancelConfirm" class="card"
                 style="display:none;padding:13px;margin-top:8px;background:#fef2f2;border-color:#fecaca">
                <div class="tiny" style="color:#b91c1c;line-height:1.6;margin-bottom:10px">
                    Draft prospek di AO ikut dibatalkan. Foto dan GPS tetap disimpan untuk audit.
                </div>
                <div style="display:flex;gap:8px">
                    <button type="button" class="btn btn-ghost" id="cancelNo"
                            style="padding:11px;font-size:13px">Jangan</button>
                    <button type="button" class="btn" id="cancelYes"
                            style="padding:11px;font-size:13px;background:#dc2626;color:#fff;box-shadow:none">
                        Ya, batalkan
                    </button>
                </div>
            </div>
            <form id="cancelForm" method="POST" action="{{ route('visit.cancel', $visit->id) }}" style="display:none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('cancelBtn');
    var box = document.getElementById('cancelConfirm');
    var form = document.getElementById('cancelForm');
    if (!btn || !box || !form) return;

    btn.addEventListener('click', function () {
        box.style.display = box.style.display === 'none' ? 'block' : 'none';
    });
    document.getElementById('cancelNo').addEventListener('click', function () {
        box.style.display = 'none';
    });
    document.getElementById('cancelYes').addEventListener('click', function () {
        btn.disabled = true;
        form.submit();
    });
})();
</script>
@endpush
