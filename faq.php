<?php
require_once 'includes/fungsi.php';

$halaman_aktif = 'faq';
$judul_halaman = 'FAQ | Restikey Pelaminan';

$daftar_faq = [
    [
        'tanya' => 'Bagaimana cara memesan layanan?',
        'jawab' => '[Jelaskan alur: pilih layanan, cek jadwal, isi form booking, lalu konfirmasi lewat WhatsApp.]',
    ],
    [
        'tanya' => 'Bagaimana cara keep tanggal makeup?',
        'jawab' => '[Jelaskan cara keep tanggal makeup: pilih layanan makeup pada form booking, tentukan tanggal acara, lalu konfirmasi uang muka bersama pemilik lewat WhatsApp.]',
    ],
    [
        'tanya' => 'Berapa lama gaun pengantin bisa disewa?',
        'jawab' => '[Jelaskan durasi sewa gaun pengantin, jadwal fitting sebelum acara, serta ketentuan pengembalian.]',
    ],
    [
        'tanya' => 'Apakah bisa membayar uang muka lewat website?',
        'jawab' => '[Pembayaran tidak dilakukan di website. Uang muka disepakati langsung dengan pemilik lewat WhatsApp setelah mengirim form booking.]',
    ],
    [
        'tanya' => 'Apakah layanan tersedia di luar Kota Sungai Penuh?',
        'jawab' => '[Jelaskan cakupan layanan di Kota Sungai Penuh dan sekitarnya serta penyesuaian biaya transportasi untuk luar area.]',
    ],
];

$syarat_ketentuan = [
    '[Aturan keep tanggal dan batas waktu konfirmasi.]',
    '[Ketentuan uang muka, disepakati langsung dengan pemilik.]',
    '[Aturan pembatalan dan perubahan jadwal.]',
    '[Ketentuan sewa gaun: lama sewa, kerusakan, dan pengembalian.]',
];

include 'includes/header.php';
?>

<main>
    <section class="fq-bagian">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 fq-wadah">
                    <div class="fq-kepala">
                        <div class="label-kecil">Pertanyaan umum</div>
                        <h1>Pertanyaan yang sering ditanyakan</h1>
                        <p>Jawaban di bawah ini membantu Anda tanpa perlu menunggu balasan chat.</p>
                    </div>

                    <div class="accordion fq-accordion" id="fq-bs-accordion">
                        <?php foreach ($daftar_faq as $indeks => $item): ?>
                            <?php $terbuka = $indeks === 0; ?>
                            <div class="accordion-item fq-item">
                                <h2 class="accordion-header" id="fq-head-<?= $indeks ?>">
                                    <button
                                        class="accordion-button <?= $terbuka ? '' : 'collapsed' ?> fq-bs-tanya"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#fq-jawab-<?= $indeks ?>"
                                        aria-expanded="<?= $terbuka ? 'true' : 'false' ?>"
                                        aria-controls="fq-jawab-<?= $indeks ?>"
                                    >
                                        <?= e($item['tanya']) ?>
                                    </button>
                                </h2>
                                <div
                                    id="fq-jawab-<?= $indeks ?>"
                                    class="accordion-collapse collapse <?= $terbuka ? 'show' : '' ?>"
                                    aria-labelledby="fq-head-<?= $indeks ?>"
                                    data-bs-parent="#fq-bs-accordion"
                                >
                                    <div class="accordion-body fq-bs-jawab">
                                        <?= e($item['jawab']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <section class="fq-syarat" aria-labelledby="fq-syarat-judul">
                        <h2 id="fq-syarat-judul">Syarat dan ketentuan booking</h2>
                        <ol class="fq-syarat-daftar">
                            <?php foreach ($syarat_ketentuan as $nomor => $aturan): ?>
                                <li>
                                    <span class="fq-syarat-angka"><?= $nomor + 1 ?></span>
                                    <span><?= e($aturan) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>

                    <div class="fq-bawah">
                        <p>Belum menemukan jawabannya?</p>
                        <a class="btn rounded-pill tombol fq-tombol-wa" href="<?= e($wa_link) ?>" target="_blank" rel="noopener">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.7-5.2A8.5 8.5 0 1 1 21 12z"/></svg>
                            Tanya via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
