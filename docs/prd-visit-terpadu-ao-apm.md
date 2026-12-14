# PRD — Visit Terpadu (Visit Light → Modul AO & Modul APM)

| Item | Isi |
|---|---|
| Versi | 0.1 (draft untuk diskusi) |
| Tanggal | 14 Desember 2026 |
| Aplikasi utama | Visit Light (`visit_sales`) — PWA mobile |
| Modul penerima | AO (`taskManagement`), APM (`apm`) |
| Status | Menunggu keputusan atas Pertanyaan Terbuka (bagian 12) |

---

## 1. Latar Belakang

Saat ini kunjungan lapangan hanya tercatat rapi untuk **AO/Officer**:

- Visit Light dan modul AO memakai database yang sama (`agenda_ao`). AO sudah membaca laporan kunjungan dari `vl_visits` + `vl_visit_photos`, dan prospek baru dari Visit Light masuk ke `ao_fast_prospects` (status `draft` → `diajukan` → dikirim ke MIS `/api/v1/prospek/receive`).
- Modul **APM/SPG** memakai database terpisah (`lssoftxy_ppi_apm`). Prospek dicatat di `master_customer` lewat modal "Entry Prospek" dan dimutasi ke CRM. **Belum ada log kunjungan per tanggal** — hanya checkbox `visit` (0/1) dan modul absensi (check-in), yang bukan catatan kunjungan bisnis.
- Form prospek baru di Visit Light saat ini harus diisi lengkap saat itu juga (PIC, toko, HP, kota, provinsi wajib; foto 1–3 wajib). Di lapangan (sedang di jalan, melihat toko parfum) ini terasa lambat.

Manajer meminta pola **"isi cepat di lapangan, lengkapi nanti"**: data minimal diisi saat visit, kemudian dilengkapi di kantor (Officer) atau di rumah (SPG/APM).

## 2. Tujuan

1. Visit Light menjadi **satu aplikasi input kunjungan lapangan** untuk AO/Officer dan APM/SPG.
2. Data kunjungan dan prospek dari Visit Light **otomatis diterima** di modul AO dan modul APM sesuai pemilik datanya.
3. Kedua modul bisa **mengumpulkan, me-review, dan breakdown** data kunjungan (per user, per customer, per periode, per wilayah, per status).
4. Input prospek baru di lapangan **≤ 60 detik** (form cepat), kelengkapan dilakukan belakangan dengan alur yang jelas.
5. Tidak ada data kunjungan yang "menggantung" tanpa tindak lanjut: ada status, pengingat, dan eskalasi.

## 3. Di Luar Lingkup (fase ini)

- Order/transaksi dari Visit Light.
- Mengganti modul absensi APM (tetap berjalan; boleh dihubungkan di fase lanjut).
- Perubahan alur approval di MIS/CRM pusat (kita hanya mengirim ke endpoint yang sudah ada).

## 4. Pengguna & Peran

| Peran | Modul asal | Kebutuhan utama di Visit Light | Lokasi melengkapi data |
|---|---|---|---|
| AO / Officer | AO | Visit customer existing & prospek, input prospek baru cepat | Kantor (bisa via Visit Light atau modul AO) |
| APM / SPG | APM | Visit toko, input prospek baru cepat | Rumah (via Visit Light di HP) |
| Manajer / Supervisor | AO & APM | Monitoring kunjungan, review, lihat yang belum dilengkapi, eskalasi | Desktop modul AO / APM |
| Owner | — | Rekap tingkat atas | Desktop |

**Catatan teknis penting:** login Visit Light saat ini memverifikasi user lewat API `superusers` (akun AO). User APM tersimpan di tabel `users` lokal APM (role `dev/admin/spg`). Perlu **pemetaan identitas** (lihat 8.1).

## 5. Ringkasan Alur (User Journey)

### 5.1 Visit customer existing / prospek yang sudah ada
1. User buka Visit Light → cari customer (existing atau prospek, sesuai cakupan modulnya).
2. Ambil foto (maks 3) + keterangan singkat + GPS otomatis → Simpan.
3. Status langsung **Selesai** (tidak perlu dilengkapi), tercatat di riwayat kunjungan customer tsb dan terlihat di modul pemiliknya.

