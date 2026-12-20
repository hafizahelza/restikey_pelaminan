<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'jadwal';
$judul_halaman = 'Kelola Jadwal | Panel Pemilik Restikey Pelaminan';

$daftar_jenis = [
    'pemasangan_pelaminan' => 'Pemasangan pelaminan',
    'fitting_baju'         => 'Fitting baju',
    'keep_makeup'          => 'Keep makeup',
    'sewa_baju'            => 'Sewa baju',
    'hantaran'             => 'Hantaran',
];

$kelas_jenis = [
    'pemasangan_pelaminan' => 'pelaminan',
    'fitting_baju'         => 'fitting',
    'keep_makeup'          => 'makeup',
    'sewa_baju'            => 'sewa',
    'hantaran'             => 'hantaran',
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

$validasi_tanggal = static function (string $nilai): bool {
    if ($nilai === '') {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $nilai);
    return (bool)($dt && $dt->format('Y-m-d') === $nilai);
};

$pesan_sukses = '';
$pesan_error  = '';
$jadwal_edit  = null;

$form = [
    'id_jadwal'       => 0,
    'id_pemesanan'    => '',
    'jenis'           => 'pemasangan_pelaminan',
    'tanggal'         => '',
    'tanggal_selesai' => '',
    'jam'             => '',
    'keterangan'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $aksi = trim((string)($_POST['aksi'] ?? ''));

        if ($aksi === 'simpan_jadwal') {
            $id_jadwal       = (int)($_POST['id_jadwal'] ?? 0);
            $id_pes_raw      = trim((string)($_POST['id_pemesanan'] ?? ''));
            $id_pemesanan    = $id_pes_raw !== '' ? (int)$id_pes_raw : null;
            $jenis           = trim((string)($_POST['jenis'] ?? ''));
            $tanggal         = trim((string)($_POST['tanggal'] ?? ''));
            $tanggal_selesai = trim((string)($_POST['tanggal_selesai'] ?? ''));
            $jam             = trim((string)($_POST['jam'] ?? ''));
            $keterangan      = trim((string)($_POST['keterangan'] ?? ''));

            $form = [
                'id_jadwal'       => $id_jadwal,
                'id_pemesanan'    => $id_pes_raw,
                'jenis'           => $jenis,
                'tanggal'         => $tanggal,
                'tanggal_selesai' => $tanggal_selesai,
                'jam'             => $jam,
                'keterangan'      => $keterangan,
            ];

            $tgl_selesai_valid = ($tanggal_selesai === '') || $validasi_tanggal($tanggal_selesai);
            $jam_valid         = ($jam === '') || (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $jam);

            if (!array_key_exists($jenis, $daftar_jenis)) {
                $pesan_error = 'Silakan pilih jenis jadwal yang valid.';
            } elseif (!$validasi_tanggal($tanggal)) {
                $pesan_error = 'Tanggal mulai jadwal wajib diisi dengan format yang valid.';
            } elseif (!$tgl_selesai_valid) {
                $pesan_error = 'Format tanggal selesai/kembali tidak valid.';
            } elseif ($tanggal_selesai !== '' && $tanggal_selesai < $tanggal) {
                $pesan_error = 'Tanggal selesai/kembali tidak boleh lebih awal dari tanggal mulai/ambil.';
            } elseif (!$jam_valid) {
                $pesan_error = 'Format jam tidak valid.';
            } else {
                $tgl_selesai_db = $tanggal_selesai !== '' ? $tanggal_selesai : null;
                $jam_db         = $jam !== '' ? (strlen($jam) === 5 ? $jam . ':00' : $jam) : null;
                $ket_db         = $keterangan !== '' ? mb_substr($keterangan, 0, 255) : null;
                $id_pes_db      = ($id_pemesanan !== null && $id_pemesanan > 0) ? $id_pemesanan : null;

                try {
                    if ($id_pes_db !== null) {
                        $stmt_cek = $koneksi->prepare("SELECT 1 FROM pemesanan WHERE id_pemesanan = ? LIMIT 1");
                        $stmt_cek->bind_param('i', $id_pes_db);
                        $stmt_cek->execute();
                        $ada_pes = $stmt_cek->get_result()->num_rows > 0;
                        $stmt_cek->close();
                        if (!$ada_pes) {
                            $id_pes_db = null;
                        }
                    }

                    if ($id_jadwal > 0) {
                        $stmt = $koneksi->prepare(
                            "UPDATE jadwal
                                SET id_pemesanan = ?, jenis = ?, tanggal = ?, tanggal_selesai = ?, jam = ?, keterangan = ?
                              WHERE id_jadwal = ?"
                        );
                        $stmt->bind_param('isssssi', $id_pes_db, $jenis, $tanggal, $tgl_selesai_db, $jam_db, $ket_db, $id_jadwal);
                        $stmt->execute();
                        $stmt->close();
                        $pesan_sukses = 'Jadwal berhasil diperbarui.';
                    } else {
                        $stmt = $koneksi->prepare(
                            "INSERT INTO jadwal (id_pemesanan, jenis, tanggal, tanggal_selesai, jam, keterangan)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param('isssss', $id_pes_db, $jenis, $tanggal, $tgl_selesai_db, $jam_db, $ket_db);
                        $stmt->execute();
                        $stmt->close();
                        $pesan_sukses = 'Jadwal baru berhasil ditambahkan.';
                    }

                    $form = [
                        'id_jadwal'       => 0,
                        'id_pemesanan'    => '',
                        'jenis'           => 'pemasangan_pelaminan',
                        'tanggal'         => '',
                        'tanggal_selesai' => '',
                        'jam'             => '',
                        'keterangan'      => '',
                    ];
                } catch (mysqli_sql_exception $e) {
                    $pesan_error = 'Gagal menyimpan jadwal ke database.';
                }
            }
        } elseif ($aksi === 'hapus_jadwal') {
            $id_jadwal = (int)($_POST['id_jadwal'] ?? 0);
            if ($id_jadwal <= 0) {
                $pesan_error = 'ID jadwal tidak valid.';
            } else {
                try {
                    $stmt = $koneksi->prepare("DELETE FROM jadwal WHERE id_jadwal = ?");
                    $stmt->bind_param('i', $id_jadwal);
                    $stmt->execute();
                    $stmt->close();
                    $pesan_sukses = 'Jadwal berhasil dihapus.';
                } catch (mysqli_sql_exception $e) {
                    $pesan_error = 'Gagal menghapus jadwal dari database.';
                }
            }
        }
    }
}

// Mode edit lewat ?edit=ID
$edit_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($edit_id && $edit_id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $stmt_e = $koneksi->prepare(
            "SELECT id_jadwal, id_pemesanan, jenis, tanggal, tanggal_selesai, jam, keterangan
               FROM jadwal
              WHERE id_jadwal = ?
              LIMIT 1"
        );
        $stmt_e->bind_param('i', $edit_id);
        $stmt_e->execute();
        $jadwal_edit = $stmt_e->get_result()->fetch_assoc();
        $stmt_e->close();

        if ($jadwal_edit) {
            $form = [
                'id_jadwal'       => (int)$jadwal_edit['id_jadwal'],
                'id_pemesanan'    => $jadwal_edit['id_pemesanan'] !== null ? (string)$jadwal_edit['id_pemesanan'] : '',
                'jenis'           => (string)$jadwal_edit['jenis'],
                'tanggal'         => (string)($jadwal_edit['tanggal'] ?? ''),
                'tanggal_selesai' => (string)($jadwal_edit['tanggal_selesai'] ?? ''),
                'jam'             => !empty($jadwal_edit['jam']) ? substr((string)$jadwal_edit['jam'], 0, 5) : '',
                'keterangan'      => (string)($jadwal_edit['keterangan'] ?? ''),
            ];
        }
    } catch (mysqli_sql_exception $e) {
        $pesan_error = 'Gagal memuat data jadwal yang akan diubah.';
    }
}

