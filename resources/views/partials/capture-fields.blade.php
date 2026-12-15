@php
    $oldNote = old('note');
    $gpsPrefill = $gpsPrefill ?? [];
    $preGpsLat = old('gps_latitude', $gpsPrefill['lat'] ?? '');
    $preGpsLng = old('gps_longitude', $gpsPrefill['lng'] ?? '');
    $preGpsAcc = old('gps_accuracy', $gpsPrefill['acc'] ?? '');
    $hasPrefill = ($preGpsLat !== '' && $preGpsLng !== '');
@endphp

<div class="field">
    <label>Foto kunjungan <span class="muted" style="font-weight:500">(wajib, 1–3 foto)</span></label>

    <input type="file" id="photoInput" name="photos[]" accept="image/*" multiple style="display:none">
    <input type="file" id="cameraInput" accept="image/*" capture="environment" style="display:none">
    <input type="file" id="galleryInput" accept="image/*" multiple style="display:none">

    <div class="photo-grid" id="photoGrid">
        <button type="button" class="photo-add" id="photoAdd">
            <i class="bi bi-camera"></i>
            Ambil Foto
        </button>
    </div>

    <button type="button" class="btn btn-ghost" id="galleryBtn"
            style="margin-top:8px;padding:11px;font-size:14px">
        <i class="bi bi-images"></i> Pilih dari Galeri
    </button>

    <p class="tiny muted" style="margin:7px 0 0">Tombol <b>Ambil Foto</b> memotret langsung. Foto otomatis diperkecil dan diberi nama toko, waktu, serta lokasi.</p>
    <p class="tiny" id="photoStatus" role="status" aria-live="polite" style="margin:6px 0 0;display:none"></p>
</div>

<div class="field">
    <label for="note">Keterangan singkat <span class="muted" style="font-weight:500">(opsional)</span></label>
    <textarea class="input" name="note" id="note" rows="3" maxlength="500"
              placeholder="Contoh: Toko buka, PIC ada. Minta kirim brosur dan cek harga kemasan 1 kg."
              style="min-height:96px;resize:vertical">{{ $oldNote }}</textarea>
    <div class="tiny muted" style="text-align:right;margin-top:5px"><span id="noteCount">{{ strlen((string) $oldNote) }}</span> / 500</div>
</div>

<input type="hidden" name="gps_latitude" id="gpsLat" value="{{ $preGpsLat }}">
<input type="hidden" name="gps_longitude" id="gpsLng" value="{{ $preGpsLng }}">
<input type="hidden" name="gps_accuracy" id="gpsAcc" value="{{ $preGpsAcc }}">
<input type="hidden" name="gps_samples" id="gpsSamples" value="{{ old('gps_samples') }}">
<input type="hidden" name="client_time_ms" id="clientTime" value="">
<input type="hidden" name="photo_meta" id="photoMeta" value="">

<div class="field" style="margin-top:14px">
    <label for="gpsEnable" style="display:flex;align-items:flex-start;gap:10px;cursor:{{ $hasPrefill ? 'default' : 'pointer' }};margin:0">
        <input type="checkbox" id="gpsEnable" data-auto="{{ !empty($gpsAuto ?? false) ? 1 : 0 }}" {{ !empty($gpsAuto ?? false) ? 'checked' : '' }}
               @if($hasPrefill) disabled @endif
               style="width:18px;height:18px;margin:2px 0 0;accent-color:var(--cyan);flex:0 0 18px">
        <span>
            <span style="display:block;font-size:13px;font-weight:700;color:#334155">Tandai lokasi kunjungan</span>
            <span class="tiny muted" style="display:block;margin-top:3px;font-weight:500">
                @if($hasPrefill)
                    Lokasi sudah diambil saat Konfirmasi Lokasi.
                @elseif(!empty($gpsAuto ?? false))
                    Disarankan. Lokasi dicek otomatis dengan lokasi toko.
                @else
                    Opsional. Centang saat berada di lokasi; biarkan kosong bila formulir diisi lebih dulu.
                @endif
            </span>
        </span>
    </label>
</div>

<div class="gps pending" id="gpsBox" style="display:none">
    <i class="bi bi-geo-alt ic"></i>
    <div style="flex:1">
        <div class="t" id="gpsTitle">Mengambil lokasi...</div>
        <div class="s" id="gpsSub">Izinkan akses lokasi untuk menandai lokasi kunjungan.</div>
    </div>
    <i class="bi bi-arrow-repeat" id="gpsSpin" style="color:#94a3b8"></i>
</div>
<div class="alert-soft alert-err" id="saveError" role="alert" style="display:none;margin-top:12px"></div>

