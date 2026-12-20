<?php
// Bagian lokasi terpadu (dipakai di beranda dan halaman Tentang Kami).
// Variabel konfigurasi ($nama_lokasi_maps, $alamat_lengkap, $plus_code, $tautan_peta, $tautan_rute, $peta_embed, $wa_link, $wa_tampil)
// bersumber dari includes/header.php.
$lokasi_kelas_bagian = $lokasi_kelas_bagian ?? 'bagian bagian-blush';
$lokasi_jam_layanan  = $lokasi_jam_layanan ?? '';
if (!isset($wa_tampil)) {
    $pengaturan_lokasi = require __DIR__ . '/../config/pengaturan.php';
    $wa_tampil = (string)($pengaturan_lokasi['wa_tampil'] ?? '');
}
?>
<section class="<?= htmlspecialchars($lokasi_kelas_bagian, ENT_QUOTES, 'UTF-8') ?>" id="lokasi">
    <div class="container">
        <div class="row align-items-center justify-content-between g-4 g-lg-5">
            <div class="col-lg-5 tt-lokasi-info">
                <div class="label-kecil">Kunjungi studio</div>
                <h2>Lokasi kami</h2>

                <div class="tt-lokasi-kartu">
                    <div class="tt-lokasi-item">
                        <span class="tt-lokasi-ikon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </span>
                        <div class="tt-lokasi-teks">
                            <span class="tt-lokasi-label">Titik lokasi</span>
                            <p class="tt-alamat"><?= htmlspecialchars($alamat_lengkap, ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="tt-lokasi-meta">
                                <span class="tt-plus-code"><?= htmlspecialchars($plus_code, ENT_QUOTES, 'UTF-8') ?></span>
                                <button
                                    type="button"
                                    class="tt-salin-btn"
                                    data-alamat="<?= htmlspecialchars($nama_lokasi_maps . ', ' . $alamat_lengkap . ' (' . $plus_code . ')', ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="9" y="9" width="13" height="13" rx="2"/>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                    </svg>
                                    <span>Salin alamat</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php if ($lokasi_jam_layanan !== ''): ?>
                        <div class="tt-lokasi-item">
                            <span class="tt-lokasi-ikon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 2"/>
                                </svg>
                            </span>
                            <div class="tt-lokasi-teks">
                                <span class="tt-lokasi-label">Jam layanan</span>
                                <p><?= htmlspecialchars($lokasi_jam_layanan, ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <a class="tt-lokasi-item tt-lokasi-item-link" href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                        <span class="tt-lokasi-ikon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.4 8.4 0 0 1-12.5 7.3L3 20.5l1.7-5.2A8.4 8.4 0 1 1 21 11.5z"/>
                            </svg>
                        </span>
                        <div class="tt-lokasi-teks">
                            <span class="tt-lokasi-label">WhatsApp</span>
                            <p class="tt-wa-link"><?= htmlspecialchars((string)$wa_tampil, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="tt-lokasi-row-aksi">Chat &rarr;</span>
                    </a>
                </div>

                <div class="tt-lokasi-aksi">
                    <a class="btn btn-primary rounded-pill tombol tt-tombol-peta" href="<?= htmlspecialchars($tautan_rute, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polygon points="3 11 22 2 13 21 11 13 3 11"/>
                        </svg>
                        Petunjuk Arah
                    </a>
                    <a class="btn btn-outline-primary rounded-pill tombol tombol-garis tt-tombol-peta" href="<?= htmlspecialchars($tautan_peta, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                        Buka di Google Maps
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="tt-peta-kartu">
                    <div class="tt-peta tt-peta-embed">
                        <iframe
                            src="<?= htmlspecialchars($peta_embed, ENT_QUOTES, 'UTF-8') ?>"
                            title="Peta lokasi <?= htmlspecialchars($nama_lokasi_maps, ENT_QUOTES, 'UTF-8') ?> di <?= htmlspecialchars($alamat_lengkap, ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    </div>
                    <div class="tt-peta-bar">
                        <div class="tt-peta-bar-info">
                            <span class="tt-peta-pin-badge" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/>
                                </svg>
                            </span>
                            <div>
                                <strong><?= htmlspecialchars($nama_lokasi_maps, ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($plus_code, ENT_QUOTES, 'UTF-8') ?> &middot; Koto Tuo, Kota Sungai Penuh 37171</span>
                            </div>
                        </div>
                        <a class="tt-peta-bar-link" href="<?= htmlspecialchars($tautan_peta, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                            Peta besar &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
