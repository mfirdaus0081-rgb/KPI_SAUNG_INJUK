# AUDIT.md - KPI Saung Injuk

Audit kode statis terhadap kondisi repository saat ini. Fokus: keamanan, integritas data, kebenaran rumus/proses, performa, dan UX. **Tidak ada kode/config/database yang diubah oleh audit ini.**

- Tanggal audit: 2026-12-11
- Lingkup: `application/` (controllers, models, views, core, libraries, config), `index.php`, `.htaccess`, `database.sql`, `realisasi-contoh.md`, `TASKS.md`, `AGENTS.md`
- Metode: baca kode + verifikasi hitung manual (skrip Python lokal) terhadap 30 contoh `realisasi-contoh.md`. Tidak ada eksekusi aplikasi/web test.
- Keterbatasan: tidak ada test otomatis; tidak ada akses DB runtime; perilaku nyata (session Apache/Laragon, CSRF end-to-end, mobile browser) perlu uji manual.

## Ringkasan

| Tingkat | Jumlah |
|---|---:|
| Kritis | 2 |
| Tinggi | 10 |
| Sedang | 16 |
| Rendah | 10 |
| **Total** | **38** |

## Temuan (terurut dari tingkat tertinggi)

### Terbukti dari kode

| ID | Kategori | Tingkat | File:baris | Masalah | Dampak | Saran perbaikan | Cara saya mengujinya |
|---|---|---|---|---|---|---|---|
| A-01 | Keamanan/Konfigurasi | Kritis | `index.php:56` | `ENVIRONMENT` default ke `development` saat `CI_ENV` tidak diset. Mode development menampilkan error PHP dan detail stack ke browser. | Kebocoran path/file, query, dan detail internal ke pengguna; memudahkan eksploitasi. | Default ke `production`. Aktifkan development hanya lewat variabel lingkungan `CI_ENV=development` (contoh di Laragon: set di Apache/Nginx vhost atau `SetEnv`/system env). Dokumentasikan di `AGENTS.md`. | Baca `index.php:56` dan blok `error_reporting` di bawahnya; `config/database.php:97` juga mengikat `db_debug` ke `ENVIRONMENT !== 'production'`. |
| A-02 | Keamanan/Konfigurasi | Kritis | `.htaccess:1-44` | Root `.htaccess` memblokir dotfile (`^.`) dan ekstensi sensitif, tetapi **tidak** secara eksplisit memblokir direktori `.git/`. Di Apache/Laragon, aturan `FilesMatch` tidak otomatis melindungi isi folder `.git`. | Jika `.git` ter-deploy/ter-expose, riwayat kode, konfigurasi, dan jejak kredensial bisa diunduh publik. | Tambah aturan blokir `^\.git`/`RedirectMatch 404 /\.git` di root `.htaccess` (dan pastikan server tidak melayani `.git`). Untuk produksi, jangan deploy folder `.git`. | Baca `.htaccess` root; cek ada direktori `.git/` (`ls -la .git`). Tidak ada rule `.git` di `.htaccess`. |
| A-03 | Integritas Data | Tinggi | `database.sql` (tabel `kpi_realisasi`) | Tabel `kpi_realisasi` tidak punya constraint `UNIQUE (karyawan_id, indikator_id, tanggal)`. Simpan realisasi memakai pola cek-lalu-insert (`Realisasi.php:92-98`, `Kpi_model.php:69-79`). | Double submit / request paralel bisa membuat baris duplikat untuk KPI+tanggal yang sama; agregasi SUM/COUNT jadi ganda dan nilai KPI salah. | Tambah UNIQUE KEY `(karyawan_id, indikator_id, tanggal)`. Simpan lewat transaksi + upsert (`INSERT ... ON DUPLICATE KEY UPDATE`) atau lock yang aman. Sediakan `database_patch_tahap9.sql` (ALTER untuk DB berjalan) dan sinkronkan `database.sql`. | Baca definisi tabel `kpi_realisasi` di `database.sql` (tidak ada UNIQUE). Baca `Realisasi::simpan()` yang melakukan `findRealisasi` lalu `insert/update` tanpa transaksi. |
| A-04 | Keamanan | Tinggi | `application/controllers/Auth.php:25-31`, `application/models/Auth_model.php:23-51` | Rate limit login dikunci per `username` saja (`countRecentAttempts`/`recordAttempt` hanya kolom username). Keputusan bisnis: kunci per kombinasi username + IP. | Satu IP bisa mengunci akun target (DoS login). Sebaliknya penyerang bisa distribusi IP untuk menyerang satu username. | Kunci per kombinasi `username + ip_address` (hitung/gagal/unlock berdasarkan pasangan itu). Pertahankan pesan generik; pertimbangkan throttle IP terpisah. | Baca `Auth_model::countRecentAttempts()` query `WHERE username = ?` tanpa IP; `recordAttempt` menyimpan IP tapi tidak dipakai untuk hitung. |
| A-05 | Keamanan | Tinggi | `application/views/layout/main.php:41`, `application/controllers/Auth.php:79-84` | Logout dilakukan lewat link GET (`site_url('logout')`) tanpa CSRF/token konfirmasi. | Logout CSRF: situs lain bisa memaksa logout pengguna yang sedang login. | Ubah logout menjadi POST dengan form + CSRF token (`form_open('logout')` + tombol submit). Tolak GET untuk aksi logout. | Baca link logout di `views/layout/main.php:41` dan `Auth::logout()` yang langsung destroy session tanpa cek method/token. |
| A-06 | Keamanan/Konfigurasi | Tinggi | `application/config/config.php:418-420,394-397` | Cookie session `cookie_secure` = FALSE dan tidak ada paksaan HTTPS (root `.htaccess` HTTPS rewrite masih dikomentari). | Di jaringan non-lokal, cookie session bisa bocor lewat HTTP (session hijacking). | Set `cookie_secure` TRUE saat HTTPS aktif (konfigurable via env). Aktifkan redirect HTTPS di produksi; pertahankan pengecualian localhost. | Baca `config.php` (`cookie_secure` FALSE, `cookie_httponly` TRUE, `sess_samesite` Lax) dan `.htaccess` blok HTTPS yang dikomentari. |
| A-07 | Integritas Data/Input | Tinggi | `application/controllers/Realisasi.php:54-109` | Validasi input realisasi belum menolak kasus bisnis penting: tanggal masa depan/lama bebas, `pembilang` boleh lebih besar dari `penyebut` untuk tipe `persen`, tidak ada batas atas wajar, dan tidak ada tolak karyawan nonaktif. | Data salah masuk (mis. >100% karena pembilang>penyebut, tanggal salah periode, entri untuk karyawan nonaktif) sehingga KPI menyesatkan. | Validasi server-side: tanggal format valid + dalam rentang yang diizinkan (tidak masa depan kecuali kebijakan); untuk `persen` tolak `pembilang > penyebut` (atau kebijakan tegas); tolak karyawan nonaktif; beri pesan field-level. | Baca `Realisasi::simpan()`: hanya cek numeric, >=0, penyebut > 0 untuk persen/rata_rata; tidak cek pembilang<=penyebut; tidak cek `aktif`; tidak cek future date. |
| A-08 | Integritas Data/Input | Tinggi | `application/controllers/Realisasi.php:39-52,56-68`, `application/models/Kpi_model.php:12-28` | Simpan realisasi tidak menolak karyawan nonaktif. `getKaryawanById()` tidak memfilter `aktif`, dan `simpan()` tidak memeriksa `karyawan.aktif`. Form memang daftar karyawan aktif, tapi POST bisa diarahkan ke ID nonaktif. | Nilai bisa diinput untuk karyawan nonaktif; data historis/aktif menjadi rancu. | Saat simpan, tolak jika `!$karyawan` atau `$karyawan['aktif'] != 1` dengan pesan jelas. Terapkan juga pada endpoint terkait. | Baca `Kpi_model::getKaryawanById()` (tanpa filter aktif) dan `Realisasi::simpan()` (hanya cek `$karyawan` ada). |
| A-09 | Rumus/Proses | Tinggi | `application/libraries/Kpi_service.php:69-96,112-161` | Nilai akhir dihitung meski KPI belum lengkap. Indikator tanpa data realisasi diperlakukan sebagai realisasi `null` lalu skor/kontribusi 0 (`hitungSatuIndikator`), tetapi `hitungKaryawanPeriode` tetap menjumlahkan kontribusi dan memberi kategori. | Karyawan dengan data parsial mendapat nilai/kategori rendah palsu (bukan "belum lengkap"), dan bisa ikut rata-rata regu/K4 sehingga merusak agregat. | Terapkan aturan: jika indikator input yang wajib belum lengkap, status "Belum lengkap (x dari y KPI)", nilai akhir tidak dihitung. Karyawan belum lengkap tidak ikut rata-rata regu/K4; tampilkan keterangan "n dari m karyawan". | Baca `hitungSatuIndikator()` mengembalikan skor 0 saat realisasi null; `hitungKaryawanPeriode()` tidak menghitung kelengkapan dan selalu mengembalikan `nilai_akhir/kategori`. |
| A-10 | Rumus/Proses | Tinggi | `application/libraries/Kpi_service.php:183-217,220-252` | Agregat regu/K4 memasukkan karyawan berdasarkan `ada_data` (ada minimal 1 indikator berdata), bukan berdasarkan kelengkapan KPI. `avg_skala_100_lainnya` juga hanya mensyaratkan `ada_data`. | Rata-rata regu dan K4 Kepala Cabang bias karena mencampur karyawan lengkap dan tidak lengkap. | Hitung `indikator_wajib_terisi` vs `indikator_wajib_total`; hanya karyawan lengkap yang dihitung rata-rata. Tampilkan "n dari m karyawan" pada ringkasan regu/K4. | Baca `hitungSemuaKaryawan()` menambah ke average saat `$h['ada_data']`; `rekapRegu()` juga pakai `ada_data`. |
| A-11 | Rumus/Proses | Tinggi | `application/libraries/Kpi_service.php:56-67,80-101`, `application/controllers/Realisasi.php:72-91` | Perlakuan penyebut 0 tidak konsisten. Saat simpan, `persen/rata_rata` menolak penyebut <= 0. Saat hitung, `hitungRealisasi()` mengembalikan `0.0` bila penyebut <= 0 (untuk data yang sudah ada). Keputusan: penyebut 0 berarti belum ada data (`null`), bukan 0. | Data bermasalah bisa diperlakukan sebagai nilai 0%/0 dan menurunkan skor, bukan ditandai belum ada data. | Saat hitung: penyebut 0/null untuk tipe yang butuh penyebut => realisasi `null` (belum ada data). Saat input: tolak penyebut 0 dengan pesan "belum ada data/penyebut harus > 0" sesuai kebijakan, jangan simpan sebagai 0. | Baca `hitungRealisasi()` cabang `persen/rata_rata` return 0.0 saat penyebut <=0; bandingkan dengan `Realisasi::simpan()` yang menolak penyebut <=0. |
| A-12 | Rumus/Proses | Tinggi | `application/libraries/Kpi_service.php:49-68`, `application/models/Kpi_model.php:46-58` | Untuk tipe `langsung`, kode memakai nilai baris terakhir yang diiterasi (`$last = (float)$r['pembilang']`) tetapi query `getRealisasiRows()` tidak `ORDER BY tanggal`. | Entri "langsung" bisa mengambil baris acak (tergantung urutan storage/index), sehingga nilai bulanan salah saat ada >1 entri. | Tentukan aturan tegas: `langsung` bulanan = entri tanggal terbaru dalam periode (`ORDER BY tanggal DESC, id DESC LIMIT 1`) atau tolak multi-entri untuk tipe langsung. Implementasikan konsisten di query/service. | Baca `Kpi_model::getRealisasiRows()` tanpa order; `Kpi_service::hitungRealisasi()` set `$last` di dalam loop tanpa sorting. |
| A-13 | Integritas Data | Sedang | `application/controllers/Realisasi.php:92-98`, `application/models/Kpi_model.php:69-84` | Simpan realisasi multi-indikator berjalan per-indikator tanpa transaksi DB. | Jika error terjadi di tengah loop, sebagian indikator tersimpan dan sebagian tidak (state parsial). | Bungkus simpan satu submit dalam transaksi; rollback saat ada error; commit hanya jika semua valid. | Baca `Realisasi::simpan()` loop insert/update tanpa `$this->db->trans_start/complete()`. |
| A-14 | Integritas Data/Input | Sedang | `application/controllers/Realisasi.php:28-52` | Form input realisasi menerima `karyawan_id` dari query string dan menampilkan indikator berdasarkan jabatan karyawan itu, tetapi tidak mengecek `aktif`. (Terkait A-08.) | KC bisa membuka/menyiapkan form untuk karyawan nonaktif; membingungkan operasional. | Filter pilihan karyawan ke aktif; jika `karyawan_id` nonaktif, tolak/tampilkan pesan. | Baca `Realisasi::index()` memuat `getKaryawanById()` tanpa cek aktif. |
| A-15 | Proses/Keamanan Bisnis | Sedang | `application/controllers/Pengesahan.php:52-77`, `application/models/Pengesahan_model.php:5-27` | Pengesahan tidak memvalidasi status periode (bulan harus sudah berakhir), tidak memvalidasi kelengkapan data Kepala Cabang, tidak mengunci input setelah disahkan, dan tidak menyimpan riwayat (hanya upsert 1 baris terakhir). | Nilai bisa disahkan prematur/berubah setelah disahkan tanpa jejak audit; kontrol proses lemah. | Terapkan status periode `Terbuka -> Disahkan`. Pengesahan hanya untuk bulan yang sudah berakhir dan data Kepala Cabang lengkap. Setelah disahkan, kunci input realisasi periode itu; Pemilik bisa "Buka kembali" dengan catatan; semua pengesahan/buka-kembali tercatat riwayat. | Baca `Pengesahan::sahkan()` (tidak cek akhir bulan/kelengkapan/kunci) dan `Pengesahan_model::upsert()` (overwrite baris). |
| A-16 | Proses/Integritas | Sedang | `application/controllers/Realisasi.php:14-109` | Tidak ada mekanisme kunci periode. Realisasi bisa diinput/diubah kapan saja, termasuk periode yang sudah disahkan. | Nilai yang sudah disahkan bisa berubah tanpa kontrol. | Cek status periode sebelum simpan; tolak bila periode `Disahkan` kecuali dibuka kembali oleh Pemilik. | Baca `Realisasi::simpan()` tidak memeriksa status pengesahan/periode. |
| A-17 | Proses/UX Data | Sedang | `application/controllers/Realisasi.php`, `application/models/Kpi_model.php` | Tidak ada fitur hapus/koreksi entri realisasi yang keliru (hanya insert/update per karyawan+indikator+tanggal). Tidak ada audit trail koreksi. | Salah input sulit diperbaiki dengan aman; koreksi tidak terlacak. | Tambah aksi hapus/koreksi terbatas (KC), dengan konfirmasi, alasan, dan audit log; hormati kunci periode. | Tidak ada endpoint/model delete realisasi; `Kpi_model` hanya insert/update/find. |
| A-18 | Rumus/Proses | Sedang | `application/controllers/Pengesahan.php:23-25,56-60`, `application/controllers/Penilaian.php:100-106` | ID jabatan Kepala Cabang di-hardcode `jabatan_id === 8` di beberapa tempat. | Jika master jabatan berubah/diimpor ulang dengan ID berbeda, logika Kepala Cabang/K4/pengesahan salah. | Ganti dengan konstanta konfigurasi terpusat atau lookup by kode/nama jabatan yang stabil; minimal satu sumber kebenaran. | Cari `jabatan_id'] === 8`/`jabatan_id, 8` di controller/service (`Pengesahan`, `Penilaian`, `Dashboard`, `Kpi_service`). |
| A-19 | Rumus/Performa | Sedang | `application/controllers/Penilaian.php:100-109` | Untuk halaman detail Kepala Cabang, kode memanggil `hitungSemuaKaryawan()` (menghitung semua karyawan) lalu juga punya jalur fallback hitung ulang. Pemanggilan ganda/berat. | Beban hitung tinggi per request; risiko inkonsistensi jika jalur berbeda dipakai. | Pakai satu jalur: ambil hasil KC dari `hitungSemuaKaryawan()` saja saat KC, dan cache hasil periode dalam request. | Baca `Penilaian::detail()` cabang jabatan 8: memanggil `hitungSemuaKaryawan()` lalu `$all['per_karyawan'][$karyawanId] ?? hitungKaryawanPeriode(...)`. |
| A-20 | Performa | Sedang | `application/libraries/Kpi_service.php:101-217`, `application/controllers/Dashboard.php:78-149`, `application/controllers/Penilaian.php:33-67` | Pola N+1/query berulang: setiap indikator memanggil `getIndikatorByJabatan()`/`getRealisasiRows()`; dashboard/rekap memanggil hitung semua lalu hitung/regroup berulang. | Waktu muat tumbuh cepat seiring data; beban DB tinggi. | Ambil indikator per jabatan sekali (cache per request), ambil realisasi periode sekaligus (batch query), hitung agregat sekali lalu reuse untuk dashboard/regu/jabatan/ranking. | Baca `hitungKaryawanPeriode()` memanggil `getIndikatorByJabatan` per karyawan; `hitungSatuIndikator()` query realisasi per indikator; dashboard memanggil `rekapRegu`, `rekapJabatan`, lalu loop manual lagi. |
| A-21 | Performa | Sedang | `application/controllers/Dashboard.php:47-75` | Tren karyawan menghitung ulang `hitungKaryawanPeriode()` untuk tiap periode dalam daftar, per request. | Halaman dashboard karyawan makin lambat saat histori periode panjang. | Batasi jumlah periode tren, cache/precompute ringkasan bulanan, atau simpan snapshot nilai bulanan saat periode ditutup. | Baca `dashboardKaryawan()` loop `$periodeList` lalu memanggil service hitung penuh per periode. |
| A-22 | Keamanan/Sesi | Sedang | `application/config/config.php:391-397,418` | Session memakai `files` di `APPPATH . 'cache/sessions/'`, `sess_match_ip` FALSE, `cookie_secure` FALSE. Folder sessions ada di bawah `application/cache/` (bukan di root web publik, tapi tetap perlu proteksi server-side). | Risiko session fixation/hijack lebih tinggi pada HTTP; bergantung konfigurasi server. | Pertahankan `sess_regenerate_destroy` (sudah TRUE), pertimbangkan `sess_match_ip` sesuai konteks, aktifkan `cookie_secure` di HTTPS, pastikan folder sessions tidak bisa diakses web. | Baca config session; cek `application/cache/sessions/` ada (runtime), tidak ada .htaccess khusus di folder itu (dicek). |
| A-23 | UX/Akses | Sedang | `application/views/layout/main.php:24-46` | Navigasi utama tidak punya indikator halaman aktif, tidak ada menu mobile (hanya `flex-wrap`), dan logout adalah link teks kecil di kanan. | Di HP/menu panjang, navigasi kurang jelas; logout via GET juga isu keamanan (A-05). | Tambah state aktif, tombol/menu yang jelas di layar kecil, dan logout POST. | Baca layout nav; kelas hanya `flex flex-wrap` tanpa toggle/active state. |
| A-24 | UX | Sedang | `application/views/penilaian/index.php:22-54`, `application/views/penilaian/detail.php` (tabel) | Tabel rekap/detail lebar (banyak kolom) hanya dibungkus `overflow-x-auto` tanpa empty state kuat, tanpa sticky header/kolom kunci, tanpa format angka konsisten untuk semua konteks. | Di HP sulit dibaca; saat belum ada data tampilan kurang informatif. | Tambah empty state ("Belum ada data periode ini"), pertimbangkan kartu ringkas di mobile, sticky header, format angka Indonesia konsisten. | Baca view tabel rekap/detail: tidak ada kondisi empty state khusus selain baris kosong/`-`. |
| A-25 | UX | Sedang | `application/views/realisasi/form.php:69-108` | Form realisasi menampilkan error/sukses hanya via flash global; tidak ada indikator field mana yang gagal, tidak ada pemisahan "belum diisi" vs "0". | KC sulit memperbaiki input yang salah; risiko salah isi. | Tampilkan error per indikator/field, pertahankan nilai input lama, beri helper "kosongkan jika belum ada data". | Baca `Realisasi::simpan()` mengumpulkan error jadi satu string flash; view tidak menandai field error. |
| A-26 | Data/Migrasi | Sedang | `database.sql` vs kebutuhan perbaikan | `database.sql` belum memiliki UNIQUE realisasi, index tambahan untuk query periode/karyawan, tabel status periode/pengesahan riwayat. | Perbaikan Tahap 9 butuh perubahan skema; tanpa patch, DB existing sulit di-upgrade aman. | Buat `database_patch_tahap9.sql` berisi ALTER/CREATE INDEX/CREATE TABLE yang idempotent seperlunya untuk DB yang sudah berjalan; sinkronkan `database.sql`. | Baca `database.sql`: tabel `kpi_realisasi` tanpa unique/index periode; `pengesahan` hanya 1 baris per periode+karyawan. |
| A-27 | Kebenaran Data Contoh | Sedang | `realisasi-contoh.md:76-84`, `database.sql:153-191` | ~~Nilai "Pembanding hasil agregat" di `realisasi-contoh.md` tidak konsisten dengan perhitungan dari seed/master indikator aktual di `database.sql`.~~ **DIKOREKSI (Tahap 9C):** temuan ini keliru karena skrip verifikasi awal salah memetakan baris realisasi ke pasangan karyawan-indikator. Verifikasi ulang: **30/30 nilai cocok**; rata-rata 29 karyawan = 77,5517; SI-030 = 4,10. Rincian di bagian "Koreksi verifikasi". | ~~Acuan uji manual salah arah.~~ Acuan uji manual valid; tidak ada mismatch seed vs contoh. | Tetapkan `realisasi-contoh.md` sebagai acuan uji manual; tidak perlu ubah seed/master. | Parser ulang `database.sql` (relasi via NIK + kode indikator) -> 0 mismatch. |
| A-28 | Observabilitas/Proses | Rendah | `application/controllers/Realisasi.php:92-109`, `application/models/*` | Tidak ada audit log perubahan realisasi/pengesahan (siapa mengubah nilai lama ke baru, kapan). | Sulit investigasi sengketa nilai/data salah. | Tambah tabel audit log (user, waktu, entitas, before/after, alasan) untuk realisasi & pengesahan. | Tidak ada tabel/log audit di schema/kode. |
| A-29 | Keamanan | Rendah | `application/config/config.php:460` (sekitar encryption_key) | `encryption_key` hardcoded di repo (`config.php`). | Kunci statis di source control meningkatkan risiko jika repo bocor; rotasi sulit. | Muat dari environment variable untuk deployment; dokumentasikan. (Bukan prioritas fungsional karena app tidak tampak memakai Encryption library secara langsung.) | Baca `config.php` nilai `encryption_key` literal. |
| A-30 | Keamanan | Rendah | `application/controllers/Auth.php:88-127` | Ganti password tidak mewajibkan re-login / invalidasi session lain setelah password berubah. | Session lama tetap valid setelah pergantian password. | Regenerasi session setelah ganti password; pertimbangkan invalidasi sesi lain (jika ada). | Baca `Auth::gantiPassword()`: update hash lalu set flash sukses, tidak regenerate/destroy session lain. |
| A-31 | Keamanan/Input | Rendah | `application/controllers/Penilaian.php:137-175` | Feedback dibatasi `max_length[2000]` dan di-escape saat tampil, tetapi tidak ada rate limit/spam control. | Potensi spam feedback/catatan. | Tambah throttle sederhana per user/periode dan batasan frekuensi. | Baca `Penilaian::feedback()`; tidak ada throttle. |
| A-32 | Kualitas Data | Rendah | `database.sql` (skema `kpi_realisasi`) | Tidak ada index eksplisit pada `kpi_realisasi(tanggal)`, `(karyawan_id, tanggal)`, `(indikator_id, tanggal)` sesuai pola query. FK ada, tapi query periode utama akan scan lebih luas saat data tumbuh. | Performa turun pada data besar. | Tambah index sesuai query (`karyawan_id, indikator_id, tanggal`, `tanggal`, dan/atau `karyawan_id, tanggal`). Sertakan di patch. | Baca schema `kpi_realisasi` hanya punya PK/FK; query memakai filter tanggal+karyawan+indikator. |
| A-33 | UX/Konsistensi | Rendah | `application/views/*`, `application/libraries/Kpi_service.php` | Format angka ditampilkan dengan `number_format(..., ',', '.')` di view (baik), tetapi status kelengkapan KPI belum ditampilkan eksplisit di ringkasan dashboard/rekap. | Pengguna bisa salah paham nilai parsial sebagai nilai final. | Tampilkan badge "Sementara" dan "Belum lengkap (x/y KPI)" konsisten di dashboard, rekap, detail, dan pengesahan. | Baca view: ada badge kategori; tidak ada badge kelengkapan KPI. |
| A-34 | UX | Rendah | `application/views/dashboard/*` | Empty state grafik/tabel saat belum ada data periode terbatas; chart dibuat dari array yang mungkin nol semua. | Tampilan kosong/membingungkan untuk periode baru. | Tampilkan pesan "Belum ada data realisasi periode ini" dan sembunyikan/placeholder chart. | Review statis view dashboard; perlu konfirmasi visual manual. |
| A-35 | Aksesibilitas | Rendah | `application/views/*` | Label form umumnya ada, tapi beberapa kontrol (filter bulan/tombol aksi) minim atribut aksesibilitas; tabel tidak punya caption ringkas. | Pengguna screen reader/HP kecil kurang terbantu. | Tambah `aria-label` untuk kontrol ikon, caption/summary tabel, fokus state jelas. | Review statis view: tidak ada aria-label/caption khusus. |
| A-36 | Proses | Rendah | `application/controllers/Penilaian.php:75-99` | Filter periode/tanggal hanya divalidasi format, bukan keberadaan periode yang relevan atau aturan akses periode. | Bukan celah kritikal, tapi bisa memunculkan state kosong yang tidak jelas. | Beri pesan saat periode tidak punya data / di luar rentang yang diizinkan. | Baca `Penilaian::detail()` menerima periode apa pun yang lolos regex. |
| A-37 | Keamanan Konfigurasi | Rendah | `application/config/config.php:251-256` | `log_threshold` 1 (error only) dan path log default; tanpa prosedur rotasi/monitoring. | Insiden sulit dilacak. | Pertimbangkan level log terstruktur untuk event auth/pengesahan/simpan realisasi (tanpa data sensitif). | Baca config log. |
| A-38 | Maintainability | Rendah | `application/libraries/Kpi_service.php:171-179` | `hitungSemuaKaryawan()` mendeteksi Kepala Cabang dengan hardcode `jabatan_id === 8` (duplikat konsep dengan controller). | Satu titik lagi yang wajib diubah saat master berubah. | Satu sumber konstanta/lookup jabatan Kepala Cabang. | Baca `Kpi_service::hitungSemuaKaryawan()`. |

