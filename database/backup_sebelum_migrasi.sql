-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_restikey
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `id_admin` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (2,'restikey','$2y$10$dlGE.0C0BU44i33/IJrmt.RBmn4/.ZIW9dv.bd5EqDeMvA2anq36O','Pemilik Restikey','2026-12-08 07:16:51'),(3,'icha26','$2y$10$elbvR6G2QVwKwx9Ai/hVp.rDJ.TA8a7I3421InZp9WKefGEgIwZG6','icha','2026-12-09 04:49:55');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pemesanan`
--

DROP TABLE IF EXISTS `detail_pemesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pemesanan` (
  `id_detail` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pemesanan` int(10) unsigned NOT NULL,
  `id_layanan` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pemesanan` (`id_pemesanan`),
  KEY `fk_detail_layanan` (`id_layanan`),
  CONSTRAINT `fk_detail_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pemesanan`
--

LOCK TABLES `detail_pemesanan` WRITE;
/*!40000 ALTER TABLE `detail_pemesanan` DISABLE KEYS */;
INSERT INTO `detail_pemesanan` VALUES (7,5,1),(8,6,6),(9,6,16),(10,6,21),(11,7,6),(12,7,12),(13,7,16);
/*!40000 ALTER TABLE `detail_pemesanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foto_layanan`
--

DROP TABLE IF EXISTS `foto_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `foto_layanan` (
  `id_foto` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_layanan` int(10) unsigned NOT NULL,
  `nama_file` varchar(150) NOT NULL,
  `urutan` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `tampil_di_galeri` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_foto`),
  KEY `fk_foto_layanan` (`id_layanan`),
  CONSTRAINT `fk_foto_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foto_layanan`
--

