<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'pesanan';
$judul_halaman = 'Pemesanan | Panel Pemilik Restikey Pelaminan';

$daftar_status = [
    'menunggu'     => 'Menunggu',
    'dikonfirmasi' => 'Dikonfirmasi',
    'ditolak'      => 'Ditolak',
    'selesai'      => 'Selesai',
    'dibatalkan'   => 'Dibatalkan',
];

$bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$format_tanggal_id = static function (?string $tgl_iso) use ($bulan_id): string {
    if (!$tgl_iso) {
        return '—';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tgl_iso);
    if (!$dt) {
        return $tgl_iso;
    }
    $bln = $bulan_id[(int)$dt->format('n')] ?? $dt->format('F');
    return $dt->format('j') . ' ' . $bln . ' ' . $dt->format('Y');
};

$format_wa_nomor = static function (?string $nomor): string {
    $angka = preg_replace('/\D+/', '', (string)$nomor);
    if ($angka === '') {
        return '';
    }
    if (str_starts_with($angka, '0')) {
        return '62' . substr($angka, 1);
    }
    if (str_starts_with($angka, '8')) {
        return '62' . $angka;
    }
    return $angka;
};

$filter_status = trim((string)($_GET['status'] ?? ''));
if (!array_key_exists($filter_status, $daftar_status)) {
    $filter_status = '';
}
$action_pesanan = 'pesanan.php' . ($filter_status !== '' ? '?status=' . urlencode($filter_status) : '');

$pesan_sukses     = '';
$pesan_peringatan = '';
$pesan_error      = '';
$kolom_bayar_siap = false;

