# Status Implementasi Visit Light

Diuji lokal: SSO portal → Visit Light (HTTP 302 + sesi aktif), simpan
kunjungan customer existing (foto 1600 px + watermark, baris File Doctor
terbentuk, lolos query Review), input customer baru (draft
`ao_fast_prospects` + `visit_id`), penolakan foto > 2 MB, simpan manual
saat font watermark tidak ada (fallback), dan proxy wilayah
provinsi → kota. Login APM dari database `ppi_apm` (username/email) diuji
dengan test HTTP; akun APM ditandai dan ditolak di route kunjungan AO.
Uji visual penuh di perangkat (kamera asli) belum dilakukan.

---

## Penyelarasan dokumen — 16 Desember 2026

- `docs/BRD_PRD_Visit_Terpadu_AO_APM.xlsx` naik **0.6 → 0.8**; versi 0.6 dan
  0.7 disimpan di `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.6.xlsx` dan
  `..._v0.7.xlsx`.
- Sheet yang diperbarui: `0. Ringkasan` (versi, riwayat, referensi),
  `Mulai di Sini` (posisi proyek), `0A` (login diuji otomatis, rencana & peta,
  45 test), `8A` (status FR-01/04/14), `11` (status per 16-12: T-06, T-09,
  T-10, T-11, T-12, T-15), dan `12` (konteks v0.8).
- Tidak ada aturan bisnis atau keputusan baru; hanya kondisi saat ini yang
  diselaraskan dengan kode dan test.
- `docs/tinjauan-posisi-pengerjaan.md` naik ke v1.4 dan mengacu ke v0.8.

**Verifikasi:** workbook terbaca ulang (19 sheet, data validation dan freeze
pane utuh), `php vendor/bin/phpunit` lulus **45 test / 341 assertion**.
Tampilan visual xlsx belum dibuka manual di Excel.

---

## Visit Light (`visit_sales`)

### Penguatan test, transaksi, dan keamanan — 16 Desember 2026

- **Test baru (12 test):**
  - `tests/Feature/VisitPhotoTest.php` (6) — server menolak foto > 2 MB
    (`max:2048`) dan file non-foto; foto 2000×1000 diperkecil ke 1600×800
    dan pita watermark terdeteksi dari piksel; font watermark hilang tidak
    menggagalkan simpan; batas hari WIB diuji pada 15-12-2026 17:30 UTC
    (tanggal kunjungan, folder foto, dan tanggal File Doctor menjadi
    16-12-2026); transaksi gagal tidak meninggalkan file foto yatim.
  - `tests/Feature/VisitAccessTest.php` (6) — akun APM ditolak di `/visit`,
    `/visit/create`, `/titik`, `/rencana/baru`, detail; tamu diarahkan ke
    login untuk route kunjungan dan rute (GET/POST); rute milik user lain
    menolak detail, sekitar, lewati, mampir, dan selesai; item rute dari plan
    lain tidak bisa dilewati; item non-`pending` tidak bisa dilewati;
    kunjungan milik user lain tidak bisa dilihat/dibatalkan.
- **Perbaikan penulisan foto:** file yang sudah tertulis ke disk sekarang
  dihapus bila transaksi simpan kunjungan gagal (mis. penulisan File Doctor
  error). `pushToFileDoctor()` dijadikan `protected` agar kegagalan itu bisa
  diuji tanpa mengubah perilaku.
- **Konfigurasi font watermark:** `visit_light.watermark_font` (env
  `VISIT_LIGHT_WATERMARK_FONT`) ditambahkan; default tetap
  `public/fonts/ARIALBD.TTF`, sehingga perilaku produksi tidak berubah.
- **phpunit.xml** dimigrasikan ke skema PHPUnit 9.3 (tanpa peringatan
  deprecated); pengaturan koneksi `mysql`/`apm` tidak berubah.
- **CI lint** `.github/workflows/lint.yml`: PHP 7.3, `composer validate`,
  `composer install`, `php -l` untuk `app/config/routes/tests`, dan
  `php artisan view:cache`. Test fitur penuh belum dijalankan di CI karena
  membutuhkan skema database `agenda_ao` dan `ppi_apm`; jalankan
  `php vendor/bin/phpunit` di lokal/runner yang memiliki database tersebut.
- **Tinjauan keamanan akses (tanpa perubahan kode):** `/akses` hanya
  menerima token bertanda tangan HMAC dengan `BYPASS_LOGIN_KEY` dan username
  di `BYPASS_LOGIN_USERS`; tanpa kunci, token selalu ditolak. SSO portal
  memvalidasi tanda tangan, kode modul `VST`, `exp`/`iat`, dan nonce sekali
  pakai. Login dibatasi `throttle:10,1`, SSO/bypass `30,1`, dan sesi
  diregenerasi setelah login. Catatan: token bypass belum memakai nonce,
  jadi masih bisa diputar ulang sampai `exp`; gunakan masa berlaku pendek
  dan rotasi kunci bila perlu.