@push('scripts')
<script>
(function () {
    var MAX_FILES = 3;
    var MAX_BYTES = 2 * 1024 * 1024;

    var input = document.getElementById('photoInput');
    var cameraInput = document.getElementById('cameraInput');
    var galleryInput = document.getElementById('galleryInput');
    var grid = document.getElementById('photoGrid');
    var addBtn = document.getElementById('photoAdd');
    var galleryBtn = document.getElementById('galleryBtn');
    var status = document.getElementById('photoStatus');
    var note = document.getElementById('note');
    var counter = document.getElementById('noteCount');
    var files = [];
    var photoMeta = new Map();
    var busy = false;
    var canRebuild = (function () {
        try { new DataTransfer(); return true; } catch (e) { return false; }
    })();

    function setStatus(message, isError) {
        if (!message) {
            status.style.display = 'none';
            status.textContent = '';
            return;
        }
        status.style.display = 'block';
        status.style.color = isError ? '#b91c1c' : '#475569';
        status.textContent = message;
    }

    function sync() {
        if (!canRebuild) return;
        var dt = new DataTransfer();
        files.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    function render() {
        Array.prototype.slice.call(grid.querySelectorAll('.slot')).forEach(function (n) { n.remove(); });

        files.forEach(function (file, index) {
            var slot = document.createElement('div');
            slot.className = 'photo-slot slot';

            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Foto ' + (index + 1);
            slot.appendChild(img);

            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'photo-del';
            del.setAttribute('aria-label', 'Hapus foto ' + (index + 1));
            del.innerHTML = '<i class="bi bi-x"></i>';
            del.addEventListener('click', function () {
                files.splice(index, 1);
                sync();
                render();
                setStatus('');
            });
            slot.appendChild(del);
            grid.insertBefore(slot, addBtn);
        });

        addBtn.style.display = files.length >= MAX_FILES ? 'none' : 'flex';
        if (galleryBtn) {
            galleryBtn.style.display = files.length >= MAX_FILES ? 'none' : 'flex';
        }
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Foto tidak bisa dibaca.')); };
            img.src = url;
        });
    }

    function toBlob(canvas, quality) {
        return new Promise(function (resolve) {
            canvas.toBlob(function (blob) { resolve(blob); }, 'image/jpeg', quality);
        });
    }

    // Kompres bertahap: turunkan kualitas dulu, lalu dimensi, sampai <= 2 MB.
    async function compress(file) {
        if (file.size <= MAX_BYTES && /^image\/jpe?g$/i.test(file.type)) {
            return file;
        }

        var img;
        try { img = await loadImage(file); } catch (e) { return null; }

        var maxSide = 1600;
        var quality = 0.82;
        var name = (file.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg';

        for (var attempt = 0; attempt < 7; attempt++) {
            var scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            var w = Math.max(1, Math.round(img.width * scale));
            var h = Math.max(1, Math.round(img.height * scale));

            var canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
            ctx.drawImage(img, 0, 0, w, h);

            var blob = await toBlob(canvas, quality);

            if (blob && blob.size <= MAX_BYTES) {
                return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
            }

            if (attempt < 2) {
                quality = Math.max(0.45, quality - 0.12);
            } else {
                maxSide = Math.max(900, Math.round(maxSide * 0.8));
                quality = 0.7;
            }
        }

        return null;
    }

    addBtn.addEventListener('click', function () {
        if (!busy) cameraInput.click();
    });

    if (galleryBtn) {
        galleryBtn.addEventListener('click', function () {
            if (!busy) galleryInput.click();
        });
    }

    cameraInput.addEventListener('change', function () {
        handlePicked(Array.prototype.slice.call(cameraInput.files || []), cameraInput);
    });

    galleryInput.addEventListener('change', function () {
        handlePicked(Array.prototype.slice.call(galleryInput.files || []), galleryInput);
    });

    async function handlePicked(picked, sourceInput) {
        if (busy) return;

        if (!picked.length) {
            sourceInput.value = '';
            return;
        }

        busy = true;
        addBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Memproses...';
        if (galleryBtn) {
            galleryBtn.disabled = true;
            galleryBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Memproses...';
        }
        setStatus('Memproses foto...');

        var rejected = 0;

        for (var i = 0; i < picked.length; i++) {
            if (files.length >= MAX_FILES) break;

            var file = picked[i];
            if (!file.type || file.type.indexOf('image/') !== 0) { rejected++; continue; }

            var originalModified = file.lastModified || Date.now();
            var ready = await compress(file);
            if (!ready) { rejected++; continue; }
            photoMeta.set(ready, {
                source: sourceInput === galleryInput ? 'gallery' : 'camera',
                age_min: Math.max(0, Math.round((Date.now() - originalModified) / 60000))
            });

            // Cegah duplikat saat user memilih foto yang sama dua kali.
            var dup = files.some(function (f) {
                return f.size === ready.size && f.name === ready.name && f.lastModified === ready.lastModified;
            });
            if (!dup) files.push(ready);
        }

        busy = false;
        addBtn.innerHTML = '<i class="bi bi-camera"></i> Ambil Foto';
        if (galleryBtn) {
            galleryBtn.disabled = false;
            galleryBtn.innerHTML = '<i class="bi bi-images"></i> Pilih dari Galeri';
        }

        sourceInput.value = '';
        sync();
        render();

        if (!canRebuild) {
            setStatus('Browser tidak mendukung pemrosesan foto. Gunakan Chrome/Safari versi terbaru.', true);
        } else if (rejected > 0) {
            setStatus(rejected + ' foto dilewati karena bukan gambar atau ukurannya tetap terlalu besar.', true);
        } else {
            setStatus('');
        }
    }

    note.addEventListener('input', function () {
        counter.textContent = note.value.length;
    });

    // Tandai lokasi (opsional): GPS hanya diminta saat checkbox dicentang,
    // jadi form boleh diisi sebelum tiba di lokasi kunjungan.
    var gpsToggle = document.getElementById('gpsEnable');
    var lat = document.getElementById('gpsLat');
    var lng = document.getElementById('gpsLng');
    var acc = document.getElementById('gpsAcc');
    var box = document.getElementById('gpsBox');
    var title = document.getElementById('gpsTitle');
    var sub = document.getElementById('gpsSub');
    var spin = document.getElementById('gpsSpin');
    var gpsBusy = false;

    function gpsPending() {
        box.style.display = 'flex';
        box.classList.add('pending');
        spin.style.display = '';
        spin.className = 'bi bi-arrow-repeat';
        spin.style.color = '#94a3b8';
        title.textContent = 'Mengambil lokasi...';
        sub.textContent = 'Izinkan akses lokasi untuk menandai lokasi kunjungan.';
    }

    function gpsLocked(latitude, longitude, accuracy) {
        box.style.display = 'flex';
        box.classList.remove('pending');
        spin.style.display = '';
        spin.className = 'bi bi-check-circle-fill';
        spin.style.color = '#16a34a';
        title.textContent = 'Lokasi terkunci';
        sub.textContent = 'Sudah tercatat'
            + (accuracy !== '' && accuracy !== null ? ' · ketepatan ±' + accuracy + ' m' : '');
    }

    function gpsFail(message) {
        box.style.display = 'flex';
        box.classList.add('pending');
        spin.style.display = '';
        spin.className = 'bi bi-exclamation-circle';
        spin.style.color = '#f59e0b';
        title.textContent = 'Lokasi tidak aktif';
        sub.textContent = message;
    }

    function gpsClear() {
        lat.value = '';
        lng.value = '';
        acc.value = '';
        samplesInput.value = '';
        box.style.display = 'none';
        box.classList.add('pending');
        spin.style.display = '';
        spin.className = 'bi bi-arrow-repeat';
        spin.style.color = '#94a3b8';
    }

    var samplesInput = document.getElementById('gpsSamples');
    var clientTime = document.getElementById('clientTime');

    function median(list) {
        var a = list.slice().sort(function (x, y) { return x - y; });
        var m = Math.floor(a.length / 2);
        return a.length % 2 ? a[m] : (a[m - 1] + a[m]) / 2;
    }

    function gpsLocate() {
        gpsPending();
        sub.textContent = 'Mengukur lokasi beberapa detik, tetap di tempat...';

        if (gpsBusy) return;

        if (!navigator.geolocation) {
            gpsFail('Lokasi tidak tersedia di perangkat ini. Kunjungan tetap bisa disimpan tanpa lokasi.');
            return;
        }

        gpsBusy = true;
        var samples = [];
        var finished = false;
        var watchId = null;
        var MAX_ACC = 100;

        function finish(errCode) {
            if (finished) return;
            finished = true;
            gpsBusy = false;
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            if (!gpsToggle.checked) return;

            var good = samples.filter(function (p) { return p.acc <= MAX_ACC; });

            if (!good.length) {
                gpsFail(errCode === 1
                    ? 'Akses lokasi ditolak. Aktifkan izin lokasi di pengaturan browser lalu centang lagi.'
                    : (samples.length
                        ? 'Sinyal lokasi lemah (ketepatan > ' + MAX_ACC + ' m). Pindah ke tempat terbuka lalu centang lagi.'
                        : 'Gagal mengambil lokasi. Kunjungan tetap bisa disimpan tanpa lokasi.'));
                return;
            }

            good.sort(function (a, b) { return a.acc - b.acc; });
            var use = good.slice(0, Math.min(3, good.length));
            lat.value = median(use.map(function (p) { return p.lat; })).toFixed(7);
            lng.value = median(use.map(function (p) { return p.lng; })).toFixed(7);
            acc.value = Math.round(good[0].acc);
            samplesInput.value = JSON.stringify(samples.slice(0, 8));
            clientTime.value = Date.now();
            gpsLocked(lat.value, lng.value, acc.value);
        }

        watchId = navigator.geolocation.watchPosition(function (pos) {
            samples.push({
                lat: pos.coords.latitude,
                lng: pos.coords.longitude,
                acc: pos.coords.accuracy,
                ts: pos.timestamp
            });
            if (samples.length >= 5) finish();
        }, function (err) {
            finish(err && err.code);
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });

        setTimeout(function () { finish(); }, 7000);
    }

    gpsToggle.addEventListener('change', function () {
        if (gpsToggle.checked) {
            gpsLocate();
        } else {
            gpsClear();
        }
    });

    // Kembali dari validasi gagal / check-in: tampilkan koordinat yang sudah
    // terkirim tanpa meminta GPS ulang.
    if (lat.value !== '' && lng.value !== '') {
        gpsToggle.checked = true;
        gpsLocked(lat.value, lng.value, acc.value);
    } else if (gpsToggle.dataset.auto === '1') {
        gpsToggle.checked = true;
        gpsLocate();
    }

    // Simpan lewat fetch: overlay bertahan selama proses dan dialog
    // "keluar dari situs" hanya muncul bila user memaksa back/refresh.
    var overlay = document.getElementById('savingOverlay');
    var saving = false;

    window.addEventListener('beforeunload', function (e) {
        if (!saving) return '';
        e.preventDefault();
        e.returnValue = '';
        return '';
    });

    // Kembali dari bfcache: pastikan overlay tidak menempel.
    window.addEventListener('pageshow', function () {
        saving = false;
        if (overlay) {
            overlay.classList.remove('show');
            overlay.setAttribute('aria-hidden', 'true');
        }
    });

    var form = input.closest('form');
    if (form) {
        var submitBtn = form.querySelector('button[type="submit"]');
        var originalBtn = submitBtn ? submitBtn.innerHTML : '';
        var saveError = document.getElementById('saveError');

        function showSaveError(message) {
            saveError.textContent = message;
            saveError.style.display = 'block';
            saveError.scrollIntoView({ block: 'center' });
        }

        function lockUi(lock) {
            saving = lock;
            if (submitBtn) {
                submitBtn.disabled = lock;
                submitBtn.innerHTML = lock
                    ? '<i class="bi bi-arrow-repeat"></i> Menyimpan...'
                    : originalBtn;
            }
            if (overlay) {
                overlay.classList.toggle('show', lock);
                overlay.setAttribute('aria-hidden', lock ? 'false' : 'true');
            }
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (saving) return;

            if (busy) {
                setStatus('Tunggu proses foto selesai.', true);
                status.scrollIntoView({ block: 'center' });
                return;
            }
            var sent = (input.files && input.files.length) || (canRebuild && files.length);
            if (!sent) {
                setStatus('Minimal satu foto kunjungan wajib diambil.', true);
                status.scrollIntoView({ block: 'center' });
                return;
            }

            setStatus('');
            saveError.style.display = 'none';
            document.getElementById('photoMeta').value = JSON.stringify(files.map(function (f) {
                return photoMeta.get(f) || { source: 'camera', age_min: 0 };
            }));
            if (lat.value !== '') clientTime.value = Date.now();
            lockUi(true);

            fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(function (res) {
                return res.text().then(function (text) {
                    var json = null;
                    try { json = JSON.parse(text); } catch (err) {}
                    return { ok: res.ok, status: res.status, body: json };
                });
            })
            .then(function (res) {
                var body = res.body || {};

                if (res.ok && body.success && body.redirect) {
                    saving = false;

                    if (typeof window.vlShowDone === 'function') {
                        window.vlShowDone(body.next || null, body.redirect, body.visit_name || null);
                        return;
                    }

                    window.location.replace(body.redirect);
                    return;
                }

                var firstError = '';
                if (body.errors) {
                    Object.keys(body.errors).some(function (key) {
                        if (body.errors[key] && body.errors[key][0]) {
                            firstError = body.errors[key][0];
                            return true;
                        }
                        return false;
                    });
                }

                lockUi(false);
                showSaveError(
                    firstError
                        || body.message
                        || (res.status === 419
                            ? 'Sesi habis. Muat ulang halaman lalu coba lagi.'
                            : 'Gagal menyimpan kunjungan (HTTP ' + res.status + '). Coba lagi.')
                );
            })
            .catch(function () {
                lockUi(false);
                showSaveError('Koneksi terputus saat menyimpan. Periksa daftar Kunjungan sebelum mencoba lagi.');
            });
        });
    }
})();
</script>
@endpush
