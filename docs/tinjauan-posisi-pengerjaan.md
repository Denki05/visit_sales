# Tinjauan Posisi Pengerjaan — Visit Terpadu AO & APM

| Item | Isi |
|---|---|
| Tanggal tinjauan | 16 Desember 2026 |
| Fase saat ini | **Implementasi bertahap** — alur kunjungan & rute AO selesai dan teruji otomatis; login APM selesai; rancangan integrasi data APM sudah ada (draf), pencatatan kunjungan APM belum |
| Dokumen utama | `docs/BRD_PRD_Visit_Terpadu_AO_APM.xlsx` versi **0.9** |
| Versi sebelumnya | `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.8.xlsx` |
| Disusun oleh | Denny / OpenCode |
| Tujuan | Agar siapa pun yang melanjutkan tahu posisi proyek, apa yang sudah ada, apa yang belum, dan keputusan apa yang harus diambil lebih dulu |

> Dokumen ini adalah peta posisi, bukan PRD. Sumber kebenaran kebutuhan tetap sheet di file xlsx.
> Bila terjadi perbedaan, xlsx versi terbaru yang dipakai; dokumen ini diperbarui setelah ada keputusan atau perubahan implementasi.

---

## 1. Ringkasan posisi

Proyek berada di **fase implementasi bertahap**. Alur kunjungan dan rute untuk AO sudah berjalan dan dilindungi test otomatis; login APM sudah jalan, tetapi pencatatan kunjungan APM dan integrasi datanya belum.

Yang sudah ada:

1. **Dokumentasi** — BRD/PRD xlsx sudah naik ke 0.9, dengan kondisi saat ini (as-is), NFR, model status, traceability, decision log, penyelarasan alur kunjungan/rute AO, 45 test otomatis, serta draf rancangan integrasi data APM. Dokumen naratif lama (`prd-visit-terpadu-ao-apm.md`) masih versi 0.1 dan belum disinkronkan.
2. **Implementasi Visit Light untuk AO** — sudah berjalan: login AO/SSO, pencarian customer, form kunjungan existing dan customer baru, foto + watermark + GPS, penyimpanan `vl_visits`, sinkronisasi ke AO File Doctor, draft `ao_fast_prospects`, pembatalan kunjungan draft, serta **rencana kunjungan/rute + peta** (di luar PRD). UI/UX-nya sudah dipadatkan untuk penggunaan lapangan (bottom sheet, navigasi bawah, area sentuh 44 px, bahasa awam).
3. **Implementasi login untuk APM** — sudah ada. Akun APM diverifikasi ke tabel `users` di database APM memakai username atau email, lalu ditandai `account_type = apm`. Route kunjungan AO-saja ditolak untuk APM sampai alur data APM disetujui. Rancangan integrasi data APM ada di `docs/desain-integrasi-apm.md` (draf); pencatatan kunjungan APM **belum ada**.
4. **Pengujian otomatis** — 16 Desember 2026 suite berisi **45 test / 341 assertion** (login APM, daftar & detail kunjungan, pembatalan, validasi simpan, batas foto/watermark/WIB, akses lintas user, alur simpan + File Doctor, serta 12 test rute). Status “berjalan” berarti lulus di lokal, bukan audit produksi.
5. **Fitur yang belum ada di kode** — pencatatan kunjungan APM, hasil diskusi, sampling varian, status “perlu dilengkapi”, pengingat, laporan/breakdown APM, review digital, konversi Calon Prospek, dan deteksi duplikat.
6. **Keputusan bisnis** — KB-08 sudah diputuskan untuk bagian login (memakai database APM); bagian integrasi data APM masih terbuka. KB-01 dan keputusan lain masih terbuka.

Kalimat singkat untuk melanjutkan: **alur kunjungan dan rute AO sudah jalan dan teruji otomatis; draf integrasi APM ada di `docs/desain-integrasi-apm.md`, tetapi jangan membuka alur kunjungan APM atau menulis ke DB APM sebelum integrasi data APM dan KB-01, KB-04, KB-05, KB-10, KB-12, KB-13 diputuskan. Gunakan v0.9 sebagai baseline.**

---

## 2. Peta posisi per area