// Pastikan kolom pembayaran (harga kesepakatan, uang muka/DP, catatan pembayaran) tersedia di tabel pemesanan
try {
    $cek_tbl = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
    if ($cek_tbl && $cek_tbl->num_rows > 0) {
        $kolom_ada = [];
        $res_kol = $koneksi->query("SHOW COLUMNS FROM pemesanan");
        while ($kol = $res_kol->fetch_assoc()) {
            $kolom_ada[$kol['Field']] = true;
        }
        if (!isset($kolom_ada['nama_pemesan'])) {
            $koneksi->query("ALTER TABLE pemesanan ADD COLUMN nama_pemesan VARCHAR(120) NULL DEFAULT NULL AFTER id_pelanggan");
        }
        if (!isset($kolom_ada['harga_kesepakatan'])) {
            $koneksi->query("ALTER TABLE pemesanan ADD COLUMN harga_kesepakatan DECIMAL(12,2) NULL DEFAULT NULL");
        }
        if (!isset($kolom_ada['dp_nominal'])) {
            $koneksi->query("ALTER TABLE pemesanan ADD COLUMN dp_nominal INT NULL DEFAULT NULL");
        }
        if (!isset($kolom_ada['dp_tanggal'])) {
            $koneksi->query("ALTER TABLE pemesanan ADD COLUMN dp_tanggal DATE NULL DEFAULT NULL");
        }
        if (!isset($kolom_ada['dp_catatan'])) {
            $koneksi->query("ALTER TABLE pemesanan ADD COLUMN dp_catatan VARCHAR(255) NULL DEFAULT NULL");
        }
        $kolom_bayar_siap = true;
    }
} catch (mysqli_sql_exception $e) {
    $kolom_bayar_siap = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $aksi = trim((string)($_POST['aksi'] ?? ''));

        if ($aksi === 'ubah_status') {
            $id_pemesanan = (int)($_POST['id_pemesanan'] ?? 0);
            $status_baru  = trim((string)($_POST['status'] ?? ''));

            if ($id_pemesanan <= 0 || !array_key_exists($status_baru, $daftar_status)) {
                $pesan_error = 'Data pembaruan status tidak valid.';
            } else {
                try {
                    $bisa_simpan = true;
                    // Saat mengubah ke 'dikonfirmasi', cek ulang bentrok terhadap pesanan terkonfirmasi lain
                    if ($status_baru === 'dikonfirmasi') {
                        $stmt_tgl = $koneksi->prepare("SELECT tanggal_acara FROM pemesanan WHERE id_pemesanan = ? LIMIT 1");
                        $stmt_tgl->bind_param('i', $id_pemesanan);
                        $stmt_tgl->execute();
                        $row_tgl = $stmt_tgl->get_result()->fetch_assoc();
                        $stmt_tgl->close();

                        if (!$row_tgl) {
                            $bisa_simpan = false;
                            $pesan_error = 'Data pemesanan tidak ditemukan.';
                        } else {
                            $tgl_acara_ps = (string)$row_tgl['tanggal_acara'];
                            $stmt_lay_ps = $koneksi->prepare(
                                "SELECT dp.id_layanan, l.nama_layanan
                                   FROM detail_pemesanan dp
                                   JOIN layanan l ON l.id_layanan = dp.id_layanan
                                  WHERE dp.id_pemesanan = ?"
                            );
                            $stmt_lay_ps->bind_param('i', $id_pemesanan);
                            $stmt_lay_ps->execute();
                            $lay_ps = $stmt_lay_ps->get_result()->fetch_all(MYSQLI_ASSOC);
                            $stmt_lay_ps->close();

                            // Kumpulkan juga rentang tanggal jadwal (selain fitting_baju) milik pesanan ini
                            $tanggal_cek = [$tgl_acara_ps => true];
                            $stmt_jdw_ps = $koneksi->prepare(
                                "SELECT tanggal, tanggal_selesai FROM jadwal WHERE id_pemesanan = ? AND jenis <> 'fitting_baju'"
                            );
                            $stmt_jdw_ps->bind_param('i', $id_pemesanan);
                            $stmt_jdw_ps->execute();
                            $jdw_ps = $stmt_jdw_ps->get_result()->fetch_all(MYSQLI_ASSOC);
                            $stmt_jdw_ps->close();

                            foreach ($jdw_ps as $jp) {
                                $mul = DateTimeImmutable::createFromFormat('Y-m-d', (string)$jp['tanggal']);
                                $sel = DateTimeImmutable::createFromFormat('Y-m-d', (string)($jp['tanggal_selesai'] ?: $jp['tanggal']));
                                if ($mul && $sel) {
                                    for ($d = $mul; $d <= $sel; $d = $d->modify('+1 day')) {
                                        $tanggal_cek[$d->format('Y-m-d')] = true;
                                    }
                                }
                            }

                            $ids_lay_cek = array_map(static fn($r) => (int)$r['id_layanan'], $lay_ps);
                            $hasil_bt = cek_bentrok_untuk_layanan(
                                $koneksi,
                                $ids_lay_cek,
                                array_keys($tanggal_cek),
                                $id_pemesanan
                            );

                            if (!empty($hasil_bt['dikonfirmasi'])) {
                                $bisa_simpan = false;
                                $pesan_list  = array_values(array_unique(array_column($hasil_bt['dikonfirmasi'], 'pesan')));
                                $pesan_error = 'Tidak dapat mengonfirmasi pesanan karena bentrok dengan pesanan terkonfirmasi lain: '
                                    . implode('; ', $pesan_list) . '.';
                            } elseif (!empty($hasil_bt['menunggu'])) {
                                $pesan_tung = array_values(array_unique(array_column($hasil_bt['menunggu'], 'pesan')));
                                $pesan_peringatan = 'Pesanan dikonfirmasi, namun terdapat bentrok dengan pesanan menunggu: '
                                    . implode('; ', $pesan_tung)
                                    . '. Segera tolak atau pindahkan pesanan lain tersebut.';
                            }
                        }
                    }

                    if ($bisa_simpan) {
                        $stmt = $koneksi->prepare("UPDATE pemesanan SET status = ? WHERE id_pemesanan = ?");
                        $stmt->bind_param('si', $status_baru, $id_pemesanan);
                        $stmt->execute();
                        $stmt->close();
                        $pesan_sukses = 'Status pemesanan berhasil diperbarui.';
                    }
                } catch (mysqli_sql_exception $e) {
                    $pesan_error = 'Gagal memperbarui status pemesanan.';
                }
            }
        } elseif ($aksi === 'simpan_pembayaran') {
            $id_pemesanan        = (int)($_POST['id_pemesanan'] ?? 0);
            $deal_mentah         = trim((string)($_POST['harga_kesepakatan'] ?? ''));
            $dp_mentah           = trim((string)($_POST['dp_nominal'] ?? '0'));
            $dp_tanggal_mentah   = trim((string)($_POST['dp_tanggal'] ?? ''));
            $dp_catatan_mentah   = trim((string)($_POST['dp_catatan'] ?? ''));

            $deal_bersih = preg_replace('/[^\d]/', '', $deal_mentah);
            $dp_bersih   = preg_replace('/[^\d]/', '', $dp_mentah);

            $harga_sepakat_val = $deal_bersih !== '' ? (float)$deal_bersih : null;
            $dp_nominal_val    = $dp_bersih !== '' ? (int)$dp_bersih : null;

            $dp_tanggal_sah = true;
            if ($dp_tanggal_mentah !== '') {
                $dt_dp = DateTimeImmutable::createFromFormat('Y-m-d', $dp_tanggal_mentah);
                $dp_tanggal_sah = (bool)($dt_dp && $dt_dp->format('Y-m-d') === $dp_tanggal_mentah);
            }

            if ($id_pemesanan <= 0) {
                $pesan_error = 'Data pemesanan tidak valid.';
            } elseif (!$kolom_bayar_siap) {
                $pesan_error = 'Kolom pembayaran belum siap pada database.';
            } elseif (($dp_nominal_val !== null && $dp_nominal_val < 0) || ($harga_sepakat_val !== null && $harga_sepakat_val < 0)) {
                $pesan_error = 'Nominal harga kesepakatan dan DP tidak boleh bernilai negatif.';
            } elseif (!$dp_tanggal_sah) {
                $pesan_error = 'Format tanggal DP tidak valid.';
            } else {
                try {
                    $dp_catatan_db = $dp_catatan_mentah !== '' ? mb_substr($dp_catatan_mentah, 0, 255) : null;
                    $dp_tanggal_db = $dp_tanggal_mentah !== '' ? $dp_tanggal_mentah : null;

                    if ($harga_sepakat_val === null) {
                        $stmt_bayar = $koneksi->prepare(
                            "UPDATE pemesanan
                                SET harga_kesepakatan = NULL, dp_nominal = ?, dp_tanggal = ?, dp_catatan = ?
                              WHERE id_pemesanan = ?"
                        );
                        $stmt_bayar->bind_param('issi', $dp_nominal_val, $dp_tanggal_db, $dp_catatan_db, $id_pemesanan);
                    } else {
                        $stmt_bayar = $koneksi->prepare(
                            "UPDATE pemesanan
                                SET harga_kesepakatan = ?, dp_nominal = ?, dp_tanggal = ?, dp_catatan = ?
                              WHERE id_pemesanan = ?"
                        );
                        $stmt_bayar->bind_param('dissi', $harga_sepakat_val, $dp_nominal_val, $dp_tanggal_db, $dp_catatan_db, $id_pemesanan);
                    }
                    $stmt_bayar->execute();
                    $stmt_bayar->close();
                    $pesan_sukses = 'Data harga kesepakatan dan catatan DP berhasil disimpan.';
                } catch (mysqli_sql_exception $e) {
                    $pesan_error = 'Gagal menyimpan data pembayaran DP ke database.';
                }
            }
        }
    }
}

