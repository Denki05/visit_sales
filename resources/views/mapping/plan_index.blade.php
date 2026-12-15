@extends('layouts.app')

@section('title', 'Rute — Mobile Visit')

@push('head')
<style>
    .pl-tile{width:46px;height:46px;border-radius:13px;flex:0 0 46px;background:#e0f2fe;color:#0e7490;
        display:flex;align-items:center;justify-content:center;font-size:18px}
    .list-item.done .pl-tile{background:#f1f5f9;color:#94a3b8}
    .pl-track{height:5px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin-top:8px}
    .pl-track span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#22d3ee,#0891b2)}
    .list-item.done .pl-track span{background:#cbd5e1}
    .pl-prog{font-size:11.5px;color:var(--muted);margin-top:5px}
</style>
@endpush

@section('content')
<div class="topbar">
    @if(!empty($backUrl))
        <a class="back" href="{{ $backUrl }}" aria-label="{{ $backLabel }}"><i class="bi bi-arrow-left"></i></a>
    @endif
    <div>
        <h1>Rute</h1>
        <div class="sub">{{ $plans->count() }} rute tercatat</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <a class="btn btn-primary" href="{{ route('plan.new', ['ref' => 'plans']) }}" style="margin-bottom:14px">
        <i class="bi bi-plus-lg"></i> Buat Rute
    </a>

    @forelse($plans as $plan)
        @php
            $total = $plan->items->count();
            $done = $plan->items->where('status', 'visited')->count();
            $active = $plan->status === 'active';
        @endphp
        <a class="card list-item {{ $active ? '' : 'done' }}"
           href="{{ route('plan.show', ['id' => $plan->id, 'ref' => 'plans']) }}">
            <div class="pl-tile"><i class="bi bi-signpost-split"></i></div>
            <div class="li-body">
                <div class="li-top">
                    <div class="li-title">{{ $plan->plan_date_label }}</div>
                    <span class="badge-soft {{ $active ? 'b-info' : 'b-ok' }}">{{ $active ? 'Aktif' : 'Selesai' }}</span>
                </div>
                <div class="li-meta"><i class="bi bi-geo"></i> Mulai dari {{ $plan->start_label }}</div>
                <div class="pl-track">
                    <span style="width:{{ $total ? (int) round($done / $total * 100) : 0 }}%"></span>
                </div>
                <div class="pl-prog">{{ $done }} dari {{ $total }} toko dikunjungi</div>
            </div>
            <div class="chev"><i class="bi bi-chevron-right"></i></div>
        </a>
    @empty
        <div class="card empty">
            <i class="bi bi-signpost"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Belum ada rute</div>
            <div class="tiny">Rute yang Anda buat akan muncul di sini.</div>
        </div>
    @endforelse
</div>
@endsection
