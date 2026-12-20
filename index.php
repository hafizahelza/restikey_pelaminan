<?php
require_once 'config/koneksi.php';

$halaman_aktif = 'beranda';
$judul_halaman = 'Restikey Pelaminan | Wedding Organizer Kota Sungai Penuh';

// Cari foto utama beranda (hero.jpg / hero.jpeg / hero.png / hero.webp) di assets/img/
$foto_hero = '';
foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
    $kandidat_hero = __DIR__ . '/assets/img/hero.' . $ext;
    if (is_file($kandidat_hero)) {
        $foto_hero = 'assets/img/hero.' . $ext . '?v=' . filemtime($kandidat_hero);
        break;
    }
}

// Data 4 layanan utama Restikey Pelaminan.
$layanan = [
    ['slug' => 'pelaminan', 'nama' => 'Sewa Pelaminan',      'ikon' => 'pelaminan', 'teks' => 'Model adat & modern sesuai tema dan ukuran acara Anda.',        'tautan' => 'layanan.php#pelaminan'],
    ['slug' => 'makeup',    'nama' => 'Makeup Pengantin',    'ikon' => 'makeup',    'teks' => 'Riasan pengantin & keluarga, bisa di-keep jauh hari.',          'tautan' => 'layanan.php#makeup'],
    ['slug' => 'gaun',      'nama' => 'Sewa Gaun Pengantin', 'ikon' => 'gaun',      'teks' => 'Koleksi gaun & busana adat lengkap dengan jadwal fitting.',     'tautan' => 'layanan.php#gaun'],
    ['slug' => 'hantaran',  'nama' => 'Hantaran',            'ikon' => 'hantaran',  'teks' => 'Hantaran tertata rapi dari pilihan isi hingga kemasan.',        'tautan' => 'layanan.php#hantaran'],
];

// Ikon garis sederhana (SVG) untuk tiap layanan.
$ikon = [
    'pelaminan' => '<path d="M4 21V12a8 8 0 0 1 16 0v9M8 21v-8a4 4 0 0 1 8 0v8M2 21h20"/>',
    'makeup'    => '<path d="M8 21v-8h8v8zM9 13V9l3-6 3 6v4"/>',
    'gaun'      => '<path d="M9 3l3 3 3-3 1 6-2 3 4 9H7l4-9-2-3z"/>',
    'hantaran'  => '<rect x="3" y="8" width="18" height="13" rx="1"/><path d="M12 8v13M3 13h18M12 8C10 4 6 5 7 8c.5 1.5 3 1 5 0zm0 0c2-4 6-3 5 0-.5 1.5-3 1-5 0z"/>',
];

$langkah = [
    ['01', 'Pilih layanan',      'Buka katalog, bandingkan model dan paket yang tersedia.'],
    ['02', 'Cek jadwal',         'Lihat tanggal yang masih kosong agar tidak bentrok.'],
    ['03', 'Isi form booking',   'Masukkan data diri, tanggal acara, dan layanan pilihan.'],
    ['04', 'Konfirmasi pemilik', 'Pemilik menghubungi Anda untuk kesepakatan dan uang muka.'],
];

// Ambil jumlah layanan dan satu foto pratinjau per kategori (jika tersedia di database).
$ringkasan_kategori = [];
try {
    $res_kat = $koneksi->query(
        "SELECT k.slug,
                COUNT(DISTINCT l.id_layanan) AS jumlah_paket,
                (SELECT f.nama_file
                   FROM layanan l2
                   JOIN foto_layanan f ON f.id_layanan = l2.id_layanan
                  WHERE l2.id_kategori = k.id_kategori AND l2.status = 'tersedia'
                    AND TRIM(l2.nama_layanan) NOT LIKE '[%'
                  ORDER BY l2.id_layanan DESC, f.urutan ASC, f.id_foto ASC
                  LIMIT 1) AS foto_contoh
           FROM kategori k
           LEFT JOIN layanan l ON l.id_kategori = k.id_kategori AND l.status = 'tersedia' AND TRIM(l.nama_layanan) NOT LIKE '[%'
          GROUP BY k.id_kategori, k.slug"
    );
    while ($rk = $res_kat->fetch_assoc()) {
        $foto_k = basename((string)($rk['foto_contoh'] ?? ''));
        $ringkasan_kategori[$rk['slug']] = [
            'jumlah' => (int)$rk['jumlah_paket'],
            'foto'   => ($foto_k !== '' && is_file(__DIR__ . '/assets/img/' . $foto_k))
                ? 'assets/img/' . $foto_k
                : '',
        ];
    }
} catch (mysqli_sql_exception $e) {
    $ringkasan_kategori = [];
}

