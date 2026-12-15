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

## Visit Light (`visit_sales`)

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