$hitung_status = [
    'semua'        => 0,
    'menunggu'     => 0,
    'dikonfirmasi' => 0,
    'ditolak'      => 0,
    'selesai'      => 0,
    'dibatalkan'   => 0,
];
$daftar_pesanan   = [];
$item_per_pesanan = [];

try {
    $cek = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
    if ($cek && $cek->num_rows > 0) {
        $res_cnt = $koneksi->query("SELECT status, COUNT(*) AS jml FROM pemesanan GROUP BY status");
        while ($rc = $res_cnt->fetch_assoc()) {
            $st  = (string)($rc['status'] ?? '');
            $jml = (int)($rc['jml'] ?? 0);
            $hitung_status['semua'] += $jml;
            if (array_key_exists($st, $hitung_status)) {
                $hitung_status[$st] = $jml;
            }
        }

        $select_bayar = $kolom_bayar_siap
            ? ", p.harga_kesepakatan, p.dp_nominal, p.dp_tanggal, p.dp_catatan"
            : "";
        $group_bayar = $kolom_bayar_siap
            ? ", p.harga_kesepakatan, p.dp_nominal, p.dp_tanggal, p.dp_catatan"
            : "";

        $sql_pesanan = "SELECT p.id_pemesanan, p.kode_booking, p.nama_pemesan, p.tanggal_acara, p.lokasi_acara, p.catatan, p.status
                               {$select_bayar},
                               pl.nama_lengkap, pl.no_whatsapp,
                               GROUP_CONCAT(DISTINCT l.nama_layanan ORDER BY l.id_layanan SEPARATOR ', ') AS layanan_teks
                          FROM pemesanan p
                          LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                          LEFT JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
                          LEFT JOIN layanan l ON l.id_layanan = dp.id_layanan";
        if ($filter_status !== '') {
            $sql_pesanan .= " WHERE p.status = ?";
        }
        $sql_pesanan .= " GROUP BY p.id_pemesanan, p.kode_booking, p.nama_pemesan, p.tanggal_acara, p.lokasi_acara, p.catatan, p.status
                                   {$group_bayar}, pl.nama_lengkap, pl.no_whatsapp
                          ORDER BY p.tanggal_acara DESC, p.id_pemesanan DESC";

        $stmt_ps = $koneksi->prepare($sql_pesanan);
        if ($filter_status !== '') {
            $stmt_ps->bind_param('s', $filter_status);
        }
        $stmt_ps->execute();
        $daftar_pesanan = $stmt_ps->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_ps->close();

        // Ambil rincian tiap layanan & harga per pemesanan
        $cek_detail = $koneksi->query("SHOW TABLES LIKE 'detail_pemesanan'");
        if (!empty($daftar_pesanan) && $cek_detail && $cek_detail->num_rows > 0) {
            $ids          = array_map(static fn($r) => (int)$r['id_pemesanan'], $daftar_pesanan);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $types_ids    = str_repeat('i', count($ids));

            $sql_det = "SELECT dp.id_pemesanan, l.id_layanan, l.nama_layanan, l.harga, k.nama_kategori
                          FROM detail_pemesanan dp
                          JOIN layanan l ON l.id_layanan = dp.id_layanan
                          LEFT JOIN kategori k ON k.id_kategori = l.id_kategori
                         WHERE dp.id_pemesanan IN ($placeholders)
                         ORDER BY k.id_kategori ASC, l.id_layanan ASC";
            $stmt_det = $koneksi->prepare($sql_det);
            $stmt_det->bind_param($types_ids, ...$ids);
            $stmt_det->execute();
            $baris_det = $stmt_det->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_det->close();

            foreach ($baris_det as $bd) {
                $id_p = (int)$bd['id_pemesanan'];
                $item_per_pesanan[$id_p][] = [
                    'nama_layanan'  => (string)$bd['nama_layanan'],
                    'nama_kategori' => (string)($bd['nama_kategori'] ?: 'Layanan'),
                    'harga'         => ($bd['harga'] !== null && $bd['harga'] !== '') ? (float)$bd['harga'] : null,
                    'harga_teks'    => rupiah($bd['harga']),
                ];
            }
        }
    }
} catch (mysqli_sql_exception $e) {
    $pesan_error = 'Gagal memuat data pemesanan dari database.';
}

$peta_detail_json = [];
$data_bentrok_all = ['per_pesanan' => [], 'per_tanggal' => [], 'jumlah_pesanan_bentrok' => 0];
try {
    $data_bentrok_all = cari_semua_bentrok($koneksi);
} catch (mysqli_sql_exception $e) {
    $data_bentrok_all = ['per_pesanan' => [], 'per_tanggal' => [], 'jumlah_pesanan_bentrok' => 0];
}
$bentrok_per_pesanan    = $data_bentrok_all['per_pesanan'];
$jumlah_pesanan_bentrok = (int)$data_bentrok_all['jumlah_pesanan_bentrok'];