// Muat daftar pesanan untuk dropdown pesanan terkait (opsional)
$daftar_pesanan_opt = [];
$ada_nama_pem_jdw   = false;
try {
    $res_kol_jdw = $koneksi->query("SHOW COLUMNS FROM pemesanan LIKE 'nama_pemesan'");
    $ada_nama_pem_jdw = $res_kol_jdw && $res_kol_jdw->num_rows > 0;
    $sel_nama_pem_opt = $ada_nama_pem_jdw ? 'p.nama_pemesan' : 'NULL AS nama_pemesan';
    $res_pes = $koneksi->query(
        "SELECT p.id_pemesanan, p.kode_booking, p.tanggal_acara, p.status, {$sel_nama_pem_opt}, pl.nama_lengkap
           FROM pemesanan p
           LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
          WHERE p.status NOT IN ('dibatalkan', 'ditolak')
          ORDER BY p.tanggal_acara DESC, p.id_pemesanan DESC
          LIMIT 200"
    );
    $daftar_pesanan_opt = $res_pes->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $daftar_pesanan_opt = [];
}

// Filter jenis opsional
$filter_jenis = trim((string)($_GET['jenis'] ?? ''));
if (!array_key_exists($filter_jenis, $daftar_jenis)) {
    $filter_jenis = '';
}