**Verifikasi:** `php -l` file yang diubah lulus; `phpunit` penuh lulus
**45 test / 341 assertion**; folder upload hanya berisi file pengguna asli
setelah test (tearDown menghapus foto uji). CI lint belum dijalankan di
GitHub pada sesi ini.

### Rancangan integrasi APM — 16 Desember 2026

Dokumen baru `docs/desain-integrasi-apm.md` v0.1 (status draf) merancang
cara data kunjungan sampai ke modul APM. **Belum ada kode integrasi** dan
tidak ada perubahan perilaku aplikasi.

- Fakta yang dicatat: `vl_visits`/`vl_visit_photos` (Visit Light) tidak
  identik dengan `sales_visits`/`sales_visit_photos` (APM); tidak ada kolom
  idempotensi di APM; `user_id` berbeda domain; Visit Light saat ini hanya
  membaca `users` APM.
- Empat opsi dibandingkan: dual-write langsung (ditolak), **outbox + API
  (disarankan)**, ekspor berkala (cadangan), dan satu database (ditolak).
- Rancangan yang diusulkan: tabel `vl_visit_outbox` dengan `client_uuid`
  unik, job pengirim, retry ber-backoff, status `pending/sending/sent/
  failed/cancelled`, pemetaan medan `vl_visits → sales_visits`, foto
  dikirim sebagai URL, serta event batal/koreksi.
- Delapan pertanyaan terbuka dicatat untuk KB-08: arah integrasi, pemilik
  data, pemetaan `users.id`, cakupan customer, foto, pembatalan/koreksi,
  penanganan kegagalan, dan penahapan rilis.
- Tidak ada kolom audit/idempotensi yang dibuat di kode sampai arah
  integrasi disetujui.

**Verifikasi:** dokumen ditinjau ulang; `phpunit` tetap **45 test / 341
assertion**.

### Pembaruan UI/UX — 15 Desember 2026

Perubahan view, sudah di-commit (15 Desember 2026):

- Fondasi tampilan dipadatkan dengan kartu dan navigasi ala aplikasi mobile;
  tombol dan sejumlah kontrol penting memiliki tinggi minimum 44 px. Warna,
  indikator fokus, ukuran teks sekunder, dan navigasi aktif disesuaikan.
- Login: tombol tampil/sembunyi password diberi nama aksesibel dan area
  sentuh 44 × 44 px. Ikon banner pemasangan PWA memakai URL aset aplikasi.
- Daftar visit: label filter mencerminkan sumber customer, pesan hasil kosong
  dibedakan dari daftar yang belum memiliki kunjungan, dan warna badge draft
  mengikuti label status. Pencarian mempertahankan filter ketika dihapus.
- Pencarian customer: pilihan prospek menggunakan nilai yang diterima form
  visit; respons pencarian lama diabaikan dan status tab dapat dibaca
  teknologi bantu.
- Check-in dan form: progres menjadi dua langkah; pesan lokasi tidak lagi
  menjanjikan lokasi tersimpan. Foto ditandai wajib, tombol hapus foto
  diberi nama aksesibel, dan kesalahan simpan ditampilkan terpisah dari
  status foto. Tautan detail di layar selesai memakai URL respons server.
- Customer baru: tombol menegaskan bahwa hasilnya visit dan draft prospek;
  isian toko dan foto diberi judul kelompok.
- Rencana rute: pilihan toko dapat dioperasikan sebagai tombol, pilihan
  dipulihkan dari input sebelumnya saat validasi gagal, dan batas 40 customer
  terdaftar serta 5 toko baru diberi umpan balik. Rute menjelaskan urutan
  otomatis dan meminta konfirmasi sebelum selesai; panel toko sekitar
  menjelaskan bahwa toko tambahan ditempatkan di akhir rute.
- Detail visit menyatakan saat lokasi tidak tercatat; kontrol filter peta,
  pengaturan, dan panel toko sekitar mendapat penyesuaian area sentuh atau
  aksesibilitas.

**Pemeriksaan yang tercatat:** kompilasi dan sintaks 17 view Blade serta
sintaks 12 skrip inline lulus. Uji terfokus skrip pencarian prospek dan layar
selesai lulus; test pengalihan tamu lulus (1 test, 2 assertion). Halaman login
lokal terbuka dan tombol tampil/sembunyi password diuji. Pemeriksaan skrip
terfokus bukan uji alur penuh melalui browser dan server.

**Belum diverifikasi:** tampilan dan interaksi halaman visit dan rute setelah
login, termasuk kamera, GPS, penyimpanan nyata, keyboard/pembaca layar, serta
layout HP, tablet, dan laptop. Pengujian visual penuh di perangkat tetap perlu
sebelum perubahan dinyatakan siap digunakan di lapangan.

