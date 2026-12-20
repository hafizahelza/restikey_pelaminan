<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

if (admin_sudah_login()) {
    header('Location: index.php');
    exit;
}

$judul_halaman = 'Masuk Admin | Restikey Pelaminan';
$username = '';
$pesan_error = '';

try {
    siapkan_tabel_admin($koneksi);
} catch (mysqli_sql_exception $e) {
    $pesan_error = 'Terjadi kendala saat menyiapkan tabel admin di database.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pesan_error === '') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $pesan_error = 'Mohon isi nama pengguna dan kata sandi.';
        } else {
            try {
                $stmt = $koneksi->prepare(
                    "SELECT id_admin, username, password, nama_lengkap
                       FROM `admin`
                      WHERE username = ?
                      LIMIT 1"
                );
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $admin = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $cocok = false;
                if ($admin) {
                    $sandi_tersimpan = (string)$admin['password'];
                    if (password_verify($password, $sandi_tersimpan)) {
                        $cocok = true;
                    } elseif (password_get_info($sandi_tersimpan)['algo'] === null && hash_equals($sandi_tersimpan, $password)) {
                        // Jika kata sandi di database masih teks biasa, cocokkan lalu perbarui ke hash
                        $cocok = true;
                        $hash_baru = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $koneksi->prepare("UPDATE `admin` SET `password` = ? WHERE `id_admin` = ?");
                        $upd->bind_param('si', $hash_baru, $admin['id_admin']);
                        $upd->execute();
                        $upd->close();
                    }
                }

                if ($cocok) {
                    session_regenerate_id(true);
                    $_SESSION['admin_login']    = true;
                    $_SESSION['admin_id']       = (int)$admin['id_admin'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_nama']     = $admin['nama_lengkap'];
                    session_write_close();

                    header('Location: index.php');
                    exit;
                }

                $pesan_error = 'Nama pengguna atau kata sandi salah.';
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Terjadi kendala saat memeriksa akun di database.';
            }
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
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-login.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-login.css') ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <header class="login-brand">
            <div class="login-emblem">
                <img src="../assets/img/logo-restikey.jpeg" alt="Logo Restikey">
            </div>
            <div class="login-name">Restikey Pelaminan</div>
            <div class="login-caption">Panel Pemilik</div>
        </header>
        <section aria-labelledby="login-title">
            <div class="login-intro">
                <h1 id="login-title">Selamat datang</h1>
                <p>Masuk untuk mengelola pesanan dan jadwal.</p>
            </div>
            <?php if ($pesan_error !== ''): ?>
                <div class="login-error" role="alert"><?= e($pesan_error) ?></div>
            <?php endif; ?>
            <form method="post" action="login.php" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                <div class="login-field">
                    <label for="lg-username">Nama pengguna</label>
                    <div class="login-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></svg>
                        <input type="text" id="lg-username" name="username" value="<?= e($username) ?>" placeholder="Nama pengguna" autocomplete="username" required>
                    </div>
                </div>
                <div class="login-field">
                    <label for="lg-password">Kata sandi</label>
                    <div class="login-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <input type="password" id="lg-password" name="password" placeholder="Kata sandi" autocomplete="current-password" required>
                        <button type="button" class="login-toggle" aria-controls="lg-password" aria-pressed="false">Lihat</button>
                    </div>
                </div>
                <button type="submit" class="login-submit">Masuk</button>
            </form>
        </section>
        <footer class="login-footer">
            <p class="login-note">Halaman ini khusus pemilik.<br>Pelanggan tidak perlu masuk untuk memesan.</p>
            <a class="login-back" href="../index.php"><span aria-hidden="true">←</span><span>Kembali ke website</span></a>
        </footer>
    </main>
    <script>
        const passwordField = document.getElementById('lg-password');
        const passwordToggle = document.querySelector('.login-toggle');
        passwordToggle.addEventListener('click', () => {
            const visible = passwordField.type === 'password';
            passwordField.type = visible ? 'text' : 'password';
            passwordToggle.textContent = visible ? 'Sembunyikan' : 'Lihat';
            passwordToggle.setAttribute('aria-pressed', String(visible));
        });
    </script>
</body>
</html>