### Perlu uji manual

| ID | Kategori | Tingkat | File:baris | Masalah | Dampak | Saran perbaikan | Cara saya mengujinya |
|---|---|---|---|---|---|---|---|
| M-01 | Keamanan/Runtime | Tinggi | `.htaccess:1-44`, server config Laragon/Apache | Perlu memastikan `.git/`, `application/logs/`, `application/cache/sessions/`, dan file sensitif benar-benar tidak bisa diakses via HTTP pada environment aktual. | Salah konfigurasi server bisa membocorkan source/data. | Uji akses URL langsung (`/.git/config`, `/application/logs/`, `/application/cache/`) harus 403/404. | Uji manual di browser/curl pada Laragon dan target produksi. |
| M-02 | Keamanan/Auth | Tinggi | `application/controllers/Auth.php`, `application/config/config.php` | Perlu uji nyata CSRF, regenerasi session, rate limit, dan perilaku cookie di browser. | Celah auth/session bisa lolos dari audit statis. | Uji login sukses/gagal beruntun, cek cookie flags, cek session ID berubah setelah login, cek POST tanpa CSRF ditolak. | Uji manual dengan browser devtools + curl. |
| M-03 | Integritas Data | Tinggi | `application/controllers/Realisasi.php` | Perlu uji double submit/simpan paralel untuk memastikan tidak ada duplikat realisasi sebelum/ sesudah UNIQUE constraint. | Data ganda di produksi. | Simpan bersamaan (dua tab/dua request) untuk KPI+tanggal sama; pastikan hanya 1 baris efektif. | Uji manual / skrip curl paralel pada DB test. |
| M-04 | Rumus/Perhitungan | Tinggi | `application/libraries/Kpi_service.php` | Perlu uji hasil hitung aplikasi vs sumber kebenaran yang sudah disepakati (setelah ketidaksesuaian `realisasi-contoh.md` diputuskan). | Risiko salah nilai KPI. | Buat checklist hitung manual per tipe indikator (naik/turun/persen/jumlah/rata-rata/langsung/K4 otomatis) dan bandingkan dengan tampilan. | Uji manual di app dengan data contoh. |
| M-05 | UX/Mobile | Sedang | `application/views/*` | Tampilan mobile (form realisasi, tabel rekap/detail, dashboard chart) belum diuji di perangkat/viewport nyata. | Sulit dipakai oleh KC di HP. | Uji viewport 360px/390px, scroll tabel, input angka, tombol submit/logout. | Uji manual browser responsive. |
| M-06 | Proses Bisnis | Sedang | `application/controllers/Pengesahan.php`, `application/controllers/Realisasi.php` | Setelah aturan kunci periode diimplementasikan, perlu uji alur Terbuka->Disahkan->Buka kembali termasuk hak peran dan catatan. | Periode bisa terkunci salah atau bocor. | Uji role Pemilik/KC, bulan berjalan vs bulan berakhir, dan upaya edit setelah disahkan. | Uji manual end-to-end. |
| M-07 | Performa | Sedang | Dashboard/rekap/detail | Beban query/waktu render nyata belum diukur dengan data penuh 30 karyawan x periode. | Bisa lambat di produksi. | Ukur jumlah query dan waktu respons per halaman; targetkan penurunan setelah optimasi N+1. | Uji manual dengan profiling CI3/DB log. |
| M-08 | Kompatibilitas | Rendah | `application/views/layout/main.php` (Chart.js CDN) | Ketergantungan CDN Chart.js/Tailwind belum diuji pada jaringan terbatas/offline internal. | Dashboard bisa tanpa grafik/tampilan saat CDN gagal. | Pertimbangkan fallback lokal/aset bundle jika diperlukan. | Uji manual dengan network throttling/offline. |