LOCK TABLES `foto_layanan` WRITE;
/*!40000 ALTER TABLE `foto_layanan` DISABLE KEYS */;
INSERT INTO `foto_layanan` VALUES (1,5,'layanan-5-1797081049.jpg',1,0);
/*!40000 ALTER TABLE `foto_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `galeri_wedding`
--

DROP TABLE IF EXISTS `galeri_wedding`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `galeri_wedding` (
  `id_galeri` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(160) NOT NULL DEFAULT '',
  `nama_file` varchar(255) NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_galeri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `galeri_wedding`
--

LOCK TABLES `galeri_wedding` WRITE;
/*!40000 ALTER TABLE `galeri_wedding` DISABLE KEYS */;
/*!40000 ALTER TABLE `galeri_wedding` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal`
--

DROP TABLE IF EXISTS `jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jadwal` (
  `id_jadwal` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pemesanan` int(10) unsigned NOT NULL,
  `jenis` enum('pemasangan_pelaminan','fitting_baju','keep_makeup','sewa_baju') NOT NULL,
  `tanggal` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_jadwal`),
  KEY `fk_jadwal_pemesanan` (`id_pemesanan`),
  KEY `idx_jadwal_tanggal` (`jenis`,`tanggal`),
  CONSTRAINT `fk_jadwal_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal`
--

LOCK TABLES `jadwal` WRITE;
/*!40000 ALTER TABLE `jadwal` DISABLE KEYS */;
INSERT INTO `jadwal` VALUES (9,5,'pemasangan_pelaminan','2026-12-27',NULL,NULL,'[Nama model pelaminan 1]'),(10,5,'fitting_baju','2026-12-24',NULL,NULL,'Rencana fitting gaun'),(11,6,'pemasangan_pelaminan','2026-12-24',NULL,NULL,'Pelaminan Adat Jambi Klasik'),(12,6,'sewa_baju','2026-12-24',NULL,NULL,'Sewa gaun pengantin'),(13,7,'pemasangan_pelaminan','2026-12-24',NULL,NULL,'Pelaminan Adat Jambi Klasik'),(14,7,'keep_makeup','2026-12-24',NULL,NULL,'Makeup Resepsi Adat Jambi'),(15,7,'sewa_baju','2026-12-24',NULL,NULL,'Gaun Melayu Merah Emas'),(16,7,'fitting_baju','2026-12-22',NULL,'22:11:00','Rencana fitting gaun');
/*!40000 ALTER TABLE `jadwal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id_kategori` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (1,'Sewa Pelaminan','pelaminan'),(2,'Makeup Pengantin','makeup'),(3,'Sewa Gaun Pengantin','gaun'),(4,'Hantaran','hantaran');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `layanan`
--

DROP TABLE IF EXISTS `layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `layanan` (
  `id_layanan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_kategori` int(10) unsigned NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(12,0) DEFAULT NULL,
  `ukuran` varchar(100) DEFAULT NULL,
  `warna_tema` varchar(100) DEFAULT NULL,
  `isi_paket` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','nonaktif') NOT NULL DEFAULT 'tersedia',
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_layanan`),
  KEY `fk_layanan_kategori` (`id_kategori`),
  CONSTRAINT `fk_layanan_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `layanan`
--

LOCK TABLES `layanan` WRITE;
/*!40000 ALTER TABLE `layanan` DISABLE KEYS */;
INSERT INTO `layanan` VALUES (1,1,'[Nama model pelaminan 1]','[Deskripsi model]',NULL,NULL,NULL,NULL,'tersedia','2026-12-08 04:17:15'),(2,2,'[Nama paket makeup 1]','[Deskripsi paket]',NULL,NULL,NULL,NULL,'tersedia','2026-12-08 04:17:15'),(3,3,'[Nama gaun 1]','[Deskripsi gaun]',NULL,NULL,NULL,NULL,'tersedia','2026-12-08 04:17:15'),(4,4,'[Nama paket hantaran 1]','[Deskripsi paket]',NULL,NULL,NULL,NULL,'tersedia','2026-12-08 04:17:15'),(5,3,'gaun sunda','',5000000,'7x8','biru muda','','tersedia','2026-12-12 13:10:49'),(6,1,'Pelaminan Adat Jambi Klasik','Dekorasi pelaminan bernuansa adat Jambi klasik dengan ukiran tradisional dan rangkai bunga segar.',6500000,'6 x 4 meter','Merah marun dan emas','Pelaminan utama, kursi pengantin, karpet jalan, taman mini, pencahayaan hangat','tersedia','2026-12-18 03:41:39'),(7,1,'Pelaminan Minimalis Putih Sage','Konsep pelaminan modern minimalis yang bersih, tenang, dan cocok untuk gedung maupun halaman rumah.',5000000,'5 x 3 meter','Putih gading dan hijau sage','Backdrop minimalis, sofa pengantin, standing flower 4 titik, karpet permadani','tersedia','2026-12-18 03:41:39'),(8,1,'Pelaminan Kerinci Ukiran Emas','Pelaminan megah dengan sentuhan ukiran khas Kerinci dan tirai beludru untuk resepsi besar.',7500000,'7 x 4 meter','Emas dan merah anggur','Panggung pelaminan 7m, kursi ukir, gerbang masuk, karpet merah, lampu sorot','tersedia','2026-12-18 03:41:39'),(9,1,'Pelaminan Modern Rustic Garden','Dekorasi pelaminan bergaya rustic dengan aksen kayu natural dan rangkaian bunga pastel.',5500000,'5 x 3,5 meter','Krem, cokelat kayu, dan pastel','Backdrop kayu rustic, kursi rotan/sofa, bunga artificial premium, lampu gantung','tersedia','2026-12-18 03:41:39'),(10,1,'Pelaminan Akad Nikah Elegan','Set dekorasi ringkas dan anggun khusus untuk prosesi akad nikah atau lamaran di rumah.',3500000,'4 x 3 meter','Putih bersih dan aksen emas','Backdrop akad, meja dan kursi akad, bantal duduk, rangkaian bunga meja','tersedia','2026-12-18 03:41:39'),(11,2,'Makeup Akad Nikah Natural','Riasan pengantin lembut dan tahan lama untuk prosesi akad nikah pagi hari.',1800000,'1x sesi rias + pasang hijab/sanggul','Soft glam natural','Makeup pengantin akad, penataan hijab/rambut, softlens normal, pemasangan melati','tersedia','2026-12-18 03:41:39'),(12,2,'Makeup Resepsi Adat Jambi','Riasan pengantin resepsi dengan detail mata tegas dan pemasangan aksesori adat lengkap.',2800000,'Full day + 1x retouch','Bold klasik adat','Makeup resepsi, pemasangan suntiang/mahkota adat, retouch riasan, makeup pengantin pria tipis','tersedia','2026-12-18 03:41:39'),(13,2,'Makeup Pengantin Modern Flawless','Riasan wajah glowing dan rapi menggunakan produk pilihan agar tetap segar hingga acara selesai.',2500000,'1x sesi utama + retouch','Flawless dewy','Makeup pengantin, hairdo/hijab do modern, pemasangan mahkota/veil, bulu mata premium','tersedia','2026-12-18 03:41:39'),(14,2,'Paket Makeup Pengantin + Ibu','Paket rias lengkap untuk mempelai wanita beserta kedua ibu pengantin dalam satu tim MUA.',3600000,'3 orang (1 pengantin + 2 ibu)','Serasi natural elegan','Makeup pengantin resepsi, makeup & hijab/sanggul 2 ibu, pemasangan aksesori','tersedia','2026-12-18 03:41:39'),(15,2,'Makeup Keluarga & Bridesmaid','Layanan rias rapi dan segar untuk saudara, pagar ayu, atau pendamping pengantin.',450000,'Per orang','Soft natural','Makeup wajah tahan lama, penataan hijab atau sanggul simpel','tersedia','2026-12-18 03:41:39'),(16,3,'Gaun Melayu Merah Emas','Busana pengantin bernuansa Melayu klasik berbahan brokat dan songket dengan payet rapi.',2500000,'Tersedia ukuran S sampai XL','Merah marun dan emas','Gaun pengantin, selendang, mahkota/tudung serasi, jadwal fitting sebelum acara','tersedia','2026-12-18 03:41:39'),(17,3,'Gaun Akad Putih Brokat Mutiara','Gaun akad nikah anggun dengan detail brokat halus dan taburan mutiara.',1800000,'Ukuran S sampai L','Putih gading','Gaun akad, veil panjang, inner/hijab serasi, 1x fitting penyesuaian','tersedia','2026-12-18 03:41:39'),(18,3,'Kebaya Modern Blush Pink','Kebaya pengantin potongan modern dengan payet lembut dan bawahan songket pilihan.',2200000,'Ukuran M sampai XL','Blush pink dan perak','Kebaya panjang, kain songket bawahan, selendang bahu, fitting 1 minggu sebelum hari-H','tersedia','2026-12-18 03:41:39'),(19,3,'Busana Adat Kerinci Sepasang','Set busana pengantin adat Kerinci untuk mempelai pria dan wanita lengkap dengan aksesori.',3200000,'Sepasang (pria & wanita)','Merah anggur dan songket emas','Baju kurung & beskap sepasang, kain songket, tutup kepala adat, aksesori kalung & gelang','tersedia','2026-12-18 03:41:39'),(20,3,'Gaun Resepsi Ballgown Champagne','Gaun resepsi mengembang bergaya elegan untuk tampilan mewah di pelaminan.',2800000,'Ukuran S sampai L (tali belakang)','Champagne gold','Gaun ballgown, petticoat, veil/mahkota, jadwal fitting sebelum acara','tersedia','2026-12-18 03:41:39'),(21,4,'Hantaran Box Akrilik 7 Kotak','Jasa rangkai hantaran menggunakan kotak akrilik bening yang terlihat bersih dan modern.',950000,'7 kotak ukuran campur','Bening, putih, dan pita emas','Sewa 7 box akrilik, jasa hias & lipat isi hantaran, bunga artifisial, kartu nama kotak','tersedia','2026-12-18 03:41:39'),(22,4,'Hantaran Kayu Rustic 9 Kotak','Paket hantaran dengan nampan kayu natural dan hiasan bunga kering bernuansa hangat.',1150000,'9 kotak ukuran campur','Kayu natural dan bunga pastel','Sewa 9 nampan kayu + tutup mika, jasa rangkai rapi, dekorasi bunga rustic','tersedia','2026-12-18 03:41:39'),(23,4,'Hantaran Bludru Anggur 11 Kotak','Hantaran mewah berlapis kain bludru merah anggur dengan sentuhan pita dan bunga emas.',1450000,'11 kotak lengkap','Merah anggur dan emas','Sewa 11 kotak bludru + tutup mika, jasa tata isi hantaran, label nama tiap kotak','tersedia','2026-12-18 03:41:39'),(24,4,'Hantaran Seperangkat Alat Sholat','Penataan khusus mukena, sajadah, dan Al-Quran dalam bentuk cantik siap bawa.',350000,'1 kotak besar','Putih gading dan hijau sage','Sewa kotak mika besar, jasa bentuk & hias alat sholat, rangkaian bunga sudut','tersedia','2026-12-18 03:41:39'),(25,4,'Paket Hantaran + Mahar Bingkai','Paket praktis berisi 10 kotak hantaran hias sekaligus 1 bingkai mahar pernikahan custom.',1650000,'10 kotak + 1 bingkai 30x40 cm','Emas dan putih gading','Sewa 10 kotak hantaran hias, 1 bingkai mahar custom nama & tanggal (tanpa uang asli)','tersedia','2026-12-18 03:41:39');
/*!40000 ALTER TABLE `layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pelanggan`
--

DROP TABLE IF EXISTS `pelanggan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pelanggan` (
  `id_pelanggan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pelanggan`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pelanggan`
--

LOCK TABLES `pelanggan` WRITE;
/*!40000 ALTER TABLE `pelanggan` DISABLE KEYS */;
INSERT INTO `pelanggan` VALUES (5,'HAFIZAH ELZA FEBRIANDA','9289729','2026-12-11 05:33:10'),(6,'dela','082333','2026-12-18 09:42:05'),(7,'smksks','6282235207209','2026-12-20 03:11:41');
/*!40000 ALTER TABLE `pelanggan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pemesanan`
--

DROP TABLE IF EXISTS `pemesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pemesanan` (
  `id_pemesanan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode_booking` varchar(20) NOT NULL,
  `id_pelanggan` int(10) unsigned NOT NULL,
  `tanggal_acara` date NOT NULL,
  `lokasi_acara` varchar(150) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('menunggu','dikonfirmasi','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  `harga_kesepakatan` decimal(12,2) DEFAULT NULL,
  `uang_muka` decimal(12,2) NOT NULL DEFAULT 0.00,
  `catatan_pembayaran` varchar(255) DEFAULT NULL,
  `dp_nominal` int(11) DEFAULT NULL,
  `dp_tanggal` date DEFAULT NULL,
  `dp_catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pemesanan`),
  UNIQUE KEY `kode_booking` (`kode_booking`),
  KEY `fk_pemesanan_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_pemesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pemesanan`
--

LOCK TABLES `pemesanan` WRITE;
/*!40000 ALTER TABLE `pemesanan` DISABLE KEYS */;
INSERT INTO `pemesanan` VALUES (5,'RP-261211-641A',5,'2026-12-27',NULL,'ee','menunggu','2026-12-11 05:33:10',NULL,0.00,NULL,NULL,NULL,NULL),(6,'RP-261218-0018',6,'2026-12-24',NULL,NULL,'menunggu','2026-12-18 09:42:05',9950000.00,5000000.00,NULL,NULL,NULL,NULL),(7,'RP-261220-7CB2',7,'2026-12-24',NULL,NULL,'menunggu','2026-12-20 03:11:41',NULL,0.00,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `pemesanan` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20 10:57:06