### Penyempurnaan UI/UX P0/P1/P2 — 15 Desember 2026

Perubahan lanjutan, sudah di-commit:

- **P0 — Rute dapat langsung mencatat toko di luar urutan.** Tombol
  "Catat toko lain" di rute membuka bottom sheet tiga tab: cari customer,
  toko baru (calon prospek), dan toko sekitar (GPS). Setiap baris rute punya
  aksi "Catat" dan "Lewati"; rute kosong/selesai punya ajakan yang jelas.
  Semua kunjungan dari rute membawa `plan_id`, sehingga toko yang disimpan
  tetap tercatat di rute tersebut (termasuk toko tambahan).
- **P0 — Satu layar selesai untuk semua alur.** `partials/done-screen.blade.php`
  dipakai form customer existing dan calon prospek. Setelah simpan, layar
  menampilkan toko berikutnya + "Lanjut ke toko berikutnya" (atau pesan rute
  selesai + "Kembali ke rute"), tautan detail dengan `from_plan`, dan opsi
  selesai untuk hari ini. `nextAfterSave()` memakai `plan_id` sebagai
  cadangan untuk kunjungan tambahan.
- **P0 — GPS check-in tidak diminta dua kali.** Check-in mengukur GPS sekali,
  meneruskan `gps_latitude/gps_longitude/gps_accuracy` ke form, lalu form
  mengunci lokasi terisi (tanpa watchPosition kedua). Tombol "Ya, saya di
  toko ini" nonaktif sampai pengukuran/jarak selesai atau gagal.
- **P0 — Banner PWA tidak mengganggu alur tugas.** Banner disembunyikan di
  layar tanpa navigasi (login, pilih toko, konfirmasi lokasi, form, calon
  prospek, buat rute), diletakkan di atas bottom nav, dan memberi jeda 24 jam
  setelah terlihat. Panduan install memakai bottom sheet non-blocking.
- **P1 — Navigasi dan konteks.** Bottom nav menjadi Beranda / Kunjungan /
  Rute (Pengaturan lewat avatar beranda); rute aktif hari ini dibuka langsung
  dari tab Rute. Tombol kembali mempertahankan konteks (detail → rute bila
  dari rute, form → rute/konfirmasi, calon prospek → rute). Detail menyediakan
  "Catat Kunjungan Lagi" untuk toko yang sama. Pencarian dan tab pilihan toko
  dipulihkan dari `sessionStorage`.
- **P1 — Konfirmasi non-blocking dan riwayat.** `window.vlConfirm()` (bottom
  sheet) menggantikan `confirm()` untuk lewati toko, selesaikan rute, dan
  peringatan rute aktif saat membuat rute baru. Halaman **Riwayat Rute**
  (`/rencana`, `plan_index.blade.php`) menampilkan rute terakhir beserta
  progres. Switch `allow_extra` yang menyesatkan dihapus; rute baru
  menjelaskan batas 60 toko yang ditampilkan dan kegagalan muat wilayah
  provinsi/kota.
- **P1 — Detail dan istilah.** Detail kunjungan memiliki lightbox foto
  (tutup via ×/Escape/ketuk latar), tombol batalkan tetap terkonfirmasi
  inline, dan istilah diseragamkan: Kunjungan, Calon Prospek, Rute,
  "Konfirmasi Lokasi", filter "Customer Terdaftar"/"Calon Prospek".
- **P2 — Keterbacaan dan area sentuh.** Ukuran badge/meta/pil/teks bantu
  dinaikkan, gaya pil/chip/judul bagian disatukan di layout, kontrol zoom peta
  dan target sentuh diperbesar, serta pencarian punya tinggi input memadai.

**Pemeriksaan yang tercatat (15 Desember 2026):** `php -l` pada
`VisitController`, `MappingController`, `VlVisit`, dan `routes/web.php` lulus;
semua view Blade terkompilasi. Uji browser headless Edge (viewport 390×844,
CDP) mencakup beranda, daftar kunjungan, pilih toko, riwayat rute, buat rute,
rute hari ini, konfirmasi lokasi, form, calon prospek, pengaturan titik,
toko sekitar, dan detail kunjungan: tidak ada exception JS aplikasi; navigasi
aktif sesuai; banner PWA tersembunyi di layar tugas dan tepat di atas bottom
nav pada beranda/rute; tab pencarian & `sessionStorage` pulih; sheet
konfirmasi buka/tutup tanpa reload; pencarian "Catat toko lain" menghasilkan
tautan form dengan `plan_id` dan tab Toko Baru menuju calon prospek;
GPS check-in terisi ke form dan form menampilkan "Lokasi terkunci"; tiga
kondisi layar selesai (ada toko berikutnya, rute selesai, tanpa rute) benar;
lightbox detail buka/tutup; tombol kembali detail mengikuti `from_plan`.
Uji simpan nyata via HTTP (multipart foto) mengembalikan JSON
`success=true`, `visit_name`, dan `next` rute (1/1 selesai); data uji,
foto, dan status rute sudah dibersihkan kembali ke baseline.