| Area | Dokumen (v0.9) | Implementasi | Keputusan | Langkah berikut |
|---|---|---|---|---|
| Login & identitas | FR-01, BR-14, KB-08 | **Berjalan (AO + login APM)** | Login APM via DB APM diputuskan; integrasi data terbuka | Setujui draf `docs/desain-integrasi-apm.md` |
| Pencarian existing/prospek | FR-02 | Berjalan (AO) | Cakupan APM terbuka | Tentukan batas data APM |
| Catat Calon Prospek | FR-03, FR-18, FR-19 | Berjalan sebagai draft AO | Aturan duplikat & konversi | KB-11, KB-12 |
| Form cepat & foto | FR-04, BR-01/09, NFR-02/03 | Berjalan (1–3 foto, maks 2 MB, watermark) | Isian wajib | KB-01 |
| Hasil diskusi & sampling | FR-05, FR-06, BR-08 | Belum ada | Struktur & kewajiban | Tentukan field |
| Pelengkapan & pengingat | FR-08/09/10, BR-05/07, 5B | Belum ada | Definisi lengkap & pengingat | KB-01, KB-04, KB-06 |
| Penerimaan AO | FR-11 | Sebagian (File Doctor) | Definisi “diterima” | KB-04 |
| Penerimaan APM | FR-12/15 | Belum ada; baru draf rancangan | Kontrak & idempotensi | Setujui KB-08 lalu T-16 |
| Pembatalan & koreksi | FR-17, BR-10/11 | Pembatalan berjalan; koreksi belum | Batas & pelaku | KB-10 |
| Laporan & breakdown | FR-16 | AO terbatas; APM belum | Lingkup laporan | KB-09 |
| Review & TTD/stempel | FR-07/13, BR-03/04 | Belum ada | Wajib/tidak & pelaku | KB-02, KB-03 |
| Offline | NFR-15, KB-07 | Halaman fallback saja | Perlu/tidak | KB-07 |
| Pengujian | Sheet 8 (TC-01–TC-25) | Manual lokal + **45 test otomatis** (login, kunjungan, foto/akses, rute, simpan) | Prioritas uji lanjutan | T-09, T-15 |
| Rencana kunjungan & peta | **Di luar PRD** (`rencana-pemetaan-visit.md`) | Berjalan (AO): rute hari ini, urutan terdekat, nearby, check-in jarak, riwayat rute | Masuk PRD atau dokumen terpisah | Putuskan penempatan |

---

## 3. Apa yang sudah dikerjakan

### 3.1 Dokumentasi

| File | Isi / status |
|---|---|
| `docs/BRD_PRD_Visit_Terpadu_AO_APM.xlsx` | **v0.9**, 19 sheet. Dokumen utama untuk diskusi manajemen dan tim pelaksana. |
| `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.8.xlsx` | Arsip versi 0.8 (kondisi 45 test), untuk membandingkan perubahan. |
| `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.7.xlsx` | Arsip versi 0.7 (kondisi 33 test), untuk membandingkan perubahan. |
| `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.6.xlsx` | Arsip versi 0.6 (login APM), untuk membandingkan perubahan. |
| `docs/arsip/BRD_PRD_Visit_Terpadu_AO_APM_v0.4.xlsx` | Arsip versi lama, untuk membandingkan perubahan. |
| `docs/prd-visit-terpadu-ao-apm.md` | PRD naratif **v0.1**. Masih memuat tujuan awal (termasuk target ≤60 detik dan breakdown per user/periode). **Belum disinkronkan dengan v0.5.** |
| `docs/spesifikasi-visit-light.md` | Spesifikasi teknis Visit Light. Menjadi rujukan perilaku aplikasi. |
| `docs/status-implementasi.md` | Catatan status implementasi, uji manual lokal, dan **45 test otomatis** (16 Des 2026). |
| `docs/desain-integrasi-apm.md` | **Draf v0.1**: pilihan arsitektur integrasi data APM, usulan outbox + API, pemetaan medan, idempotensi, foto, dan delapan pertanyaan KB-08. Belum diputuskan, belum ada kode. |
| `docs/rencana-pemetaan-visit.md` | Rencana fitur rencana kunjungan/peta (terarah, longgar, bebas, nearby, anti fake GPS). **Di luar PRD ini**, sudah berjalan di kode. |
| `docs/flowchart-kunjungan-toko.svg` | Bahan visual alur kunjungan. |
| `docs/mockup/index.html` | Mockup UI Visit Light (alur input kunjungan cepat). |
| `docs/mockup/alur-rute-atm.html` | Mockup fitur rute/ATM; tidak terkait langsung dengan PRD ini. |

Catatan: dokumen naratif v0.1 dan xlsx v0.8 sekarang berbeda. Untuk sementara, **xlsx adalah acuan**; md sebaiknya diperbarui atau ditandai sebagai arsip setelah v0.8 disetujui.

### 3.2 Perubahan xlsx 0.4 → 0.5

