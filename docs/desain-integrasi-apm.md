# Desain Integrasi Data APM — Visit Terpadu

Versi: 0.1 (draf) · 16 Desember 2026 · Status: **RANCANGAN, BUKAN KEPUTUSAN**

Dokumen ini merancang cara data kunjungan Visit Light sampai ke modul APM.
Semua pilihan di sini masih usulan. Implementasi baru boleh dimulai setelah
**KB-08 bagian integrasi data** diputuskan di sheet `9. Keputusan & Risiko`
pada `docs/BRD_PRD_Visit_Terpadu_AO_APM.xlsx`.

Acuan terkait: FR-12, FR-15, FR-17, KB-08, KB-13, RK-01, RK-04, T-07, T-16.

---

## 1. Kondisi saat ini (fakta, bukan usulan)

### Visit Light (`agenda_ao`)

- Kunjungan AO disimpan di `vl_visits` + `vl_visit_photos` (folder
  `public/uploads/visit-light/`).
- Foto: 1–3 file, JPEG/PNG/WebP, maks 2 MB, diperkecil ke 1600 px, diberi
  watermark waktu/lokasi.
- Kunjungan customer existing didorong ke **File Doctor AO**
  (`file_doctor_headers` / `file_doctor_lists`) di database yang sama.
- Akun APM sudah bisa login dari database `ppi_apm`, ditandai
  `account_type = apm`, `user_link = apm:<username|email>`, tetapi semua
  route kunjungan masih ditolak middleware `ao.only`.
- Visit Light saat ini **hanya membaca** database APM (tabel `users`).

### Modul APM (`ppi_apm`)

- Punya tabel kunjungan sendiri: `sales_visits` dan `sales_visit_photos`.
- `sales_visits`: `customer_id`, `crm_customer_id`, `customer_source`,
  `customer_name`, `user_id` (FK ke `users`), `visit_date`, check-in/out
  (waktu + lat/lng), `note`.
- `sales_visit_photos`: `visit_id`, `file`, `gps_latitude/longitude`,
  `taken_at`.
- Customer APM ada di `master_customer` (punya `latitude/longitude`,
  `geo_accuracy`) dan absensi di `attendances`.
- Tidak ada kolom idempotensi, status penerimaan, atau audit koreksi pada
  `sales_visits`.

### Konsekuensi

Struktur `vl_visits` dan `sales_visits` **tidak identik**. Tidak ada kunci
bersama kecuali `customer_id` pada sebagian data, dan `user_id` berbeda
domain (AO API vs `users` APM). Karena itu integrasi tidak bisa berupa
"tulis langsung ke tabel APM" tanpa aturan pemetaan dan idempotensi.

---

## 2. Pilihan arsitektur

| Opsi | Cara | Kelebihan | Kekurangan | Penilaian |
|---|---|---|---|---|
| A. Dual-write langsung | Visit Light menulis `sales_visits` + `sales_visit_photos` di `ppi_apm` saat simpan | Data langsung terlihat di APM | Menulis lintas database dalam satu request; gagal sebagian meninggalkan data ganda; butuh hak tulis ke DB APM; mengikat skema APM | **Tidak disarankan** |
| B. Outbox + API APM | Visit Light menyimpan kunjungan lokal + baris outbox; job mengirim ke endpoint APM; APM yang menulis | Atomik di sisi Visit Light; retry aman dengan idempotency key; APM tetap pemilik skemanya | Butuh endpoint & job; ada jeda terkirim | **Disarankan** |
| C. Ekspor berkala | Job membaca kunjungan belum terkirim, menulis file/DB staging, APM mengimpor | Paling longgar | Tidak ada umpan balik status; sulit memenuhi FR-15 | Cadangan |
| D. Satu database bersama | Gabungkan tabel | Tidak ada sinkronisasi | Mengubah arsitektur & izin; risiko besar | **Ditolak** |