// Ambil foto momen klien (Gallery Our Wedding) dari database.
$galeri_wedding = [];
try {
    $res_ow = $koneksi->query(
        "SELECT id_galeri, judul, nama_file
           FROM galeri_wedding
          ORDER BY urutan ASC, id_galeri DESC"
    );
    while ($row_ow = $res_ow->fetch_assoc()) {
        $nama_aman = basename((string)$row_ow['nama_file']);
        if ($nama_aman !== '' && is_file(__DIR__ . '/assets/img/wedding/' . $nama_aman)) {
            $galeri_wedding[] = [
                'judul' => (string)$row_ow['judul'],
                'file'  => 'assets/img/wedding/' . $nama_aman,
            ];
        }
    }
} catch (mysqli_sql_exception $e) {
    $galeri_wedding = [];
}

// Ambil foto galeri beranda langsung dari tabel foto_layanan (beberapa foto terbaru per kategori).
$foto_galeri_layanan = [];
try {
    $res_fl = $koneksi->query(
        "SELECT f.id_foto, f.nama_file, l.id_layanan, l.nama_layanan, k.nama_kategori, k.slug
           FROM foto_layanan f
           JOIN layanan l ON l.id_layanan = f.id_layanan
           JOIN kategori k ON k.id_kategori = l.id_kategori
          WHERE l.status = 'tersedia'
            AND TRIM(l.nama_layanan) NOT LIKE '[%'
          ORDER BY k.id_kategori ASC, l.id_layanan DESC, f.urutan ASC, f.id_foto DESC"
    );
    $jumlah_per_slug = [];
    while ($rf = $res_fl->fetch_assoc()) {
        $slug_f = (string)$rf['slug'];
        if (($jumlah_per_slug[$slug_f] ?? 0) >= 2) {
            continue;
        }
        $nama_file_f = basename((string)($rf['nama_file'] ?? ''));
        if ($nama_file_f !== '' && is_file(__DIR__ . '/assets/img/' . $nama_file_f)) {
            $jumlah_per_slug[$slug_f] = ($jumlah_per_slug[$slug_f] ?? 0) + 1;
            $foto_galeri_layanan[] = [
                'label'  => strtoupper((string)$rf['nama_kategori']),
                'judul'  => (string)$rf['nama_layanan'],
                'sub'    => (string)$rf['nama_layanan'],
                'foto'   => 'assets/img/' . $nama_file_f,
                'tautan' => 'detail-layanan.php?id=' . (int)$rf['id_layanan'],
                'ikon'   => $slug_f,
            ];
        }
    }
} catch (mysqli_sql_exception $e) {
    $foto_galeri_layanan = [];
}

$foto_panel_gelap = is_file(__DIR__ . '/assets/img/defaults/about-stylist.jpg')
    ? 'assets/img/defaults/about-stylist.jpg?v=' . filemtime(__DIR__ . '/assets/img/defaults/about-stylist.jpg')
    : '';

// Kartu galeri beranda hanya diisi dari foto_layanan asli; disembunyikan jika belum ada foto.
$kartu_unggulan = $foto_galeri_layanan;

include 'includes/header.php';
?>

