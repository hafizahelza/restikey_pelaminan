-- Skema database lengkap Restikey Pelaminan
-- Aman dijalankan berulang kali (CREATE TABLE IF NOT EXISTS dan ALTER TABLE kondisional).
-- Kompatibel dengan MariaDB (XAMPP) maupun MySQL 8+.

CREATE DATABASE IF NOT EXISTS `db_restikey`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_restikey`;

-- 1. Tabel admin
CREATE TABLE IF NOT EXISTS `admin` (
    `id_admin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_admin`),
    UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- GANTI PASSWORD SEBELUM DEPLOY
INSERT INTO `admin` (`username`, `password`, `nama_lengkap`)
SELECT 'restikey', '$2y$10$EEvyR8JjkQP7PmZgnnXabOwrsaULJKxCVOVJLLewYgqCdxx0JWWCK', 'Pemilik Restikey'
WHERE NOT EXISTS (SELECT 1 FROM `admin` WHERE `username` = 'restikey');

-- 2. Tabel kategori
CREATE TABLE IF NOT EXISTS `kategori` (
    `id_kategori` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(60) NOT NULL,
    PRIMARY KEY (`id_kategori`),
    UNIQUE KEY `uq_kategori_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal kategori: pelaminan, makeup, gaun, hantaran
INSERT INTO `kategori` (`nama_kategori`, `slug`)
SELECT 'Pelaminan', 'pelaminan'
WHERE NOT EXISTS (SELECT 1 FROM `kategori` WHERE `slug` = 'pelaminan');

INSERT INTO `kategori` (`nama_kategori`, `slug`)
SELECT 'Makeup', 'makeup'
WHERE NOT EXISTS (SELECT 1 FROM `kategori` WHERE `slug` = 'makeup');

INSERT INTO `kategori` (`nama_kategori`, `slug`)
SELECT 'Gaun', 'gaun'
WHERE NOT EXISTS (SELECT 1 FROM `kategori` WHERE `slug` = 'gaun');

INSERT INTO `kategori` (`nama_kategori`, `slug`)
SELECT 'Hantaran', 'hantaran'
WHERE NOT EXISTS (SELECT 1 FROM `kategori` WHERE `slug` = 'hantaran');

-- 3. Tabel layanan
CREATE TABLE IF NOT EXISTS `layanan` (
    `id_layanan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_kategori` INT UNSIGNED NOT NULL,
    `nama_layanan` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NULL DEFAULT NULL,
    `harga` INT NULL DEFAULT NULL,
    `ukuran` VARCHAR(100) NULL DEFAULT NULL,
    `warna_tema` VARCHAR(150) NULL DEFAULT NULL,
    `waktu_pemasangan` VARCHAR(150) NULL DEFAULT NULL,
    `isi_paket` TEXT NULL,
    `deskripsi` TEXT NULL,
    `status` ENUM('tersedia', 'nonaktif') NOT NULL DEFAULT 'tersedia',
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_layanan`),
    KEY `idx_layanan_kategori` (`id_kategori`),
    KEY `idx_layanan_status` (`status`),
    CONSTRAINT `fk_layanan_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel foto_layanan
CREATE TABLE IF NOT EXISTS `foto_layanan` (
    `id_foto` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_layanan` INT UNSIGNED NOT NULL,
    `nama_file` VARCHAR(255) NOT NULL,
    `urutan` INT NOT NULL DEFAULT 1,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_foto`),
    KEY `idx_foto_layanan` (`id_layanan`, `urutan`),
    CONSTRAINT `fk_foto_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel pelanggan
CREATE TABLE IF NOT EXISTS `pelanggan` (
    `id_pelanggan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_lengkap` VARCHAR(120) NOT NULL,
    `no_whatsapp` VARCHAR(25) NOT NULL,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pelanggan`),
    KEY `idx_pelanggan_whatsapp` (`no_whatsapp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel pemesanan
CREATE TABLE IF NOT EXISTS `pemesanan` (
    `id_pemesanan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_booking` VARCHAR(20) NOT NULL,
    `id_pelanggan` INT UNSIGNED NOT NULL,
    `nama_pemesan` VARCHAR(120) NULL DEFAULT NULL,
    `tanggal_acara` DATE NOT NULL,
    `lokasi_acara` VARCHAR(255) NULL DEFAULT NULL,
    `catatan` TEXT NULL,
    `status` ENUM('menunggu', 'dikonfirmasi', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
    `harga_kesepakatan` DECIMAL(12, 2) NULL DEFAULT NULL,
    `dp_nominal` INT NULL DEFAULT NULL,
    `dp_tanggal` DATE NULL DEFAULT NULL,
    `dp_catatan` VARCHAR(255) NULL DEFAULT NULL,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pemesanan`),
    UNIQUE KEY `uq_pemesanan_kode` (`kode_booking`),
    KEY `idx_pemesanan_pelanggan` (`id_pelanggan`),
    KEY `idx_pemesanan_tanggal` (`tanggal_acara`),
    KEY `idx_pemesanan_status` (`status`),
    CONSTRAINT `fk_pemesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel detail_pemesanan
CREATE TABLE IF NOT EXISTS `detail_pemesanan` (
    `id_detail` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_pemesanan` INT UNSIGNED NOT NULL,
    `id_layanan` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_detail`),
    UNIQUE KEY `uq_detail_pesanan_layanan` (`id_pemesanan`, `id_layanan`),
    KEY `idx_detail_layanan` (`id_layanan`),
    CONSTRAINT `fk_detail_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_detail_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel jadwal