foreach ($daftar_pesanan as &$p) {
    $id_p       = (int)$p['id_pemesanan'];
    $rincian    = $item_per_pesanan[$id_p] ?? [];
    $total_auto = 0.0;
    $ada_kosong = false;

    foreach ($rincian as $it) {
        if ($it['harga'] !== null && $it['harga'] > 0) {
            $total_auto += $it['harga'];
        } else {
            $ada_kosong = true;
        }
    }

    $nama_tampil = trim((string)($p['nama_pemesan'] ?? ''));
    if ($nama_tampil === '') {
        $nama_tampil = (string)($p['nama_lengkap'] ?? '');
    }

    $harga_sepakat = ($kolom_bayar_siap && isset($p['harga_kesepakatan']) && $p['harga_kesepakatan'] !== null && $p['harga_kesepakatan'] !== '')
        ? (float)$p['harga_kesepakatan']
        : null;
    $dp_nominal    = ($kolom_bayar_siap && isset($p['dp_nominal']) && $p['dp_nominal'] !== null && $p['dp_nominal'] !== '')
        ? (float)$p['dp_nominal']
        : 0.0;
    $dp_tanggal    = ($kolom_bayar_siap && !empty($p['dp_tanggal'])) ? (string)$p['dp_tanggal'] : '';
    $dp_catatan    = ($kolom_bayar_siap && !empty($p['dp_catatan'])) ? (string)$p['dp_catatan'] : '';
    $total_acuan   = $harga_sepakat !== null ? $harga_sepakat : $total_auto;
    $sisa_bayar    = max(0.0, $total_acuan - $dp_nominal);

    $p['nama_tampil']      = $nama_tampil;
    $p['rincian']          = $rincian;
    $p['total_auto']       = $total_auto;
    $p['harga_sepakat']    = $harga_sepakat;
    $p['dp_nominal']       = $dp_nominal;
    $p['dp_tanggal']       = $dp_tanggal;
    $p['dp_tanggal_teks']  = $dp_tanggal !== '' ? $format_tanggal_id($dp_tanggal) : '';
    $p['dp_catatan']       = $dp_catatan;
    $p['total_acuan']      = $total_acuan;
    $p['sisa_bayar']       = $sisa_bayar;
    $p['ada_harga_kosong'] = $ada_kosong;
    $p['tanggal_teks']     = $format_tanggal_id($p['tanggal_acara'] ?? '');

    $peta_detail_json[$id_p] = [
        'id_pemesanan'      => $id_p,
        'kode_booking'      => (string)$p['kode_booking'],
        'nama_lengkap'      => $nama_tampil !== '' ? $nama_tampil : 'Pelanggan',
        'no_whatsapp'       => (string)($p['no_whatsapp'] ?: ''),
        'wa_nomor_62'       => $format_wa_nomor($p['no_whatsapp'] ?? ''),
        'tanggal_teks'      => $p['tanggal_teks'],
        'lokasi_acara'      => (string)($p['lokasi_acara'] ?: ''),
        'catatan'           => (string)($p['catatan'] ?: ''),
        'status'            => (string)$p['status'],
        'status_label'      => $daftar_status[$p['status']] ?? ucfirst((string)$p['status']),
        'rincian'           => $rincian,
        'total_auto'        => $total_auto,
        'total_auto_teks'   => $total_auto > 0 ? rupiah($total_auto) : 'Rp 0',
        'harga_kesepakatan' => $harga_sepakat,
        'dp_nominal'        => $dp_nominal,
        'dp_tanggal'        => $dp_tanggal,
        'dp_catatan'        => $dp_catatan,
        'ada_harga_kosong'  => $ada_kosong,
    ];
}
unset($p);

include __DIR__ . '/includes/layout_atas.php';
?>

<div class="adm-kepala">
    <div class="label-kecil">Pemesanan</div>
    <h1>Daftar pemesanan masuk</h1>
    <p>Periksa rincian layanan, catat harga kesepakatan &amp; pembayaran DP, serta perbarui status pesanan.</p>
</div>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_error) ?></div>
<?php endif; ?>
<?php if ($pesan_peringatan !== ''): ?>
    <div class="alert alert-warning bk-alert" role="alert"><?= e($pesan_peringatan) ?></div>
<?php endif; ?>
<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success bk-alert bk-alert-sukses" role="status"><?= e($pesan_sukses) ?></div>
<?php endif; ?>
<?php if ($jumlah_pesanan_bentrok > 0): ?>
    <div class="alert alert-danger bk-alert bk-alert-error" role="alert">
        Ada <?= $jumlah_pesanan_bentrok ?> pesanan dengan jadwal bentrok. Periksa sebelum mengonfirmasi.
    </div>
<?php endif; ?>

<!-- Ringkasan jumlah status pesanan -->
<section class="ps-ringkas-grid" aria-label="Ringkasan status pemesanan">
    <a class="ps-stat-kartu <?= $filter_status === '' ? 'aktif' : '' ?>" href="pesanan.php">
        <span class="ps-stat-label">Total pemesanan</span>
        <strong class="ps-stat-angka"><?= $hitung_status['semua'] ?></strong>
    </a>
    <a class="ps-stat-kartu <?= $filter_status === 'menunggu' ? 'aktif' : '' ?>" href="pesanan.php?status=menunggu">
        <span class="ps-stat-label">Menunggu konfirmasi</span>
        <strong class="ps-stat-angka emas"><?= $hitung_status['menunggu'] ?></strong>
    </a>
    <a class="ps-stat-kartu <?= $filter_status === 'dikonfirmasi' ? 'aktif' : '' ?>" href="pesanan.php?status=dikonfirmasi">
        <span class="ps-stat-label">Sudah dikonfirmasi</span>
        <strong class="ps-stat-angka sage"><?= $hitung_status['dikonfirmasi'] ?></strong>
    </a>
    <a class="ps-stat-kartu <?= $filter_status === 'selesai' ? 'aktif' : '' ?>" href="pesanan.php?status=selesai">
        <span class="ps-stat-label">Acara selesai</span>
        <strong class="ps-stat-angka ungu"><?= $hitung_status['selesai'] ?></strong>
    </a>
</section>

