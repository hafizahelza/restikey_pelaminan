<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$judul_halaman = 'Daftar Admin | Restikey Pelaminan';
$nama_lengkap  = '';
$username      = '';
$pesan_error   = '';
$pesan_sukses  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $nama_lengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $username     = trim((string)($_POST['username'] ?? ''));
        $password     = (string)($_POST['password'] ?? '');
        $konfirmasi   = (string)($_POST['konfirmasi_password'] ?? '');

        try {
            $hasil = buat_akun_admin($koneksi, $nama_lengkap, $username, $password, $konfirmasi);
            if ($hasil['sukses']) {
                $pesan_sukses = $hasil['pesan'];
                $nama_lengkap = '';
                $username     = '';
            } else {
                $pesan_error = $hasil['pesan'];
            }
        } catch (mysqli_sql_exception $e) {
            $pesan_error = 'Terjadi kendala saat menyimpan akun admin ke database.';
        }
    }
}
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/ui-refinement.css?v=<?= filemtime(__DIR__ . '/../assets/css/ui-refinement.css') ?>">
</head>
<body class="lg-body">

<main class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <section class="col-lg-6 lg-kiri">
            <a class="lg-merek" href="../index.php">Restikey Pelaminan</a>

            <div class="lg-sorotan">
                <div class="lg-garis" aria-hidden="true"></div>
                <h1>Tambahkan akun pengelola baru</h1>
                <p>Buat akun admin tambahan untuk membantu mengelola pemesanan, jadwal pelaminan, fitting, dan laporan usaha.</p>
            </div>

            <a class="lg-kembali" href="../index.php">Kembali ke website</a>
        </section>

        <section class="col-lg-6 lg-kanan" aria-label="Formulir pendaftaran admin">
            <div class="lg-kotak">
                <div class="label-kecil">Khusus pemilik</div>
                <h2>Daftar akun admin</h2>

                <?php if ($pesan_error !== ''): ?>
                    <div class="alert alert-danger lg-alert" role="alert"><?= e($pesan_error) ?></div>
                <?php endif; ?>

                <?php if ($pesan_sukses !== ''): ?>
                    <div class="alert alert-success lg-alert lg-alert-sukses" role="status">
                        <?= e($pesan_sukses) ?>
                        <a href="login.php">Masuk sekarang</a>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" class="lg-form">
                    <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                    <div class="lg-grup">
                        <label for="reg-nama" class="form-label mb-0">Nama lengkap</label>
                        <input type="text" class="form-control" id="reg-nama" name="nama_lengkap" value="<?= e($nama_lengkap) ?>" placeholder="Nama lengkap admin" autocomplete="name" required>
                    </div>

                    <div class="lg-grup">
                        <label for="reg-username" class="form-label mb-0">Nama pengguna</label>
                        <input type="text" class="form-control" id="reg-username" name="username" value="<?= e($username) ?>" placeholder="Contoh: admin2" autocomplete="username" required>
                    </div>

                    <div class="lg-grup">
                        <label for="reg-password" class="form-label mb-0">Kata sandi</label>
                        <input type="password" class="form-control" id="reg-password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
                    </div>

                    <div class="lg-grup">
                        <label for="reg-konfirmasi" class="form-label mb-0">Konfirmasi kata sandi</label>
                        <input type="password" class="form-control" id="reg-konfirmasi" name="konfirmasi_password" placeholder="Ulangi kata sandi" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="btn btn-primary rounded-pill w-100 tombol lg-tombol">Daftar Admin</button>
                </form>

                <p class="lg-tautan-bawah">
                    Sudah punya akun admin? <a href="login.php">Masuk di sini</a>
                </p>

                <p class="lg-catatan">Halaman ini hanya untuk pemilik dan pengelola Restikey Pelaminan. Pelanggan tidak perlu mendaftar untuk memesan.</p>
            </div>
        </section>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