**Belum diverifikasi:** kamera/GPS perangkat nyata, pembaca layar, tata
letak tablet/laptop, serta unggah ke produksi. Daftar file produksi agar
disusun per fungsi sebelum deploy.

### Tindak lanjut uji user awam — 15 Desember 2026

- **Beranda disederhanakan.** Chip "AO" dihapus untuk akun AO; dua kartu
  angka diganti satu baris "N kunjungan hari ini". Kartu rute memakai bahasa
  awam: "Rute hari ini", "N dari M toko selesai", "Toko berikutnya", dan
  tombol utama langsung ke toko berikutnya ("Mulai dari …" bila belum ada
  kunjungan, "Lanjut ke …" bila sudah ada). Tombol kedua menjadi
  "Catat toko lain" dengan keterangan "Untuk toko yang tidak ada di rute hari
  ini."; tautan "Riwayat rute" diganti "Lihat semua rute" dan ditempatkan
  dekat aksi rute. Rute yang semua tokonya sudah dikunjungi menampilkan pesan
  selesai + "Buka rute".
- **Layar selesai menjadi popup bottom sheet.** Tidak lagi mengambil alih
  satu halaman penuh; latar halaman tetap terlihat gelap di belakang. Isi
  menyesuaikan konteks: bila ada toko berikutnya → "Berikutnya: Toko X" +
  progres "N dari M toko selesai" (hanya untuk kunjungan dari rute) + tombol
  utama "Lanjut ke Toko X" yang langsung membuka form/konfirmasi toko
  berikutnya (`next_url` dari `nextAfterSave()`), tautan detail, dan
  "Selesai untuk hari ini". Bila rute selesai → pesan "Semua toko di rute
  hari ini sudah selesai." + "N dari M toko selesai" + tombol utama "Selesai"
  ke beranda. Kunjungan di luar rute tidak menampilkan progres rute.

**Pemeriksaan yang tercatat (tindak lanjut):** lint `VisitController` dan
kompilasi seluruh Blade lulus. Uji browser headless Edge (390×844) pada
popup: posisi bottom sheet menempel bawah (tinggi 406 px, radius atas 22 px),
state rute dengan toko berikutnya, rute selesai, kunjungan tambahan, dan tanpa
rute tampil sesuai; progres/aksi utama/tautan detail benar. Beranda diuji
dengan rencana sementara (aktif 0 dari 2, tombol langsung ke form toko
berikutnya, dan state semua selesai) lalu rencana sementara dihapus; data uji
pribadi di database tidak diubah. Payload `nextAfterSave()` juga diuji via
reflection: `from_plan`, `next_url` (calon prospek → `visit.manual`),
`done`, dan `total` benar.

- **Login AO** — `App\Services\UserApiService` + `Auth\LoginController`.
  Ambil `GET {USER_API_URL}/superusers` dengan `X-API-KEY`, cocokkan
  username lalu `password_verify()`. Tidak ada tabel user lokal.
- **Login APM** — `App\Services\ApmUserService` membaca tabel `users` di
  database APM (koneksi `apm`, `APM_DB_*`). Login menerima **username
  atau email** karena sebagian akun APM tidak punya username; password
  diverifikasi dengan `password_verify()`. Session diberi
  `account_type = apm`, `account_role`, `account_source = apm_db`, dan
  `user_link` berawalan `apm:` agar tidak bertabrakan dengan AO. DB APM
  hanya dibaca; Visit Light tidak menulis ke sana.
- **Pemisahan akses** — middleware `ao.only` (`App\Http\Middleware\AoOnly`)
  menjaga route visit, pencarian customer, rencana, dan pengaturan.
  Akun APM diarahkan ke beranda dengan pesan bahwa kunjungan APM belum
  tersedia. Beranda menampilkan penanda AO/APM.
- **SSO** — `/module-sso` dengan kode modul `VST`
  (`Auth\ModuleSsoController`). Portal `ppi-dist` sudah memiliki entri
  `VST` (`MODULE_VST_URL`); user harus dicentang `VST` di
  Superuser → Module Access (akun superuser dengan `modul_akses` NULL
  otomatis melihat semua modul). SSO saat ini mengisi akun sebagai AO.
- **Middleware** — `auth.user` (`App\Http\Middleware\AuthUser`), session
  memakai kunci yang sama dengan AO: `user_id`, `user_link`, `username`,
  `division`, ditambah `account_type`, `account_role`, `account_source`.
- **Data** — tabel `vl_visits` dan `vl_visit_photos` di database
  `agenda_ao`. Draft customer baru ditulis ke `ao_fast_prospects`
  (`source = visit_light`, `visit_id`).
