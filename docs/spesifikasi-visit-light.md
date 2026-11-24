# Spesifikasi Visit Light

Modul input kunjungan cepat untuk AO. Berdiri sendiri (tidak merge dengan AO),
tetapi memakai login, database, dan sumber data customer yang sama.

Versi: draft 1 — menunggu persetujuan sebelum implementasi.

---

## 1. Prinsip

1. **Terpisah, bukan bercabang.** Kode Visit Light tidak menumpang folder AO.
2. **Satu identitas.** Siapa pun yang bisa login AO bisa login Visit Light
   (username + password sama, sumber API sama).
3. **Satu database.** Visit Light terhubung ke `agenda_ao`, sehingga laporan
   prospek langsung terlihat di AO tanpa sinkronisasi.
4. **Customer tidak diduplikasi.** Daftar customer diambil dari API yang sama
   dengan AO, di-scope `user_link`/`ao_pic`.
5. **Cepat di lapangan.** Jenis kegiatan selalu `Visit`. Cukup pilih customer,
   foto, keterangan singkat, simpan. Detail dikerjakan nanti di AO.
6. **Belum ada customer = prospek AO.** Input manual disimpan ke
   `ao_fast_prospects` dan tampil di AO > Input Prospek sebagai laporan
   (foto, keterangan, GPS, waktu).

---

## 2. Arsitektur

```
                    ┌──────────────────────────────┐
                    │  Portal ppi-dist (Google SSO)│
                    └──────────────┬───────────────┘
                                   │ MODULE_SSO (opsional, kode VST)
                                   ▼
┌──────────────────────┐   API user    ┌──────────────────────────┐
│      Visit Light     │──────────────▶│  USER_API  /superusers   │
│  (visit_sales)       │  X-API-KEY    │  verifikasi password     │
│                      │               └──────────────────────────┘
│  Laravel 6 / PHP 7.3 │   Customer API ┌──────────────────────────┐
│                      │──────────────▶│ /customers/search/name   │
│                      │               │ (existing & prospek)     │
│                      │               └──────────────────────────┘
│                      │
│                      │   DB agenda_ao ┌────────────────────────┐
│                      │───────────────▶│ vl_visits              │
│                      │                │ vl_visit_photos        │
│                      │                │ ao_fast_prospects  (RW)│
└──────────────────────┘                └───────────┬────────────┘
                                                    │ dibaca
                                                    ▼
                                        ┌──────────────────────────┐
                                        │  Modul AO                │
                                        │  Input Prospek (laporan) │
                                        │  → Ajukan ke MIS         │
                                        └───────────┬──────────────┘
                                                    │ POST /api/v1/prospek/receive
                                                    ▼
                                        ┌──────────────────────────┐
                                        │  MIS (Review, sumber AO) │
                                        └──────────────────────────┘
```

Tidak ada koneksi tulis ke `ppi_unifra` (DB transaksi). Customer hanya dibaca
lewat API, sama seperti AO.

---

## 3. Login

### 3.1 Login manual (wajib, fase 1)

Menyalin perilaku `LoginController@authenticate` milik AO:

1. `GET {USER_API_URL}/superusers` dengan header `X-API-KEY: {AGENDA_TOKEN}`.
2. Cari `username`, lalu `password_verify($input, $user['password'])`.
3. Simpan session dengan kunci **identik AO**:
   `user_id`, `user_link`, `username`, `division`.
4. `user_link` dihitung lewat `OfficerIdentity::link($username, $name)` agar
   alias (`eric → erick`, `nia → kantor`) konsisten dengan AO.
5. Fallback cache 30 menit bila API user timeout/503 (sama seperti AO).

Middleware `auth.user` versi Visit Light hanya mengecek `session('username')`.

### 3.2 SSO portal (aktif)

Route `GET /module-sso` + `App\Support\ModuleSso` disalin dari AO, dengan
`expectedModule = 'VST'`. Sudah diaktifkan:
- `ppi-dist/config/modules.php` memiliki entri `VST` (`sso_path=/module-sso`,
  `url=MODULE_VST_URL`);
- `MODULE_SSO_KEY` lokal disamakan dengan portal;
- user diberi akses `VST` pada `modul_akses` lewat Superuser → Module Access
  (akun dengan `modul_akses` NULL mengikuti aturan default portal).

