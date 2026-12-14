# TASKS.md - KPI Saung Injuk

## Selesai
- [x] Baca struktur starter CI3 dan `realisasi-contoh.md`.
- [x] Buat `database.sql` (schema + seed master jabatan/regu/karyawan/indikator + 31 akun + realisasi contoh 2026-11; K4 Kepala Cabang tidak diseed/otomatis).
- [x] Konfigurasi CI3: base_url dinamis, DB `kpi_saunginjuk`, CSRF ON, session files (`application/cache/sessions`), autoload database/session/form_validation+url/form/security, timezone Asia/Jakarta, route.
- [x] Logika hitung KPI terpusat: `application/libraries/Kpi_service.php` (capaian naik/turun, skor, nilai akhir, kategori dibulatkan 2 desimal, agregasi per tipe_data, harian kumulatif "Sementara", regu, K4 Kepala Cabang dihitung paling akhir).
- [x] Auth: login (NIK/pemilik) + rate limit 5 gagal/15 menit (tabel `login_attempts`), regenerasi session saat login, logout destroy session, ganti password.
- [x] Hak akses server-side: `MY_Controller` + guard peran; karyawan hanya data sendiri/rata-rata regu; KC input/lihat semua/feedback; Pemilik lihat semua + sahkan Kepala Cabang.
- [x] Halaman: Dashboard (per peran, Chart.js CDN, filter bulan), Input Realisasi KC (form dinamis per jabatan/tipe_data, mobile-friendly), Rekap Penilaian + Detail (rincian KPI + feedback), Pengesahan Kepala Cabang (Pemilik).
- [x] Hardening: Query Builder, Form Validation, CSRF aktif, output di-escape (`html_escape`).
- [x] Bugfix login: hapus hash tulisan tangan dari `database.sql`; tambah CLI `php index.php tools resetPassword` (reset password semua akun via `password_hash()` PHP + bersihkan `login_attempts`); bedakan pesan login ("NIK atau password salah" / "Terlalu banyak percobaan, coba lagi N menit").
- [x] Perbarui `AGENTS.md` dengan konteks teknis/aturan KPI/akun awal/cara reset password.

## Perlu verifikasi manual (oleh user)
- [ ] Import `database.sql` ke MySQL.
- [ ] Jalankan sekali: `php index.php tools resetPassword` (wajib setelah import; set password awal `SaungInjuk123` via `password_hash()` PHP + bersihkan lock login).
- [ ] Jalankan app (Laragon/Apache atau `php -S localhost:8000 index.php`) lalu login sebagai `SI-030` / `pemilik` (password `SaungInjuk123`).
- [ ] Cocokkan nilai hasil hitung dengan `realisasi-contoh.md` (spot-check beberapa karyawan + agregat regu/cabang + nilai SI-030 dengan K4 otomatis = 77,55 skala 100, nilai akhir 4,10 Baik).
- [ ] Coba input realisasi (harian & ringkasan bulanan), ganti password, feedback, dan pengesahan.

## Catatan
- Password awal semua akun: `SaungInjuk123` (set lewat `tools resetPassword`, bukan hash manual di SQL). Ganti setelah deploy.
- K4 Kepala Cabang tidak disimpan sebagai realisasi; dihitung otomatis dari 29 karyawan lain saat periode diminta.
- Tidak ada test otomatis (sesuai permintaan). `composer run test:coverage` bawaan starter tetap tidak runnable.

## Tahap 9 – Perbaikan hasil audit

> Sumber: `docs/AUDIT.md` (2026-12-11). Checkbox kosong = belum dikerjakan.
> Keputusan yang sudah ditetapkan (jangan tanya lagi): (1) KPI belum lengkap => nilai akhir tidak dihitung, tampil "Belum lengkap (x dari y KPI)"; karyawan belum lengkap tidak ikut rata-rata regu/K4; tampilkan keterangan "n dari m karyawan". (2) Penyebut 0 berarti belum ada data (`null`), bukan 0. (3) Status periode: Terbuka -> Disahkan; pengesahan hanya untuk bulan yang sudah berakhir dan data Kepala Cabang lengkap; setelah disahkan input dikunci; Pemilik bisa "Buka kembali" dengan catatan; semua pengesahan tercatat riwayatnya. (4) Rate limit dikunci per kombinasi username + IP. (5) Default `ENVIRONMENT` = production; cara mengaktifkan mode development di Laragon dijelaskan di `AGENTS.md`.
> Catatan skema: untuk setiap perubahan DB, buat file `database_patch_tahap9.sql` (ALTER/CREATE INDEX/CREATE TABLE untuk database yang sudah berjalan) dan sinkronkan `database.sql`.

