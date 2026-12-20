-- Skrip migrasi penyatuan penyimpanan DP dan pengisian kolom nama_pemesan.
-- Aman dijalankan berulang kali (MariaDB / XAMPP).
-- Catatan: Tidak menghapus tabel, kolom, maupun data yang sudah ada.

UPDATE `pemesanan` SET `dp_nominal` = `uang_muka`
WHERE `dp_nominal` IS NULL AND `uang_muka` > 0;

UPDATE `pemesanan` SET `dp_catatan` = `catatan_pembayaran`
WHERE `dp_catatan` IS NULL AND `catatan_pembayaran` IS NOT NULL AND `catatan_pembayaran` <> '';

ALTER TABLE `pemesanan`
ADD COLUMN IF NOT EXISTS `nama_pemesan` VARCHAR(120) NULL DEFAULT NULL;

UPDATE `pemesanan` p
JOIN `pelanggan` g ON g.`id_pelanggan` = p.`id_pelanggan`
SET p.`nama_pemesan` = g.`nama_lengkap`
WHERE p.`nama_pemesan` IS NULL;
