# Rencana Pemetaan Visit (Terarah, Longgar, Bebas, Nearby, Anti Fake GPS)

Status: RENCANA, belum ada kode. Disusun 30 Nov 2026 dari permintaan manajer.

## 1. Keputusan yang sudah dikonfirmasi

| # | Topik | Keputusan |
|---|-------|-----------|
| 1 | Titik awal | Kantor (koordinat tetap) atau Rumah / Lokasi Saya Sekarang. Fleksibel per rencana. |
| 2 | Pembuat rencana | Sales sendiri (akun yang login). Rencana milik masing-masing akun. |
| 3 | Radius | Ditentukan dari kalkulasi akurasi web GPS (lihat bagian 4). |
| 4 | Batas sisipan | Tidak dibatasi. Pengumpulan data adalah prioritas. Sisipan tetap dicatat untuk laporan. |
| 5 | Koordinat customer | Menurut tim, ada di data API. Perlu diverifikasi (bagian 3). |

## 2. Mode kerja

- **Terarah**: rencana toko berurutan dibuat sales sebelum jalan. Ada titik awal, urutan, jarak, status per toko.
- **Terarah longgar**: rencana yang sama, tetapi toko lain boleh disisipkan di tengah jalan (toko parfum yang ditemui). Sisipan masuk di posisi terdekat dari rute, dan ditandai "sisipan".
- **Bebas**: tanpa rencana. Sales mencatat apa yang ditemui, dibantu saran toko existing terdekat (nearby).

Mode Bebas adalah sumber data. Setiap toko yang ditandai lokasinya hari ini akan jadi bahan rute besok.

## 3. Koordinat customer existing (hasil cek)

Yang saya uji langsung (30 Nov 2026):
- `GET /customers/search/name?q=parfum` -> 100 record. Field: id, nama, city, address, phone, cp, owner, provinsi, text_provinsi, kecamatan, text_kecamatan, kelurahan, text_kelurahan, pic, officer, sm, kategori, zone, jenis. **Tidak ada latitude/longitude.**
- `GET /customers/show/{id}` -> id, nama, kategori, jenis, pic, city, address, phone. **Tidak ada koordinat.**
- Tabel lokal `master_customer_prospek` punya kolom latitude/longitude, isi 0 baris.
- `ao_fast_prospects` tidak punya kolom koordinat.

### Hasil cek sumber di `C:\xampp\htdocs\ppi-dist` (30 Nov 2026, baca saja)

