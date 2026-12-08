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
- [ ] Cocokkan nilai hasil hitung dengan `realisasi-contoh.md` (spot-check beberapa karyawan + agregat regu/cabang + nilai SI-030 dengan K4 otomatis = 77.6).
- [ ] Coba input realisasi (harian & ringkasan bulanan), ganti password, feedback, dan pengesahan.

## Catatan
- Password awal semua akun: `SaungInjuk123` (set lewat `tools resetPassword`, bukan hash manual di SQL). Ganti setelah deploy.
- K4 Kepala Cabang tidak disimpan sebagai realisasi; dihitung otomatis dari 29 karyawan lain saat periode diminta.
- Tidak ada test otomatis (sesuai permintaan). `composer run test:coverage` bawaan starter tetap tidak runnable.