### 5.2 Prospek baru di jalan (Form Cepat)
1. User melihat toko parfum → tombol **"+ Prospek Baru (Cepat)"**.
2. Isi form cepat (bagian 6.1) → foto maks 3 → Simpan. GPS diambil otomatis.
3. Sistem cek duplikat (HP / nama toko) secara langsung; bila mirip, tampilkan peringatan + opsi "ini toko yang sama → jadikan visit ke prospek itu".
4. Status: **Perlu Dilengkapi**.
5. Setelah kembali (kantor/rumah), user buka menu **"Perlu Dilengkapi"** → lengkapi field tambahan (bagian 6.2) → **Ajukan**.
6. Data diteruskan ke modul pemilik (AO → `ao_fast_prospects` → MIS; APM → `master_customer` → CRM).

## 6. Kebutuhan Fungsional

### 6.1 Form Cepat (lapangan)

| Field | Wajib | Catatan |
|---|---|---|
| Nama PIC (penanggung jawab saat visit) | Ya | |
| Nama toko | Ya | |
| No. HP | Ya | Normalisasi `phone_norm`, cek duplikat realtime |
| Kota | Ya | Dropdown wilayah (data wilayah yang sudah ada) |
| Provinsi | Ya | Otomatis terisi dari kota bila memungkinkan |
| Alamat | Opsional di lapangan | Bisa diisi otomatis dari GPS (reverse geocode) lalu dikoreksi |
| Foto | Min 1, maks 3 | Kamera/galeri, kompres di browser, watermark (perilaku sekarang) |
| Keterangan singkat | Opsional | Maks 500 karakter |
| GPS + akurasi | Otomatis | Tidak memblokir simpan bila gagal, tapi diberi flag |

> Perbedaan dari form saat ini (`resources/views/visit/manual.blade.php`): alamat tetap opsional, kecamatan/kelurahan dipindah ke tahap melengkapi, tampilan dipadatkan jadi 1 layar.

### 6.2 Form Melengkapi (kantor/rumah)

Field tambahan mengikuti kebutuhan modul tujuan:

| Field | AO (`ao_fast_prospects`) | APM (`master_customer`) |
|---|---|---|
| Kecamatan, kelurahan | Ya | Ya |
| Alamat lengkap | Ya | Ya (syarat mutasi) |
| Jabatan PIC | — | Ya |
| Brand, kemasan, CP | Ya (kolom sudah ada) | — |
| Model bisnis, media sosial, marketplace, cabang | — | Ya (kolom sudah ada) |
| Flag "sudah transaksi" | — | Ya (memicu mutasi ke CRM bila lengkap) |
| Catatan hasil visit (potensi, minat, tindak lanjut) | Ya | Ya |
| Jadwal follow-up berikutnya | Opsional | Opsional |

Bisa dilakukan di Visit Light (HP) **dan** di modul pemilik (desktop). Keduanya mengubah record yang sama.

### 6.3 Stepper / Status per Kunjungan & Prospek

**Rekomendasi: ya, dibuat stepper**, karena form cepat menciptakan data yang belum final dan harus terlihat posisinya.

```
[1] Tercatat di lapangan → [2] Dilengkapi → [3] Diajukan → [4] Direview → [5] Disetujui / Menjadi customer
                                                             └→ Dikembalikan (revisi) → kembali ke [2]
```

| Status (kode) | Arti | Siapa yang menggerakkan |
|---|---|---|
| `captured` | Form cepat tersimpan | User lapangan |
| `completed` | Field wajib tahap 2 lengkap, belum diajukan | User |
| `submitted` | Diajukan ke modul pemilik | User |
| `reviewed` | Sudah dicek manajer/admin modul | Manajer |
| `approved` | Diterima MIS/CRM (AO: `diajukan` terkirim; APM: `is_mutated=1`) | Sistem |
| `returned` | Dikembalikan untuk revisi, wajib ada alasan | Manajer |
| `expired` | Melewati batas waktu tanpa dilengkapi (lihat 6.4) | Sistem |
| `cancelled` | Dibatalkan user (sebelum diajukan) | User |

Visit ke customer existing/prospek lama langsung `approved`-equivalent (status `done`), tidak melalui stepper.

Stepper ditampilkan di: kartu riwayat Visit Light, detail prospek di modul AO & APM, dan dashboard manajer.

### 6.4 Penanganan "Lupa Melengkapi"

