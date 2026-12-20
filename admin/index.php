<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'ringkasan';
$judul_halaman = 'Ringkasan | Panel Pemilik Restikey Pelaminan';
$nama_admin    = $_SESSION['admin_nama'] ?? 'Admin';
$admin_id      = (int)($_SESSION['admin_id'] ?? 0);

// Tangani pembaruan kata sandi pemilik
$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $aksi = (string)($_POST['aksi'] ?? '');

        if ($aksi === 'ubah_sandi') {
            $sandi_lama = (string)($_POST['sandi_lama'] ?? '');
            $sandi_baru = (string)($_POST['sandi_baru'] ?? '');
            $konfirmasi = (string)($_POST['konfirmasi_sandi'] ?? '');

            if ($sandi_lama === '' || $sandi_baru === '' || $konfirmasi === '') {
                $pesan_error = 'Mohon lengkapi seluruh kolom kata sandi.';
            } elseif (strlen($sandi_baru) < 6) {
                $pesan_error = 'Kata sandi baru minimal 6 karakter.';
            } elseif ($sandi_baru !== $konfirmasi) {
                $pesan_error = 'Konfirmasi kata sandi baru tidak cocok.';
            } else {
                try {
                    $stmt = $koneksi->prepare("SELECT password FROM `admin` WHERE id_admin = ? LIMIT 1");
                    $stmt->bind_param('i', $admin_id);
                    $stmt->execute();
                    $akun = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$akun || !password_verify($sandi_lama, $akun['password'])) {
                        $pesan_error = 'Kata sandi saat ini tidak sesuai.';
                    } else {
                        $hash_baru = password_hash($sandi_baru, PASSWORD_DEFAULT);
                        $upd = $koneksi->prepare("UPDATE `admin` SET password = ? WHERE id_admin = ?");
                        $upd->bind_param('si', $hash_baru, $admin_id);
                        $upd->execute();
                        $upd->close();
                        $pesan_sukses = 'Kata sandi admin berhasil diperbarui.';
                    }
                } catch (mysqli_sql_exception $e) {
                    $pesan_error = 'Terjadi kendala saat memperbarui kata sandi.';
                }
            }
        }
    }
}

// Tanggal & sapaan waktu Indonesia
$hari_id = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$bulan_singkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

$sekarang      = new DateTimeImmutable('now');
$hari_ini_iso  = $sekarang->format('Y-m-d');
$teks_tanggal  = strtoupper(
    ($hari_id[(int)$sekarang->format('w')] ?? '') . ', ' .
    $sekarang->format('j') . ' ' .
    ($bulan_id[(int)$sekarang->format('n')] ?? $sekarang->format('F')) . ' ' .
    $sekarang->format('Y')
);

$jam_sekarang = (int)$sekarang->format('G');
if ($jam_sekarang >= 4 && $jam_sekarang <= 10) {
    $sapaan_waktu = 'Selamat pagi';
} elseif ($jam_sekarang >= 11 && $jam_sekarang <= 14) {
    $sapaan_waktu = 'Selamat siang';
} elseif ($jam_sekarang >= 15 && $jam_sekarang <= 17) {
    $sapaan_waktu = 'Selamat sore';
} else {
    $sapaan_waktu = 'Selamat malam';
}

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

$buat_link_wa = static function (?string $nomor, string $nama_pelanggan, string $kode_booking, string $tgl_teks): string {
    $angka = preg_replace('/\D+/', '', (string)$nomor);
    if ($angka === '') {
        return '';
    }
    if (str_starts_with($angka, '0')) {
        $angka = '62' . substr($angka, 1);
    } elseif (str_starts_with($angka, '8')) {
        $angka = '62' . $angka;
    }
    $pesan = "Halo {$nama_pelanggan}, kami dari Restikey Pelaminan ingin mengonfirmasi pemesanan dengan kode {$kode_booking} untuk acara tanggal {$tgl_teks}.";
    return 'https://wa.me/' . $angka . '?text=' . rawurlencode($pesan);
};

// Inisialisasi data ringkasan
$layanan_aktif      = 0;
$jml_acara_bulan    = 0;
$status_ringkas     = [
    'menunggu'     => 0,
    'dikonfirmasi' => 0,
    'selesai'      => 0,
    'dibatalkan'   => 0,
];
$perlu_konfirmasi   = [];
$jadwal_mendatang   = [];
$layanan_populer    = [];
$bulanan_6          = [];
$pesan_db_error     = '';