// Muat daftar jadwal
$daftar_jadwal = [];
try {
    $sel_nama_pem_list = $ada_nama_pem_jdw ? 'p.nama_pemesan' : 'NULL AS nama_pemesan';
    $sql_jdw = "SELECT j.id_jadwal, j.id_pemesanan, j.jenis, j.tanggal, j.tanggal_selesai, j.jam, j.keterangan,
                       p.kode_booking, p.status AS status_pesanan, {$sel_nama_pem_list},
                       pl.nama_lengkap
                  FROM jadwal j
                  LEFT JOIN pemesanan p ON p.id_pemesanan = j.id_pemesanan
                  LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan";
    if ($filter_jenis !== '') {
        $sql_jdw .= " WHERE j.jenis = ?";
    }
    $sql_jdw .= " ORDER BY j.tanggal DESC, j.jam ASC, j.id_jadwal DESC";

    $stmt_list = $koneksi->prepare($sql_jdw);
    if ($filter_jenis !== '') {
        $stmt_list->bind_param('s', $filter_jenis);
    }
    $stmt_list->execute();
    $daftar_jadwal = $stmt_list->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_list->close();
} catch (mysqli_sql_exception $e) {
    $pesan_error = 'Gagal memuat daftar jadwal dari database.';
}

include __DIR__ . '/includes/layout_atas.php';
?>

<div class="adm-kepala">
    <div class="label-kecil">Jadwal</div>
    <h1>Kelola jadwal acara</h1>
    <p>Tambah, ubah, atau hapus jadwal pemasangan pelaminan, fitting baju, keep makeup, sewa baju (tanggal ambil dan kembali), serta hantaran.</p>
</div>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_error) ?></div>
<?php endif; ?>
<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success bk-alert bk-alert-sukses" role="status"><?= e($pesan_sukses) ?></div>
<?php endif; ?>

