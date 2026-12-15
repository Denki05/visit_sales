@extends('layouts.app')

@section('title', 'Daftar Visit — Mobile Visit')

@section('content')
<div class="topbar">
    <div>
        <h1>Visit</h1>
        <div class="sub">{{ $visits->total() }} kunjungan tercatat</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <form method="GET" action="{{ route('visit.index') }}">
        <div class="search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari customer atau keterangan...">
            @if($q !== '')
                <a href="{{ route('visit.index') }}" class="muted"><i class="bi bi-x-circle"></i></a>
            @endif
        </div>
        <div class="seg">
            <a class="{{ $status === 'all' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'all', 'q' => $q]) }}">Semua</a>
            <a class="{{ $status === 'tersimpan' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'tersimpan', 'q' => $q]) }}">Tersimpan</a>
            <a class="{{ $status === 'draft' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'draft', 'q' => $q]) }}">Draft AO</a>
        </div>
    </form>

    @if(session('cancelled'))
        <div class="alert-soft alert-ok">
            <i class="bi bi-check-circle me-1"></i>{{ session('cancelled') }}
        </div>
    @endif

    @forelse($visits as $visit)
        @include('partials.visit-card', ['visit' => $visit])
    @empty
        <div class="card empty">
            <i class="bi bi-inbox"></i>
            <div style="font-weight:700;color:#475569;margin-bottom:4px">Belum ada data</div>
            <div class="tiny">Kunjungan yang Anda simpan akan muncul di sini.</div>
        </div>
    @endforelse

    <div class="pagination-wrap">{{ $visits->links() }}</div>
</div>

<a class="fab" href="{{ route('visit.create') }}" aria-label="Visit baru">
    <i class="bi bi-plus-lg"></i>
</a>
@endsection