// Siapkan kerangka 6 bulan terakhir (bulan ke-6 adalah bulan ini)
$awal_bulan_ini_obj = new DateTimeImmutable($sekarang->format('Y-m-01'));
for ($i = 5; $i >= 0; $i--) {
    $bln_obj = $awal_bulan_ini_obj->modify("-{$i} months");
    $ym      = $bln_obj->format('Y-m');
    $bulanan_6[$ym] = [
        'label'        => $bulan_singkat[(int)$bln_obj->format('n')] ?? $bln_obj->format('M'),
        'jumlah'       => 0,
        'is_bulan_ini' => ($i === 0),
    ];
}

try {
    $cek_layanan = $koneksi->query("SHOW TABLES LIKE 'layanan'");
    if ($cek_layanan && $cek_layanan->num_rows > 0) {
        $layanan_aktif = (int)$koneksi->query("SELECT COUNT(*) AS jml FROM layanan WHERE status = 'tersedia'")->fetch_assoc()['jml'];
    }

    $cek_pemesanan = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
    if ($cek_pemesanan && $cek_pemesanan->num_rows > 0) {
        // 1. Hitung per status
        $res_status = $koneksi->query("SELECT status, COUNT(*) AS jml FROM pemesanan GROUP BY status");
        while ($row_st = $res_status->fetch_assoc()) {
            $kunci = (string)($row_st['status'] ?? '');
            if (array_key_exists($kunci, $status_ringkas)) {
                $status_ringkas[$kunci] = (int)$row_st['jml'];
            }
        }

        // 2. Acara bulan ini (tidak termasuk dibatalkan)
        $awal_bln  = $awal_bulan_ini_obj->format('Y-m-d');
        $akhir_bln = $awal_bulan_ini_obj->modify('last day of this month')->format('Y-m-d');
        $stmt_bln  = $koneksi->prepare(
            "SELECT COUNT(*) AS jml
               FROM pemesanan
              WHERE tanggal_acara BETWEEN ? AND ?
                AND status <> 'dibatalkan'"
        );
        $stmt_bln->bind_param('ss', $awal_bln, $akhir_bln);
        $stmt_bln->execute();
        $jml_acara_bulan = (int)($stmt_bln->get_result()->fetch_assoc()['jml'] ?? 0);
        $stmt_bln->close();

        // Deteksi kolom opsional pada tabel pemesanan
        $kolom_tgl_masuk = 'tanggal_acara';
        $res_kol_p       = $koneksi->query("SHOW COLUMNS FROM pemesanan");
        $kolom_ada       = [];
        while ($kol = $res_kol_p->fetch_assoc()) {
            $kolom_ada[] = $kol['Field'];
        }
        $ada_nama_pem = in_array('nama_pemesan', $kolom_ada, true);
        $sel_nama_pem = $ada_nama_pem ? 'p.nama_pemesan' : 'NULL AS nama_pemesan';
        $grp_nama_pem = $ada_nama_pem ? ', p.nama_pemesan' : '';

        // 3. Daftar perlu konfirmasi (status menunggu)
        $perlu_konfirmasi = $koneksi->query(
            "SELECT p.id_pemesanan, p.kode_booking, p.tanggal_acara, {$sel_nama_pem},
                    pl.nama_lengkap, pl.no_whatsapp,
                    GROUP_CONCAT(DISTINCT l.nama_layanan ORDER BY l.id_layanan SEPARATOR ', ') AS layanan_teks
               FROM pemesanan p
               LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
               LEFT JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
               LEFT JOIN layanan l ON l.id_layanan = dp.id_layanan
              WHERE p.status = 'menunggu'
              GROUP BY p.id_pemesanan, p.kode_booking, p.tanggal_acara{$grp_nama_pem}, pl.nama_lengkap, pl.no_whatsapp
              ORDER BY p.tanggal_acara ASC, p.id_pemesanan DESC
              LIMIT 4"
        )->fetch_all(MYSQLI_ASSOC);

        // 4. Pemesanan masuk per bulan (6 bulan terakhir)
        foreach (['dibuat_pada', 'created_at', 'tanggal_pesan', 'tgl_pesan'] as $kandidat_kol) {
            if (in_array($kandidat_kol, $kolom_ada, true)) {
                $kolom_tgl_masuk = $kandidat_kol;
                break;
            }
        }

        $batas_awal_6  = $awal_bulan_ini_obj->modify('-5 months')->format('Y-m-d');
        $batas_akhir_6 = $awal_bulan_ini_obj->modify('last day of this month')->format('Y-m-d') . ' 23:59:59';
        $stmt_6 = $koneksi->prepare(
            "SELECT DATE_FORMAT(`{$kolom_tgl_masuk}`, '%Y-%m') AS ym, COUNT(*) AS jml
               FROM pemesanan
              WHERE `{$kolom_tgl_masuk}` >= ? AND `{$kolom_tgl_masuk}` <= ?
              GROUP BY ym"
        );
        $stmt_6->bind_param('ss', $batas_awal_6, $batas_akhir_6);
        $stmt_6->execute();
        $res_6 = $stmt_6->get_result();
        while ($r6 = $res_6->fetch_assoc()) {
            $ym_key = (string)($r6['ym'] ?? '');
            if (isset($bulanan_6[$ym_key])) {
                $bulanan_6[$ym_key]['jumlah'] = (int)$r6['jml'];
            }
        }
        $stmt_6->close();

        // 5. Layanan paling sering dipesan
        $cek_detail = $koneksi->query("SHOW TABLES LIKE 'detail_pemesanan'");
        if ($cek_detail && $cek_detail->num_rows > 0 && $cek_layanan && $cek_layanan->num_rows > 0) {
            $layanan_populer = $koneksi->query(
                "SELECT l.nama_layanan, COUNT(*) AS jumlah
                   FROM detail_pemesanan dp
                   JOIN layanan l ON l.id_layanan = dp.id_layanan
                   JOIN pemesanan p ON p.id_pemesanan = dp.id_pemesanan
                  WHERE p.status <> 'dibatalkan'
                  GROUP BY l.id_layanan, l.nama_layanan
                  ORDER BY jumlah DESC, l.id_layanan ASC
                  LIMIT 4"
            )->fetch_all(MYSQLI_ASSOC);
        }
    }

    // 6. Jadwal 14 hari ke depan
    $cek_jadwal = $koneksi->query("SHOW TABLES LIKE 'jadwal'");
    if ($cek_jadwal && $cek_jadwal->num_rows > 0) {
        $sel_nama_pem_jdw = !empty($ada_nama_pem) ? 'p.nama_pemesan' : 'NULL AS nama_pemesan';
        $batas_14 = $sekarang->modify('+14 days')->format('Y-m-d');
        $stmt_jdw = $koneksi->prepare(
            "SELECT j.jenis, j.tanggal, j.tanggal_selesai, j.jam, j.keterangan,
                    p.kode_booking, {$sel_nama_pem_jdw}, pl.nama_lengkap AS nama_pelanggan
               FROM jadwal j
               LEFT JOIN pemesanan p ON p.id_pemesanan = j.id_pemesanan
               LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
              WHERE (p.status IS NULL OR p.status <> 'dibatalkan')
                AND j.tanggal <= ?
                AND COALESCE(j.tanggal_selesai, j.tanggal) >= ?
              ORDER BY j.tanggal ASC, j.jam ASC, j.id_jadwal ASC
              LIMIT 5"
        );
        $stmt_jdw->bind_param('ss', $batas_14, $hari_ini_iso);
        $stmt_jdw->execute();
        $jadwal_mendatang = $stmt_jdw->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_jdw->close();
    }
} catch (mysqli_sql_exception $e) {
    $pesan_db_error = 'Sebagian data ringkasan gagal dimuat. Periksa struktur tabel di db_restikey.';
}

