<?php
require_once 'includes/fungsi.php';

$halaman_aktif = 'tentang';
$judul_halaman = 'Tentang Kami | Restikey Pelaminan';

// Isi dengan nama file foto di assets/img/ jika sudah tersedia (misalnya 'tim-restikey.jpg')
$foto_tim = '';

// Ambil jam operasional & testimoni asli dari config/pengaturan.php
$pengaturan_tt = ambil_pengaturan();
$jam_layanan   = trim((string)($pengaturan_tt['jam_operasional'] ?? ''));
$testimoni     = isset($pengaturan_tt['testimoni']) && is_array($pengaturan_tt['testimoni'])
    ? array_values(array_filter($pengaturan_tt['testimoni'], static function ($t) {
        return is_array($t) && trim((string)($t['isi'] ?? '')) !== '' && trim((string)($t['nama'] ?? '')) !== '';
    }))
    : [];

include 'includes/header.php';
?>

<main>
    <!-- Hero tentang kami -->
    <section class="tt-hero container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 tt-hero-teks">
                <div class="label-kecil">Tentang kami</div>
                <h1>Dari Kota Sungai Penuh untuk hari bahagia Anda</h1>
                <p>Restikey Pelaminan adalah usaha jasa wedding organizer di Kota Sungai Penuh, Jambi. Kami menyediakan sewa pelaminan, makeup, sewa gaun pengantin, dan hantaran.</p>
                <p>[Tambahkan cerita singkat usaha: sejak kapan berdiri, ciri khas pelayanan, dan nilai yang dipegang pemilik.]</p>
            </div>
            <div class="col-lg-5 tt-hero-foto-wadah">
                <div class="tt-hero-foto">
                    <?php if ($foto_tim !== ''): ?>
                        <img src="assets/img/<?= e($foto_tim) ?>" alt="Pemilik dan tim Restikey Pelaminan">
                    <?php else: ?>
                        <span>[Foto pemilik atau tim Restikey]</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Lokasi kami -->
    <?php
    $lokasi_kelas_bagian = 'bagian bagian-blush';
    $lokasi_jam_layanan  = $jam_layanan;
    include 'includes/seksi-lokasi.php';
    ?>

    <!-- Testimoni (hanya ditampilkan jika ada data testimoni asli di config/pengaturan.php) -->
    <?php if (!empty($testimoni)): ?>
        <section class="bagian" id="testimoni">
            <div class="container">
                <div class="judul-tengah">
                    <div class="label-kecil">Testimoni</div>
                    <h2>Kata pelanggan yang sudah merasakan layanan kami</h2>
                </div>
                <div class="row g-4">
                    <?php foreach ($testimoni as $t): ?>
                        <div class="col-md-4">
                            <article class="card h-100 tt-testimoni-kartu">
                                <div class="tt-kutip-ikon" aria-hidden="true">&ldquo;</div>
                                <p class="tt-kutipan"><?= e($t['isi']) ?></p>
                                <div class="tt-penulis">
                                    <strong><?= e($t['nama']) ?></strong>
                                    <?php if (!empty($t['layanan'])): ?>
                                        <span><?= e($t['layanan']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