- **File Doctor** — kunjungan customer existing/prospek juga ditulis ke
  `file_doctor_headers` + `file_doctor_lists` (`kegiatan = Visit`,
  `tanggal` = tanggal WIB) sehingga tampil di AO File Doctor → Review
  dengan filter tanggal dan PIC yang sama. Foto disimpan di `path_dir`
  sebagai `vl:Y/m/d/file.jpg` (penanda, bukan URL absolut, agar muat di
  kolom `varchar(225)`); AO membentuk URL dari `VISIT_LIGHT_URL`.
- **Pembatalan tersinkron** — draft prospek AO kini memakai soft delete
  (`deleted_at`). Bila AO menghapus draft (AO → Customer → Input Prospek),
  laporan Visit Light otomatis hilang dari daftar dan beranda (scope
  `visible()`), sedangkan halaman detail menampilkan "Dibatalkan di AO";
  foto/GPS tetap tersimpan untuk audit. Visit Light punya tombol
  **Batalkan kunjungan** (konfirmasi inline, bukan `confirm()`) untuk
  visit customer baru milik sendiri — hanya selama prospek masih draft;
  prospek ikut di-soft-delete. Bila prospek sudah diajukan ke MIS,
  pembatalan ditolak dan harus lewat AO/MIS. Visit customer existing
  belum bisa dibatalkan karena File Doctor AO belum punya fitur hapus.
- **Customer** — `App\Services\CustomerSearchService` (cari) dan
  `App\Services\CustomerDetailService` (`/customers/show/{id}` untuk isi
  header File Doctor), endpoint yang sama dengan AO; pembatasan memakai
  `user_link`, bukan `created_by`.
- **Wilayah** — `App\Services\WilayahService` (proxy EMSIFA, cache 24 jam).
  Form customer baru memakai dua dropdown bertingkat: provinsi lalu
  kota/kabupaten (Select2, AJAX ke `/wilayah/{level}/{parent}`). Provinsi
  dan kota wajib diisi pada mode manual; nilai `old()` dipulihkan setelah
  validasi gagal.
- **Foto** — `public/uploads/visit-light/{Y/m/d}/`, nama acak 32 karakter,
  resize maksimal 1600 px, kualitas 80, 1–3 foto per kunjungan, maksimal
  **2 MB** per file. Dua sumber: tombol **Ambil Foto** (kamera langsung,
  `capture="environment"`) dan **Pilih dari Galeri** (multi pilih). Foto >
  2 MB dikompres di browser (canvas, turun kualitas lalu dimensi); server
  memvalidasi ulang `max:2048` dan memberi watermark server-side (nama
  customer, tanggal/jam WIB, koordinat GPS) memakai
  `public/fonts/ARIALBD.TTF`.
- **Watermark tanpa font** — bila TTF tidak ada/tidak terbaca, simpan tetap
  berhasil memakai font internal GD (ukuran 5) dan menulis peringatan ke
  log (`Font watermark belum tersedia`). Kegagalan menulis satu baris tidak
  membatalkan penyimpanan. Font tetap wajib diunggah agar watermark
  proporsional.
- **Waktu** — timestamp DB tetap UTC; `visit_date`, tanggal File Doctor,
  dan watermark dihitung dengan `Asia/Jakarta`.
- **HTTP client** — cURL (`App\Support\Http`), tidak bergantung pada Guzzle.

### Penyamaan bahasa UI awam lintas modul — 15 Desember 2026

Perubahan view/controller, sudah di-commit. Tidak mengubah
validasi, aturan foto, status, atau logika bisnis.

- Istilah disamakan: `Customer existing` → `Customer Terdaftar`, `titik`
  → `lokasi`, `visit` → `kunjungan` pada teks yang terlihat pengguna,
  termasuk manifest PWA dan banner pasang aplikasi (`Pasang`, `Cara pasang`).
- Halaman login diberi keterangan akun AO/APM dan penjelasan password tidak
  disimpan di perangkat.
- Beranda: tombol `Pengaturan` kini berupa pil berikon + label (sebelumnya
  hanya inisial), tarikh memakai tanggal WIB, progres rute dan pesan rute
  selesai/kosong dibedakan, pesan akun APM diperjelas.
- Pilih toko: tab menjadi `Customer Terdaftar`/`Prospek`, kode ID mentah
  dihapus dari hasil, petunjuk pencarian mengikuti tab aktif.
- Daftar kunjungan: pagination bawaan berbahasa Inggris diganti partial
  `partials/pagination.blade.php` (`Sebelumnya` / `Halaman X dari Y` /
  `Berikutnya`), tombol hapus pencarian diperbesar ke 44 px.
