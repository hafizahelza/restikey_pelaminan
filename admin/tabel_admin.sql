-- Struktur tabel akun admin untuk Restikey Pelaminan
-- Akun bawaan: username = restikey, kata sandi = restikey123

CREATE TABLE IF NOT EXISTS `admin` (
    `id_admin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_admin`),
    UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin` (`username`, `password`, `nama_lengkap`)
SELECT 'restikey', '$2y$10$aBxWI454jNYGayrKJ1NgxOfQBA1tYJW2wRnLYHswBEn1cK7C1dRcC', 'Pemilik Restikey'
WHERE NOT EXISTS (SELECT 1 FROM `admin` WHERE `username` = 'restikey');