### 9A. Keamanan dan konfigurasi
- [x] (A-01) Ubah default `ENVIRONMENT` ke `production`; aktifkan development hanya via `CI_ENV=development`; dokumentasikan cara set `CI_ENV` di Laragon/Apache di `AGENTS.md`.
- [x] (A-02) Tambah proteksi akses web untuk `.git/` di root `.htaccess`; verifikasi juga blokir `application/logs/`, `application/cache/sessions/`, dan file sensitif lain (uji M-01).
- [x] (A-04) Ubah rate limit login menjadi per kombinasi `username + IP` (hitung attempt, catat gagal, cek unlock berdasarkan pasangan username+IP); sesuaikan pesan/error handling.
- [x] (A-05) Ubah logout menjadi POST dengan CSRF (`form_open('logout')` + tombol submit); tolak GET untuk aksi logout.
- [x] (A-06, A-22) Kerasan cookie/session untuk produksi: `cookie_secure` aktif saat HTTPS (konfigurable), panduan HTTPS di Laragon/produksi; pastikan folder session tidak bisa diakses web.
- [x] (A-29, A-30) Hardening akun: pindahkan `encryption_key` ke env/config deployment (opsional tapi dicatat); setelah ganti password regenerasi session dan pertimbangkan invalidasi sesi lain.
- [x] (A-37, M-02) Tambah logging event auth/pengesahan/simpan realisasi (tanpa data sensitif) dan uji manual CSRF/session/rate-limit.

### 9B. Integritas data dan input
- [x] (A-03) Tambah UNIQUE constraint `kpi_realisasi(karyawan_id, indikator_id, tanggal)`; simpan realisasi lewat upsert aman (INSERT ... ON DUPLICATE KEY UPDATE / transaksi) untuk cegah duplikat double-submit (uji M-03).
- [x] (A-07) Validasi input realisasi: tolak `pembilang > penyebut` untuk tipe `persen`; validasi rentang/tanggal wajar (tidak masa depan, maksimal 24 bulan ke belakang); batasi nilai maksimal 1.000.000; pesan error menyebut KPI + field.
- [x] (A-08, A-14) Tolak input/simpan untuk karyawan nonaktif (`aktif != 1`) di form maupun POST; karyawan nonaktif tidak bisa dipilih/di-submit.
- [x] (A-12) Entri tipe `langsung` memakai tanggal terbaru dalam periode (`ORDER BY tanggal DESC, id DESC` + pemilihan deterministik di service).
- [x] (A-17) Sediakan aksi hapus/koreksi entri realisasi yang salah (KC), dengan konfirmasi + alasan + audit log; koreksi nilai lewat simpan ulang tanggal yang sama; hapus ditolak bila periode sudah disahkan.
- [x] (A-32, A-26) Tambah index performa/integritas query (`kpi_realisasi`: karyawan_id+indikator_id+tanggal UNIQUE, karyawan_id+tanggal, indikator_id+tanggal, tanggal); tuangkan di `database_patch_tahap9.sql` + sinkronkan `database.sql`.