| Sheet | Perubahan |
|---|---|
| `0. Ringkasan` | Versi 0.5, riwayat versi lengkap (0.1–0.5), keputusan diminta merujuk KB-01–KB-13, referensi tinjauan ini. |
| `Mulai di Sini` | Urutan baca baru, daftar “tidak dibuat” yang eksplisit, blok **Posisi Proyek Saat Ini**. |
| `0A. Kondisi Saat Ini vs Target` | **Sheet baru.** 18 komponen: kondisi kode, target PRD, gap, acuan. |
| `1. Ruang Lingkup` | Tambah laporan/breakdown dan pembatalan/koreksi; luar lingkup eksplisit (order, approval MIS/CRM, BI, migrasi, ekspor). |
| `3. Aturan Akses` | BR-10 pembatalan, BR-11 koreksi, BR-12 konversi, BR-13 privasi/retensi; BR-06 dirujuk ke FR-19. |
| `3A. Non-Fungsional & Keamanan` | **Sheet baru.** NFR-01–NFR-15: kinerja, foto, watermark, zona waktu, otorisasi, privasi, audit, retensi, idempotensi, observability, ketersediaan, kapasitas, kompatibilitas, usability, offline. |
| `4. Kebutuhan Fungsional` | FR-16 laporan/breakdown, FR-17 batal/koreksi, FR-18 konversi, FR-19 duplikat; FR-04 diselaraskan dengan batas foto 2 MB; aktor FR-15 diperbaiki. |
| `5. Alur Proses` | Blok alur pembatalan (D1–D4) dan koreksi (E1–E3) dengan akhir Z4–Z6. |
| `5A. Contoh Pergerakan Data` | Skenario D: pembatalan AO. |
| `5B. Model Status & Transisi` | **Sheet baru.** Empat dimensi status, 11 transisi, aturan penting. |
| `6. Pseudocode` | Langkah 9 pembatalan/koreksi dan 10 laporan/breakdown. |
| `7. Data & Integrasi` | Baris 13 audit/pembatalan, 14 kunci idempotensi, 15 rekap laporan. |
| `8. Kriteria Uji` | TC-14–TC-23: ukuran foto, duplikat, batal, konversi, rekap, isolasi APM, akses supervisor, zona waktu, retry paralel, kelengkapan. |
| `8A. Matriks Traceability` | **Sheet baru.** FR-01–FR-19 dipetakan ke BR, TC, tugas, dan status cakupan. |
| `9. Keputusan & Risiko` | **Ditulis ulang.** Decision log KB-01–KB-13 dengan opsi, rekomendasi, pemutus, tenggat, status; risiko RK-01–RK-13. |
| `10. Istilah` | Tambah Visit Light, File Doctor, MIS/CRM, SSO, modul, as-is/to-be, decision log; legenda status dokumen. |
| `11. Tugas & File` | T-10–T-16: model status, batal/koreksi, laporan, NFR/privasi, duplikat/konversi, sinkronisasi dokumen, integrasi APM. |
| `12. Prompt AI Agent` | Konteks v0.5 dan aturan “fase dokumentasi: jangan ubah kode”. |

### 3.2a Perubahan xlsx 0.5 → 0.6 (login APM)

| Sheet | Perubahan |
|---|---|
| `0. Ringkasan` | Versi 0.6; riwayat 0.6: login APM dari database APM dan test login. |
| `0A. Kondisi Saat Ini vs Target` | Login & identitas: akun APM sudah bisa login lewat DB APM; gap tersisa adalah integrasi data. Pengujian otomatis login dicatat. |
| `3. Aturan Akses` | BR-14: pemisahan akun AO/APM; akun APM hanya beranda sampai alur data APM disetujui. |
| `4. Kebutuhan Fungsional` | FR-01: dua sumber login (AO API, APM DB) dan penanda akun. |
| `8. Kriteria Uji` | TC-24 login APM berhasil; TC-25 akun APM ditolak di route kunjungan AO. |
| `8A. Matriks Traceability` | FR-01 merujuk TC-24/25 dan T-17; status “Sebagian berjalan (AO + login APM)”. |
| `9. Keputusan & Risiko` | KB-08 diperbarui: login via DB APM diputuskan 14-12-2026; integrasi data menyusul. |
| `10. Istilah` | Catatan sumber login AO/APM dan batas integrasi. |
| `11. Tugas & File` | T-02 sebagian berjalan; T-09 test login; T-17 implementasi login APM (Berjalan). |
| `12. Prompt AI Agent` | Konteks v0.6 dan larangan membuka kunjungan APM sebelum integrasi. |
| `Mulai di Sini` | Posisi proyek: login APM ada, kunjungan/integrasi APM belum. |

### 3.2b Implementasi 15 Desember 2026 (rute, UI/UX, test)

