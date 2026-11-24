@extends('layouts.app')

@section('title', 'Visit Baru — Visit Light')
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
            @include('partials.capture-fields')
        </div>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit">
            <i class="bi bi-cloud-arrow-up"></i> Simpan Visit
        </button>
    </div>
</form>
@endsection