### Verifikasi manual 9B (oleh user)
- [ ] Jalankan patch DB: `mysql -u root -p kpi_saunginjuk < database_patch_tahap9.sql` (atau impor lewat phpMyAdmin/HeidiSQL). Aman dijalankan ulang. Cek `SHOW INDEX FROM kpi_realisasi;` memuat `uq_real_karyawan_indikator_tanggal`, dan `SHOW TABLES LIKE 'kpi_audit_log';` mengembalikan 1 baris.
- [ ] Uji double-submit: buka form realisasi karyawan+KPI+tanggal yang sama di dua tab, simpan keduanya. `SELECT COUNT(*) FROM kpi_realisasi WHERE karyawan_id=1 AND tanggal='2026-11-01';` harus tetap 5 baris (bukan 10) dan nilai mengikuti simpan terakhir.
- [ ] Uji validasi `persen`: isi pembilang 120 dan penyebut 100 -> ditolak dengan pesan "pembilang tidak boleh lebih besar dari penyebut".
- [ ] Uji tanggal: isi tanggal besok -> ditolak; isi tanggal lebih dari 24 bulan lalu -> ditolak; tanggal tidak valid (mis. 2026-02-31) -> ditolak.
- [ ] Uji nilai ekstrem: isi 2.000.000 -> ditolak (maksimal 1.000.000).
- [ ] Uji karyawan nonaktif: `UPDATE karyawan SET aktif=0 WHERE nik='SI-001';` lalu buka `realisasi?karyawan_id=1` -> muncul peringatan dan form tidak tampil; POST langsung juga ditolak. Kembalikan dengan `UPDATE karyawan SET aktif=1 WHERE nik='SI-001';`.
- [ ] Uji tipe `langsung`: pada karyawan Admin (SI-029, K4) simpan dua tanggal berbeda (mis. 2026-11-05 dan 2026-11-20), lalu lihat detail/rekap -> nilai memakai entri tanggal terbaru (20).
- [ ] Uji hapus/koreksi: pada daftar "Entri realisasi periode ..." isi alasan lalu klik Hapus -> baris hilang dan `SELECT * FROM kpi_audit_log ORDER BY id DESC LIMIT 1;` mencatat aksi `hapus` + alasan. Tanpa alasan -> ditolak. Akses GET `/realisasi/hapus` -> 405.
- [ ] Uji kunci periode: setelah satu periode disahkan (pengesahan KC), daftar entri menampilkan "Terkunci" dan hapus ditolak. Aturan status periode penuh (Terbuka/Disahkan/Buka kembali) diuji di 9C.

### 9C. Rumus dan proses
- [x] (A-09, A-33) Terapkan aturan KPI belum lengkap: nilai akhir tidak dihitung, tampil "Belum lengkap (x dari y KPI)"; bedakan "belum diisi" vs nilai 0; tampilkan badge status di dashboard/rekap/detail/pengesahan.
- [x] (A-10) Karyawan belum lengkap tidak ikut rata-rata regu/K4; tampilkan keterangan "n dari m karyawan" pada ringkasan regu/K4/cabang.
- [x] (A-11) Perlakukan penyebut 0 sebagai belum ada data (`null`), bukan 0; input penyebut 0 ditolak dengan pesan jelas.
- [x] (A-18, A-38) Hilangkan hardcode `jabatan_id == 8` untuk Kepala Cabang; gunakan konstanta/lookup terpusat (satu sumber kebenaran).
- [x] (A-15, A-16) Implementasikan status periode `Terbuka -> Disahkan`; pengesahan hanya untuk bulan yang sudah berakhir dan data Kepala Cabang lengkap; setelah disahkan input realisasi dikunci; Pemilik bisa "Buka kembali" dengan catatan; semua pengesahan/buka-kembali tercatat riwayatnya.
- [x] (A-26) Buat migrasi skema status periode/pengesahan riwayat di `database_patch_tahap9.sql` dan sinkronkan `database.sql`.
- [x] (A-27, M-04) Selaraskan sumber kebenaran `realisasi-contoh.md` vs master/seed `database.sql` (putuskan acuan docx/DB), lalu verifikasi ulang 30 contoh sampai cocok.
- [x] (A-28) Tambah audit trail perubahan realisasi/pengesahan (siapa, kapan, sebelum/sesudah, alasan).

> Catatan A-27 (re-verifikasi 2026-12-12): parser yang membaca seed `database.sql` apa adanya menghasilkan **30/30 nilai sama** dengan `realisasi-contoh.md`; rata-rata 29 karyawan = 77,5517 (dibulatkan 77,6), K4 SI-030 = 4,10 (Baik), dan rata-rata regu Dapur/Waiters/Kebersihan/Kasir = 3,81/4,07/3,95/3,40. Master + seed **sudah sinkron** dengan contoh, jadi tidak ada perubahan seed. `realisasi-contoh.md` ditetapkan sebagai acuan uji manual (M-04). Temuan "mismatch" di `docs/AUDIT.md` berasal dari skrip verifikasi awal yang salah membaca pasangan karyawan-indikator; lihat catatan koreksi di dokumen tersebut.