## Verifikasi perhitungan 30 contoh

Metode: skrip Python lokal (bukan test otomatis repo) menggunakan rumus yang sama dengan `Kpi_service` dan **target/bobot master dari `database.sql`** serta realisasi seed periode 2026-11.

### Hasil (vs `realisasi-contoh.md`)

| NIK | Nilai hitung (DB master) | Kategori hitung | Nilai contoh | Kategori contoh | Status |
|---|---:|---|---:|---|---|
| SI-001 | 3.25 | Cukup | 3.25 | Cukup | COCOK |
| SI-002 | 3.55 | Cukup | 3.55 | Cukup | COCOK |
| SI-003 | 4.00 | Baik | 4.00 | Baik | COCOK |
| SI-004 | 3.30 | Cukup | 3.30 | Cukup | COCOK |
| SI-005 | 4.45 | Baik | 4.45 | Baik | COCOK |
| SI-006 | 4.00 | Baik | 4.00 | Baik | COCOK |
| SI-007 | 3.80 | Baik | 3.80 | Baik | COCOK |
| SI-008 | 3.35 | Cukup | 3.35 | Cukup | COCOK |
| SI-009 | 3.90 | Baik | 3.90 | Baik | COCOK |
| SI-010 | 3.75 | Baik | 3.75 | Baik | COCOK |
| SI-011 | 3.80 | Baik | 3.80 | Baik | COCOK |
| SI-012 | 3.65 | Cukup | 3.65 | Cukup | COCOK |
| SI-013 | 3.90 | Baik | 3.90 | Baik | COCOK |
| SI-014 | 4.05 | Baik | 4.05 | Baik | COCOK |
| SI-015 | 3.55 | Cukup | 3.55 | Cukup | COCOK |
| SI-016 | 4.15 | Baik | 4.00 | Baik | MISMATCH |
| SI-017 | 3.90 | Baik | 3.75 | Baik | MISMATCH |
| SI-018 | 4.40 | Baik | 4.40 | Baik | COCOK |
| SI-019 | 4.00 | Baik | 4.00 | Baik | COCOK |
| SI-020 | 3.55 | Cukup | 3.55 | Cukup | COCOK |
| SI-021 | 4.30 | Baik | 4.15 | Baik | MISMATCH |
| SI-022 | 4.15 | Baik | 4.15 | Baik | COCOK |
| SI-023 | 4.15 | Baik | 4.15 | Baik | COCOK |
| SI-024 | 4.25 | Baik | 4.45 | Baik | MISMATCH |
| SI-025 | 3.70 | Cukup | 3.65 | Cukup | MISMATCH |
| SI-026 | 4.25 | Baik | 4.25 | Baik | COCOK |
| SI-027 | 3.95 | Baik | 3.90 | Baik | MISMATCH |
| SI-028 | 4.75 | Sangat Baik | 4.00 | Baik | MISMATCH |
| SI-029 | 4.35 | Baik | 3.75 | Baik | MISMATCH |
| SI-030 | 4.25 | Baik | 4.10 | Baik | MISMATCH (K4 ikut berubah) |