<section class="card adm-kartu mb-4" id="form-jadwal">
    <div class="adm-kartu-kepala">
        <h2><?= $form['id_jadwal'] > 0 ? 'Ubah jadwal' : 'Tambah jadwal baru' ?></h2>
        <a class="tautan-garis" href="kalender.php">Lihat kalender</a>
    </div>
    <p class="adm-sub">Untuk jenis <strong>Sewa baju</strong>, isi <em>Tanggal mulai / ambil</em> dan <em>Tanggal selesai / kembali</em> agar rentang sewa terkunci otomatis pada pengecekan bentrok.</p>

    <form method="post" action="jadwal.php" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
        <input type="hidden" name="aksi" value="simpan_jadwal">
        <input type="hidden" name="id_jadwal" value="<?= (int)$form['id_jadwal'] ?>">

        <div class="col-md-6 bk-grup">
            <label for="jdw-pesanan" class="form-label mb-0">Pesanan terkait (opsional)</label>
            <select id="jdw-pesanan" name="id_pemesanan" class="form-select">
                <option value="">Tidak terikat pesanan tertentu</option>
                <?php foreach ($daftar_pesanan_opt as $pes): ?>
                    <?php
                    $nama_pes_opt = trim((string)($pes['nama_pemesan'] ?? ''));
                    if ($nama_pes_opt === '') {
                        $nama_pes_opt = (string)($pes['nama_lengkap'] ?? '');
                    }
                    ?>
                    <option value="<?= (int)$pes['id_pemesanan'] ?>" <?= (string)$pes['id_pemesanan'] === $form['id_pemesanan'] ? 'selected' : '' ?>>
                        <?= e($pes['kode_booking']) ?> &mdash; <?= e($nama_pes_opt !== '' ? $nama_pes_opt : 'Pelanggan') ?> (<?= e($format_tanggal_id($pes['tanggal_acara'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6 bk-grup">
            <label for="jdw-jenis" class="form-label mb-0">Jenis jadwal</label>
            <select id="jdw-jenis" name="jenis" class="form-select" required>
                <?php foreach ($daftar_jenis as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $form['jenis'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4 bk-grup">
            <label for="jdw-tanggal" class="form-label mb-0" id="jdw-label-mulai"><?= $form['jenis'] === 'sewa_baju' ? 'Tanggal ambil' : 'Tanggal mulai' ?></label>
            <input type="date" id="jdw-tanggal" name="tanggal" class="form-control" value="<?= e($form['tanggal']) ?>" required>
        </div>

        <div class="col-md-4 bk-grup">
            <label for="jdw-selesai" class="form-label mb-0" id="jdw-label-selesai"><?= $form['jenis'] === 'sewa_baju' ? 'Tanggal kembali' : 'Tanggal selesai (opsional)' ?></label>
            <input type="date" id="jdw-selesai" name="tanggal_selesai" class="form-control" value="<?= e($form['tanggal_selesai']) ?>">
        </div>

        <div class="col-md-4 bk-grup">
            <label for="jdw-jam" class="form-label mb-0">Jam (opsional)</label>
            <input type="time" id="jdw-jam" name="jam" class="form-control" value="<?= e($form['jam']) ?>">
        </div>

        <div class="col-12 bk-grup">
            <label for="jdw-keterangan" class="form-label mb-0">Keterangan (opsional)</label>
            <input type="text" id="jdw-keterangan" name="keterangan" class="form-control" maxlength="255" value="<?= e($form['keterangan']) ?>" placeholder="Contoh: Ambil gaun adat emas / Pasang H-1 sore">
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                <?= $form['id_jadwal'] > 0 ? 'Simpan perubahan' : 'Tambah jadwal' ?>
            </button>
            <?php if ($form['id_jadwal'] > 0): ?>
                <a href="jadwal.php" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">Batal ubah</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card adm-kartu" id="daftar-jadwal">
    <div class="adm-kartu-kepala">
        <h2>Daftar jadwal</h2>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="ps-filter-pill <?= $filter_jenis === '' ? 'aktif' : '' ?>" href="jadwal.php">Semua</a>
            <?php foreach ($daftar_jenis as $val => $label): ?>
                <a class="ps-filter-pill <?= $filter_jenis === $val ? 'aktif' : '' ?>" href="jadwal.php?jenis=<?= e($val) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($daftar_jadwal)): ?>
        <p class="adm-kosong mb-0">Belum ada jadwal yang tercatat.</p>
    <?php else: ?>
        <div class="table-responsive adm-tabel-bungkus">
            <table class="table align-middle mb-0 adm-tabel">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Jam</th>
                        <th>Pesanan terkait</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_jadwal as $j): ?>
                        <?php
                        $jenis_key   = (string)$j['jenis'];
                        $label_j     = $daftar_jenis[$jenis_key] ?? $jenis_key;
                        $kelas_badge = $kelas_jenis[$jenis_key] ?? 'pelaminan';
                        $tgl_mulai   = $format_tanggal_id($j['tanggal']);
                        $tgl_selesai = !empty($j['tanggal_selesai']) && $j['tanggal_selesai'] !== $j['tanggal']
                            ? $format_tanggal_id($j['tanggal_selesai'])
                            : '';
                        $jam_teks    = !empty($j['jam']) ? substr((string)$j['jam'], 0, 5) : '—';
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <strong><?= e($tgl_mulai) ?></strong>
                                <?php if ($tgl_selesai !== ''): ?>
                                    <div class="ps-sub-sel">s.d. <?= e($tgl_selesai) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="kl2-ev-badge <?= e($kelas_badge) ?>"><?= e($label_j) ?></span>
                            </td>
                            <td class="text-nowrap"><?= e($jam_teks) ?></td>
                            <td>
                                <?php if (!empty($j['kode_booking'])): ?>
                                    <?php
                                    $nama_jdw_tbl = trim((string)($j['nama_pemesan'] ?? ''));
                                    if ($nama_jdw_tbl === '') {
                                        $nama_jdw_tbl = (string)($j['nama_lengkap'] ?? '');
                                    }
                                    ?>
                                    <strong><?= e($j['kode_booking']) ?></strong>
                                    <?php if ($nama_jdw_tbl !== ''): ?>
                                        <div class="ps-sub-sel"><?= e($nama_jdw_tbl) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">Jadwal mandiri</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($j['keterangan'] ?: '—') ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <a href="jadwal.php?edit=<?= (int)$j['id_jadwal'] ?>#form-jadwal" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">Ubah</a>
                                    <form method="post" action="jadwal.php" onsubmit="return confirm('Hapus jadwal ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                        <input type="hidden" name="aksi" value="hapus_jadwal">
                                        <input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(function () {
    var selJenis = document.getElementById('jdw-jenis');
    var lblMulai = document.getElementById('jdw-label-mulai');
    var lblSelesai = document.getElementById('jdw-label-selesai');
    if (!selJenis || !lblMulai || !lblSelesai) return;

    function perbaruiLabel() {
        if (selJenis.value === 'sewa_baju') {
            lblMulai.textContent = 'Tanggal ambil';
            lblSelesai.textContent = 'Tanggal kembali';
        } else {
            lblMulai.textContent = 'Tanggal mulai';
            lblSelesai.textContent = 'Tanggal selesai (opsional)';
        }
    }

    selJenis.addEventListener('change', perbaruiLabel);
    perbaruiLabel();
})();
</script>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