### Verifikasi manual 9C (oleh user)
- [ ] Jalankan patch DB (sama dengan 9B, aman diulang): `mysql -u root -p kpi_saunginjuk < database_patch_tahap9.sql`. Cek `SHOW COLUMNS FROM pengesahan LIKE 'status';`, `SHOW COLUMNS FROM kpi_audit_log LIKE 'data_baru';`, dan `SHOW TABLES LIKE 'pengesahan_riwayat';` semuanya mengembalikan 1 baris.
- [ ] Uji belum lengkap: pakai periode baru tanpa data (mis. `2026-12`), input hanya sebagian KPI untuk satu karyawan lewat akun KC. Dashboard/rekap/detail harus menampilkan nilai `-` dan badge "Belum lengkap (x dari y KPI)"; setelah semua KPI terisi, nilai akhir muncul.
- [ ] Uji "belum diisi" vs 0: kosongkan kedua kolom -> dianggap belum ada data (`-`, bukan 0). Isi `0` pada KPI tipe jumlah -> dihitung sebagai nilai 0 (skor dihitung), bukan belum ada data.
- [ ] Uji penyebut 0 (A-11): isi KPI `persen`/`rata_rata` dengan penyebut `0` -> ditolak dengan pesan penyebut harus lebih dari 0; kosongkan penyebut -> ditolak sebagai wajib diisi.
- [ ] Uji agregat (A-10): pada periode 2026-11, hapus sementara satu entri realisasi satu karyawan (via KC, isi alasan), lalu cek dashboard: karyawan tersebut jadi "Belum lengkap", rata-rata regu/K4 dihitung ulang TANPA karyawan itu (angkanya berubah) dan label menampilkan "n dari m karyawan lengkap" (mis. 28 dari 29). Kembalikan data dengan impor ulang `database.sql` atau input ulang nilai semula.
- [ ] Uji K4 otomatis (M-04): dengan seed 2026-11 lengkap, detail SI-030 menampilkan K4 = 77,55 (skala 100) dan nilai akhir 4,10 Baik; semua 30 nilai lain cocok dengan `realisasi-contoh.md`.
- [ ] Uji alur pengesahan: login `pemilik`, buka `pengesahan?periode=2026-11` (bulan sudah berakhir dan KC lengkap) -> tombol "Sahkan Nilai Kepala Cabang" tersedia. Sahkan -> status jadi **Disahkan**, tombol berubah menjadi "Buka Kembali".
- [ ] Uji kunci input: setelah disahkan, login `SI-030`, buka `realisasi` periode 2026-11 -> form menampilkan "Terkunci (sudah disahkan)", field disabled, dan POST simpan/hapus ditolak dengan pesan periode sudah disahkan.
- [ ] Uji buka kembali: sebagai `pemilik`, isi catatan lalu klik "Buka Kembali" -> status **Terbuka**, input realisasi terbuka lagi; riwayat menampilkan aksi Sahkan dan Buka kembali beserta user, waktu, dan catatan.
- [ ] Uji validasi pengesahan: coba sahkan periode bulan berjalan (`2026-12`) -> ditolak "belum berakhir"; coba sahkan saat data KC belum lengkap -> ditolak dengan "x dari y KPI". Akses GET `/pengesahan/sahkan` atau `/pengesahan/buka_kembali` -> 405.
- [ ] Uji audit trail (A-28): `SELECT id,entitas,aksi,periode,karyawan_id,pengguna_id,alasan,data_lama,data_baru,dibuat_pada FROM kpi_audit_log ORDER BY id DESC LIMIT 10;` memuat aksi `tambah/perbarui` realisasi (dengan snapshot sebelum/sesudah) dan `sahkan/buka_kembali` pengesahan (dengan status + catatan).