| Waktu (sejak `captured`) | Aksi sistem |
|---|---|
| Hari H pukul 17.00 | Pengingat di Visit Light (badge + notifikasi PWA) "Ada N prospek perlu dilengkapi" |
| H+1 pukul 08.00 | Pengingat ulang, banner merah di beranda Visit Light |
| H+2 | Masuk daftar **"Terlambat"** di dashboard manajer |
| H+3 (default, bisa diatur) | **Batas input baru**: user dengan ≥ N (default 5) data terlambat tidak bisa membuat Form Cepat baru sampai melengkapi (visit customer existing tetap boleh) |
| H+7 | Status `expired`; data tetap tersimpan, bisa dibuka lagi oleh manajer ("aktifkan kembali") atau diambil alih (lihat di bawah) |

Opsi tambahan:
- **Ambil alih / delegasi**: manajer atau admin modul bisa melengkapi atau menugaskan ke user lain.
- **Rekap mingguan** per user (jumlah captured vs completed vs expired) sebagai KPI kedisiplinan.

Semua batas waktu disimpan di `config/visit_light.php` agar mudah diubah.

### 6.5 Penerimaan Data di Modul AO
- Prospek baru: tetap memakai `ao_fast_prospects` (sudah berjalan). Status `draft` diperluas sesuai stepper, atau stepper disimpan di `vl_visits` dan dipetakan (lihat 8.2).
- Menu baru **"Rekap Visit"**: tabel kunjungan dari `vl_visits` dengan filter tanggal, user, customer, wilayah, status, sumber (existing/prospek/baru); detail menampilkan foto, GPS, trust score, stepper.
- Riwayat visit per customer pada halaman detail customer/prospek.
- Export Excel (opsional, fase 2).

### 6.6 Penerimaan Data di Modul APM
- Prospek baru dari SPG masuk ke `master_customer` (`created_by` = user APM, `visit=1`, `is_mutated=0`), lalu mengikuti alur mutasi CRM yang sudah ada.
- **Tabel kunjungan baru** di APM tidak dibuat ganda; APM membaca kunjungan dari Visit Light lewat API (rekomendasi, lihat 8.3).
- Menu baru **"Riwayat Visit"** di APM: daftar kunjungan SPG, filter sama seperti AO, detail foto/GPS/stepper.
- Customer pusat (dari CRM `/api/v1/prospek/my-data`) dapat dipilih sebagai target visit oleh SPG.

### 6.7 Sumber Data Customer per Modul (saat cari customer)

| Modul | Existing | Prospek lama | Prospek baru |
|---|---|---|---|
| AO | API customer `/customers/search/name` (sudah) | `ao_fast_prospects` + API mode prospek (sudah) | Form Cepat → `ao_fast_prospects` |
| APM | Data pusat via CRM `my-data` | `master_customer` milik user (`is_mutated=0`) | Form Cepat → `master_customer` |

## 7. Kebutuhan Non-Fungsional

- **Kecepatan**: Form Cepat ≤ 60 detik termasuk foto; halaman ringan untuk sinyal lemah.
- **Offline (fase 2, direkomendasikan)**: simpan Form Cepat ke antrean lokal (IndexedDB) bila tidak ada sinyal, kirim otomatis saat online.
- **Integritas**: foto bukti tetap wajib minimal 1; GPS & trust score (sudah ada) tetap dicatat untuk mencegah visit fiktif.
- **Keamanan**: endpoint antar-modul memakai token di `.env` (bukan ditulis di kode). Catatan: beberapa controller APM saat ini menyimpan kredensial API secara inline — disarankan dipindah ke `.env` saat integrasi ini dikerjakan.
- **Audit**: setiap perubahan status tercatat (siapa, kapan, dari → ke, alasan).

## 8. Rancangan Teknis (usulan)

### 8.1 Identitas & Modul User
- Tambah kolom `module` (`AO`/`APM`) dan `external_user_id` pada `vl_visits`.
- Login Visit Light:
  - AO: tetap via API `superusers` / SSO portal (sudah).
  - APM: via SSO portal yang sudah ada di APM (`ModuleSsoController`) atau endpoint verifikasi user APM baru. Sesi menyimpan `module=APM`, `apm_user_id`.
- Hak akses fitur di Visit Light ditentukan oleh `module`.

