<?php
// Koneksi ke database MySQL (XAMPP: user root, password kosong secara bawaan)
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_nama = 'db_restikey';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_nama);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Pesan teknis tidak ditampilkan ke pengguna
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan di config/koneksi.php.');
}