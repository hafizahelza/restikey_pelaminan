<?php
// Pengaturan umum diambil dari config/pengaturan.php (tidak ditulis langsung di sini).
$pengaturan = require __DIR__ . '/../config/pengaturan.php';
$wa_nomor        = (string)($pengaturan['wa_nomor'] ?? '');
$wa_tampil       = (string)($pengaturan['wa_tampil'] ?? '');
$wa_pesan        = rawurlencode('Halo Restikey Pelaminan, saya ingin bertanya tentang layanan.');
$wa_link         = $wa_nomor !== '' ? 'https://wa.me/' . $wa_nomor . '?text=' . $wa_pesan : '';
$ig_link         = trim((string)($pengaturan['instagram'] ?? ''));
$fb_link         = trim((string)($pengaturan['facebook'] ?? ''));
$jam_operasional = trim((string)($pengaturan['jam_operasional'] ?? ''));
$testimoni_data  = isset($pengaturan['testimoni']) && is_array($pengaturan['testimoni']) ? $pengaturan['testimoni'] : [];

// Pengaturan lokasi studio (sumber tunggal untuk seluruh halaman dan footer).
$nama_lokasi_maps = 'Restikey Makeup Pelaminan';
$alamat_lengkap   = 'Desa Koto Tuo, Kecamatan Tanah Kampung, Kota Sungai Penuh, Provinsi Jambi 37171';
$plus_code        = 'WCGJ+CWM';
$tautan_peta      = 'https://maps.app.goo.gl/MzEoiauoLAnzZuhd9?g_st=iw';
$tautan_rute      = 'https://www.google.com/maps/dir/?api=1&destination=-2.073903,101.4322912&destination_place_id=ChIJ5S1zSwChLS4Rh0mRn8j3Y0o';
$peta_embed       = 'https://maps.google.com/maps?cid=5360400422543640967&hl=id&z=16&output=embed';

$halaman_aktif = $halaman_aktif ?? '';
$judul_halaman = $judul_halaman ?? 'Restikey Pelaminan';

function nav_class($nama, $aktif) {
    return $nama === $aktif ? 'aktif' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judul_halaman) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/ui-refinement.css?v=<?= filemtime(__DIR__ . '/../assets/css/ui-refinement.css') ?>">
</head>
<body class="<?= $halaman_aktif === 'beranda' ? 'lk-body-beranda' : '' ?>">

<header class="navbar navbar-expand-xl <?= $halaman_aktif === 'beranda' ? 'fixed-top lk-header-beranda' : 'sticky-top' ?> lk-header">
    <div class="container-xl lk-header-inner">
        <a class="navbar-brand logo-grup lk-brand" href="index.php">
            <img class="logo-mini lk-logo-img" src="assets/img/logo-restikey.jpeg" alt="Logo Restikey Pelaminan" width="42" height="42">
            <span class="logo-teks">
                <span class="logo lk-logo-nama">RESTIKEY</span>
                <span class="logo-sub lk-logo-sub">PELAMINAN</span>
            </span>
        </a>
        <button
            class="navbar-toggler nav-toggle lk-nav-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#nav-menu"
            aria-controls="nav-menu"
            aria-expanded="false"
            aria-label="Buka menu"
        >
            Menu
        </button>
        <nav class="collapse navbar-collapse lk-nav-collapse" id="nav-menu">
            <ul class="navbar-nav mx-xl-auto align-items-xl-center gap-xl-2 nav-menu lk-nav-menu">
                <li class="nav-item"><a class="nav-link <?= nav_class('beranda', $halaman_aktif) ?>" href="index.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_class('layanan', $halaman_aktif) ?>" href="layanan.php">Layanan</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#galeri">Galeri</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_class('tentang', $halaman_aktif) ?>" href="tentang.php">Tentang</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_class('faq', $halaman_aktif) ?>" href="faq.php">FAQ</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_class('status', $halaman_aktif) ?>" href="cek-status.php">Cek Status</a></li>
            </ul>
            <div class="lk-nav-cta-wrap mt-2 mt-xl-0">
                <a class="btn nav-cta lk-nav-cta" href="booking.php">Booking Sekarang</a>
            </div>
        </nav>
    </div>
</header>