Tidak mengubah xlsx; perubahan ada di kode dan `docs/status-implementasi.md`.

| Area | Perubahan |
|---|---|
| Rencana & rute | Tab **Rute** (`/rencana`) menjadi riwayat rute; rute hari ini dengan urutan otomatis dari titik mulai, **Catat toko lain** (cari/toko baru/toko sekitar), aksi **Catat** & **Lewati**, batas 40 customer terdaftar + 5 toko baru, status rute `active/done`, serta `plan_id` pada kunjungan. |
| Layar selesai | `partials/done-screen.blade.php` sebagai bottom sheet untuk semua alur: toko berikutnya + `next_url`, progres `N dari M toko`, tautan detail `from_plan`, dan opsi selesai hari ini. |
| Check-in GPS | Pengukuran GPS hanya sekali di Konfirmasi Lokasi, diteruskan ke form dan dikunci di sana; tombol konfirmasi nonaktif sampai jarak terukur/gagal. |
| UI/UX & istilah | Navigasi bawah Beranda/Kunjungan/Rute, banner PWA non-blocking, `vlConfirm()` bottom sheet, lightbox foto, pagination berbahasa Indonesia, penyamaan istilah (Customer Terdaftar, Calon Prospek, Kunjungan, Rute, Konfirmasi Lokasi), area sentuh ≥44 px, grafik 7 hari di beranda. |
| Beranda | Ringkasan `N kunjungan hari ini`, kartu rute berbahasa awam (`Mulai dari …`/`Lanjut ke …`), grafik batang 7 hari (Senin–Minggu, WIB). |
| Pengujian | `tests/UsesAgendaDatabase.php` + 3 file test baru (26 test) melengkapi `ApmLoginTest`; total **33 test / 255 assertion** lulus. `phpunit.xml` tidak lagi menimpa `DB_DATABASE` ke `:memory:` agar test memakai koneksi `mysql` dari `.env` dengan rollback transaksi. |

Catatan: beberapa perubahan view masuk commit `ae97a65`; test dan pembaruan status masuk `6d25999`. Satu foto uji sempat ikut ter-commit di `public/uploads/visit-light/` dan sudah dikeluarkan dari git.

### 3.2c Perubahan xlsx 0.6 → 0.7 (penyelarasan kondisi)

Tidak ada aturan bisnis baru; yang diperbarui hanya kondisi saat ini dan status tugas.

| Sheet | Perubahan |
|---|---|
| `0. Ringkasan` | Versi 0.7 (16-12-2026), riwayat 0.7, referensi telaah 16-12, catatan penyelarasan. |
| `Mulai di Sini` | Posisi proyek: alur kunjungan & rute AO berjalan dengan 33 test otomatis; rute/peta di luar PRD; versi dokumen 0.7. |
| `0A. Kondisi Saat Ini vs Target` | Basis 16-12-2026; login dicatat diuji otomatis; rencana & peta diperluas (rute hari ini, riwayat, catat toko lain, toko sekitar); pengujian menjadi 33 test / 255 assertion. |
| `8A. Matriks Traceability` | Status FR-01, FR-04, FR-14 menyebut test otomatis; catatan traceability diperbarui. |
| `11. Tugas & File` | Status per 16-12-2026; T-06, T-09, T-10, T-11, T-12, T-15 disesuaikan dengan kode dan test saat ini. |
| `12. Prompt AI Agent` | Konteks v0.7: alur kunjungan/rute AO berjalan, tetap larangan membuka alur APM sebelum KB-08 integrasi. |

### 3.2d Perubahan xlsx 0.7 → 0.8 (penguatan test)

Tidak ada aturan bisnis baru; kondisi pengujian dan perbaikan teknis dicatat.

| Sheet | Perubahan |
|---|---|
| `0. Ringkasan` | Versi 0.8 (16-12-2026), riwayat 0.8, catatan penguatan test. |
| `Mulai di Sini` | Posisi proyek: 45 test otomatis; versi dokumen 0.8. |
| `0A. Kondisi Saat Ini vs Target` | Pengujian menjadi 45 test / 341 assertion (foto/watermark/WIB, akses lintas user, rute, simpan); file foto yatim sudah dibersihkan dan diuji. |
| `8A. Matriks Traceability` | Catatan traceability memakai 45 test. |
| `11. Tugas & File` | Test baru dicatat; T-09 dan T-15 menyebut 45 test. |
| `12. Prompt AI Agent` | Konteks v0.8 dengan 45 test otomatis. |

### 3.2e Perubahan xlsx 0.8 → 0.9 (rancangan integrasi APM)

Tidak ada aturan bisnis baru; yang ditambahkan adalah draf rancangan teknis.

