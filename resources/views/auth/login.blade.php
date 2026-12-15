@extends('layouts.app')

@section('title', 'Masuk — Mobile Visit')

@push('head')
<style>
    .float-field{margin-bottom:14px}
    .float-wrap{position:relative}
    .float-field .input{height:58px;padding:22px 14px 7px;font-size:15px}
    .float-field .float-wrap.has-toggle .input{padding-right:48px}
    .float-field label{
        position:absolute;left:15px;top:50%;transform:translateY(-50%);
        margin:0;padding:0 2px;font-size:14px;font-weight:500;color:#94a3b8;
        pointer-events:none;transition:all .15s ease;
    }
    .float-field .input:focus + label,
    .float-field .input:not(:placeholder-shown) + label,
    .float-field .input:-webkit-autofill + label{
        top:9px;transform:none;font-size:10px;font-weight:800;
        letter-spacing:.35px;text-transform:uppercase;color:var(--cyan-dark);
    }
</style>
@endpush

@section('content')
<div class="page" style="min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding-top:34px">
    <div style="text-align:center;padding:0 12px 22px">
        <div style="width:76px;height:76px;border-radius:22px;margin:0 auto 18px;
                    background:linear-gradient(145deg,#0891b2,#0e7490);display:flex;align-items:center;
                    justify-content:center;color:#fff;font-size:36px;box-shadow:0 14px 30px rgba(8,145,178,.35)">
            <i class="bi bi-geo-alt-fill"></i>
        </div>
        <h1 style="font-size:23px;font-weight:800;letter-spacing:-.5px;margin:0">Mobile Visit</h1>
        <div class="tiny muted" style="margin-top:6px">Gunakan akun AO atau APM Anda.</div>
    </div>

    @if($errors->any())
        <div class="alert-soft alert-err">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <div class="field float-field">
            <div class="float-wrap">
                <input class="input" type="text" name="username" id="username"
                       value="{{ old('username') }}" placeholder=" " required autofocus autocomplete="username">
                <label for="username">Username / Email</label>
            </div>
        </div>
        <div class="field float-field">
            <div class="float-wrap has-toggle">
                <input class="input" type="password" name="password" id="password"
                       placeholder=" " required autocomplete="current-password">
                <label for="password">Password</label>
                <button type="button" id="togglePass" aria-label="Tampilkan password" aria-pressed="false"
                        style="position:absolute;right:4px;top:50%;transform:translateY(-50%);
                               border:0;background:none;color:#64748b;font-size:17px;width:44px;height:44px">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <button class="btn btn-primary" type="submit" style="margin-top:6px">
            <i class="bi bi-box-arrow-in-right"></i> Masuk
        </button>
    </form>

    <p class="tiny" style="text-align:center;color:#94a3b8;margin-top:28px">
        Mobile Visit 1.0 · password tidak disimpan di perangkat ini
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
            this.setAttribute('aria-label', 'Sembunyikan password');
            this.setAttribute('aria-pressed', 'true');
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
            this.setAttribute('aria-label', 'Tampilkan password');
            this.setAttribute('aria-pressed', 'false');
        }
    });
</script>
@endpush