$total_status   = array_sum($status_ringkas);
$maks_bulanan   = max(1, max(array_column($bulanan_6, 'jumlah')));
$maks_populer   = !empty($layanan_populer) ? max(1, (int)$layanan_populer[0]['jumlah']) : 1;
$buka_modal_sandi = ($pesan_error !== '');

$peta_jenis_jdw = [
    'pemasangan_pelaminan' => ['kelas' => 'pelaminan', 'label' => 'Pemasangan pelaminan'],
    'keep_makeup'          => ['kelas' => 'makeup',    'label' => 'Keep makeup'],
    'fitting_baju'         => ['kelas' => 'fitting',   'label' => 'Fitting baju'],
    'sewa_baju'            => ['kelas' => 'sewa',      'label' => 'Sewa baju'],
];

$daftar_donut = [
    ['kunci' => 'menunggu',     'label' => 'Menunggu',     'warna' => '#d9b66c'],
    ['kunci' => 'dikonfirmasi', 'label' => 'Dikonfirmasi', 'warna' => '#5c7a62'],
    ['kunci' => 'selesai',      'label' => 'Selesai',      'warna' => '#7f6d9b'],
    ['kunci' => 'dibatalkan',   'label' => 'Dibatalkan',   'warna' => '#c97e88'],
];
$radius_donut   = 40;
$keliling_donut = 2 * M_PI * $radius_donut;

