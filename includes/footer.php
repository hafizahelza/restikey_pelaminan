<footer class="footer lk-footer" id="kontak">
    <div class="container-xl">
        <div class="row g-4 g-lg-5 lk-footer-grid">
            <div class="col-lg-3 col-md-6 footer-kolom lk-footer-brand-col">
                <a class="lk-footer-brand" href="index.php">
                    <img src="assets/img/logo-restikey.jpeg" alt="Logo Restikey Pelaminan" width="42" height="42">
                    <span>
                        <strong class="footer-logo">RESTIKEY</strong>
                        <small>PELAMINAN</small>
                    </span>
                </a>
                <p class="lk-footer-desc">Layanan wedding organizer di Kota Sungai Penuh, Jambi. Sewa pelaminan, makeup pengantin, gaun adat &amp; modern, dan hantaran dalam satu tempat.</p>
            </div>

            <div class="col-lg-2 col-sm-6 col-6 footer-kolom">
                <h4>Tautan Cepat</h4>
                <ul class="lk-footer-links">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="tentang.php">Tentang Kami</a></li>
                    <li><a href="index.php#galeri">Galeri</a></li>
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="cek-status.php">Cek Status</a></li>
                    <li><a href="booking.php">Booking Sekarang</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-sm-6 col-6 footer-kolom">
                <h4>Layanan</h4>
                <ul class="lk-footer-links">
                    <li><a href="layanan.php#pelaminan">Sewa Pelaminan</a></li>
                    <li><a href="layanan.php#makeup">Makeup Pengantin</a></li>
                    <li><a href="layanan.php#gaun">Sewa Gaun Pengantin</a></li>
                    <li><a href="layanan.php#hantaran">Hantaran</a></li>
                    <li><a href="index.php#our-wedding">Gallery Our Wedding</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-sm-6 col-md-4 footer-kolom">
                <h4>Ikuti Kami</h4>
                <ul class="lk-footer-sosmed-list" aria-label="Media sosial Restikey Pelaminan">
                    <?php if (!empty($ig_link)): ?>
                        <li>
                            <a href="<?= htmlspecialchars($ig_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/>
                                    <circle cx="12" cy="12" r="4.2"/>
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                </svg>
                                Instagram
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($fb_link)): ?>
                        <li>
                            <a href="<?= htmlspecialchars($fb_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M13.5 21.5v-8.2h2.75l.41-3.2H13.5V8.05c0-.93.26-1.56 1.59-1.56h1.7V3.63a22.8 22.8 0 0 0-2.48-.13c-2.45 0-4.13 1.5-4.13 4.24v2.36H7.4v3.2h2.78v8.2h3.32z"/>
                                </svg>
                                Facebook
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($wa_link)): ?>
                        <li>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20.5 11.8a8.5 8.5 0 0 1-12.55 7.45L3.5 20.5l1.3-4.3a8.5 8.5 0 1 1 15.7-4.4z"/>
                                </svg>
                                WhatsApp
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?= htmlspecialchars($tautan_peta, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            Google Maps
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-lg-3 col-sm-6 col-md-8 footer-kolom">
                <h4>Hubungi Kami</h4>
                <ul class="lk-footer-kontak">
                    <?php if (!empty($wa_link) && !empty($wa_tampil)): ?>
                        <li>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <span><?= htmlspecialchars($wa_tampil, ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($jam_operasional)): ?>
                        <li>
                            <span class="footer-alamat-wrap">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 2"/>
                                </svg>
                                <span><?= htmlspecialchars($jam_operasional, ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a class="footer-alamat-wrap" href="<?= htmlspecialchars($tautan_peta, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka lokasi <?= htmlspecialchars($nama_lokasi_maps, ENT_QUOTES, 'UTF-8') ?> di Google Maps">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span class="footer-alamat-isi">
                                <span class="footer-alamat-link"><?= htmlspecialchars($alamat_lengkap, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="footer-alamat-aksi">Lihat titik lokasi di Google Maps &rarr;</span>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-hak lk-footer-hak">&copy; <?= date('Y') ?> Restikey Pelaminan. Seluruh hak dilindungi.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