- Form kunjungan: kode toko mentah dan badge berulang dihapus; koordinat
  mentah tidak lagi ditampilkan (status lokasi memakai `Ketepatan ±X m`).
  Saat lokasi sudah diambil di Konfirmasi Lokasi, checkbox lokasi dikunci
  dan diberi penjelasan agar tidak terhapus tanpa sengaja. Panduan foto
  tidak lagi menyebut `watermark`/`dikompres`.
- Konfirmasi lokasi & toko baru: `titik toko` → `lokasi toko`, `Akurasi`
  → `Ketepatan`, penomoran langkah ganda di form toko baru dihapus, tombol
  simpan menjadi `Simpan Kunjungan`, dan informasi prospek disederhanakan.
- Detail kunjungan: kode ditampilkan sebagai `Kode toko ...`, lokasi
  memakai tombol `Buka peta` tanpa koordinat mentah, pesan batal/prospek
  dan konfirmasi batal disederhanakan. Pesan error pembatalan di controller
  ikut disesuaikan.
- Rute: progres `X dari Y toko dikunjungi` konsisten di beranda, riwayat,
  dan halaman rute; status `Sekarang` didahulukan dari `Toko baru`;
  istilah `Ada lokasi`/`Belum ada lokasi`, tab panel `Cari toko/Toko baru/
  Sekitar`, tautan `Semua rute`, dan konfirmasi lewati/selesai diperjelas.
  Layar selesai (bottom sheet) menampilkan jumlah toko `dilewati` bila ada.
- Toko di sekitar & Pengaturan: label jarak ditambah, pesan perluasan
  pencarian dan pesan lokasi belum tersimpan diperjelas; Pengaturan memakai
  `Lokasi awal rute`, status `Tersimpan · siap dipakai`/`Belum diatur`
  tanpa koordinat mentah, tombol `Ubah`/`Atur`, serta pesan izin membuat
  rute.

**Verifikasi:** `php -l` 5 file PHP lulus; kompilasi seluruh Blade lulus;
10 halaman utama (beranda, daftar, pilih toko, toko baru, rute baru, rute,
sekitar, pengaturan, detail kunjungan, check-in/form) merespons 200 dengan
sesi uji; 25 skrip inline dari halaman ter-render lulus `vm.Script`; partial
pagination diuji multi-halaman dan satu halaman; headless Edge (DOM dump)
memastikan pil `Pengaturan`, tab `Customer Terdaftar/Prospek`, serta teks
`N toko terdaftar · M sudah punya lokasi` dan tag `Ada/Belum ada lokasi`
ter-render; pengujian prefill lokasi memastikan checkbox lokasi `disabled`
dan panduan terkunci tampil. Data/plan pengguna tidak diubah dan sesi uji
sementara dibersihkan.

**Belum diverifikasi:** tampilan di perangkat nyata (kamera, GPS), pembaca
layar, dan unggah ke produksi.

### Beranda, kunjungan, dan rute — 15 Desember 2026

Perubahan, sudah di-commit:

- Beranda: daftar `Kunjungan terakhir` diganti grafik batang 7 hari
  (Senin–Minggu berjalan, WIB) dengan jumlah bulan ini di judul seksi dan
  satu baris ringkas `Terakhir: <toko>` di bawah grafik. Data dihitung di
  `HomeController`; tidak ada library chart baru.
- Daftar kunjungan: filter menjadi empat tab `Semua / Terdaftar / Prospek /
  Calon Prospek`, masing-masing memetakan `customer_source` (`existing`,
  `prospect`, `manual`). Pencarian dan pagination mempertahankan tab aktif.
  Label `Terdaftar` disamakan dengan tab pemilih toko dan chip sumber.
- Pemisahan riwayat: daftar kunjungan hanya menampilkan kunjungan; strip
  `Rute terakhir` dihapus dari menu Kunjungan. Riwayat rute menjadi isi
  tab `Rute` di navigasi bawah (`/rencana`) sehingga satu objek punya satu
  riwayat.
- Perbaikan layout: Bootstrap `.card` memakai `flex-direction: column`
  sehingga kartu kunjungan, kartu `Terakhir`, kartu hasil pencarian rute,
  `note-card`, `gps-row`, dan kartu toko baru tampil bertumpuk. Arah flex
  dikembalikan ke `row` pada elemen-elemen tersebut.
- Kartu kunjungan dirapikan: badge status sejajar judul dan baris meta
  `tanggal · sumber`.
- Detail kunjungan tidak lagi memuat tombol `Catat Kunjungan Lagi` dan
  `Lihat Daftar Kunjungan`; navigasi hanya lewat panah kembali yang
  mengikuti konteks (`from_plan`, `ref=home`, atau daftar kunjungan).
- `Buat Rute`: daftar toko dibatasi tinggi (`46vh`, scroll internal) agar
  tambah toko baru, toko sekitar, dan semua rute tetap terlihat.