### 9D. Performa dan UX
- [x] (A-20, A-21, A-19) Optimasi hitung KPI: hilangkan N+1 (batch indikator/realisasi per periode), hindari hitung ulang berulang di dashboard/rekap/detail; cache hasil per request; tren dashboard dibatasi/diringkas.
- [x] (A-24, A-34, M-05) Perbaiki UX tabel/grafik: empty state "Belum ada data periode ini", tampilan HP (tabel scroll/kartu ringkas), sticky header seperlunya; uji viewport 360/390px.
- [x] (A-25) Tampilkan error validasi per field pada form realisasi; pertahankan input lama; jelaskan beda "kosong" vs "0".
- [x] (A-23) Perbaiki navigasi: indikator halaman aktif, logout POST (konsisten A-05), dan layout mobile yang jelas.
- [x] (A-33) Format angka konsisten (Indonesia) dan label status ("Sementara", "Belum lengkap", "Disahkan/Terbuka") konsisten.
- [x] (M-07) Ukur performa setelah optimasi (jumlah query/waktu render halaman dashboard, rekap, detail).
- [x] (M-08, opsional) Pertimbangkan fallback aset lokal Chart.js/Tailwind untuk jaringan internal/offline.

> Catatan 9D (2026-12-13): `Kpi_model::getIndikatorGroupedByJabatan()` + `getRealisasiBatch()` menggantikan query per karyawan/indikator; `Kpi_service` menyimpan cache per request (indikator, realisasi per periode, hasil per karyawan, rekap regu/jabatan) dan `resetCache()` tersedia. `rekapRegu()`/`rekapJabatan()` menerima hasil `hitungSemuaKaryawan()` yang sama sehingga dashboard/rekap/detail tidak menghitung 30 karyawan berulang. Tren dashboard karyawan dibatasi 12 periode terakhir. Hasil ukur lokal (PHP built-in server, DB seed 2026-11): dashboard 363 query/1,03 s -> 7 query/~0,11 s; rekap penilaian 0,73 s -> 5 query/~0,07 s; detail SI-030 0,54 s -> 7 query/~0,08 s. Untuk mengukur ulang: jalankan dengan `CI_ENV=development`, buka `dashboard?perf=1` lalu lihat komentar `<!-- PERF queries=... render_ms=... -->` di akhir HTML (hanya mode development).
>
> M-08: Chart.js/Tailwind tetap dari CDN. Bila Chart.js gagal dimuat, `window.renderChart()` menyembunyikan canvas dan menampilkan teks fallback; bila Tailwind gagal, CSS fallback di `layout/main.php` menjaga halaman tetap terbaca (tabel bergaris, nav hijau). Belum ada aset lokal yang di-vendor agar tidak menambah dependensi.

### Verifikasi manual 9D (oleh user)
- [ ] Perf (M-07): jalankan lokal dengan `CI_ENV=development`, login `pemilik`, buka `dashboard?periode=2026-11&perf=1`, `penilaian?periode=2026-11&perf=1`, `penilaian/detail/30?periode=2026-11&perf=1`, `pengesahan?periode=2026-11&perf=1`. Di akhir HTML (View Source) harus ada komentar `PERF queries=... render_ms=...` dengan query kira-kira 5-10 dan render < 300 ms. Bandingkan dengan versi sebelum 9D (dashboard ~363 query, >1 s).
- [ ] Angka tetap benar (regresi A-27): pada periode 2026-11, dashboard/rekap/detail harus masih menampilkan nilai yang sama seperti `realisasi-contoh.md` (K4 SI-030 4,10 Baik; rata-rata regu Dapur 3,81 / Waiters 4,07 / Kebersihan 3,95 / Kasir 3,40).
- [ ] Empty state (A-24/A-34): buka `dashboard?periode=2025-01` dan `penilaian?periode=2025-01` -> muncul "Belum ada data periode ini"; grafik tidak error (bila Chart.js diblokir, muncul teks fallback).
- [ ] Mobile (M-05): buka DevTools responsive 360px dan 390px. Nav jadi tombol hamburger (buka/tutup), tabel rekap/dashboard berubah jadi kartu ringkas atau dapat di-scroll horizontal, header tabel tetap (sticky) saat daftar panjang di-scroll.
- [ ] Validasi per field (A-25): login `SI-030`, buka `realisasi?karyawan_id=1&tanggal=2026-10-01`, isi K1 pembilang 120 penyebut 100 dan K2 pembilang 3, simpan. Form kembali dengan border merah + pesan di field K1, input lama (120/100/3) tetap terisi, dan K2 tidak ikut tersimpan (atomik).
- [ ] Kosong vs 0 (A-25/A-11): kosongkan kedua kolom -> dianggap belum ada data; isi `0` pada KPI tipe jumlah -> tersimpan sebagai 0. Teks penjelasan tampil di atas form dan di bawah tiap field.
- [ ] Navigasi (A-23): menu halaman aktif ditandai (`aria-current="page"` + latar lebih terang); di HP menu bisa dibuka/tutup; tombol "Keluar" tetap POST (GET `/logout` -> 405); cek Tab/Enter pada menu (focus ring terlihat).
- [ ] Format & label (A-33): angka memakai format Indonesia (desimal koma, ribuan titik) di dashboard/rekap/detail/pengesahan; badge "Disahkan"/"Terbuka", "Sementara", "Belum lengkap (x dari y KPI)", "Belum ada data" konsisten warna dan teksnya.