Login manual tetap tersedia sebagai fallback.

### 3.3 Logout

Flush session, redirect ke halaman login Visit Light. Tidak memaksa logout
portal (berbeda dari AO) agar AO yang sedang terbuka tidak ikut keluar.

---

## 4. Sumber data customer

| Menu | Endpoint | Filter |
|---|---|---|
| Customer existing | `GET /customers/search/name?q=&pic=&area=` | `jenis = existing` |
| Prospek | `GET /customers/search/name?q=` | `jenis = prospek`, `officer/pic` kosong atau milik sendiri |

Aturan scope mengikuti `SoTransApiService`:

- `pic` = varian `username` + `user_link` + alias (`OfficerIdentity`).
- Admin penjualan (`nia`, `kantor`, `putri`, dll) melihat semua.
- Hasil di-cache singkat (60 detik) per kata kunci + user agar tidak
  membanjiri API saat mengetik.

Kegiatan selalu `Visit`; tidak ada dropdown jenis kegiatan.

---

## 5. Alur

### 5.1 Customer terdaftar (existing/prospek)

```
Login → Beranda → + Visit
  → Cari & pilih customer
  → Kamera (1–3 foto) + keterangan singkat
  → Simpan (satu transaksi DB)
      vl_visits        (customer_id, customer_source, note, GPS, ao_pic)
      vl_visit_photos  (file, GPS, taken_at)
      file_doctor_headers + file_doctor_lists (kegiatan=Visit, tanggal WIB,
                                               path_dir = ["vl:Y/m/d/foto.jpg"])
  → Selesai (status: tersimpan)
  → AO File Doctor → tab Review (filter tanggal) menampilkan visit ini
```

### 5.2 Customer belum terdaftar

```
Login → Beranda → + Visit → "Customer belum terdaftar"
  → Isi: nama PIC, nama toko, HP, provinsi, kota (wajib); alamat (opsional)
  → Provinsi & kota berupa dropdown bertingkat (Select2, data EMSIFA via proxy)
  → Kamera + keterangan
  → Simpan (satu transaksi DB):
      ao_fast_prospects  status=draft, ao_pic, source=visit_light, visit_id
      vl_visits          customer_source=manual, ao_fast_prospect_id
      vl_visit_photos
  → Muncul di AO → Input Prospek (baris berlabel "Visit Light")
  → AO menekan "Ajukan ke MIS" → alur MIS yang sudah ada
```

Tidak ada pengajuan MIS dari Visit Light (satu pintu di AO).

### 5.3 Setelah pengajuan

- AO menandai `ao_fast_prospects.status = diajukan`.
- Visit Light hanya membaca status untuk badge: `Draft`, `Diajukan`,
  `Terverifikasi` (bila nanti ada kolom customer final).
- Bila MIS memberi `customer_id`, AO dapat mengisi `vl_visits.customer_id`
  lewat proses verifikasi (fase 2).

### 5.4 Pembatalan

Tidak ada hard delete lintas modul; keduanya memakai pembatalan (soft):

- AO menghapus draft di Input Prospek → `ao_fast_prospects.deleted_at`
  terisi; Visit Light menyembunyikan kunjungan terkait dan menampilkan
  status "Dibatalkan di AO" pada detail. Foto/GPS tetap tersimpan.
- Visit Light menyediakan "Batalkan kunjungan" untuk customer baru milik
  sendiri selama prospek masih draft → prospek ikut di-soft-delete.
  Jika prospek sudah diajukan, pembatalan ditolak (lewat AO/MIS).
- Pembersihan file fisik dilakukan terpisah setelah masa retensi.

---

## 6. Skema database (`agenda_ao`)

Semua nama diberi prefix `vl_` agar tidak bertabrakan dengan tabel AO.