| Sheet | Perubahan |
|---|---|
| `0. Ringkasan` | Versi 0.9 (16-12-2026), riwayat 0.9. |
| `Mulai di Sini` | Menunjuk `docs/desain-integrasi-apm.md` sebagai draf yang belum diputuskan. |
| `9. Keputusan & Risiko` | KB-08: mencatat draf desain integrasi (outbox + API, idempotensi, pemetaan user/customer, foto via URL); status tetap sebagian berjalan. |
| `11. Tugas & File` | T-07 dan T-16 berstatus “Draf rancangan kontrak (menunggu KB-08)” dengan rujukan dokumen desain. |
| `12. Prompt AI Agent` | Konteks v0.9; larangan menulis ke DB APM sebelum KB-08 disetujui. |

### 3.3 Implementasi yang sudah ada (repo `visit_sales`)

Bagian ini diringkas dari pembacaan kode dan `docs/status-implementasi.md`.

- **Login & SSO**
  - Login AO memakai API `superusers` AO (`App\Services\UserApiService`, `Auth\LoginController`), bukan tabel user lokal.
  - Login APM memakai tabel `users` di database APM (koneksi `apm`) lewat `App\Services\ApmUserService`; menerima username **atau** email, lalu `password_verify()`.
  - Akun APM ditandai `account_type = apm`, `account_role`, `account_source = apm_db`; user_link diberi awalan `apm:` agar tidak bertabrakan dengan AO.
  - Route kunjungan/pencarian AO dilindungi middleware `ao.only` (`App\Http\Middleware\AoOnly`); akun APM diarahkan ke beranda dengan pesan.
  - SSO portal dengan kode modul `VST` (`Auth\ModuleSsoController`).
  - Middleware `auth.user`; session memakai kunci yang sama dengan AO (`user_id`, `user_link`, `username`, `division`) ditambah kunci jenis akun.
- **Pencarian customer**
  - `App\Services\CustomerSearchService` dan `CustomerDetailService` memakai endpoint customer AO; pembatasan memakai `user_link`.
  - Endpoint `GET /customers/search`; pemilihan existing/prospek.
- **Form kunjungan**
  - `VisitController@manual` dan `@store`.
  - Validasi saat ini: foto **wajib 1–3**, `jpeg/jpg/png/webp`, **maks 2 MB** per file; untuk customer baru: nama PIC, toko, HP, kota, provinsi wajib; alamat dan keterangan opsional (keterangan maks 500 karakter).
  - Foto di-resize maksimal 1600 px, kualitas 80, diberi watermark nama toko, tanggal/jam WIB, dan koordinat.
  - Data disimpan ke `vl_visits` dan `vl_visit_photos`; timestamp DB UTC, tampilan/watermark `Asia/Jakarta`.
- **Sinkronisasi ke AO**
  - Kunjungan existing/prospek ditulis ke `file_doctor_headers` dan `file_doctor_lists` (kegiatan `Visit`), sehingga muncul di AO File Doctor → Review.
  - Calon prospek ditulis ke `ao_fast_prospects` dengan `source = visit_light` dan `visit_id`; pengajuan ke MIS tetap dari AO.
  - AO memiliki model baca-saja `VlVisit`/`VlVisitPhoto`, route laporan, badge, dan modal foto.
- **Pembatalan**
  - `VisitController@cancel`: hanya visit customer baru milik sendiri selama prospek masih draft; draft prospek di-soft-delete; bukti foto/GPS tetap disimpan untuk audit.
  - Visit customer existing belum bisa dibatalkan dari Visit Light karena File Doctor AO belum punya fitur hapus.
- **Rencana kunjungan & rute (di luar PRD)**
  - `vl_visit_plans`, `vl_visit_plan_items`, peta/nearby, check-in jarak, titik lokasi pengguna (`vl_user_places`), geo customer (`vl_customer_geo`), dan `trust_score`/`trust_level`/`gps_samples` pada visit.
  - `MappingController` menangani buat rute, rute hari ini (urutan terdekat dari titik mulai), lewati, selesai, mampir/catat toko tambahan, toko sekitar, riwayat rute, dan pengaturan titik.
  - Kunjungan yang dicatat dari rute membawa `plan_id`, sehingga item rute berubah `visited` dan layar selesai bisa menawarkan toko berikutnya.
  - Ini perlu diputuskan: masuk dokumen terpisah atau ditambahkan ke PRD.
