-- KPI Saung Injuk - schema + seed data
-- Import: mysql -u root -p < database.sql
CREATE DATABASE IF NOT EXISTS kpi_saunginjuk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kpi_saunginjuk;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS kpi_audit_log;
DROP TABLE IF EXISTS pengesahan_riwayat;
DROP TABLE IF EXISTS pengesahan;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS kpi_realisasi;
DROP TABLE IF EXISTS kpi_indikator;
DROP TABLE IF EXISTS pengguna;
DROP TABLE IF EXISTS karyawan;
DROP TABLE IF EXISTS regu;
DROP TABLE IF EXISTS jabatan;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE jabatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE regu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE karyawan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nik VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  jabatan_id INT NOT NULL,
  regu_id INT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_karyawan_jabatan FOREIGN KEY (jabatan_id) REFERENCES jabatan(id),
  CONSTRAINT fk_karyawan_regu FOREIGN KEY (regu_id) REFERENCES regu(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('karyawan','kepala_cabang','pemilik') NOT NULL,
  karyawan_id INT NULL,
  CONSTRAINT fk_pengguna_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kpi_indikator (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jabatan_id INT NOT NULL,
  kode VARCHAR(10) NOT NULL,
  nama VARCHAR(150) NOT NULL,
  arah ENUM('naik','turun') NOT NULL,
  bobot DECIMAL(5,2) NOT NULL,
  target DECIMAL(10,2) NOT NULL,
  satuan VARCHAR(30) NOT NULL,
  tipe_data ENUM('persen','jumlah','rata_rata','langsung') NOT NULL,
  sumber ENUM('input','otomatis') NOT NULL DEFAULT 'input',
  CONSTRAINT fk_indikator_jabatan FOREIGN KEY (jabatan_id) REFERENCES jabatan(id),
  UNIQUE KEY uq_indikator (jabatan_id, kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kpi_realisasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  karyawan_id INT NOT NULL,
  indikator_id INT NOT NULL,
  tanggal DATE NOT NULL,
  pembilang DECIMAL(12,4) NOT NULL,
  penyebut DECIMAL(12,4) NULL,
  diinput_oleh INT NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_real_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_real_indikator FOREIGN KEY (indikator_id) REFERENCES kpi_indikator(id),
  CONSTRAINT fk_real_penginput FOREIGN KEY (diinput_oleh) REFERENCES pengguna(id),
  UNIQUE KEY uq_real_karyawan_indikator_tanggal (karyawan_id, indikator_id, tanggal),
  KEY idx_real_karyawan_tanggal (karyawan_id, tanggal),
  KEY idx_real_indikator_tanggal (indikator_id, tanggal),
  KEY idx_real_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  karyawan_id INT NOT NULL,
  periode CHAR(7) NOT NULL,
  pengirim_id INT NOT NULL,
  tipe ENUM('catatan','tanggapan') NOT NULL,
  isi TEXT NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fb_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_fb_pengirim FOREIGN KEY (pengirim_id) REFERENCES pengguna(id),
  KEY idx_fb (karyawan_id, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengesahan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  periode CHAR(7) NOT NULL,
  karyawan_id INT NOT NULL,
  disahkan_oleh INT NOT NULL,
  catatan TEXT NULL,
  -- 'disahkan' = periode terkunci; 'dibuka' = Pemilik membuka kembali.
  status ENUM('disahkan','dibuka') NOT NULL DEFAULT 'disahkan',
  disahkan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sah_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_sah_oleh FOREIGN KEY (disahkan_oleh) REFERENCES pengguna(id),
  UNIQUE KEY uq_sah (periode, karyawan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Riwayat setiap aksi pengesahan/buka kembali (A-15/A-16/A-28).
CREATE TABLE pengesahan_riwayat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  periode CHAR(7) NOT NULL,
  karyawan_id INT NOT NULL,
  aksi ENUM('sahkan','buka_kembali') NOT NULL,
  pengguna_id INT NOT NULL,
  catatan TEXT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_riwayat_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_riwayat_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id),
  KEY idx_riwayat_periode (periode, id),
  KEY idx_riwayat_karyawan_periode (karyawan_id, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempt (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit trail perubahan data (realisasi/pengesahan). Tanpa data sensitif.
CREATE TABLE kpi_audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entitas VARCHAR(50) NOT NULL,
  entitas_id INT NULL,
  aksi VARCHAR(20) NOT NULL,
  periode CHAR(7) NULL,
  karyawan_id INT NULL,
  pengguna_id INT NOT NULL,
  alasan TEXT NULL,
  data_lama TEXT NULL,
  data_baru TEXT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_audit_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id),
  KEY idx_audit_entitas (entitas, entitas_id),
  KEY idx_audit_periode (periode),
  KEY idx_audit_karyawan_periode (karyawan_id, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== MASTER DATA =====
INSERT INTO jabatan (id, nama) VALUES
(1,'Kasir'),(2,'Dapur'),(3,'Ketua Regu Dapur'),(4,'Waiters'),
(5,'Ketua Regu Waiters'),(6,'Kebersihan dan Operasional'),(7,'Admin dan Creative'),(8,'Kepala Cabang');

INSERT INTO regu (id, nama) VALUES
(1,'Regu Dapur'),(2,'Regu Waiters'),(3,'Kebersihan dan Operasional'),(4,'Kasir');

INSERT INTO karyawan (id, nik, nama, jabatan_id, regu_id, aktif) VALUES
(1,'SI-001','Asep Ramdani',1,4,1),
(2,'SI-002','Lilis Suryani',1,4,1),
(3,'SI-003','Ujang Hidayat',2,1,1),
(4,'SI-004','Dedi Supriadi',2,1,1),
(5,'SI-005','Yayan Nurjaman',2,1,1),
(6,'SI-006','Entin Kartini',2,1,1),
(7,'SI-007','Iwan Setiawan',2,1,1),
(8,'SI-008','Neneng Rosdiana',2,1,1),
(9,'SI-009','Cecep Gunawan',2,1,1),
(10,'SI-010','Rina Marlina',2,1,1),
(11,'SI-011','Dadang Permana',2,1,1),
(12,'SI-012','Siti Aisyah',2,1,1),
(13,'SI-013','Agus Salim',2,1,1),
(14,'SI-014','Euis Komalasari',2,1,1),
(15,'SI-015','Hendra Kusumah',3,1,1),
(16,'SI-016','Rizki Maulana',4,2,1),
(17,'SI-017','Dewi Lestari',4,2,1),
(18,'SI-018','Fajar Nugraha',4,2,1),
(19,'SI-019','Tini Haryati',4,2,1),
(20,'SI-020','Bayu Prasetyo',4,2,1),
(21,'SI-021','Santi Wulandari',4,2,1),
(22,'SI-022','Gilang Ramadhan',4,2,1),
(23,'SI-023','Ani Rahayu',4,2,1),
(24,'SI-024','Yusuf Maulidi',5,2,1),
(25,'SI-025','Maman Sulaeman',6,3,1),
(26,'SI-026','Ade Rohmat',6,3,1),
(27,'SI-027','Nurhasanah',6,3,1),
(28,'SI-028','Tatang Sutisna',6,3,1),
(29,'SI-029','Putri Andini',7,NULL,1),
(30,'SI-030','Budi Santoso',8,NULL,1);

-- ===== KPI INDIKATOR (bobot dalam %, target sesuai satuan) =====
INSERT INTO kpi_indikator (jabatan_id,kode,nama,arah,bobot,target,satuan,tipe_data,sumber) VALUES
(1,'K1','Akurasi transaksi','naik',30,99,'%','persen','input'),
(1,'K2','Selisih kas','turun',25,2,'kali','jumlah','input'),
(1,'K3','Pelayanan sesuai SOP','naik',20,90,'%','persen','input'),
(1,'K4','Kehadiran tepat waktu','naik',15,100,'%','persen','input'),
(1,'K5','Laporan tutup kasir tepat waktu','naik',10,100,'%','persen','input'),
(2,'K1','Rasa dan porsi sesuai standar','naik',30,95,'%','persen','input'),
(2,'K2','Pesanan tersaji <=20 menit','naik',25,90,'%','persen','input'),
(2,'K3','Kebersihan dan keamanan pangan','naik',20,95,'%','persen','input'),
(2,'K4','Bahan terbuang','turun',15,5,'%','persen','input'),
(2,'K5','Kehadiran tepat waktu','naik',10,100,'%','persen','input'),
(3,'K1','Pesanan regu tersaji <=20 menit','naik',25,90,'%','persen','input'),
(3,'K2','Komplain makanan','turun',25,5,'kali','jumlah','input'),
(3,'K3','Bahan terbuang regu','turun',20,5,'%','persen','input'),
(3,'K4','Kepatuhan SOP regu','naik',20,95,'%','persen','input'),
(3,'K5','Briefing harian terlaksana','naik',10,100,'%','persen','input'),
(4,'K1','Kepuasan pelanggan (skala 5)','naik',30,4.5,'skala 5','rata_rata','input'),
(4,'K2','Ketepatan pesanan','naik',25,98,'%','persen','input'),
(4,'K3','Pelayanan sesuai SOP','naik',20,90,'%','persen','input'),
(4,'K4','Meja dibersihkan <=5 menit','naik',15,90,'%','persen','input'),
(4,'K5','Kehadiran tepat waktu','naik',10,100,'%','persen','input'),
(5,'K1','Kepuasan pelanggan regu (skala 5)','naik',30,4.5,'skala 5','rata_rata','input'),
(5,'K2','Komplain pelayanan','turun',25,5,'kali','jumlah','input'),
(5,'K3','Kepatuhan SOP regu','naik',20,90,'%','persen','input'),
(5,'K4','Briefing harian terlaksana','naik',15,100,'%','persen','input'),
(5,'K5','Kehadiran tepat waktu','naik',10,100,'%','persen','input'),
(6,'K1','Checklist kebersihan area dan toilet','naik',35,95,'%','persen','input'),
(6,'K2','Komplain kebersihan','turun',25,4,'kali','jumlah','input'),
(6,'K3','Tugas operasional tepat waktu','naik',25,90,'%','persen','input'),
(6,'K4','Kehadiran tepat waktu','naik',15,100,'%','persen','input'),
(7,'K1','Akurasi data dan laporan','naik',25,98,'%','persen','input'),
(7,'K2','Laporan tepat waktu','naik',20,100,'%','persen','input'),
(7,'K3','Konten terbit','naik',25,20,'konten','jumlah','input'),
(7,'K4','Engagement media sosial','naik',20,5,'%','langsung','input'),
(7,'K5','Kehadiran tepat waktu','naik',10,100,'%','persen','input'),
(8,'K1','Pencapaian target omzet','naik',35,100,'%','langsung','input'),
(8,'K2','Food cost terhadap penjualan','turun',20,35,'%','langsung','input'),
(8,'K3','Kepuasan pelanggan cabang (skala 5)','naik',20,4.5,'skala 5','langsung','input'),
(8,'K4','Rata-rata nilai KPI karyawan (skala 100)','naik',15,80,'poin','langsung','otomatis'),
(8,'K5','Pergantian karyawan per bulan','turun',10,1,'orang','langsung','input');

-- ===== AKUN PENGGUNA =====
-- PENTING: hash password TIDAK ditulis manual. Setelah import, WAJIB jalankan:
--   php index.php tools resetPassword
-- Perintah itu membuat hash "SaungInjuk123" via password_hash() PHP runtime aktif
-- untuk semua akun dan membersihkan percobaan login gagal.
INSERT INTO pengguna (username,password_hash,role,karyawan_id) VALUES
('SI-001','RESET_ME','karyawan',1),
('SI-002','RESET_ME','karyawan',2),
('SI-003','RESET_ME','karyawan',3),
('SI-004','RESET_ME','karyawan',4),
('SI-005','RESET_ME','karyawan',5),
('SI-006','RESET_ME','karyawan',6),
('SI-007','RESET_ME','karyawan',7),
('SI-008','RESET_ME','karyawan',8),
('SI-009','RESET_ME','karyawan',9),
('SI-010','RESET_ME','karyawan',10),
('SI-011','RESET_ME','karyawan',11),
('SI-012','RESET_ME','karyawan',12),
('SI-013','RESET_ME','karyawan',13),
('SI-014','RESET_ME','karyawan',14),
('SI-015','RESET_ME','karyawan',15),
('SI-016','RESET_ME','karyawan',16),
('SI-017','RESET_ME','karyawan',17),
('SI-018','RESET_ME','karyawan',18),
('SI-019','RESET_ME','karyawan',19),
('SI-020','RESET_ME','karyawan',20),
('SI-021','RESET_ME','karyawan',21),
('SI-022','RESET_ME','karyawan',22),
('SI-023','RESET_ME','karyawan',23),
('SI-024','RESET_ME','karyawan',24),
('SI-025','RESET_ME','karyawan',25),
('SI-026','RESET_ME','karyawan',26),
('SI-027','RESET_ME','karyawan',27),
('SI-028','RESET_ME','karyawan',28),
('SI-029','RESET_ME','karyawan',29),
('SI-030','RESET_ME','kepala_cabang',30),
('pemilik','RESET_ME','pemilik',NULL);

-- ===== DATA REALISASI CONTOH (periode 2026-11, ringkasan bulanan) =====
-- K4 Kepala Cabang (SI-030) TIDAK diseed: dihitung otomatis dari 29 karyawan lain.
INSERT INTO kpi_realisasi (karyawan_id,indikator_id,tanggal,pembilang,penyebut,diinput_oleh) VALUES
((SELECT id FROM karyawan WHERE nik='SI-001'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-001' AND i.kode='K1'), '2026-11-01', 85.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-001'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-001' AND i.kode='K2'), '2026-11-01', 4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-001'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-001' AND i.kode='K3'), '2026-11-01', 91.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-001'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-001' AND i.kode='K4'), '2026-11-01', 96.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-001'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-001' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-002'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-002' AND i.kode='K1'), '2026-11-01', 99.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-002'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-002' AND i.kode='K2'), '2026-11-01', 5, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-002'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-002' AND i.kode='K3'), '2026-11-01', 86.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-002'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-002' AND i.kode='K4'), '2026-11-01', 92, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-002'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-002' AND i.kode='K5'), '2026-11-01', 94.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-003'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-003' AND i.kode='K1'), '2026-11-01', 95, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-003'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-003' AND i.kode='K2'), '2026-11-01', 88.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-003'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-003' AND i.kode='K3'), '2026-11-01', 88.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-003'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-003' AND i.kode='K4'), '2026-11-01', 6.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-003'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-003' AND i.kode='K5'), '2026-11-01', 92.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-004'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-004' AND i.kode='K1'), '2026-11-01', 79.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-004'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-004' AND i.kode='K2'), '2026-11-01', 77, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-004'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-004' AND i.kode='K3'), '2026-11-01', 85, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-004'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-004' AND i.kode='K4'), '2026-11-01', 3.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-004'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-004' AND i.kode='K5'), '2026-11-01', 84.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-005'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-005' AND i.kode='K1'), '2026-11-01', 95.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-005'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-005' AND i.kode='K2'), '2026-11-01', 84, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-005'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-005' AND i.kode='K3'), '2026-11-01', 85.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-005'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-005' AND i.kode='K4'), '2026-11-01', 5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-005'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-005' AND i.kode='K5'), '2026-11-01', 90.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-006'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-006' AND i.kode='K1'), '2026-11-01', 97.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-006'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-006' AND i.kode='K2'), '2026-11-01', 81.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-006'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-006' AND i.kode='K3'), '2026-11-01', 86.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-006'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-006' AND i.kode='K4'), '2026-11-01', 6.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-006'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-006' AND i.kode='K5'), '2026-11-01', 96.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-007'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-007' AND i.kode='K1'), '2026-11-01', 92.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-007'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-007' AND i.kode='K2'), '2026-11-01', 77.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-007'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-007' AND i.kode='K3'), '2026-11-01', 89.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-007'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-007' AND i.kode='K4'), '2026-11-01', 4.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-007'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-007' AND i.kode='K5'), '2026-11-01', 86.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-008'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-008' AND i.kode='K1'), '2026-11-01', 91.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-008'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-008' AND i.kode='K2'), '2026-11-01', 87.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-008'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-008' AND i.kode='K3'), '2026-11-01', 85.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-008'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-008' AND i.kode='K4'), '2026-11-01', 6.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-008'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-008' AND i.kode='K5'), '2026-11-01', 91, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-009'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-009' AND i.kode='K1'), '2026-11-01', 88.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-009'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-009' AND i.kode='K2'), '2026-11-01', 77.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-009'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-009' AND i.kode='K3'), '2026-11-01', 95.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-009'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-009' AND i.kode='K4'), '2026-11-01', 5.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-009'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-009' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-010'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-010' AND i.kode='K1'), '2026-11-01', 87.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-010'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-010' AND i.kode='K2'), '2026-11-01', 89.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-010'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-010' AND i.kode='K3'), '2026-11-01', 95.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-010'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-010' AND i.kode='K4'), '2026-11-01', 6.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-010'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-010' AND i.kode='K5'), '2026-11-01', 91.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-011'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-011' AND i.kode='K1'), '2026-11-01', 89.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-011'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-011' AND i.kode='K2'), '2026-11-01', 90, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-011'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-011' AND i.kode='K3'), '2026-11-01', 90, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-011'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-011' AND i.kode='K4'), '2026-11-01', 7.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-011'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-011' AND i.kode='K5'), '2026-11-01', 93.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-012'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-012' AND i.kode='K1'), '2026-11-01', 94.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-012'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-012' AND i.kode='K2'), '2026-11-01', 85.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-012'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-012' AND i.kode='K3'), '2026-11-01', 93.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-012'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-012' AND i.kode='K4'), '2026-11-01', 6.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-012'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-012' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-013'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-013' AND i.kode='K1'), '2026-11-01', 89.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-013'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-013' AND i.kode='K2'), '2026-11-01', 87.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-013'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-013' AND i.kode='K3'), '2026-11-01', 92.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-013'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-013' AND i.kode='K4'), '2026-11-01', 5.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-013'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-013' AND i.kode='K5'), '2026-11-01', 86.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-014'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-014' AND i.kode='K1'), '2026-11-01', 95.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-014'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-014' AND i.kode='K2'), '2026-11-01', 90.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-014'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-014' AND i.kode='K3'), '2026-11-01', 82, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-014'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-014' AND i.kode='K4'), '2026-11-01', 6.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-014'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-014' AND i.kode='K5'), '2026-11-01', 96.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-015'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-015' AND i.kode='K1'), '2026-11-01', 87.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-015'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-015' AND i.kode='K2'), '2026-11-01', 7, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-015'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-015' AND i.kode='K3'), '2026-11-01', 4.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-015'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-015' AND i.kode='K4'), '2026-11-01', 87.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-015'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-015' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-016'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-016' AND i.kode='K1'), '2026-11-01', 4.3, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-016'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-016' AND i.kode='K2'), '2026-11-01', 94.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-016'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-016' AND i.kode='K3'), '2026-11-01', 87.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-016'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-016' AND i.kode='K4'), '2026-11-01', 89.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-016'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-016' AND i.kode='K5'), '2026-11-01', 91.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-017'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-017' AND i.kode='K1'), '2026-11-01', 4.2, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-017'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-017' AND i.kode='K2'), '2026-11-01', 97.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-017'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-017' AND i.kode='K3'), '2026-11-01', 75.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-017'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-017' AND i.kode='K4'), '2026-11-01', 78.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-017'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-017' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-018'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-018' AND i.kode='K1'), '2026-11-01', 4.6, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-018'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-018' AND i.kode='K2'), '2026-11-01', 97.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-018'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-018' AND i.kode='K3'), '2026-11-01', 91.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-018'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-018' AND i.kode='K4'), '2026-11-01', 81.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-018'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-018' AND i.kode='K5'), '2026-11-01', 87.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-019'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-019' AND i.kode='K1'), '2026-11-01', 4.4, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-019'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-019' AND i.kode='K2'), '2026-11-01', 91, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-019'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-019' AND i.kode='K3'), '2026-11-01', 88.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-019'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-019' AND i.kode='K4'), '2026-11-01', 84.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-019'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-019' AND i.kode='K5'), '2026-11-01', 92.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-020'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-020' AND i.kode='K1'), '2026-11-01', 4.4, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-020'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-020' AND i.kode='K2'), '2026-11-01', 82.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-020'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-020' AND i.kode='K3'), '2026-11-01', 80.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-020'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-020' AND i.kode='K4'), '2026-11-01', 83.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-020'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-020' AND i.kode='K5'), '2026-11-01', 99.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-021'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-021' AND i.kode='K1'), '2026-11-01', 4.3, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-021'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-021' AND i.kode='K2'), '2026-11-01', 95.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-021'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-021' AND i.kode='K3'), '2026-11-01', 92.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-021'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-021' AND i.kode='K4'), '2026-11-01', 80, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-021'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-021' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-022'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-022' AND i.kode='K1'), '2026-11-01', 4.1, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-022'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-022' AND i.kode='K2'), '2026-11-01', 90.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-022'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-022' AND i.kode='K3'), '2026-11-01', 88, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-022'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-022' AND i.kode='K4'), '2026-11-01', 91.7, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-022'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-022' AND i.kode='K5'), '2026-11-01', 96.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-023'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-023' AND i.kode='K1'), '2026-11-01', 4.5, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-023'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-023' AND i.kode='K2'), '2026-11-01', 89.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-023'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-023' AND i.kode='K3'), '2026-11-01', 78.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-023'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-023' AND i.kode='K4'), '2026-11-01', 90.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-023'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-023' AND i.kode='K5'), '2026-11-01', 86.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-024'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-024' AND i.kode='K1'), '2026-11-01', 4.5, 1, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-024'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-024' AND i.kode='K2'), '2026-11-01', 4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-024'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-024' AND i.kode='K3'), '2026-11-01', 75.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-024'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-024' AND i.kode='K4'), '2026-11-01', 95, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-024'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-024' AND i.kode='K5'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-025'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-025' AND i.kode='K1'), '2026-11-01', 81.3, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-025'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-025' AND i.kode='K2'), '2026-11-01', 4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-025'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-025' AND i.kode='K3'), '2026-11-01', 79.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-025'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-025' AND i.kode='K4'), '2026-11-01', 95.8, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-026'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-026' AND i.kode='K1'), '2026-11-01', 93.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-026'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-026' AND i.kode='K2'), '2026-11-01', 4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-026'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-026' AND i.kode='K3'), '2026-11-01', 87, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-026'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-026' AND i.kode='K4'), '2026-11-01', 96.1, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-027'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-027' AND i.kode='K1'), '2026-11-01', 82.6, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-027'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-027' AND i.kode='K2'), '2026-11-01', 4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-027'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-027' AND i.kode='K3'), '2026-11-01', 87, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-027'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-027' AND i.kode='K4'), '2026-11-01', 94.9, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-028'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-028' AND i.kode='K1'), '2026-11-01', 96.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-028'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-028' AND i.kode='K2'), '2026-11-01', 5, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-028'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-028' AND i.kode='K3'), '2026-11-01', 87.4, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-028'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-028' AND i.kode='K4'), '2026-11-01', 100, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-029'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-029' AND i.kode='K1'), '2026-11-01', 92.5, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-029'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-029' AND i.kode='K2'), '2026-11-01', 93, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-029'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-029' AND i.kode='K3'), '2026-11-01', 16, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-029'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-029' AND i.kode='K4'), '2026-11-01', 4.5, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-029'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-029' AND i.kode='K5'), '2026-11-01', 97.2, 100, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-030'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-030' AND i.kode='K1'), '2026-11-01', 94.4, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-030'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-030' AND i.kode='K2'), '2026-11-01', 36, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-030'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-030' AND i.kode='K3'), '2026-11-01', 4.3, NULL, (SELECT id FROM pengguna WHERE username='SI-030')),
((SELECT id FROM karyawan WHERE nik='SI-030'), (SELECT i.id FROM kpi_indikator i JOIN karyawan k ON k.jabatan_id=i.jabatan_id WHERE k.nik='SI-030' AND i.kode='K5'), '2026-11-01', 1, NULL, (SELECT id FROM pengguna WHERE username='SI-030'));
