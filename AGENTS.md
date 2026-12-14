# AGENTS.md

## Project shape
- CodeIgniter 3 app (PHP 8.2+), bukan Laravel/CI4. Entrypoint `index.php`; default route `auth/login` (`application/config/routes.php`).
- Kode app di `application/` (`controllers/`, `models/`, `views/`, `config/`, `core/`, `libraries/`); `system/` adalah core CI3 — jangan diubah.
- Domain: KPI Saung Injuk (30 karyawan, 8 jabatan). Peran: `karyawan`, `kepala_cabang`, `pemilik`.

## Local run / config
- Tanpa build step. Jalankan via Laragon/Apache (ada `.htaccess` rewrite ke `index.php`) atau `php -S localhost:8000 index.php` dari root.
- `config.php`: `base_url` dinamis dari `HTTP_HOST`/`SCRIPT_NAME`; `index_page` kosong; CSRF ON (`csrf_token`); session `files` di `application/cache/sessions/`; timezone `Asia/Jakarta` diset di `index.php`.
- Default `ENVIRONMENT` = `production` (aman; error tidak ditampilkan ke browser). Aktifkan mode development **hanya lokal** dengan set variabel lingkungan `CI_ENV=development`:
  - **Laragon/Apache (direkomendasikan):** tambahkan `SetEnv CI_ENV development` di VirtualHost/domain Laragon (mis. lewat menu Laragon > Apache > `sites-enabled`/`httpd-vhosts.conf` untuk host proyek), lalu reload Apache. Jangan commit perubahan vhost lokal.
  - **Apache .htaccess (alternatif lokal, jangan dipakai produksi):** tambahkan baris `SetEnv CI_ENV development` sementara di `.htaccess` root lalu hapus sebelum commit/deploy.
  - **CLI/PHP built-in:** PowerShell `$env:CI_ENV='development'; php -S localhost:8000 index.php` atau CMD `set CI_ENV=development && php -S localhost:8000 index.php`.
- HTTPS/cookie: `cookie_secure` aktif otomatis saat request HTTPS (atau saat proxy meneruskan `X-Forwarded-Proto: https`). Untuk produksi aktifkan HTTPS di web server; contoh Laragon bisa pakai SSL Laragon lalu aktifkan redirect HTTPS di `.htaccess` (blok sudah disiapkan, tinggal uncomment). Jangan paksa HTTPS di localhost.
- `encryption_key` bisa dioverride via env `CI_ENCRYPTION_KEY` untuk deployment (fallback lokal ada di `config.php`; ganti untuk produksi).
- DB: MySQL `kpi_saunginjuk` (`application/config/database.php`, default user `root`, password kosong). Skema+seed: `database.sql` (impor manual: `mysql -u root -p < database.sql`). Autoload: `database,session,form_validation` + helper `url,form,security`.
- Akun awal: `SI-001`..`SI-030` (SI-030 = Kepala Cabang) dan `pemilik`. Password awal `SaungInjuk123`. **Setelah import `database.sql`, wajib jalankan sekali:** `php index.php tools resetPassword` (CLI only; membuat hash via `password_hash()` PHP runtime aktif untuk semua akun + membersihkan `login_attempts`). Jangan simpan hash password tulisan tangan di `database.sql`.

## Arsitektur penting
- Logika hitung KPI terpusat di `application/libraries/Kpi_service.php` (jangan duplikasi rumus di controller/view). Nilai dihitung on-the-fly (tidak disimpan), kecuali realisasi/feedback/pengesahan.
- Model: `Kpi_model` (karyawan/indikator/realisasi), `Auth_model` (user + rate limit login), `Feedback_model`, `Pengesahan_model`.
- Auth/akses: `Auth` controller (login, logout, ganti password). Base `application/core/MY_Controller.php` mewajibkan session login + guard peran; cek akses data karyawan di server (`canViewKaryawan`) — karyawan hanya data sendiri.
- Halaman: `dashboard` (per peran), `realisasi` (input KC, semua karyawan), `penilaian` (rekap + detail + feedback), `pengesahan` (Pemilik, nilai Kepala Cabang).
- Utilitas CLI: `application/controllers/Tools.php` (hanya `is_cli_request()`; selain itu 404). `php index.php tools resetPassword` = reset password semua akun ke default + kosongkan `login_attempts`.