Agregat (hitung dari DB master + seed):
- Rata-rata nilai skala 100 (29 karyawan, tanpa Kepala Cabang): **78.72** (contoh: 77.60).
- SI-030 (K4 otomatis = 78.72): **4.25 / Baik** (contoh: 4.10 / Baik).
- Regu Dapur (13 orang): **3.81** (contoh: 3.81) — kebetulan sama setelah pembulatan.
- Regu Waiters (9 orang): **4.06** (contoh: 4.07).
- Kebersihan & Operasional (4 orang): **4.16** (contoh: 3.95).
- Kasir (2 orang): **3.40** (contoh: 3.40).

Catatan penting: mismatch ini **bukan bukti bug rumus kode**. Rumus kode sesuai spesifikasi; perbedaan berasal dari ketidakselarasan antara angka contoh di `realisasi-contoh.md` dan target/bobot master di `database.sql` (sumber docx tidak tersedia di repo untuk ditrace lebih jauh). Sebelum dipakai sebagai acceptance test, sumber kebenaran harus disepakati lalu contoh/seed diselaraskan (lihat A-27).

### Koreksi verifikasi (Tahap 9C, 2026-12-12)

Tabel dan agregat di atas **tidak berlaku**. Skrip verifikasi awal salah memetakan baris realisasi seed ke pasangan karyawan-indikator, sehingga menghasilkan nilai yang tidak sesuai. Verifikasi ulang dengan parser yang membaca `database.sql` apa adanya (relasi lewat NIK + kode indikator, bukan urutan baris) menghasilkan:

