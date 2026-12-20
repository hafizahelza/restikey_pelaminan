<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'laporan';
$judul_halaman = 'Laporan Pemesanan | Panel Pemilik Restikey Pelaminan';

$nama_bulan = [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];

$daftar_status = [
    'menunggu'     => 'Menunggu konfirmasi',
    'dikonfirmasi' => 'Dikonfirmasi',
    'ditolak'      => 'Ditolak',
    'selesai'      => 'Selesai',
    'dibatalkan'   => 'Dibatalkan',
];

/**
 * Memastikan format tanggal YYYY-MM-DD valid.
 */
$validasi_tanggal = static function (string $nilai): string {
    $nilai = trim($nilai);
    if ($nilai === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
        return '';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $nilai);
    return ($dt && $dt->format('Y-m-d') === $nilai) ? $nilai : '';
};

$tgl_mulai     = $validasi_tanggal((string)($_GET['tgl_mulai'] ?? ''));
$tgl_selesai   = $validasi_tanggal((string)($_GET['tgl_selesai'] ?? ''));
$filter_status = trim((string)($_GET['status'] ?? ''));
if (!array_key_exists($filter_status, $daftar_status)) {
    $filter_status = '';
}
$kata_cari = trim((string)($_GET['q'] ?? ''));
$ekspor    = trim((string)($_GET['ekspor'] ?? ''));

// Jika tanggal mulai lebih besar dari tanggal selesai, tukar agar tetap valid
if ($tgl_mulai !== '' && $tgl_selesai !== '' && $tgl_mulai > $tgl_selesai) {
    [$tgl_mulai, $tgl_selesai] = [$tgl_selesai, $tgl_mulai];
}

$ringkasan = [
    'total'        => 0,
    'menunggu'     => 0,
    'dikonfirmasi' => 0,
    'selesai'      => 0,
];
$daftar_pesanan = [];
$pesan_db_error = '';

