<?php
// API JSON:
// - Parameter layanan[] (GET): mengembalikan tanggal_penuh (YYYY-MM-DD) dari pesanan berstatus 'dikonfirmasi'.
// - Parameter tanggal (GET, YYYY-MM-DD): mengembalikan item_dikonfirmasi & item_menunggu (daftar id_layanan)
//   agar dropdown booking bisa menandai pilihan yang sudah dipesan/diajukan pada tanggal tersebut.
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$layanan_param = $_GET['layanan'] ?? [];
if (!is_array($layanan_param)) {
    $layanan_param = [$layanan_param];
}

$daftar_id = [];
foreach ($layanan_param as $item) {
    $id_int = filter_var($item, FILTER_VALIDATE_INT);
    if ($id_int && $id_int > 0) {
        $daftar_id[$id_int] = $id_int;
    }
}

$tanggal_param = trim((string)($_GET['tanggal'] ?? ''));

try {
    $tanggal_penuh = !empty($daftar_id)
        ? daftar_tanggal_penuh($koneksi, array_values($daftar_id))
        : [];

    $status_item = [
        'dikonfirmasi' => [],
        'menunggu'     => [],
    ];
    if ($tanggal_param !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal_param);
        if ($dt && $dt->format('Y-m-d') === $tanggal_param) {
            $status_item = status_layanan_pada_tanggal($koneksi, $tanggal_param);
        }
    }

    echo json_encode([
        'ok'                => true,
        'layanan'           => array_values($daftar_id),
        'tanggal'           => $tanggal_param,
        'tanggal_penuh'     => $tanggal_penuh,
        'item_dikonfirmasi' => $status_item['dikonfirmasi'],
        'item_menunggu'     => $status_item['menunggu'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'                => false,
        'tanggal_penuh'     => [],
        'item_dikonfirmasi' => [],
        'item_menunggu'     => [],
        'pesan'             => 'Gagal memuat ketersediaan tanggal.',
    ], JSON_UNESCAPED_UNICODE);
}