<main>

    <!-- 1. Hero luxury dark full-bleed -->
    <section class="lk-hero<?= $foto_hero === '' ? ' lk-hero-tanpa-foto' : '' ?>" aria-label="Beranda Restikey Pelaminan">
        <?php if ($foto_hero !== ''): ?>
            <img class="lk-hero-bg" src="<?= htmlspecialchars($foto_hero, ENT_QUOTES, 'UTF-8') ?>" alt="Restikey Pelaminan Wedding Organizer Kota Sungai Penuh">
        <?php endif; ?>
        <div class="lk-hero-overlay" aria-hidden="true"></div>

        <aside class="lk-hero-social" aria-label="Media sosial Restikey Pelaminan">
            <?php if (!empty($ig_link)): ?>
                <a href="<?= htmlspecialchars($ig_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Instagram</a>
                <span aria-hidden="true"></span>
            <?php endif; ?>
            <?php if (!empty($fb_link)): ?>
                <a href="<?= htmlspecialchars($fb_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
                <span aria-hidden="true"></span>
            <?php endif; ?>
            <?php if (!empty($wa_link)): ?>
                <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <?php endif; ?>
        </aside>

        <div class="container-xl lk-hero-inner">
            <div class="lk-hero-content">
                <div class="lk-eyebrow">Wedding Organizer &middot; Kota Sungai Penuh</div>
                <h1 class="lk-hero-title">
                    Restikey Pelaminan<br>
                    Hari Bahagia Anda
                    <span class="lk-hero-script">Sepenuh Hati</span>
                </h1>
                <p class="lk-hero-desc">
                    Sewa pelaminan, makeup pengantin, gaun adat &amp; modern, hingga hantaran dalam satu tempat. Lihat paket, cek jadwal kosong, dan pesan langsung dari website ini.
                </p>
                <div class="lk-hero-actions">
                    <a class="lk-btn lk-btn-gold" href="booking.php">
                        Booking Sekarang
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a class="lk-btn lk-btn-outline-light" href="layanan.php">
                        Lihat Layanan
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a class="lk-hero-wa-link" href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                        <span class="lk-hero-wa-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.4 8.4 0 0 1-12.5 7.3L3 20.5l1.7-5.2A8.4 8.4 0 1 1 21 11.5z"/>
                            </svg>
                        </span>
                        <span>
                            <strong>Tanya WhatsApp</strong>
                            <small><?= htmlspecialchars($wa_tampil, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Strip 4 layanan utama -->
    <section class="lk-strip" id="layanan" aria-label="Empat layanan utama">
        <div class="container-xl">
            <div class="row g-4">
                <?php foreach ($layanan as $item): ?>
                    <div class="col-sm-6 col-lg-3">
                        <a class="lk-strip-item" href="<?= htmlspecialchars($item['tautan'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="lk-strip-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><?= $ikon[$item['ikon']] ?></svg>
                            </span>
                            <span class="lk-strip-text">
                                <strong><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($item['teks'], ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3. Kartu galeri beranda (diambil dari foto_layanan; disembunyikan bila belum ada foto) -->
    <?php if (!empty($kartu_unggulan)): ?>
    <section class="lk-featured" id="galeri">
        <div class="container-xl">
            <div class="lk-featured-head">
                <div class="lk-featured-head-left">
                    <div class="lk-eyebrow lk-eyebrow-dark">Hasil Kerja &amp; Layanan</div>
                    <h2>Setiap Momen Menyimpan<br>Cerita Yang Indah</h2>
                </div>
                <div class="lk-featured-head-right">
                    <p>Pilih kategori layanan kami atau jelajahi hasil karya Restikey Pelaminan untuk acara impian Anda.</p>
                    <a class="lk-btn lk-btn-dark" href="layanan.php">
                        Lihat Semua Model
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            <div class="lk-cards-grid">
                <?php foreach ($kartu_unggulan as $kartu): ?>
                    <a class="lk-port-card" href="<?= htmlspecialchars($kartu['tautan'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($kartu['foto'] !== ''): ?>
                            <img src="<?= htmlspecialchars($kartu['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($kartu['judul'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php else: ?>
                            <div class="lk-port-placeholder" aria-hidden="true">
                                <?php if (isset($ikon[$kartu['ikon']])): ?>
                                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><?= $ikon[$kartu['ikon']] ?></svg>
                                <?php else: ?>
                                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                                        <circle cx="8.5" cy="9.5" r="1.5"/>
                                        <path d="M21 15l-5-5L5 20"/>
                                    </svg>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="lk-port-overlay" aria-hidden="true"></div>
                        <div class="lk-port-caption">
                            <strong><?= htmlspecialchars($kartu['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars($kartu['sub'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 4. Band gelap terbelah: Cara Pesan (editorial slider + visual studio) & Tentang Kami -->
    <section class="lk-dark-split" id="cara-pesan">
        <div class="container-xl">
            <div class="row g-0 lk-split-row">
                <div class="col-lg-6 lk-split-col lk-split-left">
                    <?php if ($foto_panel_gelap !== ''): ?>
                        <div class="lk-split-visual" aria-hidden="true">
                            <img src="<?= htmlspecialchars($foto_panel_gelap, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                        </div>
                    <?php endif; ?>

                    <div class="lk-quote-slider" id="lk-steps-slider" aria-label="Langkah pemesanan layanan">
                        <div class="lk-quote-mark" aria-hidden="true">&ldquo;</div>

                        <div class="lk-quote-slides">
                            <?php foreach ($langkah as $idx_l => $l): ?>
                                <article
                                    class="lk-quote-slide<?= $idx_l === 0 ? ' is-active' : '' ?>"
                                    role="tabpanel"
                                    id="lk-step-panel-<?= $idx_l ?>"
                                    aria-hidden="<?= $idx_l === 0 ? 'false' : 'true' ?>"
                                >
                                    <p class="lk-quote-text">&ldquo;<?= htmlspecialchars($l[2], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>

                                    <div class="lk-quote-stars" aria-label="Langkah <?= $idx_l + 1 ?> dari <?= count($langkah) ?>">
                                        <?php for ($s = 0; $s < count($langkah); $s++): ?>
                                            <span class="<?= $s <= $idx_l ? 'is-filled' : '' ?>" aria-hidden="true">&#9733;</span>
                                        <?php endfor; ?>
                                    </div>

                                    <div class="lk-quote-author">
                                        <span class="lk-quote-badge" aria-hidden="true"><?= htmlspecialchars($l[0], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div>
                                            <strong><?= htmlspecialchars($l[1], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span>Cara Pesan &middot; Langkah <?= $idx_l + 1 ?> dari <?= count($langkah) ?></span>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <div class="lk-quote-dots" role="tablist" aria-label="Pilih langkah pemesanan">
                            <?php foreach ($langkah as $idx_l => $l): ?>
                                <button
                                    type="button"
                                    class="lk-quote-dot<?= $idx_l === 0 ? ' is-active' : '' ?>"
                                    role="tab"
                                    aria-selected="<?= $idx_l === 0 ? 'true' : 'false' ?>"
                                    aria-controls="lk-step-panel-<?= $idx_l ?>"
                                    aria-label="Langkah <?= htmlspecialchars($l[0], ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($l[1], ENT_QUOTES, 'UTF-8') ?>"
                                ></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 lk-split-col lk-split-right">
                    <svg class="lk-botanical" viewBox="0 0 220 260" fill="none" stroke="currentColor" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M180 250C165 188 135 122 86 42"/>
                        <path d="M150 188C122 176 92 178 68 190C88 202 122 204 150 188Z"/>
                        <path d="M138 158C164 140 192 140 212 150C194 166 164 168 138 158Z"/>
                        <path d="M122 122C94 106 66 108 42 120C62 134 94 138 122 122Z"/>
                        <path d="M108 92C132 72 160 66 184 72C166 90 138 98 108 92Z"/>
                        <path d="M90 56C66 36 46 32 24 38C40 56 64 64 90 56Z"/>
                    </svg>

                    <div class="lk-eyebrow">Tentang Kami</div>
                    <h2 class="lk-about-title">
                        Restikey Pelaminan
                        <span class="lk-about-script">Kota Sungai Penuh</span>
                    </h2>
                    <p class="lk-about-desc">
                        Restikey Pelaminan adalah usaha jasa wedding organizer di Kota Sungai Penuh, Provinsi Jambi. Kami menyediakan sewa pelaminan, makeup pengantin, sewa gaun pengantin, dan hantaran dengan pengerjaan rapi serta pelayanan sepenuh hati.
                    </p>
                    <p class="lk-about-meta">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <?= htmlspecialchars($alamat_lengkap, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="lk-about-aksi">
                        <a class="lk-btn lk-btn-gold" href="tentang.php">
                            Tentang Kami
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Gallery Our Wedding (tampil penuh jika ada foto klien, atau ringkas editorial jika belum diisi) -->
    <?php if (!empty($galeri_wedding)): ?>
        <section class="bagian ow-bagian lk-ow-section" id="our-wedding">
            <div class="container-xl">
                <div class="judul-tengah ow-kepala">
                    <div class="lk-eyebrow lk-eyebrow-dark">Our Wedding</div>
                    <h2 class="ow-judul">Gallery Our Wedding</h2>
                    <p class="ow-subjudul">Kumpulan momen bahagia para pengantin dan keluarga yang telah mempercayakan hari istimewanya kepada Restikey Pelaminan.</p>
                </div>

                <div class="row g-4 g-lg-5 justify-content-center ow-grid">
                    <?php foreach ($galeri_wedding as $idx => $ow): ?>
                        <?php $caption_ow = $ow['judul'] !== '' ? $ow['judul'] : 'Momen Pernikahan Klien Restikey Pelaminan'; ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <figure class="ow-kartu">
                                <button
                                    type="button"
                                    class="ow-frame ow-frame-tombol"
                                    data-bs-toggle="modal"
                                    data-bs-target="#owLightboxModal"
                                    data-ow-index="<?= $idx ?>"
                                    data-ow-src="<?= htmlspecialchars($ow['file'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-ow-caption="<?= htmlspecialchars($caption_ow, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Perbesar foto: <?= htmlspecialchars($caption_ow, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <img src="<?= htmlspecialchars($ow['file'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($caption_ow, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                </button>
                                <?php if ($ow['judul'] !== ''): ?>
                                    <figcaption class="ow-caption"><?= htmlspecialchars($ow['judul'], ENT_QUOTES, 'UTF-8') ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php else: ?>
        <section class="lk-ow-compact" id="our-wedding" aria-label="Galeri momen klien">
            <div class="container-xl">
                <div class="lk-ow-compact-inner">
                    <div>
                        <div class="lk-eyebrow lk-eyebrow-dark">Our Wedding</div>
                        <h2 class="lk-ow-compact-title">Momen Asli Klien Restikey Pelaminan</h2>
                        <p class="lk-ow-compact-desc">Portofolio terbaru pelaminan, makeup pengantin, gaun, dan hantaran kami juga rutin dibagikan melalui media sosial resmi.</p>
                    </div>
                    <div class="lk-ow-compact-actions">
                        <?php if (!empty($ig_link)): ?>
                            <a class="lk-btn lk-btn-dark" href="<?= htmlspecialchars($ig_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                Lihat Instagram
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($wa_link)): ?>
                            <a class="lk-btn lk-btn-outline-dark" href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                Tanya Portofolio
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($galeri_wedding)): ?>
        <div class="modal fade ow-lightbox" id="owLightboxModal" tabindex="-1" aria-labelledby="owLightboxCaption" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header border-0 pb-2">
                        <span class="ow-lightbox-counter" id="owLightboxCounter">1 / <?= count($galeri_wedding) ?></span>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-0">
                        <div class="ow-lightbox-stage">
                            <button type="button" class="ow-lightbox-nav ow-prev" id="owLightboxPrev" aria-label="Foto sebelumnya">&lsaquo;</button>
                            <img id="owLightboxImg" src="" alt="">
                            <button type="button" class="ow-lightbox-nav ow-next" id="owLightboxNext" aria-label="Foto berikutnya">&rsaquo;</button>
                        </div>
                        <p class="ow-lightbox-caption" id="owLightboxCaption"></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 6. Lokasi kami (pin Google Maps + info studio) -->
    <?php
    $lokasi_kelas_bagian = 'bagian lk-lokasi-wrap';
    $lokasi_jam_layanan  = '';
    include 'includes/seksi-lokasi.php';
    ?>

    <!-- 7. Bar ajakan booking horizontal -->
    <section class="lk-cta-bar" aria-label="Ajakan booking">
        <div class="container-xl">
            <div class="lk-cta-inner">
                <div class="lk-cta-left">
                    <span class="lk-cta-icon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path d="M16 2v4M8 2v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>
                        </svg>
                    </span>
                    <h2>Sudah Punya<br>Tanggal Impian?</h2>
                </div>
                <div class="lk-cta-mid">
                    <p>Cek apakah tanggalnya masih kosong, lalu amankan layanan Anda sekarang.</p>
                </div>
                <div class="lk-cta-right">
                    <a class="lk-btn lk-btn-dark" href="booking.php">
                        Cek Jadwal &amp; Booking
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

</main>

<?php include 'includes/footer.php'; ?>
