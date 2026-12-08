# Data Realisasi Contoh (untuk seed database)

Sumber: LAPORAN_KPI_MSDM.docx bagian 6. Dipakai untuk mengisi `kpi_realisasi` dan mencocokkan hasil hitung aplikasi secara manual.

## Cara seed

- Periode contoh: **2026-11** (asumsi, boleh diganti). Satu entri ringkasan per karyawan per KPI dengan `tanggal` = 2026-11-01.
- Tiap angka di tabel adalah realisasi bulanan. Isi kolom sesuai `tipe_data` indikator:
  - `persen` (satuan %): `pembilang` = angka, `penyebut` = 100
  - `rata_rata` (skala 5): `pembilang` = angka, `penyebut` = 1
  - `jumlah` dan `langsung`: `pembilang` = angka, `penyebut` = NULL
- K4 Kepala Cabang (SI-030) **tidak diseed**: dihitung otomatis dari rata-rata nilai skala 100 dari 29 karyawan lain. Angka di tabel (77.6) hanya pembanding.
- Kolom Nilai dan Kategori adalah hasil yang HARUS dihasilkan aplikasi (acuan uji manual). Jangan diseed.

## Kasir

| NIK | Nama | K1 Akurasi transaksi (%) | K2 Selisih kas (kali) | K3 Pelayanan SOP (%) | K4 Kehadiran tepat waktu (%) | K5 Laporan tutup kasir (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-001 | Asep Ramdani | 85.4 | 4 | 91.9 | 96.3 | 100 | 3.25 | Cukup |
| SI-002 | Lilis Suryani | 99.8 | 5 | 86.2 | 92 | 94.9 | 3.55 | Cukup |

## Dapur

| NIK | Nama | K1 Rasa/porsi (%) | K2 Tersaji <=20 mnt (%) | K3 Kebersihan/keamanan pangan (%) | K4 Bahan terbuang (%) | K5 Kehadiran (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-003 | Ujang Hidayat | 95 | 88.9 | 88.7 | 6.4 | 92.4 | 4.00 | Baik |
| SI-004 | Dedi Supriadi | 79.8 | 77 | 85 | 3.9 | 84.2 | 3.30 | Cukup |
| SI-005 | Yayan Nurjaman | 95.9 | 84 | 85.5 | 5 | 90.6 | 4.45 | Baik |
| SI-006 | Entin Kartini | 97.8 | 81.7 | 86.6 | 6.3 | 96.1 | 4.00 | Baik |
| SI-007 | Iwan Setiawan | 92.9 | 77.1 | 89.5 | 4.6 | 86.7 | 3.80 | Baik |
| SI-008 | Neneng Rosdiana | 91.4 | 87.9 | 85.4 | 6.7 | 91 | 3.35 | Cukup |
| SI-009 | Cecep Gunawan | 88.1 | 77.2 | 95.9 | 5.6 | 100 | 3.90 | Baik |
| SI-010 | Rina Marlina | 87.5 | 89.3 | 95.4 | 6.8 | 91.6 | 3.75 | Baik |
| SI-011 | Dadang Permana | 89.3 | 90 | 90 | 7.2 | 93.7 | 3.80 | Baik |
| SI-012 | Siti Aisyah | 94.3 | 85.4 | 93.6 | 6.6 | 100 | 3.65 | Cukup |
| SI-013 | Agus Salim | 89.2 | 87.1 | 92.7 | 5.1 | 86.7 | 3.90 | Baik |
| SI-014 | Euis Komalasari | 95.8 | 90.1 | 82 | 6.1 | 96.8 | 4.05 | Baik |

## Ketua Regu Dapur

| NIK | Nama | K1 Regu tersaji <=20 mnt (%) | K2 Komplain makanan (kali) | K3 Bahan terbuang regu (%) | K4 Kepatuhan SOP regu (%) | K5 Briefing harian (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-015 | Hendra Kusumah | 87.8 | 7 | 4.4 | 87.1 | 100 | 3.55 | Cukup |

## Waiters

| NIK | Nama | K1 Kepuasan (skala 5) | K2 Ketepatan pesanan (%) | K3 Pelayanan SOP (%) | K4 Meja <=5 mnt (%) | K5 Kehadiran (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-016 | Rizki Maulana | 4.3 | 94.4 | 87.5 | 89.4 | 91.6 | 4.00 | Baik |
| SI-017 | Dewi Lestari | 4.2 | 97.8 | 75.8 | 78.2 | 100 | 3.75 | Baik |
| SI-018 | Fajar Nugraha | 4.6 | 97.3 | 91.5 | 81.8 | 87.8 | 4.40 | Baik |
| SI-019 | Tini Haryati | 4.4 | 91 | 88.7 | 84.1 | 92.3 | 4.00 | Baik |
| SI-020 | Bayu Prasetyo | 4.4 | 82.9 | 80.6 | 83.4 | 99.4 | 3.55 | Cukup |
| SI-021 | Santi Wulandari | 4.3 | 95.7 | 92.1 | 80 | 100 | 4.15 | Baik |
| SI-022 | Gilang Ramadhan | 4.1 | 90.2 | 88 | 91.7 | 96.3 | 4.15 | Baik |
| SI-023 | Ani Rahayu | 4.5 | 89.2 | 78.9 | 90.2 | 86.8 | 4.15 | Baik |

## Ketua Regu Waiters

| NIK | Nama | K1 Kepuasan regu (skala 5) | K2 Komplain pelayanan (kali) | K3 Kepatuhan SOP regu (%) | K4 Briefing harian (%) | K5 Kehadiran (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-024 | Yusuf Maulidi | 4.5 | 4 | 75.6 | 95 | 100 | 4.45 | Baik |

## Kebersihan dan Operasional

| NIK | Nama | K1 Checklist kebersihan (%) | K2 Komplain kebersihan (kali) | K3 Tugas tepat waktu (%) | K4 Kehadiran (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|
| SI-025 | Maman Sulaeman | 81.3 | 4 | 79.8 | 95.8 | 3.65 | Cukup |
| SI-026 | Ade Rohmat | 93.4 | 4 | 87 | 96.1 | 4.25 | Baik |
| SI-027 | Nurhasanah | 82.6 | 4 | 87 | 94.9 | 3.90 | Baik |
| SI-028 | Tatang Sutisna | 96.5 | 5 | 87.4 | 100 | 4.00 | Baik |

## Admin dan Creative

| NIK | Nama | K1 Akurasi data (%) | K2 Laporan tepat waktu (%) | K3 Konten terbit | K4 Engagement (%) | K5 Kehadiran (%) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-029 | Putri Andini | 92.5 | 93 | 16 | 4.5 | 97.2 | 3.75 | Baik |

## Kepala Cabang

| NIK | Nama | K1 Target omzet (%) | K2 Food cost (%) | K3 Kepuasan cabang (skala 5) | K4 Rata-rata nilai karyawan (otomatis) | K5 Pergantian karyawan (orang) | Nilai (1-5) | Kategori |
|---|---|---|---|---|---|---|---|---|
| SI-030 | Budi Santoso | 94.4 | 36 | 4.3 | 77.6 | 1 | 4.10 | Baik |

## Pembanding hasil agregat

- Rata-rata nilai skala 100 dari 29 karyawan (di luar Kepala Cabang): **77.6**
- Nilai regu (rata-rata nilai akhir anggota, termasuk ketua regu): Regu Dapur (13 orang) 3.81; Regu Waiters (9 orang) 4.07; Kebersihan dan Operasional (4 orang) 3.95; Kasir (2 orang) 3.40
- Ringkasan: 22 orang Baik, 8 orang Cukup