## Aturan hitung KPI (jangan diubah)
- Capaian naik = realisasi/target×100%; turun = (2×target−realisasi)/target×100% (negatif→0). Skor: >=100→5, 90-<100→4, 80-<90→3, 70-<80→2, <70→1. Nilai akhir = Σ(bobot% × skor) (skala 1-5); skala 100 = nilai/5×100.
- Kategori dari nilai akhir yang DIBULATKAN 2 desimal dulu: 4,50-5,00 Sangat Baik; 3,75-<4,50 Baik; 3,00-<3,75 Cukup; 2,00-<3,00 Kurang; <2,00 Sangat Kurang.
- Bulanan = gabungan data sebulan (bukan rata-rata harian). Harian = kumulatif awal bulan s.d. tanggal (tandai "Sementara"). Nilai regu = rata-rata nilai akhir anggota termasuk ketua. K4 Kepala Cabang (otomatis) = rata-rata nilai skala 100 dari 29 karyawan lain, dihitung PALING AKHIR. Feedback tidak ubah skor.
- Karyawan belum lengkap: `nilai_akhir`/`kategori` = `null`, label "Belum lengkap (x dari y KPI)"; tidak ikut rata-rata regu/jabatan/K4. Penyebut 0 = belum ada data (`null`), bukan nilai 0. Kepala Cabang dideteksi lewat konstanta `JABATAN_KEPALA_CABANG` (nama jabatan, bukan id).
- Pengesahan Pemilik: status periode `disahkan` (mengunci input realisasi) atau `dibuka` di `pengesahan.status`; hanya untuk bulan yang sudah berakhir + data KC lengkap; `pengesahan/sahkan` dan `pengesahan/buka_kembali` (POST, `buka_kembali` wajib catatan) mencatat `pengesahan_riwayat` + `kpi_audit_log` (sebelum/sesudah).

## Skema realisasi (`kpi_realisasi`: karyawan_id, indikator_id, tanggal, pembilang, penyebut, diinput_oleh)
- `tipe_data` indikator menentukan agregasi: `persen` = SUM(pembilang)/SUM(penyebut)×100 (penyebut=total); `jumlah` = SUM(pembilang) (penyebut NULL); `rata_rata` = SUM(pembilang)/SUM(penyebut); `langsung` = nilai apa adanya (penyebut NULL). Indikator `sumber=otomatis` (K4 Kepala Cabang) tidak diinput.
- Seed contoh periode 2026-11 ada di `database.sql` (sumber `realisasi-contoh.md`); hasil hitung harus cocok dengan rekap di file tersebut.
- Satu baris per `(karyawan_id, indikator_id, tanggal)` dijaga UNIQUE + upsert (`Kpi_model::upsertRealisasi`). Untuk `langsung`, nilai bulanan = entri tanggal terbaru. Validasi simpan: tanggal tidak masa depan dan maksimal 24 bulan ke belakang; pembilang/penyebut maksimal 1.000.000; `persen` wajib pembilang <= penyebut; karyawan nonaktif ditolak. Hapus entri (KC) wajib alasan dan tercatat di `kpi_audit_log`.
- Migrasi DB yang sudah berjalan: `database_patch_tahap9.sql` (aman dijalankan ulang: dedupe + UNIQUE/index + tabel `kpi_audit_log` + kolom 9C `pengesahan.status`, `kpi_audit_log.data_baru`, tabel `pengesahan_riwayat`).

## Gotchas
- Root `.htaccess` memblokir akses web ke `.md/.json/.sql/.log/.lock/.yml` dll — simpan artefak sensitif di root aman dari web.
- `composer.json` post-install/update pakai `sed` (Unix); di Windows bisa gagal kecuali `sed` ada di PATH. Script `test:coverage` tidak runnable (tidak ada `tests/`). Tidak ada npm/CI/lint.
- Jangan buat test otomatis kecuali diminta. Jangan ubah struktur starter/menambah dependensi tanpa alasan jelas.
