@extends('layouts.app')

@section('title', 'Daftar Kunjungan — Mobile Visit')

@push('head')
<style>
    .seg-4 a{font-size:11.5px;padding:6px 4px;line-height:1.25}
</style>
@endpush

@section('content')
<div class="topbar">
    <div>
        <h1>Kunjungan</h1>
        <div class="sub">{{ $visits->total() }} kunjungan</div>
    </div>
</div>

<div class="page" style="padding-top:0">
    <form method="GET" action="{{ route('visit.index') }}">
        <div class="search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="{{ $q }}" aria-label="Cari nama toko atau keterangan" placeholder="Cari nama toko atau keterangan...">
            <input type="hidden" name="status" value="{{ $status }}">
            @if($q !== '')
                <a href="{{ route('visit.index', ['status' => $status]) }}" class="clear" aria-label="Hapus pencarian"><i class="bi bi-x-circle"></i></a>
            @endif
        </div>
        <div class="seg seg-4">
            <a class="{{ $status === 'all' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'all', 'q' => $q]) }}" {{ $status === 'all' ? 'aria-current=page' : '' }}>Semua</a>
            <a class="{{ $status === 'existing' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'existing', 'q' => $q]) }}" {{ $status === 'existing' ? 'aria-current=page' : '' }}>Terdaftar</a>
            <a class="{{ $status === 'prospect' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'prospect', 'q' => $q]) }}" {{ $status === 'prospect' ? 'aria-current=page' : '' }}>Prospek</a>
            <a class="{{ $status === 'draft' ? 'on' : '' }}" href="{{ route('visit.index', ['status' => 'draft', 'q' => $q]) }}" {{ $status === 'draft' ? 'aria-current=page' : '' }}>Calon Prospek</a>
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
            <div style="font-weight:700;color:#475569;margin-bottom:4px">{{ $q !== '' || $status !== 'all' ? 'Tidak ada hasil' : 'Belum ada kunjungan' }}</div>
            <div class="tiny">{{ $q !== '' || $status !== 'all' ? 'Coba ubah pencarian atau filter.' : 'Kunjungan yang Anda simpan akan muncul di sini.' }}</div>
        </div>
    @endforelse

    <div class="pagination-wrap">{{ $visits->links('partials.pagination') }}</div>
</div>

<a class="fab" href="{{ route('visit.create', ['ref' => 'visits']) }}" aria-label="Catat kunjungan baru">
    <i class="bi bi-plus-lg"></i>
</a>
@endsection