- **Pengujian otomatis**
  - `tests/UsesAgendaDatabase.php` menjalankan test di koneksi `mysql` (database `.env`) dengan `DatabaseTransactions`, sehingga data uji di-rollback.
  - `tests/Feature/ApmLoginTest.php`, `VisitFeatureTest.php`, `VisitPhotoTest.php`, `VisitAccessTest.php`, `RoutePlanTest.php`, `VisitStoreFlowTest.php` — total **45 test / 341 assertion** (lulus 16 Des 2026).
  - `VisitPhotoTest` menutup batas foto 2 MB, format non-foto, resize 1600 px + watermark, font watermark hilang, batas hari WIB, dan file yatim saat transaksi gagal. `VisitAccessTest` menutup akun APM, tamu, rute/visi milik user lain, dan item rute lintas plan.
- **Ketahanan simpan**
  - File foto yang sudah tertulis ke disk dihapus bila transaksi simpan gagal (termasuk kegagalan penulisan File Doctor).
  - Font watermark dapat diatur lewat `visit_light.watermark_font` (default tetap `public/fonts/ARIALBD.TTF`).

### 3.4 Yang belum dikerjakan di kode

- Integrasi data ke modul APM (baru draf rancangan di `docs/desain-integrasi-apm.md`; belum ada kode).
- Pencatatan kunjungan APM (akun APM baru bisa login dan melihat beranda).
- Field hasil diskusi dan sampling varian (saat ini hanya `note`).
- Status/daftar “perlu dilengkapi” dan halaman pelengkapan.
- Pengingat dan eskalasi.
- Laporan/breakdown APM; AO baru sebatas File Doctor.
- Review digital, tanda tangan customer, stempel.
- Konversi Calon Prospek dan penautan visit lama.
- Deteksi duplikat berbasis HP/nama toko.
- Uji perangkat lapangan nyata (kamera, GPS, sinyal lemah), pembaca layar, dan audit produksi.

---

## 4. Keputusan yang membuka jalan

Gap teknis yang tersisa bukan lagi alur kunjungan AO — alur itu sudah berjalan dan teruji otomatis. Yang memblokir adalah integrasi data APM dan fitur lanjutan yang bergantung pada keputusan bisnis.

Urutan yang disarankan (bukan keputusan final):

| Prioritas | Kode | Topik | Mengapa didahulukan |
|---|---|---|---|
| 1 | **KB-08** | Identitas APM | Bagian login sudah diputuskan (DB APM). Bagian integrasi data masih memblokir FR-12/15 dan fitur kunjungan APM. |
| 2 | **KB-01** | Isian wajib & minimum foto | Menentukan validasi, status kelengkapan, dan TC-04/14/23. Kode saat ini sudah menetapkan aturan yang belum disetujui. |
| 3 | **KB-04** | Kapan data belum lengkap terlihat di modul | Menentukan alur C1 dan ekspektasi manajer. |
| 4 | **KB-05** | Cakupan akses | Menentukan hasil TC-07/19/20 dan desain otorisasi. |
| 5 | **KB-10 / KB-12** | Batal-koreksi dan duplikat | Menentukan perilaku data yang sudah berjalan (pembatalan) dan Calon Prospek. |
| 6 | **KB-13** | Penahapan | Menentukan urutan rilis dan menghindari pekerjaan tumpang tindih. |
| 7 | KB-02/03/06/07/09/11 | Bukti, review, pengingat, offline, laporan, konversi | Penting, tetapi bisa menyusul setelah fondasi di atas. |

**Syarat keluar dari fase dokumentasi (definition of ready):**

1. KB-01, KB-04, KB-05, KB-10, KB-12, KB-13 sudah diputuskan dan dicatat di sheet 9; KB-08 sudah diputuskan untuk login, sedangkan integrasi data APM masih terbuka.
2. FR/BR/TC yang terpengaruh sudah diperbarui; sheet 8A tetap konsisten.
3. Ruang lingkup dan penahapan disetujui (sheet 1 + KB-13).
4. Rencana uji dan lingkungan uji disepakati.
5. Nama penyetuju dan tanggal persetujuan diisi di sheet 0.

---

## 5. Rencana lanjutan