```sql
CREATE TABLE vl_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id VARCHAR(50) NULL,              -- id API, mis. "37.1"
    customer_name VARCHAR(255) NOT NULL,
    customer_source VARCHAR(20) NOT NULL DEFAULT 'existing', -- existing|prospect|manual
    ao_fast_prospect_id BIGINT UNSIGNED NULL,  -- terisi bila customer manual
    ao_pic VARCHAR(100) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    username VARCHAR(100) NOT NULL,
    visit_date DATE NOT NULL,
    note TEXT NULL,
    gps_latitude DECIMAL(10,7) NULL,
    gps_longitude DECIMAL(10,7) NULL,
    gps_accuracy DECIMAL(8,2) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft', -- draft|synced
    submitted_to_ao_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX idx_vl_pic (ao_pic),
    INDEX idx_vl_customer (customer_id),
    INDEX idx_vl_date (visit_date)
);

CREATE TABLE vl_visit_photos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_id BIGINT UNSIGNED NOT NULL,
    file VARCHAR(255) NOT NULL,
    gps_latitude DECIMAL(10,7) NULL,
    gps_longitude DECIMAL(10,7) NULL,
    taken_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX idx_vlp_visit (visit_id)
);

ALTER TABLE ao_fast_prospects
    ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'AO' AFTER status,
    ADD COLUMN visit_id BIGINT UNSIGNED NULL AFTER source,
    ADD INDEX idx_afp_visit (visit_id);
```

Catatan:
- Tanpa foreign key lintas modul; relasi dijaga di aplikasi.
- `source` membuat AO bisa membedakan input AO sendiri vs Visit Light.
- `visit_id` membuat AO bisa membuka laporan foto/keterangan.

Foto disimpan di `public/uploads/visit-light/{Ymd}/{random}.jpg`
(nama acak 32 karakter, bukan `time()`).

---

## 7. Integrasi tampilan laporan di AO

Tujuan: pengguna membuka **AO → Customer → tab Input Prospek** dan melihat
laporan yang diinput dari Visit Light.

Perubahan di AO (kecil, read-only):

1. Model `App\Models\VlVisit` (tabel `vl_visits`) + relasi `photos`.
2. `AoFastProspect` diberi relasi `visit()`.
3. `AoFastProspectController@index` eager-load `visit.photos`.
4. `resources/views/so/fast_prospect/index.blade.php`:
   - baris dengan `source = visit_light` diberi badge **Visit Light**;
   - tombol **Laporan** membuka modal berisi foto, keterangan, GPS, waktu,
     dan identitas penginput;
   - tombol **Ajukan ke MIS** tetap memakai endpoint yang sudah ada.
5. Foto diakses via `VISIT_LIGHT_URL` (config AO) →
   `{VISIT_LIGHT_URL}/uploads/visit-light/...`.

Jika Visit Light dan AO satu host, `VISIT_LIGHT_URL` cukup diisi path lokal.
Tidak ada duplikasi data: laporan dibaca langsung dari tabel `vl_visits`.

---

## 8. Rute Visit Light

```php
GET  /login                 Auth\LoginController@showLogin
POST /login                 Auth\LoginController@login
POST /logout                Auth\LoginController@logout
GET  /module-sso            Auth\ModuleSsoController@login      (opsional)

GET  /                      HomeController@index                 (auth.user)
GET  /visit                 VisitController@index
GET  /visit/create          VisitController@create
POST /visit                 VisitController@store
GET  /visit/{id}            VisitController@show
GET  /customer/search       CustomerController@search           (JSON)
GET  /wilayah/{level}/{parent?} WilayahController@index         (proxy, cache)
```

Semua rute `visit` dibatasi `ao_pic = session('user_link')`.
Akses ke `visit/{id}` diverifikasi kepemilikan (bukan `findOrFail` polos).

---

## 9. UI/UX

### Layar

1. **Login** — username, password, tombol besar, pesan error jelas.
2. **Beranda** — sapaan, ringkasan hari ini, daftar visit terakhir,
   tombol besar `+ Visit Baru`.
3. **Pilih Customer** — search server-side, chip "Terakhir dikunjungi",
   segmented `Existing / Prospek`, tombol bawah "Customer belum terdaftar".
4. **Form Visit** — kartu customer, kamera (maks 3, retake), keterangan
   singkat (maks 500 karakter), ringkasan GPS, tombol simpan sticky.
5. **Sukses** — status simpan, tombol "Visit lagi" / "Lihat daftar".
6. **Detail Visit** — foto, keterangan, peta mini, status pengajuan.

### Prinsip