- Riwayat rute: kartu disamakan dengan kartu kunjungan (label tanggal
  `15 Des 2026`, badge status sejajar judul, lokasi awal, bar progres, dan
  jumlah toko dikunjungi). `plan_date_label` ditambahkan di model.
- Detail rute: teks progres dipindah ke atas bar agar tidak terpotong,
  seksi berganti menjadi `Toko di rute ini`, dan toko yang sedang
  dikunjungi diberi latar cyan. Panah kembali mengikuti konteks
  (`ref=visit`, `ref=plans`, `ref=show&id`, atau beranda).
- Navigasi `Rute` di bawah selalu menuju daftar rute `Rute` (bukan form
  buat rute dan bukan rute aktif), layaknya tab `Kunjungan`. Halaman ini
  adalah akar tab sehingga tidak memakai panah kembali, kecuali dibuka
  dari detail rute, Buat Rute, atau daftar kunjungan.
- Label aksi disamakan: `Buat Rute` untuk form rute, `Semua rute` /
  `Semua kunjungan` untuk tautan riwayat. Alur pilih toko membawa `ref`
  (`home`/`visits`) sampai form dan konfirmasi lokasi sehingga panah
  kembali konsisten, termasuk setelah simpan.

**Verifikasi:** `php -l` controller lulus, kompilasi Blade lulus, halaman
beranda, kunjungan, dan rute merespons 200; tautan navigasi bawah
`/home`, `/visit`, `/rencana`; `ref` kembali terverifikasi pada picker,
konfirmasi lokasi, form, calon prospek, dan toko sekitar; pengukuran CDP
pada viewport 390 px menunjukkan `scrollWidth = 390` (tanpa overflow),
empat tab masing-masing 85 px, grafik 7 batang, dan kartu kunjungan
`flex-direction: row`.

### Test otomatis kunjungan & rute — 15 Desember 2026

Perubahan, sudah di-commit. Melengkapi `ApmLoginTest` yang baru
mencakup login.

- `tests/UsesAgendaDatabase.php` — trait yang menjalankan test di koneksi
  `mysql` (database lokal dari `.env`) memakai `DatabaseTransactions`,
  sehingga data uji selalu di-rollback. `phpunit.xml` tidak lagi menimpa
  `DB_DATABASE` ke `:memory:` agar koneksi bernama `mysql` membaca nama
  database dari `.env` (pola sama dengan koneksi `apm`).
- `tests/Feature/VisitFeatureTest.php` (10 test) — tamu diarahkan ke login;
  daftar kunjungan hanya milik sendiri, menyembunyikan kunjungan batal,
  filter tab `existing`/`prospect`/`manual` + pencarian; detail mengikuti
  konteks kembali (`ref=home`, `from_plan` milik sendiri, mengabaikan
  `from_plan` user lain) dan tidak memuat tombol lama; detail/batal milik
  user lain 404; batal kunjungan manual men-soft-delete draft prospek dan
  menyembunyikannya dari daftar; batal ditolak bila prospek sudah diajukan
  atau customer terdaftar; validasi simpan wajib foto dan isian manual;
  `ref` diteruskan picker → konfirmasi lokasi; jarak check-in dihitung dari
  titik customer (hijau untuk jarak dekat).
- `tests/Feature/RoutePlanTest.php` (12 test) — daftar rute hanya milik
  sendiri, label tanggal dan progres, akar tab tanpa panah kembali; detail
  rute user lain 404; konteks kembali detail dan buat rute; simpan rute
  menutup rute aktif lama dan mengurutkan toko terdekat dari titik mulai;
  simpan rute dengan toko baru serta validasi pilihan kosong/nama toko;
  customer bukan milik user ditolak; lewati hanya untuk item `pending`;
  selesaikan rute; mampir menambah toko di akhir dan menolak duplikat/toko
  tak dikenal; toko sekitar menandai toko yang sudah di rute; daftar
  customer rute memuat koordinat; akun APM ditolak di `/rencana`.
- `tests/Feature/VisitStoreFlowTest.php` (4 test) — alur inti simpan
  kunjungan: customer terdaftar menulis foto + File Doctor header/list
  (`path_dir` `vl:Y/m/d/file.jpg`), mengubah item rute jadi `visited`, dan
  JSON `next` berisi toko berikutnya; customer baru membuat draft prospek
  (`source=visit_light`, `phone_norm`, `visit_id`) tanpa File Doctor;
  ringkasan toko berikutnya untuk rute selesai dan kunjungan tambahan
  (`is_extra`, `from_plan=false`); penolakan lebih dari 3 foto serta jalur
  non-JSON redirect ke detail dengan `ref`. File foto uji dihapus di
  `tearDown`.

**Verifikasi:** `php -l` 3 file test + trait lulus; `phpunit` penuh lulus
**33 test, 255 assertion** (termasuk `ApmLoginTest`); data baseline
(`vl_visits` id 8, `vl_visit_plans` id 2) tetap ada, tidak ada sisa data
uji user `ao-test`, dan folder `public/uploads/visit-light` hanya berisi
file unggahan pengguna asli setelah test dijalankan.

