@extends('layouts.app')

@section('title', 'Beranda — Visit Light')

@section('content')
<div class="page">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 2px 16px">
        <div>
            <h1 style="font-size:21px;font-weight:800;letter-spacing:-.4px;margin:0">
                Halo, {{ session('name') ?: session('username') }}
            </h1>
            <p class="tiny muted" style="margin:4px 0 0">{{ $todayLabel ?? now()->format('d/m/Y') }}</p>
        </div>
        <div style="width:44px;height:44px;border-radius:14px;background:linear-gradient(145deg,#0891b2,#22d3ee);
                    color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px">
            {{ strtoupper(substr(session('name') ?: session('username'), 0, 1)) }}
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:18px">
        <div style="padding:15px;border-radius:15px;background:linear-gradient(145deg,#0891b2,#0e7490);color:#fff">
            <div style="font-size:26px;font-weight:800;letter-spacing:-.6px;line-height:1">{{ $today }}</div>
            <div class="tiny" style="color:#bae6fd;margin-top:7px;font-weight:600">Visit hari ini</div>
        </div>
        <div class="card" style="padding:15px">
            <div style="font-size:26px;font-weight:800;letter-spacing:-.6px;line-height:1">{{ $month }}</div>
            <div class="tiny muted" style="margin-top:7px;font-weight:600">Visit bulan ini</div>
        </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;margin:2px 4px 10px">
        <h2 style="font-size:13.5px;font-weight:800;margin:0">Visit terakhir</h2>
        <a class="tiny" style="font-weight:700" href="{{ route('visit.index') }}">Lihat semua</a>
    </div>

    @forelse($recent as $visit)
        @include('partials.visit-card', ['visit' => $visit])
    @empty
        <div class="card empty">
            <i class="bi bi-geo-alt"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Belum ada kunjungan</div>
            <div class="tiny">Mulai dengan menekan tombol + di kanan bawah.</div>
        </div>
    @endforelse
</div>

<a class="fab" href="{{ route('visit.create') }}" aria-label="Visit baru">
    <i class="bi bi-plus-lg"></i>
</a>
@endsection
