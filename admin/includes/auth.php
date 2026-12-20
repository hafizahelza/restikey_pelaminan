<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Mengecek apakah admin sudah masuk melalui sesi aktif.
 */
function admin_sudah_login(): bool {
    return !empty($_SESSION['admin_login']) || (isset($_SESSION['admin_id']) && $_SESSION['admin_id'] !== '');
}

/**
 * Mengalihkan ke halaman login bila sesi admin belum tersedia.
 */
function wajib_login_admin(): void {
    if (!admin_sudah_login()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Memastikan tabel admin dan akun bawaan 'restikey' tersedia di database.
 */
function siapkan_tabel_admin(mysqli $koneksi): void {
    $koneksi->query(
        "CREATE TABLE IF NOT EXISTS `admin` (
            `id_admin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(50) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `nama_lengkap` VARCHAR(100) NOT NULL,
            `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_admin`),
            UNIQUE KEY `uq_admin_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // PENTING: Akun bawaan restikey/restikey123 WAJIB diganti sebelum website dipakai sungguhan.
    $cek = $koneksi->query("SELECT 1 FROM `admin` WHERE `username` = 'restikey' LIMIT 1");
    if ($cek && $cek->num_rows === 0) {
        $username_awal = 'restikey';
        $nama_awal     = 'Pemilik Restikey';
        $hash_awal     = password_hash('restikey123', PASSWORD_DEFAULT);

        $stmt = $koneksi->prepare(
            "INSERT INTO `admin` (`username`, `password`, `nama_lengkap`) VALUES (?, ?, ?)"
        );
        $stmt->bind_param('sss', $username_awal, $hash_awal, $nama_awal);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Mendaftarkan akun admin baru ke tabel admin.
 *
 * @return array{sukses: bool, pesan: string}
 */
function buat_akun_admin(mysqli $koneksi, string $nama_lengkap, string $username, string $password, string $konfirmasi): array {
    $nama_lengkap = trim($nama_lengkap);
    $username     = trim($username);

    if ($nama_lengkap === '' || $username === '' || $password === '' || $konfirmasi === '') {
        return ['sukses' => false, 'pesan' => 'Mohon lengkapi seluruh kolom pendaftaran admin.'];
    }
    if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
        return ['sukses' => false, 'pesan' => 'Nama pengguna minimal 3 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.'];
    }
    if (strlen($password) < 6) {
        return ['sukses' => false, 'pesan' => 'Kata sandi minimal 6 karakter.'];
    }
    if ($password !== $konfirmasi) {
        return ['sukses' => false, 'pesan' => 'Konfirmasi kata sandi tidak cocok.'];
    }

    siapkan_tabel_admin($koneksi);

    $cek = $koneksi->prepare("SELECT 1 FROM `admin` WHERE `username` = ? LIMIT 1");
    $cek->bind_param('s', $username);
    $cek->execute();
    $sudah_ada = $cek->get_result()->num_rows > 0;
    $cek->close();

    if ($sudah_ada) {
        return ['sukses' => false, 'pesan' => 'Nama pengguna sudah digunakan. Silakan pilih nama pengguna lain.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $koneksi->prepare(
        "INSERT INTO `admin` (`username`, `password`, `nama_lengkap`) VALUES (?, ?, ?)"
    );
    $stmt->bind_param('sss', $username, $hash, $nama_lengkap);
    $stmt->execute();
    $stmt->close();

    return ['sukses' => true, 'pesan' => 'Akun admin "' . $username . '" berhasil dibuat.'];
}