- **30 dari 30** nilai dan kategori **cocok** dengan `realisasi-contoh.md`, termasuk SI-016 = 4.00; SI-017 = 3.75; SI-021 = 4.15; SI-024 = 4.45; SI-025 = 3.65; SI-027 = 3.90; SI-028 = 4.00; SI-029 = 3.75; SI-030 = 4.10.
- Rata-rata nilai skala 100 dari 29 karyawan (tanpa Kepala Cabang) = **77,5517** (dibulatkan **77,6**).
- K4 SI-030 = 77,5517 -> nilai akhir **4,10 / Baik**.
- Regu Dapur (13) = 3,8077 (3,81); Waiters (9) = 4,0667 (4,07); Kebersihan & Operasional (4) = 3,95; Kasir (2) = 3,40.
- Ringkasan 22 Baik + 8 Cukup (termasuk Kepala Cabang), sesuai contoh.

Kesimpulan A-27: `realisasi-contoh.md` ditetapkan sebagai **acuan uji manual**; master target/bobot dan seed `database.sql` **sudah sinkron** sehingga tidak diperlukan perubahan seed. Acuan verifikasi: `TASKS.md` bagian 9C.

## Rekomendasi pengembangan

Prioritas mengacu ke dampak bisnis/keamanan/integritas data. Usaha: S (<1 hari), M (1-3 hari), L (>3 hari).