- Endpoint ada di `routes/api.php` -> `App\Http\Controllers\Api\ApiCustomerSearchController` (`searchByName`, `detail`, `marketList`), di belakang middleware `user.apikey`.
- Tabel `master_customer_other_addresses` (outlet) **punya** kolom `gps_latitude` dan `gps_longitude` (varchar 255), tetapi **query di controller tidak memilih kolom itu**, jadi tidak pernah keluar lewat API.
- Isi database lokal ppi-dist: outlet existing 192 baris, **34 terisi koordinat** (sekitar 18%); induk `master_customers` 1 dari 177; prospek 0 dari 138.
- Kualitas 34 titik itu baik: semuanya di dalam wilayah Indonesia, tidak ada titik kembar, presisi tinggi (contoh Cinta Parfum Banyuwangi, D'Best Parfum Jakarta Barat). Angka ini dari database lokal, **database production perlu dicek terpisah**.
- Koordinat diisi manual lewat form master customer (`CustomerOtherAddressController`, field `gps_latitude`/`gps_longitude`, tanpa validasi rentang).
- Perubahan yang direncanakan di ppi-dist (hanya menambah, tidak mengubah field lama): tambah `latitude`/`longitude` di `searchByName` dan `detail`, normalisasi (kosong/0/di luar Indonesia menjadi null), dan endpoint baru `GET /api/customers/nearby?lat=&lng=&radius=&limit=` (Haversine, scope pic/area sama seperti search).

Kesimpulan: dua endpoint yang dipakai Visit Light sekarang tidak mengirim koordinat. Koordinat mungkin ada di database sistem customer (entity `CustomerOtherAddress` mendeklarasikan `gps_latitude`/`gps_longitude`), tetapi belum diekspos lewat API ini.

Yang perlu ditanyakan ke pemilik API (lssoft88.xyz):
1. Field/endpoint mana yang mengirim `gps_latitude`/`gps_longitude`?
2. Berapa persen customer yang sudah punya koordinat, dan siapa yang mengisinya (akurasi)?
3. Apakah ada endpoint untuk menulis koordinat balik (supaya hasil geotag Visit Light masuk ke master)?

Sampai itu jelas, Visit Light menyimpan koordinat di tabel sendiri (`vl_customer_geo`, bagian 5) sehingga fitur tetap jalan.

### Customer tanpa koordinat: apakah tetap boleh masuk rencana?

Ya. Rencana tidak boleh bergantung pada kelengkapan data.
- Customer tanpa koordinat tetap bisa dimasukkan ke rencana. Mereka tampil di grup "Belum ada koordinat", urutan diatur manual, tanpa estimasi jarak.
- Setelah sales sampai di toko, muncul tombol **Tandai Lokasi Toko** (geotag).
- Geotag diterima bila: akurasi <= 50 m, rata-rata 3 sampel posisi, dan ada foto tampak depan toko.
- Status geotag: **Belum diverifikasi** -> **Terverifikasi** bila kunjungan kedua (sales lain atau hari lain) berada dalam 50 m dari titik itu, atau disetujui manajer.
- Koordinat yang sudah Terverifikasi tidak ditimpa diam-diam. Perubahan harus lewat pengajuan.

## 4. Radius (kalkulasi untuk web GPS)

Anggaran kesalahan di web:
- Posisi sales: sekitar 5-30 m di luar ruangan (high accuracy), 20-100 m di area padat / mall / ruko, 100-2000 m kalau browser jatuh ke posisi jaringan.
- Titik toko tersimpan: sekitar 20-50 m (ditandai orang dari depan toko).
- Selisih titik toko terhadap titik berdiri sales (di dalam gedung / pasar): sekitar 30 m.

Penjumlahan wajar: sekitar 100 m. Maka:

| Kegunaan | Aturan |
|----------|--------|
| Check-in "sudah tiba" Hijau | jarak <= 100 m |
| Check-in Kuning (ruko, pasar, mall) | 100-300 m, boleh lanjut, diberi tanda |
| Check-in Merah | > 300 m dari titik toko, boleh lanjut dengan alasan, masuk antrean review |
| Sampel GPS ditolak | akurasi > 100 m (minta ulang, tampilkan "sinyal lemah") |
| Geotag toko | akurasi <= 50 m |
| Nearby default | 500 m, pilihan 200 m / 500 m / 1 km / 2 km, maksimal 10 toko, urut terdekat; otomatis melebar bila kosong |
| Peringatan duplikat saat tambah toko baru | toko dengan nama mirip dalam 50 m |

Semua angka disimpan sebagai konfigurasi (bukan hardcode) supaya bisa disetel setelah ada data lapangan.

## 5. Rancangan data (usulan)

- `vl_visit_plans`: id, user_id, username, plan_date, origin_type (kantor/rumah/lokasi_saat_ini), origin_lat, origin_lng, mode (terarah/longgar), status.
- `vl_visit_plan_items`: plan_id, urutan, customer_id, customer_source, customer_name, lat, lng, status (belum/sedang/selesai/tidak_ada/tutup), is_insert, visit_id.
- `vl_customer_geo`: customer_id, lat, lng, accuracy, status (belum_verif/terverifikasi), tagged_by, tagged_at, verified_by, photo.
- `vl_user_places`: user_id, label (kantor/rumah), lat, lng.
- `vl_visits` ditambah: plan_item_id, mode (terarah/longgar/bebas), trust_score, trust_flags, distance_to_customer, gps_samples (JSON).

## 6. Anti fake GPS di web apps

### Batasan yang harus jujur disampaikan ke manajer
Browser tidak bisa mendeteksi aplikasi "Fake GPS / mock location" atau developer options. API browser hanya memberi koordinat, akurasi, dan waktu. Deteksi mock location hanya mungkin di aplikasi native. Jadi target di web bukan "memblokir 100%", melainkan **membuat pemalsuan sulit, mahal, dan mudah terlihat**, lalu menandai kunjungan mencurigakan untuk ditinjau manajer. Karena prioritasnya pengumpulan data, kunjungan mencurigakan **tidak ditolak**, hanya diberi skor kepercayaan.

### Lapisan pengaman (semuanya bisa dibuat di web)

1. **Banyak sampel, bukan satu titik.** Ambil 3-5 sampel dalam sekitar 6-8 detik. GPS asli selalu bergoyang kecil (akurasi, altitude, heading berubah). Fake GPS sering memberi titik identik sampai 7 desimal atau akurasi konstan bulat (1 m, 3 m, 5 m). Varians nol atau akurasi bulat berulang -> tanda curiga.
2. **Akurasi mencurigakan.** Akurasi terlalu sempurna (<= 3 m secara konsisten) di web, atau terlalu bulat, ditandai.
3. **Selisih waktu.** Bandingkan `position.timestamp`, jam perangkat, dan jam server. Selisih besar menandakan jam diubah atau posisi basi. Server selalu memakai jam sendiri untuk waktu kunjungan (tidak bisa mundur / maju).
4. **Kecepatan tidak masuk akal.** Dua kunjungan berurutan dengan jarak/waktu setara > 120 km/jam di kota -> "teleport". Dicek di server dari riwayat kunjungan akun itu.
5. **Jarak ke titik toko.** Kunjungan ke customer yang punya koordinat dibandingkan dengan lokasi sales (aturan radius bagian 4). Ini pengaman paling kuat, karena pemalsu harus tahu titik toko.
6. **Foto harus hidup.** Saat ini ada input galeri selain kamera. Untuk kunjungan, foto dari galeri bisa diganti: gunakan kamera langsung, dan cek `File.lastModified` (harus beberapa menit terakhir). Watermark koordinat+waktu sudah ada, ditambah kode verifikasi pendek yang disimpan server.
7. **Koordinat kembar.** Banyak kunjungan ke customer berbeda dengan koordinat yang sama persis (7 desimal) dalam satu hari -> ditandai.
8. **Pola per akun.** Laporan manajer: akun dengan persentase Kuning/Merah tinggi, kunjungan selalu di titik yang sama, jam kunjungan beruntun tanpa perjalanan.
9. **IP kasar (opsional, tahap akhir).** IP -> provinsi hanya untuk menangkap kasus ekstrem (GPS di Jakarta, IP di luar pulau). Tidak dipakai sendiri karena jaringan seluler tidak akurat.
10. **Izin & kondisi.** Wajib izin lokasi presisi, HTTPS (sudah), dan peringatan bila browser memberi lokasi perkiraan.

### Skor kepercayaan
Setiap kunjungan mendapat skor dan label:
- **Hijau**: semua cek lolos.
- **Kuning**: 1-2 sinyal ringan (akurasi bulat, jarak 100-300 m, sinyal lemah).
- **Merah**: sinyal berat (varians nol, teleport, > 300 m, selisih waktu besar, foto bukan baru).

Merah tidak menghapus data. Ia masuk antrean "Perlu ditinjau" untuk manajer. Alasan tiap flag disimpan di `trust_flags` supaya transparan.

### Yang tidak bisa dijamin
Pemalsu yang tahu titik toko, memakai fake GPS yang menyuntikkan jitter realistis, dan foto kamera sungguhan di lokasi lain tetap bisa lolos. Itu sebabnya skor + review manajer + verifikasi silang antar-kunjungan dipakai, bukan satu cek tunggal. Bila di kemudian hari butuh jaminan lebih kuat, jalurnya adalah aplikasi native (mock location detection) atau pembungkus WebView/TWA, dan itu keputusan terpisah.

## 7. Urutan pengerjaan

**Tahap 0 (sebelum koding)**: konfirmasi ke pemilik API soal koordinat (bagian 3).

**Tahap 1: fondasi**
1. Migrasi tabel (bagian 5).
2. Modul GPS multi-sampel + skor kepercayaan (dipakai semua mode, termasuk form visit yang sudah ada).
3. Pengaturan titik Kantor / Rumah per akun.
4. Tandai Lokasi Toko (geotag) + status verifikasi.

**Tahap 2: Bebas + Nearby**
5. Endpoint nearby (Haversine) dari `vl_customer_geo` + koordinat API bila tersedia.
6. UI "Toko terdekat" di picker, plus peringatan duplikat saat tambah toko baru.

**Tahap 3: Terarah**
7. Buat rencana (pilih titik awal, pilih toko, urut terdekat / nearest neighbor).
8. Halaman "Rencana Hari Ini": urutan, jarak, status, tombol buka Google Maps per toko.
9. Check-in dengan radius Hijau/Kuning/Merah.

**Tahap 4: Terarah longgar**
10. Sisipkan toko di tengah jalan (posisi terdekat dari rute), tanpa batas jumlah, ditandai sisipan.

**Tahap 5: pelaporan manajer**
11. Rencana vs aktual, jumlah sisipan, antrean "Perlu ditinjau", sebaran toko baru per area.

## 8. Peta (keputusan teknis)
- Tampilan peta: Leaflet + OpenStreetMap (gratis, tanpa API key). Belum terpasang saat ini.
- Navigasi belok-belok: tidak dibuat sendiri, buka Google Maps/Waze lewat tautan.
- Pelacakan saat layar mati: tidak tersedia di web. Posisi diambil saat aplikasi dibuka (check-in, geotag), bukan terus-menerus.
- Hitung jarak: Haversine di server. Urutan rute: nearest neighbor (cukup untuk puluhan toko per hari).

## 9. Revisi 30 Nov 2026 (2): keputusan dari diskusi

### Temuan di ppi-dist yang mengubah desain
- Menu **GPS Editor** sudah ada: `routes/superuser/master.php` (`gps_maps`), `CustomerController@gpsEditor/gpsEditorJson/gpsEditorUpdate`, `app/DataTables/Master/CustomerGpsEditorTable.php`. Datanya per member (`master_customer_other_addresses`), sudah ada validasi rentang lat/lng dan koordinat kosong "-" dianggap null.
- GPS Editor **menyimpan langsung tanpa alur persetujuan** (siapa pun dengan hak update). Alur ajuan -> approve harus ditambahkan, bukan dipakai apa adanya.
- Struktur member (database lokal): 192 baris, `member_default=1` 178 baris, `=0` 14 baris; 11 customer punya lebih dari 1 member. Contoh: customer 1 -> member 1.1 "PVJ" (default) dan 1.2 "King's Parfum" (bukan default).

### Keputusan arsitektur yang diusulkan
1. API baru di ppi-dist (controller baru, bukan mengubah `ApiCustomerSearchController`), sumber `master_customer_other_addresses` + join `master_customers`, middleware `user.apikey`:
   - `GET /api/customers/geo/nearby?lat&lng&radius&limit`
   - `GET /api/customers/geo/list?kota=&q=` (untuk menyusun rencana, hanya yang punya titik)
   - `POST /api/customers/geo/proposals` (ajuan titik dari Visit Light)
   - `GET /api/customers/geo/proposals/{id}` (status)
   Respons per member: member_id, store_id, nama store, nama member, is_default, lat, lng (null bila kosong/tidak valid), alamat, kota, pic, jenis, geo_status.
2. Ajuan titik: tabel baru di ppi-dist (`customer_geo_proposals`: member_id, lat, lng, akurasi, foto, trust_score, flags, visit_id, proposed_by, status pending/approved/rejected, reviewed_by, alasan). Admin sales memeriksa di GPS Editor (tab baru "Pengajuan dari Visit", tampil peta, titik lama vs usulan), approve -> tulis ke gps_latitude/gps_longitude lewat logika validasi yang sudah ada.
3. Selama pending: titik hanya dipakai pengaju (badge "menunggu verifikasi"), tidak menimpa master.
4. Customer prospek: ajuan sama, target baris `master_customer_other_addresses_prospek` (0 dari 138 terisi). Perlu dicek apakah proses mutasi prospek -> existing menyalin koordinat.
5. Toko baru (tidak ada di existing maupun prospek): jalur manual yang sudah ada -> `ao_fast_prospects` (draft). Tambah kolom koordinat + sumber titik. Perlu dicek apakah pengajuan AO ke MIS membawa koordinat.
6. Toko baru lewat peta: peta tertanam di Visit Light (Leaflet) + pencarian nama/alamat + geser pin + tempel tautan Google Maps. Titik "rencana" berstatus perkiraan; menjadi usulan geotag hanya setelah check-in nyata di lokasi (<= 100 m).

### Konsep layar setelah login
Beranda berubah dari "daftar visit" menjadi pilihan awal hari: **Buat Rencana Kunjungan**, **Jalan & Cek Sekitar**, **Visit Cepat** (alur lama). Bila sudah ada rencana hari ini, kartu "Lanjutkan Rencana" tampil paling atas.

### Pertanyaan bisnis yang masih terbuka
- Nearby menampilkan customer milik sales lain, atau hanya scope pic/area akun?
- Siapa boleh mengajukan titik untuk member: hanya PIC-nya, atau siapa pun yang berada di lokasi?
- Pencarian tempat: cukup gratis (OpenStreetMap, cakupan toko Indonesia terbatas) atau pakai Google Places (akurat, tapi perlu API key + billing)?

## 10. Revisi 30 Nov 2026 (3): jawaban user dan keputusan final konsep

### Jawaban user
- Nearby/rencana hanya menampilkan customer milik user yang login (cocokkan username dengan `pic` dan `officer` pada member; memakai OfficerIdentity yang sudah ada).
- Hindari OpenStreetMap (alasan biaya) -> **tidak ada peta tertanam di Visit Light**. Semua navigasi memakai tautan Google Maps.
- Alur yang diinginkan: buat rute -> kunjungi toko pertama -> tekan Maps -> aplikasi Maps terbuka dengan rute ke toko itu -> bila sudah tahu lokasi cukup jalan sendiri -> check-in di toko dengan toleransi wajar dan tanpa fake GPS.

### Keputusan teknis navigasi (diverifikasi ke dokumentasi Google Maps URLs, 30 Nov 2026)
- Tautan `https://www.google.com/maps/dir/?api=1&destination=...&travelmode=driving` tidak memerlukan API key dan tidak ada biaya.
- `origin` dikosongkan -> Google Maps memakai posisi pengguna saat ini.
- `destination` boleh berupa koordinat `lat,lng`, atau teks nama toko + alamat bila koordinat belum ada.
- `waypoints` dibatasi 3 titik di browser mobile (9 di platform lain). Karena itu rancangan memakai **navigasi per toko** (satu tujuan per tekanan tombol), bukan satu rute panjang. Ini juga sesuai alur sales: selesai di toko A -> tekan Maps ke toko B.
- Navigasi suara dan perhitungan rute dilakukan aplikasi Google Maps, bukan Visit Light.
- Urutan toko dihitung di Visit Light (nearest neighbor, Haversine) tanpa layanan berbayar.

### Toko tanpa koordinat dalam rencana
- Tujuan Maps memakai teks "nama toko + alamat + kota" dari master. Bila belum cocok, sales menyesuaikan pencarian di Google Maps sendiri.
- Titik tidak perlu dikembalikan dari Maps. Koordinat diperoleh dari check-in nyata di toko (multi-sampel, lolos cek anti fake GPS), lalu menjadi **ajuan titik** ke admin sales (GPS Editor, tab pengajuan).
- Toko yang benar-benar baru (tidak ada di existing/prospek): sales isi nama + alamat (jalur manual yang sudah ada), masuk rencana dengan tujuan teks, koordinat dari check-in.

### Aturan check-in (toleransi web GPS)
- Hijau <= 100 m dari titik toko, Kuning 100-300 m, Merah > 300 m (boleh lanjut, masuk antrean tinjau). Toko tanpa titik: check-in diterima, titik dari check-in menjadi ajuan.
- Akurasi sampel > 100 m ditolak dan diminta ulang. Cek anti fake GPS sesuai bagian 6.

### Layar yang direncanakan
1. Beranda: Buat Rencana / Jalan & Cek Sekitar / Visit Cepat (+ kartu Lanjutkan Rencana).
2. Buat Rencana: pilih titik awal (Kantor / Rumah / Lokasi saat ini) -> cari & pilih toko milik sendiri (urut jarak dari titik awal) -> tambah toko baru -> simpan.
3. Rencana Hari Ini: daftar berurutan, jarak, status, tombol Maps per toko, tombol Check-in, tombol Sisipkan toko.
4. Jalan & Cek Sekitar: daftar toko terdekat milik sendiri (radius 500 m, bisa 200 m / 1 km / 2 km), tombol Maps, tombol Check-in.
5. Check-in: ambil sampel GPS, tampilkan hasil Hijau/Kuning/Merah, lanjut ke form visit yang sudah ada.


## 11. Revisi 4: OpenStreetMap boleh dipakai (menggantikan "tanpa peta tertanam" di bagian 10)

Larangan OSM dicabut oleh user. Keputusan:

- Peta tertanam memakai Leaflet dengan tile OpenStreetMap, dipakai untuk: titik toko, posisi sales, daftar nearby, dan geser pin saat menandai lokasi toko.
- Atribusi "© OpenStreetMap contributors" wajib tampil di peta.
- Header Referer tidak boleh dihapus (jangan memakai Referrer-Policy `no-referrer`).
- Dilarang prefetch, bulk download, atau cache tile offline.
- Tile OSM best-effort tanpa SLA. Bila pemakaian membesar, pindah ke penyedia tile lain tanpa mengubah desain (cukup ganti URL tile).
- Pencarian alamat memakai Nominatim hanya lewat proxy server Visit Light: tombol "Cari" (bukan autocomplete), maksimal 1 request per detik, User-Agent khusus aplikasi, hasil di-cache.
- Cadangan bila toko kecil tidak ada di OSM: geser pin manual, atau tempel tautan Google Maps lalu koordinat diekstrak.
- Navigasi tetap lewat tautan Google Maps per toko (tanpa API key, tanpa biaya).


## 12. Revisi 5: keputusan final user dan implementasi Tahap 1-4

Keputusan user (30 November 2026):

1. Foto galeri tetap dipakai, tetapi wajib watermark + geo tag + pengaman lain (skor kepercayaan).
2. Izin penuh untuk mengerjakan ppi-dist dan Visit Light.
3. Titik kantor contoh: -7.302030, 112.785199.
4. Menyetujui rancangan.
5. Minta hasil lebih optimal, dengan UI/UX yang tidak membingungkan sales lapangan.

### Yang sudah dikerjakan

ppi-dist:
- `app/Http/Controllers/Api/ApiCustomerGeoController.php` (baru): `GET /api/customers/geo/list`, middleware `user.apikey`, scope pic/officer, normalisasi koordinat tidak valid menjadi null.
- `routes/api.php`: route `customers/geo/list` ditambahkan.

Visit Light:
- Migrasi `2026_11_30_000001_create_visit_mapping_tables.php`: `vl_user_places`, `vl_customer_geo`, `vl_visit_plans`, `vl_visit_plan_items`, plus 8 kolom baru di `vl_visits`.
- Model: `VlVisitPlan`, `VlVisitPlanItem`, `VlCustomerGeo`, `VlUserPlace`.
- `app/Services/CustomerGeoService.php`: ambil titik dari API ppi-dist (cache 300 detik), gabung dengan titik hasil tandai lokal, hitung jarak haversine, nearby.
- `app/Support/TrustScorer.php`: skor 0-100 dengan level green/yellow/red dan daftar flag.
- `app/Http/Controllers/MappingController.php`: sekitar, rencana baru/simpan/tampil/lewati/selesai, titik awal, cari alamat lewat proxy Nominatim (throttle 20/menit, cache 7 hari, 1 req/detik).
- View: `mapping/nearby`, `mapping/plan_new`, `mapping/plan_show`, `mapping/places`.
- `capture-fields.blade.php`: GPS 3-5 sampel dalam 7 detik dengan median, kirim `gps_samples`, `client_time_ms`, `photo_meta`.
- `home.blade.php`: kartu rencana aktif atau tiga tombol (Buat Rencana / Jalan & Cek Sekitar / Visit Cepat) plus tautan Atur Titik Awal.
- `config/visit_light.php`: titik kantor, radius, ambang akurasi, teleport, cache.

### Hasil uji

- API geo ppi-dist: `pic=mala` 37 baris (9 bertitik), tanpa pic 192 baris (34 bertitik), pic tidak dikenal 0. Status 200.
- Visit Light lewat service: 37 baris, 9 bertitik; nearby dari titik Pasuruan menemukan 2 toko (0 m dan 34 m).
- Rencana: 2 toko terurut berdasarkan jarak dari kantor, tersimpan benar.
- Check-in: visit tersimpan, `plan_item_id` terisi, item jadi `visited`, trust 100/green. Skenario buruk menghasilkan 0/red dengan 6 flag.
- Halaman `/home`, `/sekitar`, `/rencana/baru`, `/rencana/{id}`, `/titik` semua 200 tanpa error.

### Ketergantungan yang belum selesai

- Endpoint `customers/geo/list` baru ada di ppi-dist lokal. Selama belum diunggah ke production, Visit Light membaca 0 customer sehingga pembuatan rencana belum bisa dipakai di production.


## 13. Revisi 6: penyederhanaan UX Buat Rencana dan Beranda

Masukan user (30 November 2026):

- Tautan "Atur Titik Awal" terlalu kecil, harus jadi tombol atau halaman pengaturan sendiri.
- Proporsi tombol Buat Rencana dan Jalan & Cek Sekitar belum bagus.
- Langkah "Mulai dari mana" dan "Jenis rencana" membuat ambigu. Seharusnya titik awal langsung dari posisi user.
- Bila customer tidak ada di daftar, harus bisa memasukkan nama toko + alamat prospek baru ke rute.

Perubahan:

- Beranda: tombol Buat Rencana penuh, Cek Sekitar dan Visit Cepat berdampingan dua kolom, dan kartu "Atur Titik Awal" dengan ikon dan chevron.
- Buat Rencana: titik awal otomatis dari GPS, tombol "Ubah" membuka pilihan Lokasi saya / Kantor / Rumah. Radio "Jenis rencana" diganti satu sakelar "Boleh sisipkan toko lain di jalan" (mati = terarah, hidup = longgar).
- Toko baru: blok "Toko belum ada di daftar?" dengan nama, alamat, dan tombol "Pakai lokasi saya". Item disimpan dengan `source=prospect`.
- Check-in toko baru diarahkan ke form Customer Baru dengan nama dan alamat terisi, lalu item rencana ditandai visited.
- Migrasi baru `2026_11_30_000002_add_source_to_visit_plan_items.php`.
- Bilah tombol simpan tidak lagi menutup navigasi bawah (bottom 72px) dan naik saat banner install tampil.


## 14. Revisi 7: implementasi alur 11 layar (pola ATM)

Mockup disetujui user: `docs/mockup/alur-rute-atm.html` (11 layar). Tanpa pilihan hasil transaksi.

Perubahan kode:

- `app/Services/RouteService.php` (baru): rencana aktif, ringkasan progres, jarak ke toko, nearby untuk rute.
- `MappingController`: `planShow` mengirim ringkasan; route baru `plan.nearby` (GET) dan `plan.insert` (POST) untuk panel mampir.
- `VisitController`: `form()` memilih view `visit.checkin` (langkah 1) atau `visit.form` bila `step=form`; helper `checkinContext()` dan `nextAfterSave()`; endpoint `visit.checkin.distance`.
- `resources/views/visit/checkin.blade.php` (baru): konfirmasi toko, jarak dan akurasi, tiga tingkat pesan (hijau/kuning/merah), tombol "Ya, saya di sini" dan "Bukan toko ini".
- `resources/views/visit/form.blade.php`: kartu "Siap disimpan", layar selesai `doneScreen` dengan toko berikutnya, tombol lanjut dan selesai.
- `capture-fields.blade.php`: memanggil `window.vlShowDone(next)` bila ada, selain itu tetap redirect.
- `resources/views/mapping/plan_show.blade.php`: ditulis ulang jadi layar jalan (satu toko, Buka Peta, Sudah Sampai, Mampir di sekitar sini, sisa rute).
- `resources/views/mapping/places.blade.php`: jadi halaman Pengaturan (titik awal, akun, izin lokasi, keluar).
- `home.blade.php`: satu pertanyaan "Mau visit hari ini?" dengan dua tombol besar, atau kartu Lanjutkan Rute.
- `layouts/app.blade.php`: gaya `.big`, `.ask`, `.asksub`; navigasi bawah Beranda/Visit/Pengaturan.

Hasil uji: rencana 3 item (2 existing + 1 toko baru) tersimpan; layar jalan memuat semua elemen; check-in menampilkan jarak 8 m level green; nearby rute menemukan 2 toko dengan penanda sudah di rute; sisipan toko yang sudah ada ditolak dengan pesan; `nextAfterSave` mengembalikan toko berikutnya dan progres 1/3. Semua halaman 200 tanpa error. Data uji dihapus.

Belum terverifikasi: interaksi klik di browser (izin browser tidak dijawab).