Rekomendasi: **Opsi B (outbox + API)**. Visit Light tetap pemilik data
kunjungan AO/APM yang dicatat di modul ini; APM tetap pemilik tampilan dan
tabel kunjungannya. Status penerimaan terlihat di Visit Light.

---

## 3. Rancangan Opsi B

### 3.1 Alur

1. Pengguna menyimpan kunjungan → `vl_visits` + foto ditulis dalam satu
   transaksi (sudah berjalan; file yatim sudah dibersihkan).
2. Dalam transaksi yang sama, tulis satu baris `vl_visit_outbox`
   (`status = pending`).
3. Job antrean (`SendVisitToApm`) mengambil baris pending, mengirim POST ke
   endpoint APM, lalu menandai `sent` atau `failed` (+ jumlah percobaan,
   pesan error).
4. Bila APM membalas sukses (atau `duplicate` karena idempotency key sama),
   baris menjadi `sent` dan `vl_visits.status` berubah `draft → synced`.
5. Bila gagal, baris tetap `pending`/`failed` dan dapat di-retry. UI
   menampilkan "Belum terkirim ke APM", bukan "berhasil".

Kunjungan yang dibatalkan sebelum terkirim: baris outbox dibatalkan, tidak
dikirim. Kunjungan yang sudah terkirim lalu dibatalkan: kirim event
pembatalan (lihat 3.5).

### 3.2 Tabel baru di Visit Light (usulan)

`vl_visit_outbox`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `visit_id` | bigint | FK `vl_visits` |
| `client_uuid` | char(36) | Kunci idempotensi, unik, dibuat saat simpan |
| `payload` | json | Snapshot data yang dikirim (tanpa file biner) |
| `status` | enum | `pending`, `sending`, `sent`, `failed`, `cancelled` |
| `attempts` | int | Jumlah percobaan |
| `last_error` | text | Pesan terakhir |
| `sent_at` | datetime | Waktu diterima APM |
| `apm_visit_id` | bigint | ID kunjungan di `sales_visits` |
| `created_at/updated_at` | datetime | |

Unik: (`visit_id`) untuk mencegah dua baris per kunjungan, dan
(`client_uuid`).

### 3.3 Kontrak payload (usulan)

```json
{
  "client_uuid": "9f1c...",
  "source": "visit-light",
  "account_type": "apm",
  "visit": {
    "customer_id": 123,
    "customer_source": "existing",
    "customer_name": "Toko Contoh",
    "visit_date": "2026-12-16",
    "checkin_at": "2026-12-16T01:30:00+07:00",
    "checkin_lat": -7.9,
    "checkin_lng": 112.6,
    "note": "Catatan kunjungan",
    "photos": [
      {
        "client_uuid": "foto-1",
        "url": "https://visit.example/uploads/visit-light/2026/12/16/xxx.jpg",
        "gps_latitude": -7.9,
        "gps_longitude": 112.6,
        "taken_at": "2026-12-16T01:30:05+07:00"
      }
    ]
  }
}
```

Pemetaan medan `vl_visits` → `sales_visits`:

| Visit Light | APM | Catatan |
|---|---|---|
| `customer_id` | `customer_id` | Hanya bila sumbernya customer APM; kalau tidak, `NULL` + `crm_customer_id`/prospek |
| `customer_name` | `customer_name` | Selalu dikirim sebagai snapshot |
| `customer_source` | `customer_source` | `existing` / `prospect` / `manual` |
| `user_id`/`username` | `user_id` | **Harus dipetakan** ke `users.id` APM; jangan kirim id mentah lintas aplikasi |
| `visit_date` | `visit_date` | Tanggal WIB, bukan UTC |
| `gps_latitude/longitude` | `checkin_lat/lng` | Check-in kunjungan |
| catatan | `note` | |
| foto | `sales_visit_photos` | Via URL, bukan biner |

### 3.4 Idempotensi & retry

- `client_uuid` dibuat **sekali** saat kunjungan disimpan; retry memakai
  nilai yang sama.
