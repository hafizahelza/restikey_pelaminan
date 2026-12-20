<?php
require_once 'config/koneksi.php';
require_once 'includes/fungsi.php';

$halaman_aktif = 'layanan';
$judul_halaman = 'Katalog Layanan | Restikey Pelaminan';

// Ambil semua kategori
$kategori = $koneksi->query(
    "SELECT id_kategori, nama_kategori, slug FROM kategori ORDER BY id_kategori"
)->fetch_all(MYSQLI_ASSOC);

// Ambil layanan yang tersedia, lengkap dengan foto pertamanya
$hasil = $koneksi->query(
    "SELECT l.id_layanan, l.id_kategori, l.nama_layanan, l.harga,
            (SELECT f.nama_file FROM foto_layanan f
              WHERE f.id_layanan = l.id_layanan
              ORDER BY f.urutan, f.id_foto LIMIT 1) AS foto
       FROM layanan l
      WHERE l.status = 'tersedia'
        AND TRIM(l.nama_layanan) NOT LIKE '[%'
      ORDER BY l.id_layanan"
);

// Kelompokkan layanan per kategori
$per_kategori = [];
while ($baris = $hasil->fetch_assoc()) {
    $per_kategori[$baris['id_kategori']][] = $baris;
}

$keterangan = [
    'pelaminan' => 'Pilih model sesuai tema, warna, dan ukuran ruang acara.',
    'makeup'    => 'Riasan pengantin dan keluarga. Tanggal bisa di-keep lebih dulu.',
    'gaun'      => 'Koleksi gaun dan busana. Jadwal fitting dipilih saat booking.',
    'hantaran'  => 'Hantaran tertata rapi sesuai isi dan kemasan yang Anda pilih.',
];

include 'includes/header.php';
?>

<main>
    <section class="ly-judul">
        <div class="container">
            <div class="ly-label">Katalog layanan</div>
            <h1>Semua yang Anda perlukan untuk hari pernikahan</h1>
            <div class="d-flex flex-wrap gap-2 ly-chip-baris">
                <?php foreach ($kategori as $i => $k): ?>
                    <a class="ly-chip <?= $i === 0 ? 'ly-chip-isi' : '' ?>" href="#<?= e($k['slug']) ?>"><?= e($k['nama_kategori']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php foreach ($kategori as $k): ?>
        <?php $daftar = $per_kategori[$k['id_kategori']] ?? []; ?>
        <section class="ly-bagian" id="<?= e($k['slug']) ?>">
            <div class="container">
                <div class="ly-kepala">
                    <h2><?= e($k['nama_kategori']) ?></h2>
                    <p><?= e($keterangan[$k['slug']] ?? '') ?></p>
                </div>

                <?php if (empty($daftar)): ?>
                    <p class="ly-kosong">Belum ada layanan tersedia pada kategori ini.</p>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($daftar as $l): ?>
                            <div class="col-sm-6 col-lg-3">
                                <article class="card h-100 ly-kartu">
                                    <a class="ly-foto" href="detail-layanan.php?id=<?= (int)$l['id_layanan'] ?>">
                                        <?php if (!empty($l['foto'])): ?>
                                            <img src="assets/img/<?= e($l['foto']) ?>" alt="<?= e($l['nama_layanan']) ?>">
                                        <?php else: ?>
                                            <span>[Foto <?= e(strtolower($k['nama_kategori'])) ?>]</span>
                                        <?php endif; ?>
                                    </a>
                                    <div class="card-body ly-isi">
                                        <div class="ly-baris">
                                            <h3 class="ly-nama"><a href="detail-layanan.php?id=<?= (int)$l['id_layanan'] ?>"><?= e($l['nama_layanan']) ?></a></h3>
                                            <span class="badge rounded-pill ly-badge">Tersedia</span>
                                        </div>
                                        <div class="ly-harga"><?= e(rupiah($l['harga'])) ?></div>
                                        <a class="ly-detail" href="detail-layanan.php?id=<?= (int)$l['id_layanan'] ?>">Lihat detail dan harga</a>
                                        <a class="btn btn-primary rounded-pill ly-pesan" href="booking.php?layanan=<?= (int)$l['id_layanan'] ?>">Pesan layanan ini</a>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>

<?php include 'includes/footer.php'; ?>