1. **Sinkronkan dokumen** — xlsx naik ke v0.9 dan tinjauan ke v1.5 (16 Des): draf rancangan integrasi APM, 45 test, perbaikan file yatim, dan CI lint tercatat. Arsip v0.6–v0.8 tersimpan di `docs/arsip/`.
2. **Review internal v0.9** — pastikan sheet 0A sesuai kenyataan dan tidak ada usulan yang terbaca sebagai aturan final. Login APM dan alur kunjungan/rute AO sudah tercatat sebagai kondisi saat ini.
3. **Sesi keputusan 1 (IT + manajer)** — bahas `docs/desain-integrasi-apm.md` dan putuskan KB-08 bagian integrasi data APM, lalu KB-01. Keluaran: arah integrasi (outbox + API atau lain), pemetaan `users.id`, cakupan customer, penanganan foto, dan isian wajib.
4. **Sesi keputusan 2 (manajer)** — KB-04, KB-05, KB-10, KB-12, KB-13. Keluaran: model akses, definisi diterima, aturan batal/duplikat, penahapan.
5. **Sesi keputusan 3** — KB-02, KB-03, KB-06, KB-07, KB-09, KB-11. Keluaran: bukti, review, pengingat, offline, laporan, konversi.
6. **Perbarui dokumen** — setiap keputusan langsung mengubah sheet 3/4/5/8/9/11 dan 8A. Jangan menunda ke akhir.
7. **Sinkronkan dokumen naratif** — perbarui `prd-visit-terpadu-ao-apm.md` ke v0.8 atau tandai sebagai arsip agar tidak ada dua versi yang dipercaya.
8. **Putuskan penempatan fitur rute/peta** — masuk PRD atau dokumen terpisah; saat ini fitur sudah berjalan tanpa payung PRD.
9. **Setelah keputusan siap** — lanjut ke tugas implementasi yang tersisa: integrasi data APM, pencatatan kunjungan APM, field hasil diskusi/sampling, kelengkapan & pengingat, laporan/breakdown, review/TTD, konversi, dan duplikat. T-17 (login APM) sudah selesai; alur kunjungan & rute AO juga sudah berjalan.

Agenda rapat yang disarankan (60–90 menit):

- 5 menit: posisi proyek dan batas fase (login APM, alur kunjungan/rute AO, dan test sudah selesai).
- 15 menit: KB-08 bagian integrasi data APM.
- 15 menit: KB-01 isian wajib + konsekuensi ke status kelengkapan.
- 15 menit: KB-04/KB-05 definisi diterima dan akses.
- 10 menit: KB-10/KB-12 batal dan duplikat.
- 10 menit: KB-13 penahapan.
- 5 menit: penutup, pemilik tindak lanjut, tanggal berikutnya.

---

## 6. Cara melanjutkan (handover)

### Urutan baca

1. `docs/BRD_PRD_Visit_Terpadu_AO_APM.xlsx` — sheet `Mulai di Sini` → `0. Ringkasan` → `0A. Kondisi Saat Ini vs Target`.
2. Lanjut ke `1. Ruang Lingkup` → `5. Alur Proses` → `5B. Model Status & Transisi` → `5A. Contoh Pergerakan Data`.
3. `9. Keputusan & Risiko` untuk melihat apa yang menunggu keputusan.
4. `8. Kriteria Uji` dan `8A. Matriks Traceability` sebelum menyentuh kode.
5. Dokumen ini untuk posisi dan rencana.

### Di mana melihat implementasi

- Login/SSO/APM: `app/Http/Controllers/Auth/`, `app/Services/UserApiService.php`, `app/Services/ApmUserService.php`, `app/Support/AccountType.php`, `app/Http/Middleware/AuthUser.php`, `app/Http/Middleware/AoOnly.php`.
- Test login & kunjungan: `tests/Feature/ApmLoginTest.php`, `tests/Feature/VisitFeatureTest.php`, `tests/Feature/VisitPhotoTest.php`, `tests/Feature/VisitAccessTest.php`, `tests/Feature/RoutePlanTest.php`, `tests/Feature/VisitStoreFlowTest.php`, `tests/UsesAgendaDatabase.php`; konfigurasi koneksi APM di `config/database.php` (`apm`). Jalankan `php vendor/bin/phpunit`.
- CI: `.github/workflows/lint.yml` (lint PHP + kompilasi Blade).
- Form & simpan visit: `app/Http/Controllers/VisitController.php`, `resources/views/visit/`, `resources/views/partials/capture-fields.blade.php`, `resources/views/partials/done-screen.blade.php`.
- Model & tabel: `app/Models/VlVisit.php`, `app/Models/VlVisitPhoto.php`, `app/Models/AoFastProspect.php`, `app/Models/VlVisitPlan.php`, `database/migrations/2026_11_19_*`.
- Rencana/peta: `app/Http/Controllers/MappingController.php`, `resources/views/mapping/`, `database/migrations/2026_11_30_*`, `docs/rencana-pemetaan-visit.md`.
- Status uji manual: `docs/status-implementasi.md`.

### Aturan kerja fase ini

