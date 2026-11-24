@extends('layouts.app')

@section('title', 'Masuk — Visit Light')

@section('content')
<div class="page" style="min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding-top:34px">
    <div style="text-align:center;padding:0 12px 22px">
        <div style="width:76px;height:76px;border-radius:22px;margin:0 auto 18px;
                    background:linear-gradient(145deg,#0891b2,#0e7490);display:flex;align-items:center;
                    justify-content:center;color:#fff;font-size:36px;box-shadow:0 14px 30px rgba(8,145,178,.35)">
            <i class="bi bi-geo-alt-fill"></i>
        </div>
        <h1 style="font-size:23px;font-weight:800;letter-spacing:-.5px;margin:0 0 6px">Visit Light</h1>
        <p class="tiny muted" style="margin:0;line-height:1.6">
            Input kunjungan cepat untuk AO.<br>Gunakan akun AO Anda.
        </p>
    </div>

    @if($errors->any())
        <div class="alert-soft alert-err">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <div class="field">
            <label for="username">Username</label>
            <input class="input" type="text" name="username" id="username"
                   value="{{ old('username') }}" placeholder="Username AO" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div style="position:relative">
                <input class="input" type="password" name="password" id="password"
                       placeholder="Password" required autocomplete="current-password" style="padding-right:48px">
                <button type="button" id="togglePass"
                        style="position:absolute;right:12px;top:50%;transform:translateY(-50%);
                               border:0;background:none;color:#94a3b8;font-size:17px;padding:4px">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <button class="btn btn-primary" type="submit" style="margin-top:6px">
            <i class="bi bi-box-arrow-in-right"></i> Masuk
        </button>
    </form>

    <p class="tiny muted" style="text-align:center;line-height:1.7;margin-top:18px">
        Akun diverifikasi langsung ke server user.<br>Tidak perlu daftar akun baru.
    </p>

    <p class="tiny" style="text-align:center;color:#94a3b8;margin-top:28px">
        Visit Light 1.0 · tidak menyimpan password
    </p>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('togglePass').addEventListener('click', function () {
        var input = document.getElementById('password');
        var icon = this.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    });
</script>
@endpush
