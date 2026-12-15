@extends('layouts.app')

@section('title', 'Beranda — Mobile Visit')

@push('head')
<style>
    .home-stat{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);
        border-radius:999px;padding:8px 13px;margin-bottom:14px;font-size:12.5px;font-weight:700;color:#475569}
    .home-stat i{color:var(--cyan);font-size:15px}
    .home-stat strong{font-size:15px;font-weight:800;color:var(--cyan-dark)}
    .home-route{padding:15px;margin-bottom:10px;border:1.5px solid var(--cyan);background:#f0fdff;border-radius:16px}
    .home-route .head{display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap}
    .home-route .lbl{font-size:11.5px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;color:var(--cyan-dark)}
    .home-route .prog{font-size:12px;font-weight:800;color:var(--cyan-dark)}
    .home-route .next-lbl{font-size:12px;color:var(--muted);margin-top:9px}
    .home-route .next-nm{font-size:17px;font-weight:800;line-height:1.3;margin-top:2px;overflow-wrap:anywhere}
    .home-route .btn{margin-top:12px}
    .home-helper{font-size:12px;color:var(--muted);line-height:1.5;margin:-2px 2px 8px;text-align:center}
    .home-links{text-align:center;margin-top:0}
    .home-links a{display:inline-flex;align-items:center;min-height:44px;padding:0 8px;
        font-size:12.5px;font-weight:700;color:var(--cyan-dark)}
    .home-gear{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:0 13px;
        border-radius:14px;background:#fff;border:1px solid var(--line);color:#475569;
        font-size:12.5px;font-weight:700;white-space:nowrap}
    .home-gear i{font-size:15px;color:var(--cyan-dark)}
    .chart-card{padding:14px 12px 10px}
    .chart-bars{display:flex;align-items:flex-end;gap:6px;height:104px}
    .chart-col{flex:1;display:flex;flex-direction:column;align-items:center;height:100%;min-width:0}
    .chart-num{font-size:10.5px;font-weight:800;color:#475569;margin-bottom:4px;line-height:1}
    .chart-track{flex:1;width:100%;display:flex;align-items:flex-end;justify-content:center}
    .chart-bar{width:100%;max-width:26px;border-radius:7px 7px 3px 3px;background:#bae6fd}
    .chart-bar.today{background:linear-gradient(180deg,#22d3ee,#0891b2)}
    .chart-day{font-size:10.5px;font-weight:700;color:var(--muted);margin-top:6px}
    .chart-day.today{color:var(--cyan-dark);font-weight:800}
    .last-visit{display:flex;flex-direction:row;align-items:center;gap:11px;padding:11px 13px}
    .last-visit .ic{width:36px;height:36px;border-radius:11px;flex:0 0 36px;background:var(--cyan-soft);
        color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:16px}
    .last-visit .t{font-size:13px;font-weight:800;line-height:1.3;overflow-wrap:anywhere}
    .last-visit .s{font-size:11.5px;color:var(--muted);margin-top:2px}
    .last-visit .ch{margin-left:auto;color:#cbd5e1;font-size:13px}
</style>
@endpush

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
                @if($isApm)
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;
                                 background:#fef3c7;color:#92400e;
                                 font-size:11px;font-weight:800;letter-spacing:.4px;text-transform:uppercase">
                        <i class="bi bi-person-badge"></i>
                        {{ \App\Support\AccountType::label() }}
                    </span>
                    @if(session('account_role'))
                        <span class="tiny muted">{{ session('account_role_label') ?: ucfirst(session('account_role')) }}</span>
                    @endif
                @endif
                <span class="tiny muted">{{ $todayLabel ?? now()->format('d/m/Y') }}</span>
            </div>
        </div>
        @if($isApm)
            <div style="width:44px;height:44px;border-radius:14px;background:linear-gradient(145deg,#0891b2,#22d3ee);
                        color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px">
                {{ strtoupper(substr(session('name') ?: session('username'), 0, 1)) }}
            </div>
        @else
            <a href="{{ route('place.index') }}" aria-label="Pengaturan"
               class="home-gear">
                <i class="bi bi-gear"></i><span>Pengaturan</span>
            </a>
        @endif
    </div>

    @if(!$isApm)
    <div class="home-stat">
        <i class="bi bi-check2-circle"></i>
        <span><strong>{{ $today }}</strong> kunjungan hari ini</span>
    </div>
    @endif

    @if(!$isApm)
    @if($plan)
        <div class="home-route">
            <div class="head">
                <span class="lbl">Rute hari ini</span>
                <span class="prog">{{ $planDone }} dari {{ $planTotal }} toko dikunjungi</span>
            </div>
            @if($planNext)
                <div class="next-lbl">Toko berikutnya</div>
                <div class="next-nm">{{ $planNext->customer_name }}</div>
                @if($planNext->isProspect())
                    <a class="btn btn-primary"
                       href="{{ route('visit.manual', ['nama' => $planNext->customer_name, 'alamat' => $planNext->address, 'plan_item_id' => $planNext->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">
                        <i class="bi bi-check2-circle"></i>
                        {{ $planDone > 0 ? 'Lanjut ke' : 'Mulai dari' }} {{ $planNext->customer_name }}
                    </a>
                @else
                    <a class="btn btn-primary"
                       href="{{ route('visit.form', ['customer_id' => $planNext->customer_id, 'customer_name' => $planNext->customer_name, 'source' => 'existing', 'plan_item_id' => $planNext->id, 'plan_id' => $plan->id, 'visit_mode' => $plan->mode, 'is_extra' => 0]) }}">
                        <i class="bi bi-check2-circle"></i>
                        {{ $planDone > 0 ? 'Lanjut ke' : 'Mulai dari' }} {{ $planNext->customer_name }}
                    </a>
                @endif
            @else
                <div class="next-nm" style="margin-top:9px">
                    {{ $planDone >= $planTotal ? 'Semua toko di rute hari ini sudah dikunjungi.' : 'Tidak ada toko yang menunggu di rute ini.' }}
                </div>
                <a class="btn btn-ghost" href="{{ route('plan.show', $plan->id) }}" style="margin-top:12px">
                    <i class="bi bi-list-check"></i> Buka rute
                </a>
            @endif
        </div>
        <a class="btn btn-soft" href="{{ route('visit.create', ['ref' => 'home']) }}" style="padding:13px;font-size:13.5px">
            <i class="bi bi-plus-lg"></i> Catat toko lain
        </a>
        <div class="home-helper">Untuk toko yang tidak ada di rute hari ini.</div>
        <div class="home-links">
            <a href="{{ route('plan.index') }}">Semua rute</a>
        </div>
    @else
        <div class="ask">Mau ke toko hari ini?</div>
        <div class="asksub">Pilih salah satu. Rute diatur otomatis dari lokasi Anda.</div>

        <a class="big primary" href="{{ route('plan.new') }}">
            <span class="ic"><i class="bi bi-signpost-split"></i></span>
            <span>
                <span class="t">Buat Rute</span>
                <span class="s">Kunjungi beberapa toko berurutan</span>
            </span>
            <i class="bi bi-chevron-right ch"></i>
        </a>

        <a class="big" href="{{ route('visit.create', ['ref' => 'home']) }}">
            <span class="ic"><i class="bi bi-shop"></i></span>
            <span>
                <span class="t">Catat Kunjungan</span>
                <span class="s">Satu toko saja, langsung catat</span>
            </span>
            <i class="bi bi-chevron-right ch"></i>
        </a>

        <div class="home-links">
            <a href="{{ route('plan.index') }}">Semua rute</a>
        </div>
    @endif
    @else
        <div class="card" style="padding:16px;margin-bottom:14px;border:1.5px solid #fde68a;background:#fffbeb">
            <div style="display:flex;align-items:center;gap:9px;font-size:13.5px;font-weight:800;color:#92400e">
                <i class="bi bi-person-badge" style="font-size:18px"></i>
                Pencatatan kunjungan belum tersedia untuk akun APM
            </div>
            <div class="tiny" style="color:#78350f;margin-top:7px;line-height:1.6">
                Akun APM Anda sudah berhasil masuk. Untuk mencatat kunjungan, gunakan akun AO.
                Hubungi admin bila perlu bantuan.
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
    <div class="section-head">
        <span class="t">Kunjungan 7 hari</span>
        <span class="n">{{ $month }} kunjungan bulan ini</span>
    </div>
    <div class="card chart-card">
        <div class="chart-bars" role="img"
             aria-label="Jumlah kunjungan {{ collect($chart)->sum('count') }} dalam 7 hari terakhir">
            @foreach($chart as $day)
                <div class="chart-col">
                    <div class="chart-num">{{ $day['count'] }}</div>
                    <div class="chart-track">
                        <div class="chart-bar {{ $day['today'] ? 'today' : '' }}"
                             style="height:{{ $day['count'] ? max(8, (int) round($day['count'] / $chartMax * 100)) : 4 }}%"></div>
                    </div>
                    <div class="chart-day {{ $day['today'] ? 'today' : '' }}">{{ $day['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    @if($recent)
        <a class="card last-visit" href="{{ route('visit.show', ['id' => $recent->id, 'ref' => 'home']) }}">
            <span class="ic"><i class="bi bi-clock-history"></i></span>
            <div style="flex:1;min-width:0">
                <div class="t">Terakhir: {{ $recent->customer_name }}</div>
                <div class="s">{{ $recent->visit_date_label }} · {{ $recent->source_label }}</div>
            </div>
            <i class="bi bi-chevron-right ch"></i>
        </a>
    @else
        <div class="card last-visit">
            <span class="ic"><i class="bi bi-geo-alt"></i></span>
            <div style="flex:1;min-width:0">
                <div class="t">Belum ada kunjungan</div>
                <div class="s">Kunjungan yang Anda catat akan muncul di sini.</div>
            </div>
        </div>
    @endif

    <div class="home-links">
        <a href="{{ route('visit.index') }}">Semua kunjungan</a>
    </div>
    @endif
</div>
@endsection