### 9E. Verifikasi rilis (manual)
- [x] (M-01) Uji proteksi URL sensitif (`/.git/`, logs, sessions, file .md/.sql) mengembalikan 403/404. Hasil: `/.git/config` & varian huruf besar (`/.GIT/`, `/.Git/`) 404; `application/logs/`, `application/cache/sessions/`, `database.sql`, `TASKS.md`/`docs/AUDIT.md`, `composer.json` 403. Ditemukan lalu diperbaiki 2 celah di root `.htaccess`: (1) `/.GIT/config` dulu **200** karena `RedirectMatch` case-sensitive padahal filesystem Windows case-insensitive -> regex diberi `(?i)` dan mencakup `.svn`/`.hg`; (2) directory listing `/docs/` dulu **200** -> ditambah `Options -Indexes`.
- [x] (M-02) Uji login/logout/ganti-password: CSRF aktif, session regenerate, cookie flags, rate-limit username+IP. Hasil: POST login tanpa token 403; GET `/logout` 405; POST `/logout` menghancurkan session; login sukses mengganti session ID; ganti password mengganti session ID + session lama tidak berlaku; 5 gagal -> pesan "Terlalu banyak percobaan", percobaan ke-6 juga tertahan, tetapi login dari IP lain (127.0.0.2) tetap bisa (kunci per username+IP, bukan global); cookie `HttpOnly` + `SameSite=Lax` (session) / `Strict` (csrf), atribut `Secure` otomatis muncul saat request HTTPS (`X-Forwarded-Proto: https`).
- [x] (M-03) Uji double-submit realisasi tidak menghasilkan duplikat. Hasil: dua POST paralel (token sama, karyawan+indikator+tanggal sama) -> keduanya 303 dan DB berisi **5 baris** untuk tanggal uji (1 per indikator), bukan 10; audit log mencatat 5 `tambah` + 5 `perbarui`. UNIQUE + upsert bekerja.
- [x] (M-04) Uji hitung 30 contoh sesuai sumber kebenaran yang disepakati (termasuk K4 otomatis, regu, kategori batas). Hasil: rekap 2026-11 **30/30 nilai & kategori cocok** `realisasi-contoh.md`; K4 SI-030 = **77,55** -> nilai akhir **4,10 Baik** (skala 100 82,00); rata-rata regu **3,81 / 4,07 / 3,95 / 3,40**; label "29 dari 29 karyawan lengkap" (K4) dan "30 dari 30 karyawan lengkap".
- [x] (M-06) Uji alur periode Terbuka->Disahkan->Buka kembali (hak Pemilik/KC, bulan berakhir, input terkunci). Hasil: 2026-11 `Disahkan` -> `Buka Kembali` (catatan wajib) jadi `dibuka` + riwayat tercatat; form KC terbuka lagi; `Sahkan` ulang -> `disahkan` + riwayat; KC terkunci (form "Terkunci (sudah disahkan)", POST simpan & hapus ditolak, nilai DB tidak berubah); sahkan 2026-12 (bulan berjalan) ditolak "belum berakhir"; sahkan 2026-10 (tanpa data) ditolak "belum lengkap (0 dari 5 KPI)"; GET `/pengesahan/sahkan` 405; POST tanpa CSRF 403; KC POST `/pengesahan/sahkan` 403.
- [x] (M-07) Uji beban halaman utama dengan data 30 karyawan. Hasil (Apache lokal, seed 2026-11): dashboard 10 query / 0,19-0,30 s; rekap penilaian 8 query / 0,13 s; detail SI-030 10 query / 0,13-0,24 s; pengesahan 11 query / 0,17-0,24 s; 10 request dashboard paralel semua 200 (maks 0,31 s).

