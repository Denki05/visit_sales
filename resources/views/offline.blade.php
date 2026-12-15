@extends('layouts.app')

@section('title', 'Tidak Ada Koneksi - Mobile Visit')

@php
    // Halaman ini dirender service worker saat offline, tanpa session.
    View::startSection('hide-nav');
    View::stopSection();
@endphp

@section('content')
<div class="page" style="display:flex;align-items:center;justify-content:center;min-height:100vh">
    <div style="text-align:center;max-width:320px">
        <div style="width:76px;height:76px;border-radius:22px;background:#e0f2fe;color:#0891b2;
                    display:flex;align-items:center;justify-content:center;font-size:34px;margin:0 auto 18px">
            <i class="bi bi-wifi-off"></i>
        </div>
        <h1 style="font-size:18px;font-weight:800;margin:0 0 8px">Tidak Ada Koneksi</h1>
        <p style="font-size:13px;color:#64748b;line-height:1.6;margin:0 0 20px">
            Aplikasi butuh koneksi internet untuk memuat data kunjungan.
            Periksa jaringan Anda, lalu coba lagi.
        </p>
        <a href="{{ route('home') }}" class="btn btn-primary">
            <i class="bi bi-arrow-clockwise"></i> Coba Lagi
        </a>
    </div>
</div>
@endsection