include __DIR__ . '/includes/layout_atas.php';
?>

<div class="rk-halaman">
    <?php if ($pesan_db_error !== ''): ?>
        <div class="alert alert-danger bk-alert bk-alert-error mb-0" role="alert"><?= e($pesan_db_error) ?></div>
    <?php endif; ?>
    <?php if ($pesan_sukses !== ''): ?>
        <div class="alert alert-success bk-alert bk-alert-sukses mb-0" role="status"><?= e($pesan_sukses) ?></div>
    <?php endif; ?>

    <!-- Hero Banner -->
    <section class="rk-banner" aria-label="Sapaan pemilik">
        <div class="rk-banner-dekor" aria-hidden="true"></div>
        <div class="rk-banner-kiri">
            <span class="rk-banner-tanggal"><?= e($teks_tanggal) ?></span>
            <h1 class="rk-banner-judul"><?= e($sapaan_waktu) ?>, <?= e($nama_admin) ?></h1>
            <p class="rk-banner-sub">
                <?php if ($status_ringkas['menunggu'] > 0): ?>
                    Ada <strong><?= $status_ringkas['menunggu'] ?> pemesanan</strong> yang menunggu konfirmasi Anda.
                <?php else: ?>
                    Semua pemesanan masuk sudah dikonfirmasi. Tidak ada antrean konfirmasi saat ini.
                <?php endif; ?>
            </p>
        </div>

        <div class="rk-banner-aksi">
            <a class="rk-btn-emas" href="pesanan.php?status=menunggu">Cek pesanan baru</a>
            <a class="rk-btn-kaca" href="kalender.php">Kalender jadwal</a>
            <a class="rk-btn-kaca" href="layanan.php">Kelola layanan</a>
        </div>
    </section>

    <!-- 4 Kartu KPI -->
    <section class="rk-kpi-grid" aria-label="Ringkasan angka utama">
        <article class="rk-kpi-kartu">
            <span class="rk-kpi-ikon kuning" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <polyline points="12 7 12 12 15 14"></polyline>
                </svg>
            </span>
            <div class="rk-kpi-isi">
                <strong class="rk-kpi-angka"><?= $status_ringkas['menunggu'] ?></strong>
                <span class="rk-kpi-label">Menunggu konfirmasi</span>
            </div>
        </article>

        <article class="rk-kpi-kartu">
            <span class="rk-kpi-ikon sage" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
                </svg>
            </span>
            <div class="rk-kpi-isi">
                <strong class="rk-kpi-angka"><?= $status_ringkas['dikonfirmasi'] ?></strong>
                <span class="rk-kpi-label">Sudah dikonfirmasi</span>
            </div>
        </article>

        <article class="rk-kpi-kartu">
            <span class="rk-kpi-ikon anggur" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                    <line x1="16" y1="3" x2="16" y2="7"></line>
                    <line x1="8" y1="3" x2="8" y2="7"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </span>
            <div class="rk-kpi-isi">
                <strong class="rk-kpi-angka"><?= $jml_acara_bulan ?></strong>
                <span class="rk-kpi-label">Acara bulan ini</span>
            </div>
        </article>

        <article class="rk-kpi-kartu">
            <span class="rk-kpi-ikon netral" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 21V11a7 7 0 0 1 14 0v10"></path>
                    <path d="M9 21v-8a3 3 0 0 1 6 0v8"></path>
                    <path d="M3 21h18"></path>
                </svg>
            </span>
            <div class="rk-kpi-isi">
                <strong class="rk-kpi-angka"><?= $layanan_aktif ?></strong>
                <span class="rk-kpi-label">Layanan tampil di katalog</span>
            </div>
        </article>
    </section>

    <!-- Baris Tengah: Perlu Konfirmasi & Jadwal 14 Hari -->
    <section class="rk-dua-kolom">
        <article class="rk-panel">
            <div class="rk-panel-kepala">
                <h2>Perlu konfirmasi</h2>
                <a class="rk-tautan-kanan" href="pesanan.php?status=menunggu">Lihat semua &rarr;</a>
            </div>

            <?php if (empty($perlu_konfirmasi)): ?>
                <p class="adm-kosong mb-0">Belum ada pemesanan yang menunggu konfirmasi saat ini.</p>
            <?php else: ?>
                <div class="rk-konf-daftar">
                    <?php foreach ($perlu_konfirmasi as $idx => $pk): ?>
                        <?php
                        $nama_pl_raw = trim((string)($pk['nama_pemesan'] ?? ''));
                        if ($nama_pl_raw === '') {
                            $nama_pl_raw = trim((string)($pk['nama_lengkap'] ?? ''));
                        }
                        $nama_pl    = $nama_pl_raw !== '' ? $nama_pl_raw : 'Pelanggan';
                        $inisial    = strtoupper(substr($nama_pl, 0, 1));
                        $tgl_acara  = $format_tanggal_id($pk['tanggal_acara'] ?? '');
                        $kode_bk    = (string)($pk['kode_booking'] ?? '');
                        $layanan_tx = (string)($pk['layanan_teks'] ?: 'Layanan belum dirinci');
                        $wa_url     = $buat_link_wa($pk['no_whatsapp'] ?? '', $nama_pl, $kode_bk, $tgl_acara);
                        $alt_kelas  = ($idx % 3 === 1) ? 'alt-1' : (($idx % 3 === 2) ? 'alt-2' : '');
                        ?>
                        <div class="rk-konf-item">
                            <div class="rk-konf-kiri">
                                <span class="rk-avatar <?= $alt_kelas ?>" aria-hidden="true"><?= e($inisial) ?></span>
                                <div class="rk-konf-info">
                                    <span class="rk-konf-nama"><?= e($nama_pl) ?></span>
                                    <span class="rk-konf-layanan"><?= e($layanan_tx) ?></span>
                                    <span class="rk-konf-meta"><?= e($tgl_acara) ?> &middot; <?= e($kode_bk) ?></span>
                                </div>
                            </div>
                            <?php if ($wa_url !== ''): ?>
                                <a class="rk-btn-wa" href="<?= e($wa_url) ?>" target="_blank" rel="noopener">WhatsApp</a>
                            <?php else: ?>
                                <a class="rk-btn-wa" href="pesanan.php?status=menunggu">Kelola</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="rk-panel">
            <div class="rk-panel-kepala">
                <h2>Jadwal 14 hari ke depan</h2>
                <a class="rk-tautan-kanan" href="kalender.php">Kalender &rarr;</a>
            </div>

            <?php if (empty($jadwal_mendatang)): ?>
                <p class="adm-kosong mb-0">Belum ada jadwal acara dalam 14 hari ke depan.</p>
            <?php else: ?>
                <div class="rk-jdw-daftar">
                    <?php foreach ($jadwal_mendatang as $jdw): ?>
                        <?php
                        $tgl_asli     = (string)($jdw['tanggal'] ?? '');
                        $tgl_tampil   = ($tgl_asli !== '' && $tgl_asli < $hari_ini_iso) ? $hari_ini_iso : $tgl_asli;
                        $dt_jdw       = DateTimeImmutable::createFromFormat('Y-m-d', $tgl_tampil);
                        $hari_angka   = $dt_jdw ? $dt_jdw->format('j') : '—';
                        $bln_singkat  = $dt_jdw ? strtoupper($bulan_singkat[(int)$dt_jdw->format('n')] ?? $dt_jdw->format('M')) : '';
                        $is_hari_ini  = ($tgl_tampil === $hari_ini_iso);
                        $info_jenis   = $peta_jenis_jdw[$jdw['jenis']] ?? ['kelas' => 'pelaminan', 'label' => ucfirst(str_replace('_', ' ', (string)$jdw['jenis']))];
                        $nama_jdw_raw = trim((string)($jdw['nama_pemesan'] ?? ''));
                        if ($nama_jdw_raw === '') {
                            $nama_jdw_raw = trim((string)($jdw['nama_pelanggan'] ?? ''));
                        }
                        $nama_jdw     = $nama_jdw_raw !== '' ? $nama_jdw_raw : trim((string)($jdw['keterangan'] ?: 'Jadwal acara'));
                        $sub_bagian   = [];
                        if (!empty($jdw['jam'])) {
                            $sub_bagian[] = substr((string)$jdw['jam'], 0, 5);
                        }
                        if (!empty($jdw['kode_booking'])) {
                            $sub_bagian[] = $jdw['kode_booking'];
                        } elseif (!empty($jdw['keterangan']) && $nama_jdw !== $jdw['keterangan']) {
                            $sub_bagian[] = $jdw['keterangan'];
                        }
                        $sub_teks = implode(' · ', $sub_bagian);
                        ?>
                        <div class="rk-jdw-item">
                            <div class="rk-tgl-kotak <?= $is_hari_ini ? 'hari-ini' : '' ?>">
                                <span class="rk-tgl-hari"><?= e($hari_angka) ?></span>
                                <span class="rk-tgl-bln"><?= e($bln_singkat) ?></span>
                            </div>
                            <div class="rk-jdw-info">
                                <span class="rk-jdw-tag <?= e($info_jenis['kelas']) ?>"><?= e($info_jenis['label']) ?></span>
                                <span class="rk-jdw-nama"><?= e($nama_jdw) ?></span>
                                <?php if ($sub_teks !== ''): ?>
                                    <span class="rk-jdw-sub"><?= e($sub_teks) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <!-- Baris Grafik: Pemesanan Bulanan & Status Pemesanan -->
    <section class="rk-dua-kolom">
        <article class="rk-panel">
            <div class="rk-panel-kepala">
                <h2>Pemesanan masuk per bulan</h2>
            </div>

            <div class="rk-bar-wadah" role="img" aria-label="Grafik batang pemesanan masuk dalam 6 bulan terakhir">
                <?php foreach ($bulanan_6 as $bln_item): ?>
                    <?php
                    $jml_bln    = (int)$bln_item['jumlah'];
                    $tinggi_pct = $jml_bln > 0 ? max(12, (int)round(($jml_bln / $maks_bulanan) * 100)) : 4;
                    $kelas_bar  = $bln_item['is_bulan_ini'] ? 'bulan-ini' : '';
                    if ($jml_bln === 0) {
                        $kelas_bar .= ' kosong';
                    }
                    ?>
                    <div class="rk-bar-kolom">
                        <span class="rk-bar-nilai"><?= $jml_bln ?></span>
                        <div class="rk-bar-jalur">
                            <div class="rk-bar-isi <?= trim($kelas_bar) ?>" style="height: <?= $tinggi_pct ?>%;"></div>
                        </div>
                        <span class="rk-bar-label"><?= e($bln_item['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="rk-panel">
            <div class="rk-panel-kepala">
                <h2>Status pemesanan</h2>
            </div>

            <div class="rk-donut-bungkus">
                <div class="rk-donut-svg-kotak">
                    <svg class="rk-donut-svg" viewBox="0 0 110 110" aria-hidden="true">
                        <circle cx="55" cy="55" r="<?= $radius_donut ?>" fill="none" stroke="#f3ece7" stroke-width="18"></circle>
                        <?php if ($total_status > 0): ?>
                            <?php $offset_donut = 0.0; ?>
                            <?php foreach ($daftar_donut as $seg): ?>
                                <?php
                                $nilai_seg = $status_ringkas[$seg['kunci']];
                                if ($nilai_seg <= 0) {
                                    continue;
                                }
                                $panjang_seg = ($nilai_seg / $total_status) * $keliling_donut;
                                ?>
                                <circle
                                    cx="55"
                                    cy="55"
                                    r="<?= $radius_donut ?>"
                                    fill="none"
                                    stroke="<?= e($seg['warna']) ?>"
                                    stroke-width="18"
                                    stroke-dasharray="<?= number_format($panjang_seg, 2, '.', '') ?> <?= number_format($keliling_donut, 2, '.', '') ?>"
                                    stroke-dashoffset="<?= number_format(-$offset_donut, 2, '.', '') ?>"
                                ></circle>
                                <?php $offset_donut += $panjang_seg; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </svg>
                    <div class="rk-donut-tengah">
                        <span class="rk-donut-total"><?= $total_status ?></span>
                    </div>
                </div>

                <div class="rk-donut-legenda">
                    <?php foreach ($daftar_donut as $seg): ?>
                        <div class="rk-legenda-item">
                            <span class="rk-legenda-kiri">
                                <span class="rk-dot <?= e($seg['kunci']) ?>" aria-hidden="true"></span>
                                <?= e($seg['label']) ?>
                            </span>
                            <span class="rk-legenda-angka"><?= $status_ringkas[$seg['kunci']] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
    </section>

    <!-- Layanan Paling Sering Dipesan -->
    <section class="rk-panel" aria-label="Layanan paling sering dipesan">
        <div class="rk-panel-kepala">
            <h2>Layanan paling sering dipesan</h2>
            <a class="rk-tautan-kanan" href="laporan.php">Rekap laporan &rarr;</a>
        </div>

        <?php if (empty($layanan_populer)): ?>
            <p class="adm-kosong mb-0">Belum ada data layanan yang dipesan.</p>
        <?php else: ?>
            <div class="rk-pop-daftar">
                <?php foreach ($layanan_populer as $pop): ?>
                    <?php
                    $jml_pop  = (int)$pop['jumlah'];
                    $lebar_pc = max(6, (int)round(($jml_pop / $maks_populer) * 100));
                    ?>
                    <div class="rk-pop-item">
                        <div class="rk-pop-atas">
                            <span class="rk-pop-nama"><?= e($pop['nama_layanan']) ?></span>
                            <span class="rk-pop-jml"><?= $jml_pop ?>x dipesan</span>
                        </div>
                        <div class="rk-pop-trek">
                            <div class="rk-pop-isi" style="width: <?= $lebar_pc ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Akses keamanan akun -->
    <div class="rk-kaki-keamanan">
        <button
            type="button"
            class="rk-btn-sandi-halus"
            id="btn-buka-ubah-sandi"
            data-bs-toggle="modal"
            data-bs-target="#modal-ubah-sandi"
        >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            Ubah kata sandi admin
        </button>
    </div>
</div>

<!-- Modal ubah kata sandi -->
<div
    class="modal fade"
    id="modal-ubah-sandi"
    tabindex="-1"
    aria-labelledby="judul-modal-ubah-sandi"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content adm-modal-kotak">
            <div class="adm-modal-kepala">
                <div>
                    <div class="label-kecil">Keamanan akun</div>
                    <h2 id="judul-modal-ubah-sandi">Ubah kata sandi</h2>
                </div>
                <button type="button" class="adm-modal-tutup" data-bs-dismiss="modal" aria-label="Tutup form ubah kata sandi">&times;</button>
            </div>
            <p class="adm-sub">Ubah kata sandi akun Anda jika diperlukan agar akses panel admin tetap aman.</p>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_error) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php" class="lg-form">
                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                <input type="hidden" name="aksi" value="ubah_sandi">
                <div class="lg-grup">
                    <label for="adm-sandi-lama" class="form-label mb-0">Kata sandi saat ini</label>
                    <input type="password" class="form-control" id="adm-sandi-lama" name="sandi_lama" placeholder="Kata sandi saat ini" required>
                </div>
                <div class="lg-grup">
                    <label for="adm-sandi-baru" class="form-label mb-0">Kata sandi baru</label>
                    <input type="password" class="form-control" id="adm-sandi-baru" name="sandi_baru" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="lg-grup">
                    <label for="adm-konfirmasi" class="form-label mb-0">Ulangi kata sandi baru</label>
                    <input type="password" class="form-control" id="adm-konfirmasi" name="konfirmasi_sandi" placeholder="Ulangi kata sandi baru" required>
                </div>
                <div class="adm-modal-aksi">
                    <button type="button" class="btn btn-outline-primary rounded-pill tombol tombol-garis" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill tombol">Simpan kata sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($buka_modal_sandi): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('modal-ubah-sandi');
    if (el && window.bootstrap) {
        new window.bootstrap.Modal(el).show();
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