## AO (`taskManagement`)

- Model baca-saja `App\Models\VlVisit`, `App\Models\VlVisitPhoto`.
- Relasi `AoFastProspect::visit()`.
- Route `GET /so/fast-prospects/{id}/report` (JSON, hanya draft milik AO
  yang login); waktu laporan ditampilkan WIB.
- Badge **Visit Light**, tombol laporan, dan modal foto/keterangan/GPS/
  waktu di tab Customer → Input Prospek. Pengajuan ke MIS tetap dari AO.
- `showMediaCarousel` dan galeri File Doctor menerima penanda `vl:` dan
  URL `http(s)` absolut (foto dari host Visit Light).
- Migrasi `2026_11_19_000004_add_visit_light_columns_to_ao_fast_prospects.php`
  (idempoten) untuk kolom `source`/`visit_id` saat deploy.

## Portal (`ppi-dist`)

- Entri modul `VST` di `config/modules.php` + `MODULE_VST_URL` di `.env`.
- `MODULE_SSO_KEY` harus sama dengan Visit Light. Untuk lokal sudah
  disamakan; di produksi samakan juga dengan MODULE_SSO_KEY portal.
- Akses per user diatur lewat Superuser → Module Access (centang `VST`).

## Konfigurasi wajib

`visit_sales/.env`

```
DB_DATABASE=agenda_ao
USER_API_URL=...
AGENDA_TOKEN=...
CUSTOMER_API_BASE_URL=...
CUSTOMER_API_PASSWORD=...
MODULE_SSO_KEY=...
VISIT_LIGHT_URL=...
APM_DB_HOST=127.0.0.1
APM_DB_PORT=3306
APM_DB_DATABASE=ppi_apm
APM_DB_USERNAME=...
APM_DB_PASSWORD=...
```

`taskManagement/.env`

```
VISIT_LIGHT_URL=http://localhost/visit_sales/public
MODULE_SSO_KEY=...   # sama dengan ppi-dist dan visit_sales
```

`ppi-dist/.env`

```
MODULE_VST_URL=http://localhost/visit_sales/public
MODULE_SSO_KEY=...   # sama dengan visit_sales
```

`VISIT_LIGHT_URL` harus URL public Visit Light yang bisa diakses dari
browser AO, karena foto laporan dibuka langsung dari folder tersebut.

## Catatan rilis

- Jalankan migrasi Visit Light bila tabel belum ada:
  `php artisan migrate --path=database/migrations/2026_11_19_000001_create_vl_visits_table.php`
  dst. (tiga file, aman diulang karena memakai pengecekan).
- Jalankan juga migrasi AO
  `2026_11_19_000004_add_visit_light_columns_to_ao_fast_prospects.php`
  dan `2026_11_20_000001_add_deleted_at_to_ao_fast_prospects.php` di
  `taskManagement`. **Urutan deploy**: migrasi dulu, baru model/controller
  AO dan file Visit Light — model memakai SoftDeletes sehingga kolom
  `deleted_at` wajib ada sebelum kode baru dijalankan.
- `APP_DEBUG=false` untuk produksi.
- Folder `public/uploads/visit-light` harus writable oleh web server.
- **Wajib**: unggah `public/fonts/ARIALBD.TTF` (dan pastikan terbaca web
  server). Tanpa font, watermark memakai font internal GD yang kecil;
  simpan tidak gagal, tetapi tampilan watermark tidak proporsional.
  Ekstensi GD dengan FreeType harus aktif (`php -m | grep -i gd`).
- Port 80/XAMPP dipakai sebagai contoh; sesuaikan `VISIT_LIGHT_URL`,
  `MODULE_VST_URL`, dan `VISIT_LIGHT_URL` AO dengan domain sebenarnya.
- Batas upload PHP harus mengizinkan foto terkompres ≤ 2 MB
  (`upload_max_filesize` ≥ 2M, `post_max_size` ≥ 8M untuk 3 foto).
- Form manual butuh akses keluar ke `www.emsifa.com` (proxy wilayah,
  cache 24 jam). Bila hosting memblokir, provinsi/kota tidak termuat.
- Login APM membutuhkan koneksi baca ke database APM (`APM_DB_*`).
  Bila kredensial belum diisi, login AO tetap berjalan; login APM akan
  gagal dengan pesan server akun tidak dapat dihubungi.
- Test otomatis login: `php vendor/bin/phpunit --filter ApmLoginTest`.
  Test memakai koneksi `apm` di dalam transaksi dan me-rollback data uji,
  sehingga akun APM asli tidak berubah. `phpunit.xml` memakai
  `APP_URL=http://localhost` agar route `/login` tidak terkena subfolder
  `APP_URL` lokal.
