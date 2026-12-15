@extends('layouts.app')

@section('title', 'Calon Prospek — Mobile Visit')
@section('hide-nav', true)

@push('head')
<link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
<style>
    .select2-container{width:100%!important}
    .select2-container--default .select2-selection--single{
        height:48px;border:1px solid var(--line);border-radius:13px;padding:8px 12px;background:#fff;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered{
        line-height:30px;padding-left:0;font-size:15px;color:var(--ink);
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow{top:11px;right:8px}
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single{
        border-color:var(--cyan);box-shadow:0 0 0 3px rgba(8,145,178,.12);
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder{color:#94a3b8}
    .select2-dropdown{border-color:var(--line);border-radius:12px}
    .select2-search__field{font-size:15px!important;padding:8px!important;border-radius:8px!important}
    .step-title{font-size:14px;font-weight:800;margin:0 0 10px}
</style>
@endpush

@section('content')
@php
    $planId = $planId ?? null;
    $backUrl = $planId
        ? route('plan.show', $planId)
        : route('visit.create', ($visitRef ?? null) ? ['ref' => $visitRef] : []);
@endphp
<div class="topbar">
    <a class="back" href="{{ $backUrl }}" aria-label="{{ $planId ? 'Kembali ke rute' : 'Kembali ke pilih toko' }}"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1>Calon Prospek</h1>
        <div class="sub">Isi data toko, foto, dan catatan kunjungan</div>
    </div>
</div>

<form method="POST" action="{{ route('visit.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="mode" value="manual">
    <input type="hidden" name="plan_item_id" value="{{ $planItemId ?? 0 }}">
    <input type="hidden" name="plan_id" value="{{ $planId }}">
    <input type="hidden" name="is_extra" value="{{ !empty($isExtra) ? 1 : 0 }}">
    <input type="hidden" name="visit_mode" value="{{ $visitMode ?? 'cepat' }}">
    <input type="hidden" name="ref" value="{{ $visitRef ?? '' }}">

    <div class="page has-sticky" style="padding-top:0">
        @if(isset($errors) && $errors->any())
            <div class="alert-soft alert-err">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="alert-soft alert-info">
            <i class="bi bi-info-circle me-1"></i>
            Data toko baru disimpan sebagai <strong>calon prospek</strong> untuk ditindaklanjuti tim AO.
        </div>

        <h2 class="step-title">Data toko</h2>
        <div class="field">
            <label for="nama">Nama PIC (penanggung jawab) <span style="color:#dc2626">*</span></label>
            <input class="input" type="text" name="nama" id="nama" value="{{ old('nama') }}"
                   placeholder="Nama penanggung jawab" required maxlength="255">
        </div>

        <div class="field">
            <label for="perusahaan">Nama toko / perusahaan <span style="color:#dc2626">*</span></label>
            <input class="input" type="text" name="perusahaan" id="perusahaan" value="{{ old('perusahaan', $prefillName ?? '') }}"
                   placeholder="Nama toko" required maxlength="255">
        </div>

        <div class="field">
            <label for="phone">No. HP <span style="color:#dc2626">*</span></label>
            <input class="input" type="tel" name="phone" id="phone" value="{{ old('phone') }}"
                   placeholder="08xx" required minlength="9" maxlength="20" inputmode="tel">
        </div>

        <div class="alert-soft alert-err" id="wilayahError" role="alert" style="display:none"></div>

        <div class="field">
            <label for="provinsi">Provinsi <span style="color:#dc2626">*</span></label>
            <select class="input" name="provinsi" id="provinsi" required>
                <option value="">Pilih provinsi</option>
            </select>
        </div>

        <div class="field">
            <label for="kota">Kota / Kabupaten <span style="color:#dc2626">*</span></label>
            <select class="input" name="kota" id="kota" required disabled>
                <option value="">Pilih provinsi dulu</option>
            </select>
        </div>

        <div class="field">
            <label for="alamat">Alamat <span class="muted" style="font-weight:500">(opsional)</span></label>
            <input class="input" type="text" name="alamat" id="alamat" value="{{ old('alamat', $prefillAddress ?? '') }}"
                   placeholder="Jalan, nomor, kelurahan" maxlength="255">
        </div>

        <div class="divider"></div>
        <h2 class="step-title">Foto dan catatan kunjungan</h2>

        @include('partials.capture-fields', ['gpsAuto' => ($visitMode ?? 'cepat') !== 'cepat'])
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit">
            <i class="bi bi-save2"></i> Simpan Kunjungan
        </button>
    </div>
</form>

@include('partials.done-screen')
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script>
(function () {
    var OLD_PROV = @json(old('provinsi', ''));
    var OLD_CITY = @json(old('kota', ''));
    var restoreCity = OLD_CITY !== '';
    var errBox = document.getElementById('wilayahError');

    var $prov = window.jQuery('#provinsi');
    var $kota = window.jQuery('#kota');
    var cityTimer = null;

    function showError(message) {
        errBox.textContent = message;
        errBox.style.display = 'block';
    }

    function clearError() {
        errBox.style.display = 'none';
        errBox.textContent = '';
    }

    $prov.select2({ placeholder: 'Pilih provinsi', width: '100%' });
    $kota.select2({ placeholder: 'Pilih provinsi dulu', width: '100%' });

    function resetCity(message, disabled) {
        $kota.html('<option value="">' + message + '</option>')
            .prop('disabled', !!disabled)
            .trigger('change.select2');
    }

    fetch('{{ route('wilayah', ['level' => 'provinsi']) }}', { headers: { 'Accept': 'application/json' } })
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function (body) {
            var rows = (body && body.data) ? body.data : [];
            var html = '<option value="">Pilih provinsi</option>';

            rows.forEach(function (p) {
                html += '<option value="' + p.name.replace(/"/g, '&quot;') + '" data-id="' + p.id + '">' +
                    p.name + '</option>';
            });

            $prov.html(html).trigger('change.select2');

            if (OLD_PROV !== '' && $prov.find('option[value="' + OLD_PROV.replace(/"/g, '\\"') + '"]').length) {
                $prov.val(OLD_PROV).trigger('change');
            }
        })
        .catch(function () {
            resetCity('Gagal memuat provinsi, muat ulang halaman', true);
            showError('Daftar provinsi gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
        });

    $prov.on('change', function () {
        var selected = $prov.find('option:selected');
        var provinceId = selected.data('id') || '';
        var provinceName = $prov.val();

        clearTimeout(cityTimer);
        clearError();

        if (!provinceId) {
            resetCity('Pilih provinsi dulu', true);
            return;
        }

        resetCity('Memuat kota...', true);

        cityTimer = setTimeout(function () {
            fetch('{{ url('/wilayah/kota') }}/' + encodeURIComponent(provinceId), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (body) {
                    var rows = (body && body.data) ? body.data : [];
                    var html = '<option value="">Pilih kota / kabupaten</option>';

                    rows.forEach(function (c) {
                        html += '<option value="' + c.name.replace(/"/g, '&quot;') + '">' + c.name + '</option>';
                    });

                    $kota.html(html).prop('disabled', false);

                    if (restoreCity && provinceName === OLD_PROV) {
                        $kota.val(OLD_CITY);
                        restoreCity = false;
                    }

                    $kota.trigger('change.select2');
                })
                .catch(function () {
                    resetCity('Gagal memuat kota, coba pilih ulang provinsi', true);
                    showError('Daftar kota gagal dimuat. Periksa koneksi lalu pilih ulang provinsi.');
                });
        }, 150);
    });
})();
</script>
@endpush
