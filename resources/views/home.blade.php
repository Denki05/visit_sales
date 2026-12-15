@extends('layouts.app')

@section('title', 'Beranda — Mobile Visit')

@section('content')
<div class="page">
    @php($isApm = \App\Support\AccountType::isApm())
    @if(session('apm_notice'))
        <div class="alert-soft alert-info" style="margin-bottom:12px">
            <i class="bi bi-info-circle me-1"></i>{{ session('apm_notice') }}
        </div>
    @endif
    <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 2px 16px">
        <div>
            <h1 style="font-size:21px;font-weight:800;letter-spacing:-.4px;margin:0">
                Halo, {{ session('name') ?: session('username') }}
            </h1>
            <div style="display:flex;align-items:center;gap:7px;margin-top:6px;flex-wrap:wrap">
                <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;
                             background:{{ $isApm ? '#fef3c7' : '#e0f2fe' }};color:{{ $isApm ? '#92400e' : '#075985' }};
                             font-size:10px;font-weight:800;letter-spacing:.4px;text-transform:uppercase">
                    <i class="bi {{ $isApm ? 'bi-person-badge' : 'bi-briefcase' }}"></i>
                    {{ \App\Support\AccountType::label() }}
                </span>
                @if($isApm && session('account_role'))
                    <span class="tiny muted">{{ session('account_role_label') ?: ucfirst(session('account_role')) }}</span>
                @endif
                <span class="tiny muted">{{ $todayLabel ?? now()->format('d/m/Y') }}</span>
            </div>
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

    @if(!$isApm)
    @if($plan)
        <div class="card" style="padding:15px;margin-bottom:14px;border:1.5px solid var(--cyan);background:#f0fdff">
            <div style="display:flex;justify-content:space-between;align-items:baseline">
                <div style="font-size:10.5px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;color:var(--cyan-dark)">
                    Rute hari ini
                </div>
                <div class="tiny" style="font-weight:800;color:var(--cyan-dark)">{{ $planDone }}/{{ $planTotal }}</div>
            </div>
            <div style="font-size:16px;font-weight:800;margin-top:6px;line-height:1.3">
                {{ $planNext ? $planNext->customer_name : 'Semua toko sudah dikunjungi' }}
            </div>
            <div class="tiny muted" style="margin-top:3px">
                {{ $planNext ? 'Toko berikutnya · urutan ' . $planNext->position : 'Tekan buka rute untuk menutup hari ini' }}
            </div>
            <a class="btn btn-primary" href="{{ route('plan.show', $plan->id) }}" style="margin-top:12px">
                <i class="bi bi-signpost-split"></i> Lanjutkan Rute
            </a>
        </div>
    @else
        <div class="ask" style="font-size:19px;font-weight:800;letter-spacing:-.4px;margin:6px 2px 4px">Mau visit hari ini?</div>
        <div class="asksub" style="font-size:12.5px;color:var(--muted);margin:0 2px 16px;line-height:1.5">
            Pilih salah satu. Sisanya kami yang atur.
        </div>

        <a class="big primary" href="{{ route('plan.new') }}">
            <span class="ic"><i class="bi bi-signpost-split"></i></span>
            <span>
                <span class="t">Mulai Rute</span>
                <span class="s">Kunjungi beberapa toko berurutan</span>
            </span>
            <i class="bi bi-chevron-right ch"></i>
        </a>

        <a class="big" href="{{ route('visit.create') }}">
            <span class="ic"><i class="bi bi-shop"></i></span>
            <span>
                <span class="t">Visit Sekarang</span>
                <span class="s">Satu toko saja, langsung catat</span>
            </span>
            <i class="bi bi-chevron-right ch"></i>
        </a>
    @endif
    @else
        <div class="card" style="padding:16px;margin-bottom:14px;border:1.5px solid #fde68a;background:#fffbeb">
            <div style="display:flex;align-items:center;gap:9px;font-size:13.5px;font-weight:800;color:#92400e">
                <i class="bi bi-person-badge" style="font-size:18px"></i>
                Akun APM aktif
            </div>
            <div class="tiny" style="color:#78350f;margin-top:7px;line-height:1.6">
                Login berhasil memakai akun APM. Pencatatan kunjungan untuk APM belum dibuka
                karena alur data ke modul APM masih menunggu keputusan.
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
                @csrf
                <button class="btn" type="submit" style="border:1px solid var(--line);background:#fff;color:#475569">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </button>
            </form>
        </div>
    @endif

    @if(!$isApm)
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
    @endif
</div>

@if(!$isApm)
<a class="fab" href="{{ route('visit.create') }}" aria-label="Visit baru">
    <i class="bi bi-plus-lg"></i>
</a>
@endif
@endsection
