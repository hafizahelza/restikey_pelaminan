<?php
require_once 'config/koneksi.php';
require_once 'includes/fungsi.php';

$halaman_aktif = 'layanan';

// Ambil id dari alamat dan pastikan berupa angka
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$layanan = null;
if ($id) {
    $stmt = $koneksi->prepare(
        "SELECT l.*, k.nama_kategori, k.slug
           FROM layanan l
           JOIN kategori k ON k.id_kategori = l.id_kategori
          WHERE l.id_layanan = ? AND l.status = 'tersedia'
            AND TRIM(l.nama_layanan) NOT LIKE '[%'"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $layanan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Layanan tidak ditemukan
if (!$layanan) {
    http_response_code(404);
    $judul_halaman = 'Layanan tidak ditemukan | Restikey Pelaminan';
    include 'includes/header.php';
    echo '<main><section class="bagian"><div class="wadah judul-tengah">'
       . '<h2>Layanan tidak ditemukan</h2>'
       . '<p>Layanan yang Anda cari mungkin sudah tidak tersedia.</p>'
       . '<a class="tombol" href="layanan.php">Kembali ke katalog</a>'
       . '</div></section></main>';
    include 'includes/footer.php';
    exit;
}

$judul_halaman = $layanan['nama_layanan'] . ' | Restikey Pelaminan';

// Foto layanan
$stmt = $koneksi->prepare("SELECT nama_file FROM foto_layanan WHERE id_layanan = ? ORDER BY urutan, id_foto");
$stmt->bind_param('i', $id);
$stmt->execute();
$foto = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Layanan lain dalam kategori yang sama
$stmt = $koneksi->prepare(
    "SELECT l.id_layanan, l.nama_layanan, l.harga,
            (SELECT f.nama_file FROM foto_layanan f
              WHERE f.id_layanan = l.id_layanan ORDER BY f.urutan, f.id_foto LIMIT 1) AS foto
       FROM layanan l
      WHERE l.id_kategori = ? AND l.id_layanan <> ? AND l.status = 'tersedia'
        AND TRIM(l.nama_layanan) NOT LIKE '[%'
      ORDER BY l.id_layanan LIMIT 3"
);
$stmt->bind_param('ii', $layanan['id_kategori'], $id);
$stmt->execute();
$lainnya = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Pricelist seluruh layanan
$pricelist = $koneksi->query(
    "SELECT k.nama_kategori, l.id_layanan, l.nama_layanan, l.isi_paket, l.harga
       FROM layanan l
       JOIN kategori k ON k.id_kategori = l.id_kategori
      WHERE l.status = 'tersedia'
        AND TRIM(l.nama_layanan) NOT LIKE '[%'
      ORDER BY k.id_kategori, l.id_layanan"
)->fetch_all(MYSQLI_ASSOC);

// Pesan WhatsApp khusus layanan ini
$wa_pesan_layanan = 'Halo Restikey Pelaminan, saya ingin bertanya tentang ' . $layanan['nama_layanan'] . '.';

include 'includes/header.php';
$spesifikasi = [
    'Ukuran'           => $layanan['ukuran'] ?? '',
    'Warna dan tema'   => $layanan['warna_tema'] ?? '',
    'Sudah termasuk'   => $layanan['isi_paket'] ?? '',
    'Waktu pemasangan' => $layanan['waktu_pemasangan'] ?? '',
];
?>

<main>
    <div class="container">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="layanan.php">Layanan</a> /
            <a href="layanan.php#<?= e($layanan['slug']) ?>"><?= e($layanan['nama_kategori']) ?></a> /
            <?= e($layanan['nama_layanan']) ?>
        </nav>

        <section class="row g-5 pb-5">
            <div class="col-lg-6 detail-foto">
                <div class="foto-utama" id="foto-utama">
                    <?php if ($foto): ?>
                        <img src="assets/img/<?= e($foto[0]['nama_file']) ?>" alt="<?= e($layanan['nama_layanan']) ?>">
                    <?php else: ?>
                        <span>[Foto utama layanan]</span>
                    <?php endif; ?>
                </div>
                <?php if (count($foto) > 1): ?>
                    <div class="foto-kecil-baris">
                        <?php foreach ($foto as $i => $f): ?>
                            <button type="button" class="foto-kecil <?= $i === 0 ? 'aktif' : '' ?>" data-foto="assets/img/<?= e($f['nama_file']) ?>" aria-label="Foto <?= $i + 1 ?>">
                                <img src="assets/img/<?= e($f['nama_file']) ?>" alt="">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-6 detail-info">
                <span class="badge rounded-pill badge-tersedia">Tersedia untuk dipesan</span>
                <h1><?= e($layanan['nama_layanan']) ?></h1>
                <div class="harga-besar"><?= e(rupiah($layanan['harga'])) ?></div>
                <?php if (!empty($layanan['deskripsi'])): ?>
                    <p class="deskripsi"><?= nl2br(e($layanan['deskripsi'])) ?></p>
                <?php endif; ?>

                <div class="spesifikasi">
                    <?php foreach ($spesifikasi as $label => $nilai): ?>
                        <?php if (!empty($nilai)): ?>
                            <div class="spesifikasi-baris"><span><?= e($label) ?></span><strong><?= e($nilai) ?></strong></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex flex-wrap gap-3 tombol-baris">
                    <a class="btn btn-primary rounded-pill tombol" href="booking.php?layanan=<?= (int)$layanan['id_layanan'] ?>">Pesan layanan ini</a>
                    <a class="btn rounded-pill tombol tombol-wa" href="https://wa.me/<?= e($wa_nomor) ?>?text=<?= rawurlencode($wa_pesan_layanan) ?>" target="_blank" rel="noopener">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.7-5.2A8.5 8.5 0 1 1 21 12z"/></svg>
                        Tanya via WhatsApp
                    </a>
                </div>
            </div>
        </section>
    </div>

    <section class="bagian" id="pricelist">
        <div class="container">
            <div class="kepala-layanan">
                <h2>Pricelist layanan</h2>
                <p>Daftar harga lengkap, sehingga Anda tidak perlu meminta pricelist lewat chat.</p>
            </div>
            <div class="table-responsive tabel-bungkus">
                <table class="table align-middle mb-0 tabel-harga">
                    <thead>
                        <tr><th>Layanan</th><th>Paket atau model</th><th>Isi paket</th><th>Harga</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pricelist as $p): ?>
                            <tr>
                                <td><strong><?= e($p['nama_kategori']) ?></strong></td>
                                <td><a href="detail-layanan.php?id=<?= (int)$p['id_layanan'] ?>"><?= e($p['nama_layanan']) ?></a></td>
                                <td><?= e($p['isi_paket'] ?: '-') ?></td>
                                <td class="harga-tabel"><?= e(rupiah($p['harga'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <?php if ($lainnya): ?>
        <section class="bagian bagian-lainnya">
            <div class="container">
                <div class="kepala-layanan kepala-tanpa-garis"><h2>Pilihan <?= e(strtolower($layanan['nama_kategori'])) ?> lainnya</h2></div>
                <div class="row g-4">
                    <?php foreach ($lainnya as $l): ?>
                        <div class="col-sm-6 col-md-4">
                            <a class="card h-100 kartu-produk" href="detail-layanan.php?id=<?= (int)$l['id_layanan'] ?>">
                                <div class="foto-kartu">
                                    <?php if (!empty($l['foto'])): ?>
                                        <img src="assets/img/<?= e($l['foto']) ?>" alt="<?= e($l['nama_layanan']) ?>">
                                    <?php else: ?>
                                        <span>[Foto]</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body isi-kartu">
                                    <h3><?= e($l['nama_layanan']) ?></h3>
                                    <div class="harga-kecil"><?= e(rupiah($l['harga'])) ?></div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
