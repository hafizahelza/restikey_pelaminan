-- Skrip migrasi penyatuan penyimpanan DP dan penambahan kolom nama_pemesan.
-- Aman dijalankan berulang kali (idempotent) dan kompatibel dengan MariaDB (XAMPP) maupun MySQL 8+.
-- Catatan: Kolom lama (uang_muka, catatan_pembayaran) sengaja TIDAK di-drop.

USE `db_restikey`;

DROP PROCEDURE IF EXISTS `migrasi_dp_restikey`;
DELIMITER $$
CREATE PROCEDURE `migrasi_dp_restikey`()
BEGIN
    -- 1. Pastikan kolom baru tersedia pada tabel pemesanan
    IF NOT EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'nama_pemesan'
    ) THEN
        ALTER TABLE `pemesanan`
            ADD COLUMN `nama_pemesan` VARCHAR(120) NULL DEFAULT NULL AFTER `id_pelanggan`;
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'dp_nominal'
    ) THEN
        ALTER TABLE `pemesanan`
            ADD COLUMN `dp_nominal` INT NULL DEFAULT NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'dp_tanggal'
    ) THEN
        ALTER TABLE `pemesanan`
            ADD COLUMN `dp_tanggal` DATE NULL DEFAULT NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'dp_catatan'
    ) THEN
        ALTER TABLE `pemesanan`
            ADD COLUMN `dp_catatan` VARCHAR(255) NULL DEFAULT NULL;
    END IF;

    -- 2. Salin uang_muka -> dp_nominal hanya jika kolom dp_nominal masih kosong
    IF EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'uang_muka'
    ) THEN
        UPDATE `pemesanan`
           SET `dp_nominal` = ROUND(`uang_muka`)
         WHERE (`dp_nominal` IS NULL OR `dp_nominal` = 0)
           AND `uang_muka` IS NOT NULL
           AND `uang_muka` > 0;
    END IF;

    -- 3. Salin catatan_pembayaran -> dp_catatan hanya jika kolom dp_catatan masih kosong
    IF EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pemesanan'
           AND COLUMN_NAME = 'catatan_pembayaran'
    ) THEN
        UPDATE `pemesanan`
           SET `dp_catatan` = `catatan_pembayaran`
         WHERE (`dp_catatan` IS NULL OR TRIM(`dp_catatan`) = '')
           AND `catatan_pembayaran` IS NOT NULL
           AND TRIM(`catatan_pembayaran`) <> '';
    END IF;
END$$
DELIMITER ;

CALL `migrasi_dp_restikey`();
DROP PROCEDURE IF EXISTS `migrasi_dp_restikey`;