> Catatan 9E (2026-12-13): diverifikasi end-to-end di Laragon (Apache 2.4.54, PHP 8.1.10, MySQL 8.0.30, host `http://kpi_SaungInjuk.test`) memakai `curl` + query cek DB; bukan hanya baca kode. Data uji dikembalikan ke kondisi awal setelah pengujian: baris realisasi uji (2026-11-02) dihapus, `kpi_audit_log` & `pengesahan_riwayat` dikosongkan lagi, `pengesahan` 2026-11 dikembalikan ke `disahkan` + catatan "Uji sahkan 9C", `login_attempts` uji dihapus; total realisasi kembali 150 baris dan rekap 30/30 tetap cocok.
>
> Temuan sisa (perlu keputusan/tindakan user, tidak saya ubah): tabel `pengesahan` masih menyimpan baris lama **periode 2026-12 `status=disahkan`** (dibuat 2026-12-09, sebelum aturan 9C). Akibatnya bulan berjalan tampil "Disahkan" dan input realisasi 2026-12 terkunci padahal seharusnya belum boleh disahkan. Bersihkan dengan: `UPDATE pengesahan SET status='dibuka', catatan=NULL, disahkan_pada=NULL WHERE periode='2026-12';` (atau hapus barisnya).
>
> Yang **tidak** bisa diwakili uji curl dan tetap perlu dicek di browser/produksi: tampilan visual (hamburger, sticky header, focus ring), perilaku cookie di HTTPS nyata (bukan header simulasi), dan aktivasi redirect HTTPS di `.htaccess` produksi.

### Verifikasi manual 9E (sisa, oleh user di browser)
0. **Bersihkan data lama (prasyarat)**: jalankan `UPDATE pengesahan SET status='dibuka', catatan=NULL, disahkan_pada=NULL WHERE periode='2026-12';` supaya bulan berjalan tidak terkunci oleh baris pengesahan lama (lihat catatan di atas). Cek `SELECT periode,status FROM pengesahan;` -> 2026-11 `disahkan`, 2026-12 `dibuka`.
1. **HTTPS & cookie (produksi/staging)**: akses lewat `https://...`, buka DevTools > Application > Cookies. `ci_session` & `csrf_cookie` harus punya `Secure`, `HttpOnly`, `SameSite=Lax`/`Strict`. Di HTTP lokal `Secure` memang tidak muncul (normal).
2. **Logout & ganti password (browser)**: klik "Keluar" (harus POST, bukan link), lalu Back -> harus diminta login lagi. Ganti password, lalu buka tab lain dengan session lama -> harus terlempar ke login. Kembalikan password ke `SaungInjuk123` bila akun uji.
3. **Rate limit**: salahkan password 5x untuk satu akun dari satu perangkat -> pesan "Terlalu banyak percobaan"; coba akun sama dari perangkat/jaringan lain -> masih bisa login. Bersihkan dengan `DELETE FROM login_attempts;` bila perlu.
4. **Double submit (browser)**: login `SI-030`, buka form realisasi karyawan `SI-001` tanggal `2026-12-01` (periode 2026-12 sudah terbuka setelah langkah 0) di dua tab, klik Simpan hampir bersamaan. Cek `SELECT indikator_id, COUNT(*) FROM kpi_realisasi WHERE karyawan_id=1 AND tanggal='2026-12-01' GROUP BY indikator_id;` -> tiap indikator 1 baris (bukan 2), lalu hapus data uji: `DELETE FROM kpi_realisasi WHERE karyawan_id=1 AND tanggal='2026-12-01';`
5. **Periode (browser)**: login `pemilik`, `pengesahan?periode=2026-11` -> Buka Kembali (isi catatan) -> login `SI-030`, pastikan form realisasi terbuka -> login `pemilik`, Sahkan lagi. Perhatikan badge, tombol, dan riwayat berubah sesuai peran. Uji juga `pengesahan?periode=2026-12` (harus ditolak "belum berakhir").
6. **Beban/mobile**: buka dashboard & rekap di HP (360/390px) sambil melihat DevTools Network; pastikan tetap < ~1 s dan tabel bisa dibaca (kartu/scroll).
