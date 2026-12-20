<?php
$halaman_admin = $halaman_admin ?? 'ringkasan';
$judul_halaman = $judul_halaman ?? 'Panel Admin | Restikey Pelaminan';

$menu_admin = [
    ['id' => 'ringkasan', 'label' => 'Ringkasan',          'href' => 'index.php'],
    ['id' => 'pesanan',   'label' => 'Pemesanan',          'href' => 'pesanan.php'],
    ['id' => 'kalender',  'label' => 'Kalender jadwal',    'href' => 'kalender.php'],
    ['id' => 'jadwal',    'label' => 'Kelola jadwal',      'href' => 'jadwal.php'],
    ['id' => 'layanan',   'label' => 'Layanan dan galeri', 'href' => 'layanan.php'],
    ['id' => 'laporan',   'label' => 'Rekap laporan',      'href' => 'laporan.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<?php
$css_path = __DIR__ . '/../../assets/css/style.css';
$css_ver  = file_exists($css_path) ? filemtime($css_path) : time();
?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_ver ?>">
    <link rel="stylesheet" href="../assets/css/ui-refinement.css?v=<?= filemtime(__DIR__ . '/../../assets/css/ui-refinement.css') ?>">
</head>
<body class="adm-body">

<div class="adm-shell">
    <aside class="adm-sidebar" aria-label="Navigasi panel pemilik">
        <div class="adm-sidebar-atas">
            <div class="adm-sidebar-kepala">
                <a class="adm-merek" href="index.php">
                    <img class="logo-mini" src="../assets/img/logo-restikey.jpeg" alt="" width="48" height="48">
                    <span>Restikey<br>Pelaminan</span>
                </a>
                <div class="adm-peran">Panel Pemilik</div>
            </div>
            <button class="adm-menu-toggle" type="button" aria-label="Buka menu admin" aria-expanded="false">Menu</button>
        </div>

        <nav class="adm-menu" id="adm-menu">
            <ul class="nav flex-column adm-menu-daftar">
                <?php foreach ($menu_admin as $m): ?>
                    <li class="nav-item">
                        <a class="nav-link adm-menu-item <?= $halaman_admin === $m['id'] ? 'aktif' : '' ?>" href="<?= e($m['href']) ?>">
                            <?= e($m['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="adm-menu-bawah">
                <a class="nav-link adm-menu-item" href="logout.php">Keluar</a>
            </div>
        </nav>
    </aside>

    <main class="adm-main">
