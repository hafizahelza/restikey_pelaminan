<?php
require_once 'config/koneksi.php';
require_once 'includes/fungsi.php';

$halaman_aktif = 'status';
$judul_halaman = 'Cek Status Pemesanan | Restikey Pelaminan';

$kode = trim((string)($_GET['kode'] ?? ''));

// Daftar tahapan status pemesanan
$tahapan = [
    1 => 'Booking terkirim',
    2 => 'Menunggu konfirmasi',
    3 => 'Dikonfirmasi',
    4 => 'Acara selesai',
];

$peta_status = [
    'menunggu'     => ['teks' => 'Menunggu konfirmasi', 'kelas' => 'cs-badge-menunggu',     'tahap' => 2],
    'dikonfirmasi' => ['teks' => 'Dikonfirmasi',        'kelas' => 'cs-badge-dikonfirmasi', 'tahap' => 3],
    'ditolak'      => ['teks' => 'Ditolak',             'kelas' => 'cs-badge-dibatalkan',   'tahap' => 0],
    'selesai'      => ['teks' => 'Acara selesai',       'kelas' => 'cs-badge-selesai',      'tahap' => 4],
    'dibatalkan'   => ['teks' => 'Dibatalkan',          'kelas' => 'cs-badge-dibatalkan',   'tahap' => 0],
];

$nama_bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

// Kosongkan hasil sampai pelanggan memasukkan kode booking
$hasil_status    = null;
$kode_dicari     = '';
$tidak_ditemukan = false;

if ($kode !== '') {
    $kode_dicari = strtoupper($kode);
    try {
        $stmt = $koneksi->prepare(
            "SELECT p.kode_booking, p.tanggal_acara, p.status,
                    pl.nama_lengkap,
                    GROUP_CONCAT(DISTINCT l.nama_layanan ORDER BY l.id_layanan SEPARATOR ', ') AS layanan_teks
               FROM pemesanan p
               LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
               LEFT JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
               LEFT JOIN layanan l ON l.id_layanan = dp.id_layanan
              WHERE UPPER(p.kode_booking) = ?
              GROUP BY p.id_pemesanan, p.kode_booking, p.tanggal_acara, p.status, pl.nama_lengkap
              LIMIT 1"
        );
        $stmt->bind_param('s', $kode_dicari);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($baris) {
            $info_status = $peta_status[$baris['status']] ?? $peta_status['menunggu'];
            $tgl_teks    = $baris['tanggal_acara'] ?: '—';
            $dt          = DateTimeImmutable::createFromFormat('Y-m-d', (string)$baris['tanggal_acara']);
            if ($dt) {
                $tgl_teks = $dt->format('j') . ' ' . ($nama_bulan_id[(int)$dt->format('n')] ?? $dt->format('F')) . ' ' . $dt->format('Y');
            }

            $hasil_status = [
                'kode'          => $baris['kode_booking'],
                'status_teks'   => $info_status['teks'],
                'status_kelas'  => $info_status['kelas'],
                'tahap_aktif'   => $info_status['tahap'],
                'nama'          => $baris['nama_lengkap'] ?: '—',
                'layanan'       => $baris['layanan_teks'] ?: '—',
                'tanggal_acara' => $tgl_teks,
            ];
        } else {
            $tidak_ditemukan = true;
        }
    } catch (mysqli_sql_exception $e) {
        $tidak_ditemukan = true;
    }
}

$wa_pesan_status = $hasil_status !== null
    ? 'Halo Restikey Pelaminan, saya ingin menanyakan status booking dengan kode ' . $hasil_status['kode'] . '.'
    : '';

include 'includes/header.php';
?>

<main>
    <section class="cs-bagian">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 cs-wadah">
                    <div class="cs-kepala">
                        <div class="label-kecil">Status pemesanan</div>
                        <h1>Sudah sampai mana pesanan Anda?</h1>
                        <p>Masukkan kode booking yang Anda terima setelah mengirim form.</p>
                    </div>

                    <div class="card cs-kartu">
                        <form method="get" action="cek-status.php" class="cs-form">
                            <label for="cs-kode" class="form-label mb-0">Kode booking</label>
                            <div class="row g-2 align-items-center">
                                <div class="col-sm">
                                    <input type="text" class="form-control" id="cs-kode" name="kode" value="<?= e($kode) ?>" placeholder="Contoh: RP-261211-A1B2" required>
                                </div>
                                <div class="col-sm-auto">
                                    <button type="submit" class="btn btn-primary rounded-pill w-100 tombol cs-tombol">Cek Status</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php if ($tidak_ditemukan): ?>
                        <div class="alert alert-warning cs-info-cari" role="alert">
                            Kode booking <strong><?= e($kode_dicari) ?></strong> tidak ditemukan. Periksa kembali kode yang Anda terima saat booking atau hubungi pemilik lewat WhatsApp.
                        </div>
                    <?php elseif ($hasil_status !== null): ?>
                        <div class="card cs-kartu cs-hasil">
                            <div class="cs-hasil-kepala">
                                <h2><?= e($hasil_status['kode']) ?></h2>
                                <span class="badge rounded-pill cs-badge <?= e($hasil_status['status_kelas']) ?>"><?= e($hasil_status['status_teks']) ?></span>
                            </div>

                            <div class="cs-langkah-baris" aria-label="Tahapan pemesanan">
                                <?php foreach ($tahapan as $urutan => $label): ?>
                                    <?php
                                    $kelas_langkah = '';
                                    if ($hasil_status['tahap_aktif'] > 0) {
                                        if ($urutan < $hasil_status['tahap_aktif']) {
                                            $kelas_langkah = 'selesai';
                                        } elseif ($urutan === $hasil_status['tahap_aktif']) {
                                            $kelas_langkah = 'aktif';
                                        }
                                    }
                                    ?>
                                    <div class="cs-langkah <?= $kelas_langkah ?>">
                                        <span class="cs-garis"></span>
                                        <span class="cs-langkah-teks"><?= e($label) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="cs-rincian">
                                <div class="cs-rincian-baris">
                                    <span>Nama pemesan</span>
                                    <strong><?= e($hasil_status['nama']) ?></strong>
                                </div>
                                <div class="cs-rincian-baris">
                                    <span>Layanan</span>
                                    <strong><?= e($hasil_status['layanan']) ?></strong>
                                </div>
                                <div class="cs-rincian-baris">
                                    <span>Tanggal acara</span>
                                    <strong><?= e($hasil_status['tanggal_acara']) ?></strong>
                                </div>
                            </div>

                            <div class="cs-aksi">
                                <a class="btn rounded-pill tombol cs-tombol-wa" href="https://wa.me/<?= e($wa_nomor) ?>?text=<?= rawurlencode($wa_pesan_status) ?>" target="_blank" rel="noopener">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.7-5.2A8.5 8.5 0 1 1 21 12z"/></svg>
                                    Hubungi pemilik via WhatsApp
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