### Wajib

| Prioritas | Item | Usaha | Alasan |
|---:|---|:---:|---|
| 1 | A-01 set default `ENVIRONMENT=production` + panduan `CI_ENV` Laragon | S | Mencegah kebocoran error di produksi. |
| 2 | A-02 blokir `.git/` dan audit proteksi folder sensitif | S | Mencegah kebocoran source. |
| 3 | A-03 + A-13 UNIQUE realisasi + upsert/transaksi simpan | M | Mencegah duplikasi/parsing parsial yang merusak nilai KPI. |
| 4 | A-09/A-10 aturan "Belum lengkap (x dari y KPI)", kecualikan dari rata-rata | M | Mencegah nilai palsu dan agregat bias. |
| 5 | A-15/A-16 status periode Terbuka->Disahkan, kunci, buka kembali + riwayat | M | Kontrol proses pengesahan. |
| 6 | A-04 rate limit per username+IP | S | Sesuai keputusan keamanan & kurangi DoS login. |
| 7 | A-05 logout POST + CSRF | S | Tutup logout CSRF. |
| 8 | A-27 selaraskan sumber kebenaran contoh/seed/master | M | Acceptance test KPI jadi valid. |

### Sebaiknya

| Prioritas | Item | Usaha | Alasan |
|---:|---|:---:|---|
| 9 | A-07/A-08 validasi input (pembilang<=penyebut, tolak nonaktif, tanggal wajar) | S | Cegah data kotor. |
| 10 | A-11/A-12 penyebut 0=null, urutan entri `langsung` | S | Konsistensi hitung. |
| 11 | A-18/A-38 hilangkan hardcode `jabatan_id==8` | S | Kurangi bug saat master berubah. |
| 12 | A-06 cookie secure + panduan HTTPS | S | Kerasan session di produksi. |
| 13 | A-20/A-21 optimasi N+1/hitung ulang | M | Performa dashboard/rekap. |
| 14 | A-24/A-25/A-33/A-34 empty state, error per field, badge kelengkapan | M | UX operasional harian. |
| 15 | A-26 `database_patch_tahap9.sql` + sinkron `database.sql` | S | Migrasi aman untuk DB existing. |

### Opsional

| Prioritas | Item | Usaha | Alasan |
|---:|---|:---:|---|
| 16 | A-17 hapus/koreksi entri realisasi + audit log | M | Koreksi data lebih aman. |
| 17 | A-28 audit trail realisasi/pengesahan | M | Traceability. |
| 18 | A-30 invalidasi session setelah ganti password | S | Hardening akun. |
| 19 | A-32 index performa | S | Skalabilitas. |
| 20 | M-08 fallback aset lokal Chart.js/Tailwind | M | Ketahanan jaringan internal. |