- **Jangan mengubah kode** kecuali ada instruksi eksplisit; untuk perubahan berikutnya, pastikan keputusan terkait sudah disetujui atau dicatat sebagai keputusan sementara.
- Alur kunjungan & rute AO sudah berjalan; setiap perubahan perilaku di sana harus disertai test karena suite sudah tersedia (`php vendor/bin/phpunit`).
- Login APM sudah memakai database APM, tetapi **belum ada integrasi data**; jangan menganggap akun APM bisa mencatat kunjungan sampai alur data disetujui.
- Setiap asumsi baru dicatat di sheet 9, bukan disisipkan diam-diam ke aturan.
- Setiap perubahan implementasi harus memperbarui sheet 0A dan 8A.
- Jangan menghapus kolom “Status” atau “Keterangan”; justru itu yang menjaga agar dokumen tidak terbaca sebagai aturan final.
- Gunakan istilah yang konsisten: existing, prospek, Calon Prospek, kelengkapan, penerimaan, persetujuan.

---

## 7. Batas tinjauan dan asumsi

- Tinjauan kode langsung dilakukan pada repo **`visit_sales`**. Klaim tentang AO (`taskManagement`) diambil dari `docs/status-implementasi.md` dan PRD; **belum diverifikasi ulang** di repo AO pada sesi ini.
- Skema database APM dibaca langsung (24 tabel, termasuk `users`, `sales_visits`, dan `sales_visit_photos`), tetapi repo APM dan sistem pusat tidak diperiksa.
- Status “berjalan” berarti pernah diuji di lokal (manual atau test otomatis), **bukan jaminan produksi**.
- Login APM sudah diuji dengan test HTTP (username/email, password benar/salah, gating route) memakai data uji yang di-rollback. Uji dengan akun APM asli dan perangkat lapangan belum dilakukan.
- Alur kunjungan dan rute AO sudah diuji otomatis (45 test / 341 assertion) dan sebagian lewat browser headless, tetapi **belum diuji di perangkat nyata** (kamera, GPS, sinyal lemah, pembaca layar).
- Fitur rute/peta berjalan di luar PRD; jangan menganggapnya sudah disetujui sebagai lingkup resmi.
- Perilaku foto, field wajib, dan pembatalan dapat berubah setelah keputusan KB-01/KB-10; sheet 0A harus diperbarui saat itu terjadi.
- Belum ada uji pengguna lapangan (kamera asli, sinyal lemah, perangkat APM) yang tercatat.
- `docs/flowchart-kunjungan-toko.svg` dan `docs/mockup/index.html` belum diperbarui untuk pembatalan, model status 5B, login APM, dan FR baru; jangan dianggap sudah mencerminkan v0.9.
- Dokumen naratif `prd-visit-terpadu-ao-apm.md` masih v0.1; sampai diperbarui, gunakan xlsx v0.9 sebagai acuan.
- `docs/desain-integrasi-apm.md` adalah **draf usulan**, bukan keputusan. Opsi outbox + API dan pemetaan medan belum disetujui.
- Penyelarasan xlsx v0.7–v0.9 hanya memperbarui kondisi, status tugas, dan menambahkan draf rancangan; tidak ada keputusan bisnis baru yang diambil.
- CI lint baru mencakup sintaks PHP dan kompilasi Blade; test fitur penuh belum jalan di CI karena membutuhkan skema `agenda_ao` dan `ppi_apm`.

---

## 8. Log dokumen

| Versi | Tanggal | Perubahan | Penyusun |
|---|---|---|---|
| 1.0 | 14-12-2026 | Tinjauan posisi awal; mencatat v0.5, kondisi implementasi, keputusan terbuka, dan rencana fase dokumentasi | Denny / OpenCode |
| 1.1 | 14-12-2026 | Login APM dari database APM selesai beserta test; dokumen naik ke v0.6; sisa gap integrasi data APM dicatat | Denny / OpenCode |
| 1.2 | 15-12-2026 | Mencatat alur kunjungan & rute AO, penyempurnaan UI/UX, dan 33 test otomatis; label “belum di-commit” dirapikan; rencana lanjutan diperbarui | Denny / OpenCode |
| 1.3 | 16-12-2026 | xlsx naik ke v0.7 (kondisi as-is, status tugas, traceability, konteks agen); arsip v0.6 ditambahkan; tinjauan diselaraskan | Denny / OpenCode |
| 1.4 | 16-12-2026 | Penguatan test (45 test: foto/watermark/WIB/akses), pembersihan file foto yatim, migrasi phpunit.xml, CI lint; xlsx naik ke v0.8 | Denny / OpenCode |
| 1.5 | 16-12-2026 | Menambahkan draf rancangan integrasi data APM (`docs/desain-integrasi-apm.md`), KB-08/T-07/T-16 dicatat sebagai draf; xlsx naik ke v0.9 | Denny / OpenCode |