try {
    $cek_pemesanan = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
    if ($cek_pemesanan && $cek_pemesanan->num_rows > 0) {
        $where  = [];
        $types  = '';
        $params = [];

        if ($tgl_mulai !== '') {
            $where[]  = 'p.tanggal_acara >= ?';
            $types   .= 's';
            $params[] = $tgl_mulai;
        }
        if ($tgl_selesai !== '') {
            $where[]  = 'p.tanggal_acara <= ?';
            $types   .= 's';
            $params[] = $tgl_selesai;
        }
        if ($filter_status !== '') {
            $where[]  = 'p.status = ?';
            $types   .= 's';
            $params[] = $filter_status;
        }

        $sql_where = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        // Statistik ringkasan sesuai filter aktif
        $sql_stat = "SELECT COUNT(*) AS total,
                            SUM(CASE WHEN p.status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                            SUM(CASE WHEN p.status = 'dikonfirmasi' THEN 1 ELSE 0 END) AS dikonfirmasi,
                            SUM(CASE WHEN p.status = 'selesai' THEN 1 ELSE 0 END) AS selesai
                       FROM pemesanan p
                       $sql_where";

        $stmt_stat = $koneksi->prepare($sql_stat);
        if ($types !== '') {
            $stmt_stat->bind_param($types, ...$params);
        }
        $stmt_stat->execute();
        $stat_row = $stmt_stat->get_result()->fetch_assoc();
        $stmt_stat->close();

        if ($stat_row) {
            $ringkasan = [
                'total'        => (int)($stat_row['total'] ?? 0),
                'menunggu'     => (int)($stat_row['menunggu'] ?? 0),
                'dikonfirmasi' => (int)($stat_row['dikonfirmasi'] ?? 0),
                'selesai'      => (int)($stat_row['selesai'] ?? 0),
            ];
        }

        // Deteksi kolom DP dan nama_pemesan jika tersedia pada tabel pemesanan
        $kol_lp = [];
        $res_kol_lp = $koneksi->query("SHOW COLUMNS FROM pemesanan");
        while ($kl = $res_kol_lp->fetch_assoc()) {
            $kol_lp[$kl['Field']] = true;
        }
        $ada_dp_nominal   = isset($kol_lp['dp_nominal']);
        $ada_dp_tanggal   = isset($kol_lp['dp_tanggal']);
        $ada_nama_pemesan = isset($kol_lp['nama_pemesan']);

        $sel_dp_lp     = $ada_dp_nominal ? 'p.dp_nominal AS dp_tampil' : '0 AS dp_tampil';
        $sel_dp_tgl_lp = $ada_dp_tanggal ? 'p.dp_tanggal' : 'NULL AS dp_tanggal';
        $sel_nama_p    = $ada_nama_pemesan ? 'p.nama_pemesan' : 'NULL AS nama_pemesan';
        $grp_dp_lp = '';
        if ($ada_dp_nominal) {
            $grp_dp_lp .= ', p.dp_nominal';
        }
        if ($ada_dp_tanggal) {
            $grp_dp_lp .= ', p.dp_tanggal';
        }
        if ($ada_nama_pemesan) {
            $grp_dp_lp .= ', p.nama_pemesan';
        }

        // Ambil daftar pemesanan beserta total perkiraan nilai layanan dan DP
        $sql_list = "SELECT p.id_pemesanan, p.kode_booking, p.tanggal_acara, p.status,
                            {$sel_nama_p}, {$sel_dp_lp}, {$sel_dp_tgl_lp},
                            pl.nama_lengkap, pl.no_whatsapp,
                            GROUP_CONCAT(DISTINCT l.nama_layanan ORDER BY l.id_layanan SEPARATOR ', ') AS layanan_teks,
                            SUM(CASE WHEN l.harga IS NOT NULL AND l.harga > 0 THEN l.harga ELSE 0 END) AS perkiraan_nilai,
                            COUNT(CASE WHEN l.harga IS NOT NULL AND l.harga > 0 THEN 1 END) AS jml_berharga
                       FROM pemesanan p
                       LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                       LEFT JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
                       LEFT JOIN layanan l ON l.id_layanan = dp.id_layanan
                       $sql_where
                      GROUP BY p.id_pemesanan, p.kode_booking, p.tanggal_acara, p.status, pl.nama_lengkap, pl.no_whatsapp{$grp_dp_lp}
                      ORDER BY p.tanggal_acara ASC, p.id_pemesanan ASC";

        $stmt_list = $koneksi->prepare($sql_list);
        if ($types !== '') {
            $stmt_list->bind_param($types, ...$params);
        }
        $stmt_list->execute();
        $baris_list = $stmt_list->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_list->close();

        foreach ($baris_list as $r) {
            $tgl_iso  = (string)($r['tanggal_acara'] ?? '');
            $tgl_teks = '-';
            if ($tgl_iso !== '') {
                $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tgl_iso);
                if ($dt) {
                    $bln_i    = (int)$dt->format('n');
                    $tgl_teks = $dt->format('j') . ' ' . ($nama_bulan[$bln_i] ?? $dt->format('F')) . ' ' . $dt->format('Y');
                } else {
                    $tgl_teks = $tgl_iso;
                }
            }

            $ada_harga  = ((int)($r['jml_berharga'] ?? 0)) > 0;
            $nilai_num  = $ada_harga ? (float)$r['perkiraan_nilai'] : 0.0;
            $nilai_teks = $ada_harga ? ('Rp ' . number_format($nilai_num, 0, ',', '.')) : '-';

            $dp_num  = (float)($r['dp_tampil'] ?? 0);
            $dp_teks = $dp_num > 0 ? ('Rp ' . number_format($dp_num, 0, ',', '.')) : '-';
            $dp_tgl  = !empty($r['dp_tanggal']) ? (string)$r['dp_tanggal'] : '';

            $nama_tampil = trim((string)($r['nama_pemesan'] ?? ''));
            if ($nama_tampil === '') {
                $nama_tampil = (string)($r['nama_lengkap'] ?? '');
            }

            $status_kode  = (string)($r['status'] ?? 'menunggu');
            $status_label = $daftar_status[$status_kode] ?? ucfirst($status_kode);

            $item = [
                'kode'         => (string)($r['kode_booking'] ?: '-'),
                'pelanggan'    => $nama_tampil !== '' ? $nama_tampil : '-',
                'whatsapp'     => (string)($r['no_whatsapp'] ?? ''),
                'layanan'      => (string)($r['layanan_teks'] ?: '-'),
                'tanggal_iso'  => $tgl_iso,
                'tanggal'      => $tgl_teks,
                'nilai_angka'  => $ada_harga ? (int)$nilai_num : -1,
                'nilai_teks'   => $nilai_teks,
                'dp_angka'     => (int)$dp_num,
                'dp_teks'      => $dp_teks,
                'dp_tanggal'   => $dp_tgl,
                'status_kode'  => $status_kode,
                'status_label' => $status_label,
            ];

            // Terapkan kata kunci pencarian (termasuk untuk mode ekspor Excel)
            if ($kata_cari !== '') {
                $gabung = strtolower(
                    $item['kode'] . ' ' . $item['pelanggan'] . ' ' . $item['whatsapp'] . ' ' . $item['layanan'] . ' ' . $item['status_label']
                );
                if (strpos($gabung, strtolower($kata_cari)) === false) {
                    continue;
                }
            }

            $daftar_pesanan[] = $item;
        }
    }
} catch (mysqli_sql_exception $e) {
    $pesan_db_error = 'Gagal memuat data laporan pemesanan dari database.';
}