<section class="card adm-kartu">
    <div class="ps-kepala-toolbar">
        <div>
            <h2 class="mb-1"><?= $filter_status !== '' ? 'Pemesanan ' . e(strtolower($daftar_status[$filter_status])) : 'Semua pemesanan' ?></h2>
            <p class="ps-sub-kecil mb-0">Klik <strong>Detail &amp; DP</strong> untuk melihat rincian layanan dan menyimpan pembayaran DP pelanggan.</p>
        </div>
        <div class="ps-cari-kotak">
            <input type="search" id="ps-cari-input" class="form-control form-control-sm" placeholder="Cari kode, nama, atau layanan..." aria-label="Cari pemesanan">
        </div>
    </div>

    <div class="ps-filter-baris" aria-label="Filter status pemesanan">
        <a class="ps-filter-pill <?= $filter_status === '' ? 'aktif' : '' ?>" href="pesanan.php">
            Semua (<?= $hitung_status['semua'] ?>)
        </a>
        <?php foreach ($daftar_status as $val => $label): ?>
            <a class="ps-filter-pill <?= $filter_status === $val ? 'aktif' : '' ?>" href="pesanan.php?status=<?= e($val) ?>">
                <?= e($label) ?> (<?= $hitung_status[$val] ?? 0 ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($daftar_pesanan)): ?>
        <p class="adm-kosong mb-0"><?= $filter_status !== '' ? 'Tidak ada pemesanan dengan status ' . e(strtolower($daftar_status[$filter_status])) . '.' : 'Belum ada pemesanan yang tercatat di database.' ?></p>
    <?php else: ?>
        <div class="table-responsive adm-tabel-bungkus">
            <table class="table align-middle mb-0 adm-tabel" id="ps-tabel">
                <thead>
                    <tr>
                        <th>Kode &amp; Acara</th>
                        <th>Pelanggan</th>
                        <th>Layanan dipesan</th>
                        <th>Total &amp; DP</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_pesanan as $p): ?>
                        <?php
                        $id_p = (int)$p['id_pemesanan'];
                        $teks_cari = strtolower(
                            ($p['kode_booking'] ?? '') . ' ' .
                            ($p['nama_tampil'] ?? '') . ' ' .
                            ($p['no_whatsapp'] ?? '') . ' ' .
                            ($p['layanan_teks'] ?? '')
                        );
                        $sudah_lunas = $p['total_acuan'] > 0 && $p['dp_nominal'] >= $p['total_acuan'];
                        ?>
                        <tr class="ps-baris" data-cari="<?= e($teks_cari) ?>">
                            <td class="text-nowrap">
                                <strong class="ps-kode-teks"><?= e($p['kode_booking']) ?></strong>
                                <div class="ps-sub-sel"><?= e($p['tanggal_teks']) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($p['nama_tampil'] !== '' ? $p['nama_tampil'] : '—') ?></div>
                                <?php if (!empty($p['no_whatsapp'])): ?>
                                    <div class="ps-sub-sel"><?= e($p['no_whatsapp']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($p['rincian'])): ?>
                                    <ul class="ps-layanan-list">
                                        <?php foreach ($p['rincian'] as $it): ?>
                                            <li class="ps-layanan-baris">
                                                <span class="ps-layanan-nama"><?= e($it['nama_layanan']) ?></span>
                                                <span class="ps-layanan-harga"><?= $it['harga'] !== null && $it['harga'] > 0 ? e(rupiah($it['harga'])) : 'Konsultasi' ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div><?= e($p['layanan_teks'] ?: '—') ?></div>
                                <?php endif; ?>
                                <?php if (!empty($p['catatan'])): ?>
                                    <div class="ps-catatan-inline">Catatan: <?= e($p['catatan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <div class="ps-bayar-sel">
                                    <?php if ($p['harga_sepakat'] !== null): ?>
                                        <strong class="ps-total-angka"><?= e(rupiah($p['harga_sepakat'])) ?></strong>
                                        <span class="ps-badge-sepakat">Sepakat</span>
                                    <?php elseif ($p['total_auto'] > 0): ?>
                                        <strong class="ps-total-angka"><?= e(rupiah($p['total_auto'])) ?></strong>
                                        <?php if ($p['ada_harga_kosong']): ?>
                                            <span class="ps-sub-sel">+ item konsultasi</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Konsultasi</span>
                                    <?php endif; ?>

                                    <?php if ($p['dp_nominal'] > 0): ?>
                                        <?php if ($sudah_lunas): ?>
                                            <span class="ps-dp-badge lunas">Lunas (<?= e(rupiah($p['dp_nominal'])) ?>)</span>
                                        <?php else: ?>
                                            <span class="ps-dp-badge masuk">DP: <?= e(rupiah($p['dp_nominal'])) ?></span>
                                            <?php if ($p['total_acuan'] > 0): ?>
                                                <span class="ps-sub-sel">Sisa: <?= e(rupiah($p['sisa_bayar'])) ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($p['dp_tanggal_teks'])): ?>
                                            <span class="ps-sub-sel">Tgl DP: <?= e($p['dp_tanggal_teks']) ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $kelas_badge_ps = $p['status'] === 'ditolak' ? 'dibatalkan' : $p['status'];
                                $daftar_bt_item = $bentrok_per_pesanan[$id_p] ?? [];
                                ?>
                                <span class="badge rounded-pill lp-badge <?= e($kelas_badge_ps) ?>">
                                    <?= e($daftar_status[$p['status']] ?? ucfirst((string)$p['status'])) ?>
                                </span>
                                <?php if (!empty($daftar_bt_item)): ?>
                                    <div class="mt-1">
                                        <span class="kl2-ev-badge bentrok">Bentrok</span>
                                    </div>
                                    <?php foreach ($daftar_bt_item as $bt_row): ?>
                                        <div class="ps-sub-sel"><?= e($bt_row['pesan']) ?></div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="ps-aksi-grup">
                                    <button
                                        type="button"
                                        class="ps-btn-detail"
                                        data-id-pemesanan="<?= $id_p ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modal-detail-pesanan"
                                    >
                                        Detail &amp; DP
                                    </button>
                                    <form method="post" action="<?= e($action_pesanan) ?>" class="d-flex gap-1 align-items-center">
                                        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                        <input type="hidden" name="aksi" value="ubah_status">
                                        <input type="hidden" name="id_pemesanan" value="<?= $id_p ?>">
                                        <select name="status" class="form-select form-select-sm w-auto" aria-label="Status pemesanan">
                                            <?php foreach ($daftar_status as $val => $label): ?>
                                                <option value="<?= e($val) ?>" <?= $p['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">Simpan</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="adm-kosong d-none mt-3 mb-0" id="ps-cari-kosong">Tidak ada pemesanan yang cocok dengan kata kunci pencarian.</p>
    <?php endif; ?>
</section>

<!-- Modal Detail Layanan & Pembayaran DP -->
<div class="modal fade" id="modal-detail-pesanan" tabindex="-1" aria-labelledby="ps-modal-judul" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content ps-modal-kotak">
            <div class="modal-header ps-modal-header">
                <div>
                    <div class="label-kecil">Detail pemesanan &amp; pembayaran</div>
                    <h2 id="ps-modal-judul" class="mb-0">Rincian Pesanan <span id="ps-dt-kode">—</span></h2>
                </div>
                <button type="button" class="adm-modal-tutup" data-bs-dismiss="modal" aria-label="Tutup detail pemesanan">&times;</button>
            </div>

            <div class="modal-body ps-modal-body">
                <div class="ps-dt-info-grid">
                    <div class="ps-dt-box">
                        <span class="ps-dt-label">Pelanggan</span>
                        <strong id="ps-dt-nama">—</strong>
                        <small id="ps-dt-wa">—</small>
                    </div>
                    <div class="ps-dt-box">
                        <span class="ps-dt-label">Tanggal acara</span>
                        <strong id="ps-dt-tanggal">—</strong>
                        <small id="ps-dt-lokasi"></small>
                    </div>
                    <div class="ps-dt-box">
                        <span class="ps-dt-label">Status saat ini</span>
                        <span class="badge rounded-pill lp-badge align-self-start mt-1" id="ps-dt-status-badge">—</span>
                    </div>
                </div>

                <div class="ps-dt-catatan d-none" id="ps-dt-catatan-box">
                    <strong>Catatan pelanggan:</strong> <span id="ps-dt-catatan"></span>
                </div>

                <!-- Rincian layanan -->
                <div class="ps-dt-bagian">
                    <h3>Rincian layanan yang dipesan</h3>
                    <div class="ps-dt-tabel-bungkus">
                        <table class="table table-sm mb-0 ps-dt-tabel">
                            <thead>
                                <tr>
                                    <th>Layanan</th>
                                    <th>Kategori</th>
                                    <th class="text-end">Harga</th>
                                </tr>
                            </thead>
                            <tbody id="ps-dt-rincian-body"></tbody>
                            <tfoot>
                                <tr class="ps-dt-total-row">
                                    <td colspan="2">Total harga layanan (otomatis)</td>
                                    <td class="text-end" id="ps-dt-total-auto">Rp 0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="ps-dt-catatan-harga d-none mb-0" id="ps-dt-harga-note">
                        * Ada layanan tanpa harga tetap (konsultasi). Masukkan total kesepakatan di formulir pembayaran di bawah.
                    </p>
                </div>

                <!-- Form simpan kesepakatan harga & pembayaran DP -->
                <form method="post" action="<?= e($action_pesanan) ?>" class="ps-dt-kalkulator" id="ps-form-pembayaran">
                    <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                    <input type="hidden" name="aksi" value="simpan_pembayaran">
                    <input type="hidden" name="id_pemesanan" id="ps-bayar-id-input" value="">

                    <div class="ps-dt-kalk-kepala">
                        <div>
                            <h3>Kesepakatan harga &amp; catat DP</h3>
                            <p class="mb-0">DP diterima langsung oleh pemilik (bukan pembayaran online). Isi nominal dan tanggal terima DP, lalu klik Simpan.</p>
                        </div>
                        <button type="button" class="ps-btn-reset-harga" id="ps-btn-samakan-katalog">Samakan dengan total katalog</button>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="ps-input-deal" class="form-label ps-kalk-label">Harga kesepakatan (Rp)</label>
                            <input type="number" class="form-control" id="ps-input-deal" name="harga_kesepakatan" min="0" step="1" inputmode="numeric" placeholder="0">
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="ps-input-dp" class="form-label ps-kalk-label mb-0">Nominal DP diterima (Rp)</label>
                                <div class="ps-dp-cepat">
                                    <button type="button" class="ps-dp-chip" data-persen="30">30%</button>
                                    <button type="button" class="ps-dp-chip" data-persen="50">50%</button>
                                    <button type="button" class="ps-dp-chip" data-persen="100">Lunas</button>
                                </div>
                            </div>
                            <input type="number" class="form-control" id="ps-input-dp" name="dp_nominal" min="0" step="1" inputmode="numeric" placeholder="0">
                        </div>
                        <div class="col-md-5">
                            <label for="ps-input-dp-tanggal" class="form-label ps-kalk-label">Tanggal DP diterima</label>
                            <input type="date" class="form-control form-control-sm" id="ps-input-dp-tanggal" name="dp_tanggal" value="">
                        </div>
                        <div class="col-md-7">
                            <label for="ps-input-catatan-bayar" class="form-label ps-kalk-label">Catatan DP (opsional)</label>
                            <input type="text" class="form-control form-control-sm" id="ps-input-catatan-bayar" name="dp_catatan" maxlength="255" placeholder="Contoh: Tunai di studio / Transfer BRI">
                        </div>
                    </div>

                    <div class="ps-dt-hasil-baris">
                        <div class="ps-dt-hasil-item">
                            <span>Selisih dari katalog</span>
                            <strong id="ps-hasil-selisih">Rp 0</strong>
                        </div>
                        <div class="ps-dt-hasil-item utama">
                            <span>Sisa pelunasan</span>
                            <strong id="ps-hasil-sisa">Rp 0</strong>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                        <a href="#" class="btn rounded-pill rk-btn-wa ps-dt-wa-btn d-none" id="ps-dt-wa-link" target="_blank" rel="noopener">
                            Kirim rincian ke WhatsApp
                        </a>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold ms-auto">Simpan pembayaran &amp; DP</button>
                    </div>
                </form>
            </div>

            <div class="modal-footer ps-modal-footer">
                <span class="ps-sub-kecil">Perbarui status pesanan:</span>
                <form method="post" action="<?= e($action_pesanan) ?>" class="d-flex flex-wrap gap-2 align-items-center ms-auto">
                    <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                    <input type="hidden" name="aksi" value="ubah_status">
                    <input type="hidden" name="id_pemesanan" id="ps-dt-id-input" value="">
                    <select name="status" id="ps-dt-status-select" class="form-select form-select-sm w-auto" aria-label="Ubah status pesanan">
                        <?php foreach ($daftar_status as $val => $label): ?>
                            <option value="<?= e($val) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">Simpan status</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var detailMap = <?= json_encode($peta_detail_json, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    var formatRupiah = function (angka) {
        var val = Math.round(Number(angka) || 0);
        return 'Rp ' + val.toLocaleString('id-ID');
    };

    // Pencarian cepat di tabel pemesanan
    var inputCari = document.getElementById('ps-cari-input');
    var barisTabel = document.querySelectorAll('#ps-tabel tbody .ps-baris');
    var infoKosong = document.getElementById('ps-cari-kosong');

    if (inputCari && barisTabel.length > 0) {
        inputCari.addEventListener('input', function () {
            var q = inputCari.value.trim().toLowerCase();
            var tampil = 0;
            barisTabel.forEach(function (tr) {
                var sumber = tr.getAttribute('data-cari') || '';
                var cocok = q === '' || sumber.indexOf(q) !== -1;
                tr.classList.toggle('d-none', !cocok);
                if (cocok) tampil++;
            });
            if (infoKosong) {
                infoKosong.classList.toggle('d-none', tampil > 0);
            }
        });
    }

    // Modal detail & pembayaran DP
    var aktifDetail = null;
    var elKode = document.getElementById('ps-dt-kode');
    var elNama = document.getElementById('ps-dt-nama');
    var elWa = document.getElementById('ps-dt-wa');
    var elTanggal = document.getElementById('ps-dt-tanggal');
    var elLokasi = document.getElementById('ps-dt-lokasi');
    var elBadge = document.getElementById('ps-dt-status-badge');
    var elCatatanBox = document.getElementById('ps-dt-catatan-box');
    var elCatatan = document.getElementById('ps-dt-catatan');
    var elRincianBody = document.getElementById('ps-dt-rincian-body');
    var elTotalAuto = document.getElementById('ps-dt-total-auto');
    var elHargaNote = document.getElementById('ps-dt-harga-note');
    var inputDeal = document.getElementById('ps-input-deal');
    var inputDp = document.getElementById('ps-input-dp');
    var inputDpTanggal = document.getElementById('ps-input-dp-tanggal');
    var inputCatatanBayar = document.getElementById('ps-input-catatan-bayar');
    var elSelisih = document.getElementById('ps-hasil-selisih');
    var elSisa = document.getElementById('ps-hasil-sisa');
    var elWaLink = document.getElementById('ps-dt-wa-link');
    var elIdInput = document.getElementById('ps-dt-id-input');
    var elBayarIdInput = document.getElementById('ps-bayar-id-input');
    var elStatusSelect = document.getElementById('ps-dt-status-select');
    var btnSamakan = document.getElementById('ps-btn-samakan-katalog');

    var perbaruiKalkulator = function () {
        if (!aktifDetail) return;
        var katalogTotal = Number(aktifDetail.total_auto) || 0;
        var dealVal = Number(inputDeal ? inputDeal.value : 0) || 0;
        var dpVal = Number(inputDp ? inputDp.value : 0) || 0;

        var selisih = dealVal - katalogTotal;
        var sisa = Math.max(0, dealVal - dpVal);

        if (elSelisih) {
            if (selisih === 0) {
                elSelisih.textContent = 'Sesuai katalog';
                elSelisih.className = '';
            } else if (selisih < 0) {
                elSelisih.textContent = '- ' + formatRupiah(Math.abs(selisih)) + ' (diskon)';
                elSelisih.className = 'text-success';
            } else {
                elSelisih.textContent = '+ ' + formatRupiah(selisih) + ' (tambahan)';
                elSelisih.className = 'text-warning-emphasis';
            }
        }
        if (elSisa) {
            elSisa.textContent = formatRupiah(sisa);
        }

        if (elWaLink && aktifDetail.wa_nomor_62) {
            var daftarLayanan = (aktifDetail.rincian || []).map(function (r) {
                return '- ' + r.nama_layanan + ' (' + r.harga_teks + ')';
            }).join('\n');

            var pesanWa = 'Halo ' + aktifDetail.nama_lengkap + ', berikut rincian pesanan Anda di Restikey Pelaminan (' +
                aktifDetail.kode_booking + ') untuk acara tanggal ' + aktifDetail.tanggal_teks + ':\n' +
                (daftarLayanan !== '' ? daftarLayanan + '\n' : '') +
                'Harga kesepakatan: ' + formatRupiah(dealVal) + '\n' +
                (dpVal > 0 ? 'DP dibayar: ' + formatRupiah(dpVal) + '\nSisa pelunasan: ' + formatRupiah(sisa) + '\n' : '') +
                'Mohon konfirmasinya jika sudah sesuai.';

            elWaLink.href = 'https://wa.me/' + encodeURIComponent(aktifDetail.wa_nomor_62) + '?text=' + encodeURIComponent(pesanWa);
        }
    };

    var bukaDetail = function (idPesanan) {
        var data = detailMap[idPesanan];
        if (!data) return;
        aktifDetail = data;

        if (elKode) elKode.textContent = data.kode_booking;
        if (elNama) elNama.textContent = data.nama_lengkap;
        if (elWa) elWa.textContent = data.no_whatsapp !== '' ? data.no_whatsapp : 'Nomor WhatsApp tidak tersedia';
        if (elTanggal) elTanggal.textContent = data.tanggal_teks;
        if (elLokasi) elLokasi.textContent = data.lokasi_acara !== '' ? data.lokasi_acara : '';

        if (elBadge) {
            var kelasBadgeJs = data.status === 'ditolak' ? 'dibatalkan' : data.status;
            elBadge.textContent = data.status_label;
            elBadge.className = 'badge rounded-pill lp-badge align-self-start mt-1 ' + kelasBadgeJs;
        }

        if (elCatatanBox && elCatatan) {
            if (data.catatan !== '') {
                elCatatan.textContent = data.catatan;
                elCatatanBox.classList.remove('d-none');
            } else {
                elCatatanBox.classList.add('d-none');
            }
        }

        if (elRincianBody) {
            elRincianBody.innerHTML = '';
            if (!data.rincian || data.rincian.length === 0) {
                var trKosong = document.createElement('tr');
                var tdKosong = document.createElement('td');
                tdKosong.colSpan = 3;
                tdKosong.className = 'text-muted';
                tdKosong.textContent = 'Belum ada rincian item layanan pada tabel detail_pemesanan.';
                trKosong.appendChild(tdKosong);
                elRincianBody.appendChild(trKosong);
            } else {
                data.rincian.forEach(function (it) {
                    var tr = document.createElement('tr');

                    var tdNama = document.createElement('td');
                    tdNama.className = 'fw-semibold';
                    tdNama.textContent = it.nama_layanan;

                    var tdKat = document.createElement('td');
                    var spanKat = document.createElement('span');
                    spanKat.className = 'ps-kat-pill';
                    spanKat.textContent = it.nama_kategori;
                    tdKat.appendChild(spanKat);

                    var tdHarga = document.createElement('td');
                    tdHarga.className = 'text-end fw-semibold';
                    tdHarga.textContent = it.harga_teks;

                    tr.appendChild(tdNama);
                    tr.appendChild(tdKat);
                    tr.appendChild(tdHarga);
                    elRincianBody.appendChild(tr);
                });
            }
        }

        if (elTotalAuto) elTotalAuto.textContent = data.total_auto_teks;
        if (elHargaNote) elHargaNote.classList.toggle('d-none', !data.ada_harga_kosong);

        if (inputDeal) {
            if (data.harga_kesepakatan !== null && data.harga_kesepakatan !== '') {
                inputDeal.value = String(Math.round(Number(data.harga_kesepakatan)));
            } else {
                inputDeal.value = data.total_auto > 0 ? String(Math.round(data.total_auto)) : '';
            }
        }
        if (inputDp) {
            inputDp.value = Number(data.dp_nominal) > 0 ? String(Math.round(Number(data.dp_nominal))) : '';
        }
        if (inputDpTanggal) {
            inputDpTanggal.value = data.dp_tanggal || '';
        }
        if (inputCatatanBayar) {
            inputCatatanBayar.value = data.dp_catatan || '';
        }

        if (elIdInput) elIdInput.value = String(data.id_pemesanan);
        if (elBayarIdInput) elBayarIdInput.value = String(data.id_pemesanan);
        if (elStatusSelect) elStatusSelect.value = data.status;

        if (elWaLink) {
            elWaLink.classList.toggle('d-none', !data.wa_nomor_62);
        }

        perbaruiKalkulator();
    };

    document.querySelectorAll('.ps-btn-detail').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-id-pemesanan');
            if (id) bukaDetail(id);
        });
    });

    if (inputDeal) inputDeal.addEventListener('input', perbaruiKalkulator);
    if (inputDp) inputDp.addEventListener('input', perbaruiKalkulator);

    if (btnSamakan) {
        btnSamakan.addEventListener('click', function () {
            if (!aktifDetail || !inputDeal) return;
            inputDeal.value = aktifDetail.total_auto > 0 ? String(Math.round(aktifDetail.total_auto)) : '0';
            perbaruiKalkulator();
        });
    }

    document.querySelectorAll('.ps-dp-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (!inputDeal || !inputDp) return;
            var pct = Number(chip.getAttribute('data-persen') || 0);
            var dealVal = Number(inputDeal.value || 0);
            inputDp.value = String(Math.round((dealVal * pct) / 100));
            perbaruiKalkulator();
        });
    });
})();
</script>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