- Mobile-first, lebar konten maks 480 px.
- Bottom nav 3 item: Beranda / Visit / Profil.
- Target sentuh ≥ 48 px, font dasar 16 px, radius 16 px.
- Warna utama cyan `#0891b2`, netral `#f8fafc`, sukses `#16a34a`.
- Ikon Bootstrap Icons. Tanpa emoji (menghindari encoding rusak).
- Toast/bottom sheet, bukan `alert()`/`confirm()`.
- Kamera memakai `<input type="file" accept="image/*" capture="environment">`
  untuk foto langsung, plus tombol galeri (`accept="image/*" multiple`)
  dan fallback file picker.
- Foto dikompres di klien: maksimal sisi 1600 px, kualitas 0.8, lalu
  diturunkan bertahap sampai ≤ 2 MB sebelum upload.
- Server memberi watermark pita bawah: nama customer, `Visit Light ·
  dd/mm/yyyy HH:mm WIB`, dan koordinat GPS memakai `public/fonts/ARIALBD.TTF`.
  Bila font tidak tersedia, simpan tetap berhasil dengan font internal GD
  (kecil) dan peringatan di log; font wajib diunggah saat deploy.
- Offline queue (fase 2): simpan di IndexedDB, kirim saat online.

---

## 10. Keamanan

| Risiko | Penanganan |
|---|---|
| IDOR visit | Cek `ao_pic`/`user_link` pada setiap aksi |
| Upload berbahaya | Validasi MIME + ekstensi, re-encode gambar server-side, batas 2 MB |
| Nama file tabrakan | Random 32 char + folder tanggal |
| CSRF | Middleware web default, token di setiap form |
| Brute force login | `throttle:10,1` pada POST /login |
| SSRF wilayah | Domain tetap, cache 24 jam (sama seperti AO) |
| Kebocoran password | Tidak menyimpan password; verifikasi di memori dari API |
| Foto publik | Nama acak; opsional signed URL fase 2 |

Konfigurasi: `APP_DEBUG=false` di produksi, `APP_ENV=production`, log rotate.

---

## 11. Konfigurasi `.env` Visit Light

```dotenv
APP_NAME="Visit Light"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/visit_sales/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agenda_ao          # sama dengan AO
DB_USERNAME=...                # sama dengan AO
DB_PASSWORD=...

USER_API_URL=https://lssoft88.xyz/api
AGENDA_TOKEN=...               # sama dengan AO
CUSTOMER_API_BASE_URL=https://lssoft88.xyz/api
CUSTOMER_API_PASSWORD=...

MODULE_SSO_KEY=...             # opsional, untuk /module-sso
VISIT_LIGHT_URL=http://localhost/visit_sales/public
```

Tidak ada `TRANS_BASE_URL` tulis; hanya baca customer API.

---

## 12. Rencana kerja

| Fase | Isi | Output |
|---|---|---|
| 0 | Spesifikasi + mockup (dokumen ini) | Persetujuan |
| 1 | Fondasi: koneksi DB AO, login API, session, middleware, layout mobile | Bisa login |
| 2 | Customer search + pilih customer | Daftar customer tampil |
| 3 | Form visit, kamera, upload, simpan `vl_visits` | Visit tersimpan |
| 4 | Input customer manual → `ao_fast_prospects` | Muncul di AO |
| 5 | Integrasi laporan di AO (badge + modal) | Laporan terlihat |
| 6 | Poles UI, validasi, uji perangkat, dokumentasi | Siap pakai |

Fase 1–3 adalah inti yang bisa dicoba lebih dulu.

---

## 13. Kriteria selesai

- [ ] Login dengan akun AO berhasil tanpa tabel user lokal.
- [ ] Customer existing & prospek tampil sesuai `user_link`, bukan `created_by`.
- [ ] Visit tersimpan dengan jenis kegiatan `Visit` dan 1–3 foto.
- [ ] Customer manual tersimpan sebagai draft `ao_fast_prospects` dan
      tampil di AO > Input Prospek dengan laporan foto/keterangan/GPS.
- [ ] Pengajuan ke MIS tetap dari AO dan data customer terbawa.
- [ ] Tidak ada akses visit milik AO lain (uji IDOR).
- [ ] Tampilan nyaman di layar 360 px.
- [ ] Tidak ada `alert()`/emoji rusak di UI.