- Endpoint APM wajib unik pada `client_uuid` dan mengembalikan hasil yang
  sama untuk permintaan ulang (`200` + `apm_visit_id`, atau `409 duplicate`
  dengan id yang sudah ada).
- Retry memakai backoff eksponensial dan batas percobaan; setelah batas,
  status `failed` dan muncul di daftar "perlu ditindaklanjuti".
- Job harus aman dijalankan paralel: klaim baris (`sending` + lock) sebelum
  kirim; jangan menandai `sent` sebelum APM membalas.

### 3.5 Pembatalan & koreksi

- Batal sebelum `sent`: batalkan baris outbox; tidak ada perubahan di APM.
- Batal setelah `sent`: kirim event `cancel` dengan `client_uuid` yang sama;
  APM menandai batal (perlu kolom status di `sales_visits` atau tabel audit).
- Koreksi: kirim event `update` dengan versi/`updated_at`; APM menyimpan
  audit. Aturan koreksi masih menunggu KB yang terkait FR-17.

### 3.6 Foto

- APM menerima **URL** foto, bukan unggahan biner, agar tidak menggandakan
  penyimpanan.
- Konsekuensi: URL harus dapat diakses dari server APM (jaringan/internal),
  dan file tidak boleh dihapus selama masih dirujuk. Kebijakan retensi foto
  menunggu NFR/privasi (T-13).
- Alternatif bila URL tidak dapat diakses: APM mengunduh sekali lalu
  menyimpan salinan; ini menambah kebutuhan penyimpanan dan aturan hapus.

---

## 4. Dampak ke Visit Light bila disetujui

- Migrasi tabel `vl_visit_outbox` + job antrean (perlu `QUEUE_CONNECTION`
  yang nyata di produksi; saat ini default `sync`).
- `VisitController@store` menulis baris outbox di dalam transaksi yang sudah
  ada.
- Status kunjungan di UI dan daftar perlu membedakan `draft`, `synced`,
  `cancelled`, dan "belum terkirim".
- Middleware `ao.only` dibuka bertahap untuk APM **hanya** setelah kontrak
  dan pemetaan user disepakati.
- Test baru: idempotensi retry, gagal kirim, batal sebelum/sesudah kirim,
  pemetaan user/customer, dan foto URL.

## 5. Keputusan yang masih dibutuhkan (KB-08)

1. **Arah integrasi**: outbox + API (disarankan) atau opsi lain.
2. **Pemilik data**: apakah `sales_visits` APM tetap sumber tampilan APM,
   sedangkan Visit Light sumber pencatatan?
3. **Pemetaan user**: bagaimana `users.id` APM ditentukan saat login
   (`source_user_id`? `vendor_id`? email?) dan apakah disimpan di sesi.
4. **Cakupan customer**: apakah APM hanya boleh mencatat `master_customer`
   miliknya, atau juga prospek Visit Light.
5. **Foto**: URL atau salinan; siapa yang menyimpan dan berapa lama.
6. **Pembatalan/koreksi**: apakah APM menerima event batal/update dan
   bagaimana auditnya.
7. **Kegagalan**: siapa yang menindaklanjuti status `failed`, dan berapa
   lama retry.
8. **Rilis**: apakah integrasi APM masuk Fase 3 (KB-13) atau lebih awal.

## 6. Yang bisa dikerjakan tanpa keputusan ini

- Test dan perbaikan alur AO (sudah berjalan).
- Dokumen ini sebagai bahan diskusi.
- Penyiapan kolom audit/idempotensi di sisi Visit Light **belum** dilakukan
  sampai arah integrasi disetujui, agar tidak membangun struktur yang salah.

## 7. Riwayat

| Versi | Tanggal | Perubahan |
|---|---|---|
| 0.1 | 16-12-2026 | Draf awal: fakta kedua skema, empat opsi, rancangan outbox + API, pemetaan medan, idempotensi, foto, dan daftar keputusan KB-08 |