// Tangani ekspor Excel
if ($ekspor === 'excel') {
    $nama_file = 'laporan-pemesanan-' . date('Ymd-His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nama_file . '"');

    echo "\xEF\xBB\xBF";
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>';
    echo 'table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:12px;}';
    echo 'th,td{border:1px solid #d8ccc4;padding:8px 10px;text-align:left;vertical-align:top;}';
    echo 'th{background:#9A702C;color:#ffffff;font-weight:bold;}';
    echo '</style></head><body>';
    echo '<h3>Laporan Pemesanan - Restikey Pelaminan</h3>';
    echo '<table><thead><tr>';
    echo '<th>No</th><th>Kode booking</th><th>Nama pelanggan</th><th>No. WhatsApp</th><th>Layanan</th><th>Tanggal acara</th><th>Perkiraan nilai</th><th>DP</th><th>Status</th>';
    echo '</tr></thead><tbody>';

    foreach ($daftar_pesanan as $idx => $row) {
        echo '<tr>';
        echo '<td>' . ($idx + 1) . '</td>';
        echo '<td>' . e($row['kode']) . '</td>';
        echo '<td>' . e($row['pelanggan']) . '</td>';
        echo '<td style="mso-number-format:\'\\@\';">' . e($row['whatsapp']) . '</td>';
        echo '<td>' . e($row['layanan']) . '</td>';
        echo '<td>' . e($row['tanggal']) . '</td>';
        echo '<td>' . e($row['nilai_teks']) . '</td>';
        echo '<td>' . e($row['dp_teks']) . '</td>';
        echo '<td>' . e($row['status_label']) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></body></html>';
    exit;
}

date_default_timezone_set('Asia/Jakarta');
include __DIR__ . '/includes/layout_atas.php';
?>

<style>
@page { size: A4 landscape; margin: 0; }
.lp-cetak-info { display: none; }
@media print {
    .adm-main { padding: 12mm 14mm !important; }
    .lp-cetak-info { display: block; font-size: 12px; color: #6b5a5e; margin-top: 4px; margin-bottom: 0; }
}
</style>

<div class="lp-kepala">
    <div>
        <div class="label-kecil">Rekap laporan</div>
        <h1>Laporan pemesanan</h1>
        <p class="lp-cetak-info">Restikey Pelaminan &middot; Dicetak <?= e(date('d-m-Y H:i')) ?> WIB</p>
    </div>
</div>

<?php if ($pesan_db_error !== ''): ?>
    <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_db_error) ?></div>
<?php endif; ?>

<section class="row g-3 mb-4" aria-label="Ringkasan jumlah pemesanan">
    <div class="col-sm-6 col-xl-3">
        <article class="card h-100 lp-stat-kartu">
            <span class="lp-stat-label">Total pemesanan</span>
            <strong class="lp-stat-angka lp-warna-anggur"><?= $ringkasan['total'] ?></strong>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card h-100 lp-stat-kartu">
            <span class="lp-stat-label">Menunggu konfirmasi</span>
            <strong class="lp-stat-angka lp-warna-anggur"><?= $ringkasan['menunggu'] ?></strong>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card h-100 lp-stat-kartu">
            <span class="lp-stat-label">Dikonfirmasi</span>
            <strong class="lp-stat-angka lp-warna-anggur"><?= $ringkasan['dikonfirmasi'] ?></strong>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card h-100 lp-stat-kartu">
            <span class="lp-stat-label">Selesai</span>
            <strong class="lp-stat-angka lp-warna-anggur"><?= $ringkasan['selesai'] ?></strong>
        </article>
    </div>
</section>

<section class="card lp-filter-kartu" aria-label="Filter laporan pemesanan">
    <h2 class="lp-filter-judul">Semua pemesanan</h2>
    <form method="get" action="laporan.php" class="row g-3 align-items-end" id="lp-filter-form">
        <div class="col-md-4 col-lg lp-filter-grup">
            <label for="lp-tgl-mulai" class="form-label mb-0">Tanggal acara mulai</label>
            <input type="date" class="form-control" id="lp-tgl-mulai" name="tgl_mulai" value="<?= e($tgl_mulai) ?>">
        </div>

        <div class="col-md-4 col-lg lp-filter-grup">
            <label for="lp-tgl-selesai" class="form-label mb-0">Tanggal acara selesai</label>
            <input type="date" class="form-control" id="lp-tgl-selesai" name="tgl_selesai" value="<?= e($tgl_selesai) ?>">
        </div>

        <div class="col-md-4 col-lg lp-filter-grup">
            <label for="lp-status" class="form-label mb-0">Status</label>
            <select id="lp-status" name="status" class="form-select">
                <option value="">Semua</option>
                <?php foreach ($daftar_status as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $filter_status === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-lg-auto">
            <button type="submit" class="btn btn-primary rounded-pill lp-btn-lihat">Lihat</button>
        </div>
    </form>
</section>

<section class="card lp-tabel-kartu">
    <div class="lp-toolbar">
        <div class="lp-tampil-grup">
            <label for="lp-per-halaman">Tampilkan</label>
            <select id="lp-per-halaman" class="form-select form-select-sm w-auto">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="semua">Semua</option>
            </select>
            <span>data</span>
        </div>

        <div class="lp-ekspor-grup" role="group" aria-label="Ekspor dan cetak laporan">
            <button type="button" class="btn btn-sm lp-btn-ekspor lp-btn-pdf" onclick="window.print()">PDF</button>
            <button type="button" class="btn btn-sm lp-btn-ekspor lp-btn-excel" data-ekspor="excel">Excel</button>
            <button type="button" class="btn btn-sm lp-btn-ekspor lp-btn-cetak" onclick="window.print()">Cetak</button>
        </div>

        <div class="lp-cari-grup">
            <label for="lp-cari">Cari</label>
            <input type="search" id="lp-cari" class="form-control form-control-sm" value="<?= e($kata_cari) ?>" placeholder="Nama, kode, layanan">
        </div>
    </div>

    <?php if (empty($daftar_pesanan)): ?>
        <p class="adm-kosong">Belum ada pemesanan yang sesuai dengan filter yang dipilih.</p>
    <?php else: ?>
        <div class="table-responsive adm-tabel-bungkus">
            <table class="table align-middle mb-0 lp-tabel" id="lp-tabel-data">
                <thead>
                    <tr>
                        <th class="lp-kol-no">No</th>
                        <th class="lp-th-sort" data-sort="kode">
                            <button type="button" class="lp-sort-btn">Kode booking <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="pelanggan">
                            <button type="button" class="lp-sort-btn">Nama pelanggan <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="layanan">
                            <button type="button" class="lp-sort-btn">Layanan <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="tanggal">
                            <button type="button" class="lp-sort-btn">Tanggal acara <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="nilai">
                            <button type="button" class="lp-sort-btn">Perkiraan nilai <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="dp">
                            <button type="button" class="lp-sort-btn">DP <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                        <th class="lp-th-sort" data-sort="status">
                            <button type="button" class="lp-sort-btn">Status <span class="lp-sort-ikon" aria-hidden="true">&#8597;</span></button>
                        </th>
                    </tr>
                </thead>
                <tbody id="lp-tbody">
                    <?php foreach ($daftar_pesanan as $i => $row): ?>
                        <tr
                            data-kode="<?= e(strtolower($row['kode'])) ?>"
                            data-pelanggan="<?= e(strtolower($row['pelanggan'])) ?>"
                            data-layanan="<?= e(strtolower($row['layanan'])) ?>"
                            data-tanggal="<?= e($row['tanggal_iso']) ?>"
                            data-nilai="<?= (int)$row['nilai_angka'] ?>"
                            data-dp="<?= (int)$row['dp_angka'] ?>"
                            data-status="<?= e(strtolower($row['status_label'])) ?>"
                            data-cari="<?= e(strtolower($row['kode'] . ' ' . $row['pelanggan'] . ' ' . $row['whatsapp'] . ' ' . $row['layanan'] . ' ' . $row['status_label'])) ?>"
                        >
                            <td class="lp-sel-no"><?= $i + 1 ?></td>
                            <td class="lp-sel-kode"><?= e($row['kode']) ?></td>
                            <td>
                                <div class="lp-sel-pelanggan">
                                    <strong><?= e($row['pelanggan']) ?></strong>
                                    <?php if ($row['whatsapp'] !== ''): ?>
                                        <small class="lp-wa-sub"><?= e($row['whatsapp']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= e($row['layanan']) ?></td>
                            <td class="lp-sel-tanggal"><?= e($row['tanggal']) ?></td>
                            <td class="lp-sel-nilai"><?= e($row['nilai_teks']) ?></td>
                            <td class="lp-sel-nilai">
                                <?= e($row['dp_teks']) ?>
                                <?php if (!empty($row['dp_tanggal'])): ?>
                                    <div class="lp-wa-sub"><?= e($row['dp_tanggal']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $kelas_badge_lp = $row['status_kode'] === 'ditolak' ? 'dibatalkan' : $row['status_kode']; ?>
                                <span class="lp-badge <?= e($kelas_badge_lp) ?>">
                                    <?= e($row['status_label']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="adm-kosong" id="lp-kosong-cari" hidden>Tidak ada data yang cocok dengan kata kunci pencarian.</p>

        <div class="lp-bawah-info">
            <div class="lp-info-data" id="lp-info-data">
                Menampilkan 1 sampai <?= count($daftar_pesanan) ?> dari <?= count($daftar_pesanan) ?> data
            </div>
            <div class="lp-paginasi" id="lp-paginasi">
                <button type="button" class="lp-hal-btn" id="lp-hal-prev" disabled>Sebelumnya</button>
                <span class="lp-hal-teks" id="lp-hal-teks">1 / 1</span>
                <button type="button" class="lp-hal-btn" id="lp-hal-next" disabled>Berikutnya</button>
            </div>
        </div>
    <?php endif; ?>

    <p class="lp-catatan">
        Perkiraan nilai adalah jumlah harga layanan yang dipilih. Layanan tanpa harga tidak dihitung, karena harganya disepakati langsung dengan pemilik. Tombol PDF membuka jendela cetak. Pilih "Simpan sebagai PDF" sebagai printer. Jika alamat halaman masih muncul di hasil cetak, matikan opsi Headers and footers di jendela cetak.
    </p>
</section>

<script>
(function () {
    var tbody = document.getElementById('lp-tbody');
    var inputCari = document.getElementById('lp-cari');
    var selectLimit = document.getElementById('lp-per-halaman');
    var infoData = document.getElementById('lp-info-data');
    var kosongCari = document.getElementById('lp-kosong-cari');
    var paginasi = document.getElementById('lp-paginasi');
    var btnPrev = document.getElementById('lp-hal-prev');
    var btnNext = document.getElementById('lp-hal-next');
    var halTeks = document.getElementById('lp-hal-teks');
    var sortHeaders = document.querySelectorAll('.lp-th-sort');
    var btnEkspor = document.querySelectorAll('[data-ekspor]');

    // Tangani tombol ekspor Excel sambil menyertakan filter tanggal, status, dan pencarian
    btnEkspor.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var jenis = btn.getAttribute('data-ekspor');
            var params = new URLSearchParams();
            var tglMulai = document.getElementById('lp-tgl-mulai');
            var tglSelesai = document.getElementById('lp-tgl-selesai');
            var status = document.getElementById('lp-status');

            if (tglMulai && tglMulai.value) params.set('tgl_mulai', tglMulai.value);
            if (tglSelesai && tglSelesai.value) params.set('tgl_selesai', tglSelesai.value);
            if (status && status.value) params.set('status', status.value);
            if (inputCari && inputCari.value.trim()) params.set('q', inputCari.value.trim());
            params.set('ekspor', jenis);

            window.location.href = 'laporan.php?' + params.toString();
        });
    });

    if (!tbody) return;

    var semuaBaris = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
    var halamanAktif = 1;
    var kolomSort = '';
    var arahSort = 'asc';

    function renderTabel() {
        var q = inputCari ? inputCari.value.trim().toLowerCase() : '';
        var limitVal = selectLimit ? selectLimit.value : '10';
        var perHal = limitVal === 'semua' ? semuaBaris.length : Math.max(1, parseInt(limitVal, 10) || 10);

        // Urutkan jika header kolom dipilih
        var barisTerurut = semuaBaris.slice();
        if (kolomSort !== '') {
            barisTerurut.sort(function (a, b) {
                var va = a.getAttribute('data-' + kolomSort) || '';
                var vb = b.getAttribute('data-' + kolomSort) || '';
                var hasil = 0;

                if (kolomSort === 'nilai' || kolomSort === 'dp') {
                    hasil = (parseInt(va, 10) || 0) - (parseInt(vb, 10) || 0);
                } else {
                    hasil = va.localeCompare(vb, 'id');
                }
                return arahSort === 'asc' ? hasil : -hasil;
            });
            barisTerurut.forEach(function (tr) { tbody.appendChild(tr); });
        }

        // Saring berdasarkan kata kunci pencarian
        var barisCocok = [];
        barisTerurut.forEach(function (tr) {
            var teks = tr.getAttribute('data-cari') || '';
            var cocok = (q === '' || teks.indexOf(q) !== -1);
            tr.classList.toggle('lp-sembunyi-cari', !cocok);
            if (cocok) {
                barisCocok.push(tr);
            } else {
                tr.classList.remove('lp-sembunyi-hal');
            }
        });

        var totalCocok = barisCocok.length;
        var totalHal = Math.max(1, Math.ceil(totalCocok / perHal));
        if (halamanAktif > totalHal) halamanAktif = totalHal;

        var mulaiIdx = (halamanAktif - 1) * perHal;
        var akhirIdx = Math.min(mulaiIdx + perHal, totalCocok);

        barisCocok.forEach(function (tr, idx) {
            var selNo = tr.querySelector('.lp-sel-no');
            if (selNo) selNo.textContent = String(idx + 1);
            var dalamHal = (idx >= mulaiIdx && idx < akhirIdx);
            tr.classList.toggle('lp-sembunyi-hal', !dalamHal);
        });

        if (kosongCari) kosongCari.hidden = totalCocok > 0;
        if (infoData) {
            infoData.textContent = totalCocok === 0
                ? 'Menampilkan 0 data'
                : 'Menampilkan ' + (mulaiIdx + 1) + ' sampai ' + akhirIdx + ' dari ' + totalCocok + ' data';
        }
        if (paginasi) {
            paginasi.hidden = totalHal <= 1;
        }
        if (halTeks) halTeks.textContent = halamanAktif + ' / ' + totalHal;
        if (btnPrev) btnPrev.disabled = halamanAktif <= 1;
        if (btnNext) btnNext.disabled = halamanAktif >= totalHal;
    }

    sortHeaders.forEach(function (th) {
        var btn = th.querySelector('.lp-sort-btn');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var kol = th.getAttribute('data-sort');
            if (kolomSort === kol) {
                arahSort = arahSort === 'asc' ? 'desc' : 'asc';
            } else {
                kolomSort = kol;
                arahSort = 'asc';
            }

            sortHeaders.forEach(function (item) {
                var ikon = item.querySelector('.lp-sort-ikon');
                item.classList.remove('aktif');
                if (ikon) ikon.innerHTML = '&#8597;';
            });
            th.classList.add('aktif');
            var ikonAktif = th.querySelector('.lp-sort-ikon');
            if (ikonAktif) ikonAktif.innerHTML = arahSort === 'asc' ? '&#8593;' : '&#8595;';

            halamanAktif = 1;
            renderTabel();
        });
    });

    if (inputCari) {
        inputCari.addEventListener('input', function () {
            halamanAktif = 1;
            renderTabel();
        });
    }
    if (selectLimit) {
        selectLimit.addEventListener('change', function () {
            halamanAktif = 1;
            renderTabel();
        });
    }
    if (btnPrev) {
        btnPrev.addEventListener('click', function () {
            if (halamanAktif > 1) {
                halamanAktif--;
                renderTabel();
            }
        });
    }
    if (btnNext) {
        btnNext.addEventListener('click', function () {
            halamanAktif++;
            renderTabel();
        });
    }

    renderTabel();
})();
</script>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
