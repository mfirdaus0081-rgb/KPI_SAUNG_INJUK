-- ============================================================================
-- database_patch_tahap9.sql - Patch skema Tahap 9 (jalankan sekali pada DB
-- yang sudah berjalan; aman dijalankan ulang untuk index/tabel di bawah).
--
-- Perubahan:
--   1. Deduplikasi kpi_realisasi sebelum UNIQUE constraint (A-03).
--   2. UNIQUE (karyawan_id, indikator_id, tanggal) untuk mencegah double-submit.
--   3. Index performa: (karyawan_id, tanggal), (indikator_id, tanggal), (tanggal).
--   4. Tabel audit trail kpi_audit_log (A-17/A-28).
--   5. Tahap 9C: kolom status pengesahan (Terbuka/Disahkan), kolom data_baru
--      pada audit, dan tabel riwayat pengesahan/buka kembali (A-15/A-16/A-26/A-28).
--
-- Cara pakai:
--   mysql -u root -p kpi_saunginjuk < database_patch_tahap9.sql
-- atau impor file ini lewat phpMyAdmin/HeidiSQL (mendukung DELIMITER).
-- ============================================================================

USE kpi_saunginjuk;

-- 1) Deduplikasi: simpan baris dengan id terbesar (entri terbaru) per
--    karyawan+indikator+tanggal. Diperlukan sebelum menambah UNIQUE KEY.
DELETE r1
FROM kpi_realisasi r1
JOIN kpi_realisasi r2
  ON r1.karyawan_id = r2.karyawan_id
 AND r1.indikator_id = r2.indikator_id
 AND r1.tanggal = r2.tanggal
 AND r1.id < r2.id;

-- 2) Helper idempotent untuk index (MySQL/MariaDB tidak punya ADD INDEX IF NOT EXISTS).
DROP PROCEDURE IF EXISTS kpi_add_index;
DELIMITER //
CREATE PROCEDURE kpi_add_index(
    IN p_table VARCHAR(64),
    IN p_index VARCHAR(64),
    IN p_columns VARCHAR(255),
    IN p_unique TINYINT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND index_name = p_index
    ) THEN
        SET @ddl = CONCAT(
            'ALTER TABLE `', p_table, '` ADD ',
            IF(p_unique = 1, 'UNIQUE ', ''),
            'KEY `', p_index, '` (', p_columns, ')'
        );
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS kpi_drop_index;
DELIMITER //
CREATE PROCEDURE kpi_drop_index(IN p_table VARCHAR(64), IN p_index VARCHAR(64))
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND index_name = p_index
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` DROP INDEX `', p_index, '`');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //
DELIMITER ;

-- 3) Constraint + index kpi_realisasi.
CALL kpi_add_index('kpi_realisasi', 'uq_real_karyawan_indikator_tanggal', 'karyawan_id, indikator_id, tanggal', 1);
CALL kpi_add_index('kpi_realisasi', 'idx_real_karyawan_tanggal', 'karyawan_id, tanggal', 0);
CALL kpi_add_index('kpi_realisasi', 'idx_real_indikator_tanggal', 'indikator_id, tanggal', 0);
CALL kpi_add_index('kpi_realisasi', 'idx_real_tanggal', 'tanggal', 0);

-- Index lama sudah tercakup UNIQUE baru.
CALL kpi_drop_index('kpi_realisasi', 'idx_real_periode');

DROP PROCEDURE IF EXISTS kpi_add_index;
DROP PROCEDURE IF EXISTS kpi_drop_index;

-- 4) Audit trail perubahan realisasi/pengesahan (tanpa data sensitif).
CREATE TABLE IF NOT EXISTS kpi_audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entitas VARCHAR(50) NOT NULL,
  entitas_id INT NULL,
  aksi VARCHAR(20) NOT NULL,
  periode CHAR(7) NULL,
  karyawan_id INT NULL,
  pengguna_id INT NOT NULL,
  alasan TEXT NULL,
  data_lama TEXT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id),
  CONSTRAINT fk_audit_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id),
  KEY idx_audit_entitas (entitas, entitas_id),
  KEY idx_audit_periode (periode),
  KEY idx_audit_karyawan_periode (karyawan_id, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- TAHAP 9C - status periode & riwayat pengesahan (A-15/A-16/A-26/A-28)
-- ============================================================================

-- 5) Tambah kolom secara idempotent (MySQL/MariaDB tidak punya ADD COLUMN IF NOT EXISTS).
DROP PROCEDURE IF EXISTS kpi_add_column;
DELIMITER //
CREATE PROCEDURE kpi_add_column(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_def TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND column_name = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //
DELIMITER ;

-- Status aktif periode: 'disahkan' mengunci input, 'dibuka' membuka kembali.
CALL kpi_add_column('pengesahan', 'status', 'ENUM(''disahkan'',''dibuka'') NOT NULL DEFAULT ''disahkan'' AFTER catatan');
-- Nilai sesudah perubahan pada audit trail (sebelumnya hanya data_lama).
CALL kpi_add_column('kpi_audit_log', 'data_baru', 'TEXT NULL AFTER data_lama');

DROP PROCEDURE IF EXISTS kpi_add_column;

-- 6) Riwayat setiap aksi pengesahan/buka kembali (siapa, kapan, catatan).
CREATE TABLE IF NOT EXISTS pengesahan_riwayat (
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