CREATE TABLE IF NOT EXISTS `jadwal` (
    `id_jadwal` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_pemesanan` INT UNSIGNED NULL DEFAULT NULL,
    `jenis` ENUM('pemasangan_pelaminan', 'fitting_baju', 'keep_makeup', 'sewa_baju', 'hantaran') NOT NULL,
    `tanggal` DATE NOT NULL,
    `tanggal_selesai` DATE NULL DEFAULT NULL,
    `jam` TIME NULL DEFAULT NULL,
    `keterangan` VARCHAR(255) NULL DEFAULT NULL,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_jadwal`),
    KEY `idx_jadwal_pemesanan` (`id_pemesanan`),
    KEY `idx_jadwal_tanggal` (`tanggal`, `tanggal_selesai`),
    KEY `idx_jadwal_jenis` (`jenis`),
    CONSTRAINT `fk_jadwal_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel galeri_wedding (foto momen klien di beranda)
CREATE TABLE IF NOT EXISTS `galeri_wedding` (
    `id_galeri` INT NOT NULL AUTO_INCREMENT,
    `judul` VARCHAR(160) NOT NULL DEFAULT '',
    `nama_file` VARCHAR(255) NOT NULL,
    `urutan` INT NOT NULL DEFAULT 0,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_galeri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- ALTER TABLE AMAN DIJALANKAN ULANG (untuk database lama yang sudah ada)
-- =========================================================================

-- Prosedur sementara untuk menambah kolom hanya jika belum ada
DROP PROCEDURE IF EXISTS `tambah_kolom_jika_belum`;
DELIMITER $$
CREATE PROCEDURE `tambah_kolom_jika_belum`(
    IN p_tabel VARCHAR(64),
    IN p_kolom VARCHAR(64),
    IN p_definisi VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = p_tabel
           AND COLUMN_NAME = p_kolom
    ) THEN
        SET @sql_alt = CONCAT('ALTER TABLE `', p_tabel, '` ADD COLUMN `', p_kolom, '` ', p_definisi);
        PREPARE stmt_alt FROM @sql_alt;
        EXECUTE stmt_alt;
        DEALLOCATE PREPARE stmt_alt;
    END IF;
END$$
DELIMITER ;

-- Pastikan kolom baru tersedia pada tabel pemesanan
CALL `tambah_kolom_jika_belum`('pemesanan', 'nama_pemesan', 'VARCHAR(120) NULL DEFAULT NULL AFTER `id_pelanggan`');
CALL `tambah_kolom_jika_belum`('pemesanan', 'lokasi_acara', 'VARCHAR(255) NULL DEFAULT NULL AFTER `tanggal_acara`');
CALL `tambah_kolom_jika_belum`('pemesanan', 'harga_kesepakatan', 'DECIMAL(12,2) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('pemesanan', 'dp_nominal', 'INT NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('pemesanan', 'dp_tanggal', 'DATE NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('pemesanan', 'dp_catatan', 'VARCHAR(255) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('pemesanan', 'dibuat_pada', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

-- Pastikan kolom baru tersedia pada tabel jadwal
CALL `tambah_kolom_jika_belum`('jadwal', 'tanggal_selesai', 'DATE NULL DEFAULT NULL AFTER `tanggal`');
CALL `tambah_kolom_jika_belum`('jadwal', 'jam', 'TIME NULL DEFAULT NULL AFTER `tanggal_selesai`');
CALL `tambah_kolom_jika_belum`('jadwal', 'keterangan', 'VARCHAR(255) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('jadwal', 'dibuat_pada', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

-- Pastikan kolom tambahan tersedia pada tabel layanan
CALL `tambah_kolom_jika_belum`('layanan', 'slug', 'VARCHAR(160) NULL DEFAULT NULL AFTER `nama_layanan`');
CALL `tambah_kolom_jika_belum`('layanan', 'ukuran', 'VARCHAR(100) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('layanan', 'warna_tema', 'VARCHAR(150) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('layanan', 'waktu_pemasangan', 'VARCHAR(150) NULL DEFAULT NULL');
CALL `tambah_kolom_jika_belum`('layanan', 'isi_paket', 'TEXT NULL');
CALL `tambah_kolom_jika_belum`('layanan', 'deskripsi', 'TEXT NULL');

DROP PROCEDURE IF EXISTS `tambah_kolom_jika_belum`;

-- Perbarui daftar ENUM status pemesanan (tambah 'ditolak')
ALTER TABLE `pemesanan`
    MODIFY COLUMN `status` ENUM('menunggu', 'dikonfirmasi', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu';

-- Perbarui daftar ENUM jenis jadwal (tambah 'hantaran') dan izinkan id_pemesanan NULL
ALTER TABLE `jadwal`
    MODIFY COLUMN `id_pemesanan` INT UNSIGNED NULL DEFAULT NULL,
    MODIFY COLUMN `jenis` ENUM('pemasangan_pelaminan', 'fitting_baju', 'keep_makeup', 'sewa_baju', 'hantaran') NOT NULL;