### 8.2 Status
- Tambah kolom `flow_status` + `captured_at`, `completed_at`, `submitted_at`, `reviewed_by`, `reviewed_at`, `return_reason`, `due_at` pada `vl_visits` (atau tabel prospek terpadu baru `vl_prospect_drafts` — diputuskan saat desain teknis).
- Tabel `vl_visit_status_logs` untuk audit.
- Pemetaan ke AO: `captured/completed` = `draft`, `submitted` = `diajukan`.
- Pemetaan ke APM: `submitted` = baris `master_customer` dibuat, `approved` = `is_mutated=1`.

### 8.3 Integrasi APM (DB terpisah) — opsi

| Opsi | Cara | Kelebihan | Kekurangan |
|---|---|---|---|
| A | Visit Light punya koneksi DB kedua `apm` dan menulis langsung ke `master_customer` | Cepat dibuat | Coupling tinggi, butuh akses DB lintas server di produksi |
| **B (rekomendasi)** | APM menyediakan API (Sanctum token): `POST /api/visit-light/prospek`, `GET /api/visit-light/users/verify`; APM membaca kunjungan dari API Visit Light `GET /api/visits?module=APM` | Batas jelas, aman, aturan bisnis APM tetap di APM | Perlu buat endpoint di dua sisi |
| C | Visit Light langsung kirim ke CRM `/api/v1/prospek/receive` | Paling sedikit kode | Melewati APM, data lokal APM tidak terbentuk |

### 8.4 Pengingat
- Laravel scheduler (`php artisan schedule:run` via Task Scheduler Windows/cron) untuk hitung keterlambatan, set `expired`, dan kirim notifikasi.
- Notifikasi: badge in-app + Web Push PWA (fase 1: in-app saja; push fase 2). Opsional WhatsApp ke manajer (fase lanjut).

## 9. Fase Rilis (usulan)

| Fase | Isi |
|---|---|
| 1 | Form Cepat + menu "Perlu Dilengkapi" + stepper + pengingat in-app (AO dulu, karena DB sudah sama) |
| 2 | Rekap Visit di modul AO + dashboard manajer + aturan batas input baru & expired |
| 3 | Integrasi APM (login SPG, API prospek, Riwayat Visit di APM) |
| 4 | Offline queue, Web Push, export Excel, delegasi |

## 10. Metrik Keberhasilan

- Rata-rata waktu input Form Cepat ≤ 60 detik.
- ≥ 90% Form Cepat dilengkapi dalam ≤ 2 hari.
- < 5% data berakhir `expired`.
- 100% kunjungan SPG tercatat sebagai log (bukan hanya checkbox `visit`).

## 11. Risiko

- Identitas user AO vs APM berbeda sumber → salah atribusi data bila pemetaan keliru.
- Duplikasi prospek antara AO dan APM untuk toko yang sama (belum ada cek duplikat lintas modul).
- Data lapangan tanpa sinyal hilang bila offline belum tersedia.
- Aturan "batas input baru" bisa menghambat di lapangan bila terlalu ketat.

## 12. Pertanyaan Terbuka (perlu keputusan)

1. **Login SPG/APM**: apakah SPG akan login ke Visit Light dengan akun APM (via SSO portal), atau dibuatkan akun di `superusers`?
2. **Integrasi APM**: setuju opsi B (API)? Apakah server APM dan `agenda_ao` di produksi berada di server MySQL yang sama?
3. **Duplikat lintas modul**: bila toko yang sama sudah jadi prospek AO lalu SPG input lagi (atau sebaliknya), apakah diblok, diperingatkan, atau dibiarkan (karena tim berbeda)?
4. **Siapa reviewer**: untuk AO siapa yang mereview (manajer / admin sales)? Untuk APM (admin APM / supervisor vendor)?
5. **Batas waktu lupa melengkapi**: setuju default H+3 batas input baru dan H+7 expired? Apakah blokir input baru boleh diterapkan?
6. **Visit customer existing oleh SPG**: apakah SPG boleh melihat semua customer pusat atau hanya di area/vendor-nya?
7. **Field melengkapi**: apakah daftar di 6.2 sudah sesuai, atau ada field wajib lain (mis. omzet perkiraan, jenis toko, brand pesaing)?
8. **Offline**: seberapa sering di lapangan tanpa sinyal? Menentukan apakah offline masuk fase 1.
9. **Visit berulang ke prospek baru yang belum selesai dilengkapi**: boleh dikunjungi lagi sebelum dilengkapi?
10. **Notifikasi ke manajer**: cukup dashboard, atau perlu WhatsApp/email harian?
