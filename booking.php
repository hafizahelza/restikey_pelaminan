<?php
date_default_timezone_set('Asia/Jakarta');
require_once 'config/koneksi.php';
require_once 'includes/fungsi.php';

$halaman_aktif = 'booking';
$judul_halaman = 'Booking Online | Restikey Pelaminan';

// Ambil daftar kategori layanan
$kategori = $koneksi->query(
    "SELECT id_kategori, nama_kategori, slug FROM kategori ORDER BY id_kategori"
)->fetch_all(MYSQLI_ASSOC);

// Ambil seluruh layanan yang tersedia (kecuali data placeholder diawali "[") untuk perhitungan biaya
$semua_layanan = $koneksi->query(
    "SELECT l.id_layanan, l.nama_layanan, l.harga, k.slug
       FROM layanan l
       JOIN kategori k ON k.id_kategori = l.id_kategori
      WHERE l.status = 'tersedia'
        AND TRIM(l.nama_layanan) NOT LIKE '[%'
      ORDER BY k.id_kategori ASC, l.id_layanan ASC"
)->fetch_all(MYSQLI_ASSOC);

$layanan_per_slug = [];
$peta_layanan_id  = [];
foreach ($semua_layanan as $item_lay) {
    $id_int = (int)$item_lay['id_layanan'];
    $slug_k = (string)$item_lay['slug'];
    $layanan_per_slug[$slug_k][] = $item_lay;
    $peta_layanan_id[$id_int]   = $item_lay;
}

// Model pelaminan tersedia untuk dropdown khusus pelaminan
$model_pelaminan = $layanan_per_slug['pelaminan'] ?? [];

// Jika datang dari tombol "Pesan layanan ini" (?layanan=ID), tandai kategori & paket terkait
$layanan_terpilih_id = filter_input(INPUT_GET, 'layanan', FILTER_VALIDATE_INT);
$slug_terpilih = '';
$pelaminan_terpilih_id = 0;
$pilihan_awal = [];

if ($layanan_terpilih_id && isset($peta_layanan_id[$layanan_terpilih_id])) {
    $row = $peta_layanan_id[$layanan_terpilih_id];
    $slug_terpilih = $row['slug'];
    $pilihan_awal[$slug_terpilih] = (int)$row['id_layanan'];
    if ($row['slug'] === 'pelaminan') {
        $pelaminan_terpilih_id = (int)$row['id_layanan'];
    }
}

$label_kategori = [
    'pelaminan' => 'Sewa pelaminan',
    'makeup'    => 'Makeup pengantin (keep makeup)',
    'gaun'      => 'Sewa gaun pengantin',
    'hantaran'  => 'Hantaran',
];

$slug_valid = array_column($kategori, 'slug');
if (empty($slug_valid)) {
    $slug_valid = array_keys($label_kategori);
}

$peta_pelaminan = [];
foreach ($model_pelaminan as $m) {
    $peta_pelaminan[(int)$m['id_layanan']] = $m['nama_layanan'];
}

$nilai_awal = [
    'nama'            => '',
    'whatsapp'        => '',
    'layanan'         => $slug_terpilih !== '' ? [$slug_terpilih] : [],
    'tanggal_acara'   => '',
    'tanggal_iso'     => '',
    'tanggal_fitting' => '',
    'jam_fitting'     => '',
    'id_pelaminan'    => $pelaminan_terpilih_id,
    'pilihan'         => $pilihan_awal,
    'lokasi_acara'    => '',
    'catatan'         => '',
];

// Tangani pengiriman form booking dan simpan ke database
$pesan_sukses                 = '';
$pesan_error                  = '';
$ada_bentrok_menunggu         = false;
$ada_bentrok_fitting_menunggu = false;
$booking_tersimpan            = null;
$nilai                = $nilai_awal;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nilai['nama']            = trim((string)($_POST['nama'] ?? ''));
    $nilai['whatsapp']        = trim((string)($_POST['whatsapp'] ?? ''));
    $layanan_mentah           = isset($_POST['layanan']) && is_array($_POST['layanan']) ? $_POST['layanan'] : [];
    $nilai['layanan']         = array_values(array_unique(array_intersect(array_map('strval', $layanan_mentah), $slug_valid)));
    $nilai['tanggal_acara']   = trim((string)($_POST['tanggal_acara'] ?? ''));
    $nilai['tanggal_iso']     = trim((string)($_POST['tanggal_iso'] ?? ''));
    $nilai['tanggal_fitting'] = trim((string)($_POST['tanggal_fitting'] ?? ''));
    $nilai['jam_fitting']     = trim((string)($_POST['jam_fitting'] ?? ''));
    $nilai['id_pelaminan']    = (int)($_POST['id_pelaminan'] ?? 0);
    $pilihan_mentah           = isset($_POST['pilihan']) && is_array($_POST['pilihan']) ? $_POST['pilihan'] : [];
    $nilai['pilihan']         = [];
    foreach ($pilihan_mentah as $p_slug => $p_id) {
        $p_id_int = (int)$p_id;
        if ($p_id_int > 0 && isset($peta_layanan_id[$p_id_int]) && $peta_layanan_id[$p_id_int]['slug'] === $p_slug) {
            $nilai['pilihan'][$p_slug] = $p_id_int;
        }
    }
    $nilai['lokasi_acara']    = trim((string)($_POST['lokasi_acara'] ?? ''));
    $nilai['catatan']         = trim((string)($_POST['catatan'] ?? ''));

    if ($nilai['id_pelaminan'] > 0 && isset($peta_pelaminan[$nilai['id_pelaminan']]) && !in_array('pelaminan', $nilai['layanan'], true)) {
        $nilai['layanan'][] = 'pelaminan';
    }

    if ($nilai['tanggal_iso'] === '' && $nilai['tanggal_acara'] !== '') {
        $bulan_id_map = [
            'januari' => '01', 'februari' => '02', 'maret' => '03', 'april' => '04',
            'mei' => '05', 'juni' => '06', 'juli' => '07', 'agustus' => '08',
            'september' => '09', 'oktober' => '10', 'november' => '11', 'desember' => '12',
        ];
        if (preg_match('/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/', $nilai['tanggal_acara'], $cocok_tgl)) {
            $bln_kunci = strtolower($cocok_tgl[2]);
            if (isset($bulan_id_map[$bln_kunci])) {
                $nilai['tanggal_iso'] = sprintf('%04d-%02s-%02d', (int)$cocok_tgl[3], $bulan_id_map[$bln_kunci], (int)$cocok_tgl[1]);
            }
        }
    }

    $tgl_acara_obj = DateTimeImmutable::createFromFormat('Y-m-d', $nilai['tanggal_iso']);
    $tgl_acara_sah = $tgl_acara_obj && $tgl_acara_obj->format('Y-m-d') === $nilai['tanggal_iso'];
    $hari_ini_str  = date('Y-m-d');

    $tgl_fitting_sah = true;
    if ($nilai['tanggal_fitting'] !== '') {
        $tgl_fitting_obj = DateTimeImmutable::createFromFormat('Y-m-d', $nilai['tanggal_fitting']);
        $tgl_fitting_sah = (bool)($tgl_fitting_obj && $tgl_fitting_obj->format('Y-m-d') === $nilai['tanggal_fitting']);
    }

    $jam_fitting_sah = true;
    if ($nilai['jam_fitting'] !== '') {
        $jam_fitting_sah = (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $nilai['jam_fitting']);
    }

    $wa_normal = validasi_whatsapp($nilai['whatsapp']);

    // Resolusi id_layanan spesifik untuk setiap kategori yang dicentang
    $layanan_terpilih_map = [];
    $kategori_belum_pilih = [];
    foreach ($nilai['layanan'] as $slug) {
        if ($slug === 'pelaminan') {
            if ($nilai['id_pelaminan'] > 0 && isset($peta_pelaminan[$nilai['id_pelaminan']])) {
                $layanan_terpilih_map[$slug] = $nilai['id_pelaminan'];
            } else {
                $kategori_belum_pilih[] = 'model pelaminan';
            }
        } else {
            $item_kat_tersedia = $layanan_per_slug[$slug] ?? [];
            $id_pil = (int)($nilai['pilihan'][$slug] ?? 0);
            if ($id_pil > 0 && isset($peta_layanan_id[$id_pil]) && $peta_layanan_id[$id_pil]['slug'] === $slug) {
                $layanan_terpilih_map[$slug] = $id_pil;
            } elseif (!empty($item_kat_tersedia)) {
                $kategori_belum_pilih[] = strtolower($label_kategori[$slug] ?? $slug);
            }
        }
    }

    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($nilai['nama'] === '' || $nilai['whatsapp'] === '' || empty($nilai['layanan']) || !$tgl_acara_sah) {
        $pesan_error = 'Mohon lengkapi nama lengkap, nomor WhatsApp, minimal satu layanan, dan pilih tanggal acara dari kalender.';
    } elseif ($wa_normal === null) {
        $pesan_error = 'Nomor WhatsApp hanya boleh berisi angka dengan panjang 9 sampai 15 digit.';
    } elseif (!empty($kategori_belum_pilih)) {
        $pesan_error = 'Silakan pilih paket atau item spesifik untuk: ' . implode(', ', $kategori_belum_pilih) . '.';
    } elseif ($nilai['tanggal_iso'] < $hari_ini_str) {
        $pesan_error = 'Tanggal acara tidak boleh berada di masa lalu. Silakan pilih tanggal lain.';
    } elseif (!$tgl_fitting_sah) {
        $pesan_error = 'Format tanggal rencana fitting gaun tidak valid.';
    } elseif (!$jam_fitting_sah) {
        $pesan_error = 'Format jam rencana fitting tidak valid.';
    } else {
        try {
            $koneksi->begin_transaction();

            // 0. Cek bentrok di server memakai satu sumber kebenaran cek_bentrok_untuk_layanan()
            $hasil_bt_bk = cek_bentrok_untuk_layanan(
                $koneksi,
                array_values($layanan_terpilih_map),
                [$nilai['tanggal_iso']]
            );
            if (!empty($hasil_bt_bk['dikonfirmasi'])) {
                $koneksi->rollback();
                $daftar_penuh_nama = array_values(array_unique(array_column($hasil_bt_bk['dikonfirmasi'], 'nama_layanan')));
                $pesan_error = 'Tanggal ' . ($nilai['tanggal_acara'] !== '' ? $nilai['tanggal_acara'] : $nilai['tanggal_iso'])
                    . ' sudah penuh untuk layanan: ' . implode(', ', $daftar_penuh_nama)
                    . '. Silakan pilih tanggal lain.';
            } else {
                $hasil_bt_fit = ['dikonfirmasi' => [], 'menunggu' => []];
                if ($nilai['tanggal_fitting'] !== '' && $nilai['jam_fitting'] !== '') {
                    $hasil_bt_fit = cek_bentrok_fitting($koneksi, $nilai['tanggal_fitting'], $nilai['jam_fitting']);
                }
                if (!empty($hasil_bt_fit['dikonfirmasi'])) {
                    $koneksi->rollback();
                    $tgl_fit_teks = format_tanggal_singkat_id($nilai['tanggal_fitting']);
                    $pesan_error  = 'Jadwal fitting pada ' . $tgl_fit_teks . ' pukul ' . $nilai['jam_fitting']
                        . ' sudah dipakai oleh pesanan lain yang dikonfirmasi. Silakan pilih tanggal atau jam fitting lain.';
                } else {
                    $ada_bentrok_menunggu         = !empty($hasil_bt_bk['menunggu']);
                    $ada_bentrok_fitting_menunggu = !empty($hasil_bt_fit['menunggu']);
                // 1. Pakai ulang baris pelanggan bila nomor WhatsApp sudah terdaftar
                $wa_awalan_nol = str_starts_with($wa_normal, '62') ? ('0' . substr($wa_normal, 2)) : $wa_normal;
                $stmt_cek_pel  = $koneksi->prepare(
                    "SELECT id_pelanggan FROM pelanggan WHERE no_whatsapp = ? OR no_whatsapp = ? LIMIT 1"
                );
                $stmt_cek_pel->bind_param('ss', $wa_normal, $wa_awalan_nol);
                $stmt_cek_pel->execute();
                $pel_lama = $stmt_cek_pel->get_result()->fetch_assoc();
                $stmt_cek_pel->close();

                if ($pel_lama) {
                    $id_pelanggan = (int)$pel_lama['id_pelanggan'];
                } else {
                    $stmt_pel = $koneksi->prepare("INSERT INTO pelanggan (nama_lengkap, no_whatsapp) VALUES (?, ?)");
                    $stmt_pel->bind_param('ss', $nilai['nama'], $wa_normal);
                    $stmt_pel->execute();
                    $id_pelanggan = (int)$koneksi->insert_id;
                    $stmt_pel->close();
                }

                // 2. Buat kode booking unik (maks 20 karakter)
                $kode_booking = '';
                $stmt_cek_kode = $koneksi->prepare("SELECT 1 FROM pemesanan WHERE kode_booking = ? LIMIT 1");
                for ($i = 0; $i < 10; $i++) {
                    $kandidat = 'RP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                    $stmt_cek_kode->bind_param('s', $kandidat);
                    $stmt_cek_kode->execute();
                    if ($stmt_cek_kode->get_result()->num_rows === 0) {
                        $kode_booking = $kandidat;
                        break;
                    }
                }
                $stmt_cek_kode->close();
                if ($kode_booking === '') {
                    $kode_booking = 'RP-' . date('ymdHis');
                }

                // 3. Simpan pemesanan (termasuk nama_pemesan dari form dan lokasi_acara opsional)
                $nama_pemesan_db = mb_substr($nilai['nama'], 0, 120);
                $lokasi_db       = $nilai['lokasi_acara'] !== '' ? mb_substr($nilai['lokasi_acara'], 0, 255) : null;
                $catatan_db      = $nilai['catatan'] !== '' ? $nilai['catatan'] : null;
                $stmt_pes = $koneksi->prepare(
                    "INSERT INTO pemesanan (kode_booking, id_pelanggan, nama_pemesan, tanggal_acara, lokasi_acara, catatan, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'menunggu')"
                );
                $stmt_pes->bind_param('sissss', $kode_booking, $id_pelanggan, $nama_pemesan_db, $nilai['tanggal_iso'], $lokasi_db, $catatan_db);
                $stmt_pes->execute();
                $id_pemesanan = (int)$koneksi->insert_id;
                $stmt_pes->close();

                // 4. Simpan detail_pemesanan sesuai id_layanan spesifik yang dipilih
                $stmt_det = $koneksi->prepare("INSERT INTO detail_pemesanan (id_pemesanan, id_layanan) VALUES (?, ?)");
                $layanan_tersimpan_id = [];
                foreach ($layanan_terpilih_map as $id_layanan_item) {
                    if ($id_layanan_item > 0 && !isset($layanan_tersimpan_id[$id_layanan_item])) {
                        $layanan_tersimpan_id[$id_layanan_item] = true;
                        $stmt_det->bind_param('ii', $id_pemesanan, $id_layanan_item);
                        $stmt_det->execute();
                    }
                }
                $stmt_det->close();

                // 5. Simpan jadwal agar otomatis masuk ke Kalender Jadwal admin
                $stmt_jdw = $koneksi->prepare(
                    "INSERT INTO jadwal (id_pemesanan, jenis, tanggal, jam, keterangan) VALUES (?, ?, ?, ?, ?)"
                );
                $peta_jenis_slug = [
                    'pelaminan' => ['jenis' => 'pemasangan_pelaminan', 'default_ket' => 'Pemasangan pelaminan'],
                    'makeup'    => ['jenis' => 'keep_makeup',          'default_ket' => 'Keep makeup pengantin'],
                    'gaun'      => ['jenis' => 'sewa_baju',            'default_ket' => 'Sewa gaun pengantin'],
                    'hantaran'  => ['jenis' => 'hantaran',             'default_ket' => 'Hantaran'],
                ];

                $jam_kosong = null;
                foreach ($nilai['layanan'] as $slug) {
                    if (isset($peta_jenis_slug[$slug])) {
                        $jenis_jdw   = $peta_jenis_slug[$slug]['jenis'];
                        $id_lay_jdw  = $layanan_terpilih_map[$slug] ?? 0;
                        $ket_jdw     = ($id_lay_jdw > 0 && isset($peta_layanan_id[$id_lay_jdw]))
                            ? $peta_layanan_id[$id_lay_jdw]['nama_layanan']
                            : $peta_jenis_slug[$slug]['default_ket'];
                        $stmt_jdw->bind_param('issss', $id_pemesanan, $jenis_jdw, $nilai['tanggal_iso'], $jam_kosong, $ket_jdw);
                        $stmt_jdw->execute();
                    }
                }

                if ($nilai['tanggal_fitting'] !== '') {
                    $jenis_fit = 'fitting_baju';
                    $jam_fit   = $nilai['jam_fitting'] !== '' ? ($nilai['jam_fitting'] . ':00') : null;
                    $ket_fit   = 'Rencana fitting gaun';
                    $stmt_jdw->bind_param('issss', $id_pemesanan, $jenis_fit, $nilai['tanggal_fitting'], $jam_fit, $ket_fit);
                    $stmt_jdw->execute();
                }
                $stmt_jdw->close();

                $koneksi->commit();

                $daftar_nama_layanan = [];
                foreach ($nilai['layanan'] as $slug) {
                    $id_sim = $layanan_terpilih_map[$slug] ?? 0;
                    if ($id_sim > 0 && isset($peta_layanan_id[$id_sim])) {
                        $daftar_nama_layanan[] = $peta_layanan_id[$id_sim]['nama_layanan'];
                    } else {
                        $daftar_nama_layanan[] = $label_kategori[$slug] ?? $slug;
                    }
                }
                $total_estimasi   = 0.0;
                $ada_harga_kosong = false;
                foreach (array_keys($layanan_tersimpan_id) as $id_lay_simpan) {
                    $info_lay = $peta_layanan_id[$id_lay_simpan] ?? null;
                    if ($info_lay && $info_lay['harga'] !== null && $info_lay['harga'] !== '' && (float)$info_lay['harga'] > 0) {
                        $total_estimasi += (float)$info_lay['harga'];
                    } else {
                        $ada_harga_kosong = true;
                    }
                }
                $layanan_teks = implode(', ', $daftar_nama_layanan);
                $tanggal_teks = $nilai['tanggal_acara'] !== '' ? $nilai['tanggal_acara'] : $nilai['tanggal_iso'];

                $booking_tersimpan = [
                    'kode'             => $kode_booking,
                    'nama'             => $nilai['nama'],
                    'layanan_teks'     => $layanan_teks,
                    'tanggal_teks'     => $tanggal_teks,
                    'total_estimasi'   => $total_estimasi,
                    'ada_harga_kosong' => $ada_harga_kosong,
                ];
                $pesan_sukses = 'Booking berhasil disimpan. Simpan kode booking Anda untuk memantau status pesanan.';
                $nilai        = $nilai_awal;
                }
            }
        } catch (Throwable $e) {
            $koneksi->rollback();
            $pesan_error = 'Terjadi kendala saat menyimpan data booking. Silakan coba lagi.';
        }
    }
}

// Ambil tanggal penuh awal hanya dari pesanan berstatus 'dikonfirmasi' untuk layanan yang sedang terpilih
$id_layanan_awal_penuh = [];
if (in_array('pelaminan', $nilai['layanan'], true) && $nilai['id_pelaminan'] > 0) {
    $id_layanan_awal_penuh[] = (int)$nilai['id_pelaminan'];
}
foreach ($nilai['layanan'] as $slug_awal) {
    if ($slug_awal !== 'pelaminan' && isset($nilai['pilihan'][$slug_awal]) && (int)$nilai['pilihan'][$slug_awal] > 0) {
        $id_layanan_awal_penuh[] = (int)$nilai['pilihan'][$slug_awal];
    }
}
$tanggal_penuh = [];
try {
    if (!empty($id_layanan_awal_penuh)) {
        $tanggal_penuh = daftar_tanggal_penuh($koneksi, $id_layanan_awal_penuh);
    }
} catch (Throwable $e) {
    $tanggal_penuh = [];
}

include 'includes/header.php';
?>

<main>
    <section class="bk-atas">
        <div class="container">
            <div class="label-kecil">Booking online</div>
            <h1>Amankan tanggal pernikahan Anda</h1>
            <p class="bk-sub">Pilih tanggal yang masih kosong, isi data Anda, lalu kirim. Pemilik akan menghubungi Anda untuk kesepakatan dan uang muka.</p>
        </div>
    </section>

    <section class="bk-utama">
        <div class="container">
            <div class="row g-4 align-items-start">
                <!-- Formulir data pemesan -->
                <div class="col-lg-7">
                    <div class="card bk-kartu">
                        <h2>Data pemesan</h2>

                        <?php if ($pesan_error !== ''): ?>
                            <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_error) ?></div>
                        <?php endif; ?>
                        <?php if ($pesan_sukses !== ''): ?>
                            <div class="alert alert-success bk-alert bk-alert-sukses" role="status">
                                <div><?= e($pesan_sukses) ?></div>
                                <?php if ($booking_tersimpan !== null): ?>
                                    <div class="mt-2">
                                        Kode booking Anda: <strong><?= e($booking_tersimpan['kode']) ?></strong> &middot;
                                        <a href="cek-status.php?kode=<?= rawurlencode($booking_tersimpan['kode']) ?>" class="text-decoration-underline">Cek status pesanan</a>
                                    </div>
                                    <?php if ($booking_tersimpan['total_estimasi'] > 0): ?>
                                        <div class="mt-1">
                                            Perkiraan total biaya: <strong><?= e(rupiah($booking_tersimpan['total_estimasi'])) ?></strong><?= $booking_tersimpan['ada_harga_kosong'] ? ' (+ layanan konsultasi)' : '' ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($ada_bentrok_menunggu || $ada_bentrok_fitting_menunggu): ?>
                                    <div class="alert alert-warning bk-alert mt-2 mb-0" role="status">
                                        <?php if ($ada_bentrok_menunggu && $ada_bentrok_fitting_menunggu): ?>
                                            Tanggal acara dan jadwal fitting ini juga diajukan pelanggan lain dan masih menunggu konfirmasi. Pemilik akan menghubungi Anda untuk kepastian.
                                        <?php elseif ($ada_bentrok_fitting_menunggu): ?>
                                            Jadwal fitting ini juga diajukan pelanggan lain dan masih menunggu konfirmasi. Pemilik akan menghubungi Anda untuk kepastian.
                                        <?php else: ?>
                                            Tanggal ini juga diajukan pelanggan lain dan masih menunggu konfirmasi. Pemilik akan menghubungi Anda untuk kepastian.
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="booking.php" id="form-booking" class="bk-form">
                            <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                            <div class="bk-grup">
                                <label for="bk-nama" class="form-label mb-0">Nama lengkap</label>
                                <input type="text" class="form-control" id="bk-nama" name="nama" value="<?= e($nilai['nama']) ?>" placeholder="Nama calon pengantin atau penanggung jawab" required>
                            </div>

                            <div class="bk-grup">
                                <label for="bk-wa" class="form-label mb-0">Nomor WhatsApp</label>
                                <input type="tel" class="form-control" id="bk-wa" name="whatsapp" value="<?= e($nilai['whatsapp']) ?>" placeholder="08xx xxxx xxxx" required>
                            </div>

                            <div class="bk-grup">
                                <span class="bk-label-teks">Layanan yang dipesan</span>
                                <div class="bk-cek-daftar">
                                    <?php
                                    $daftar_tampil_kat = !empty($kategori)
                                        ? $kategori
                                        : array_map(static fn($s, $t) => ['slug' => $s, 'nama_kategori' => $t], array_keys($label_kategori), $label_kategori);
                                    ?>
                                    <?php foreach ($daftar_tampil_kat as $k): ?>
                                        <?php
                                        $slug    = $k['slug'];
                                        $teks    = $label_kategori[$slug] ?? $k['nama_kategori'];
                                        $checked = in_array($slug, $nilai['layanan'], true);
                                        $item_kat = $layanan_per_slug[$slug] ?? [];

                                        $harga_min = null;
                                        foreach ($item_kat as $ik) {
                                            if ($ik['harga'] !== null && $ik['harga'] !== '' && (float)$ik['harga'] > 0) {
                                                $h_val = (float)$ik['harga'];
                                                if ($harga_min === null || $h_val < $harga_min) {
                                                    $harga_min = $h_val;
                                                }
                                            }
                                        }

                                        if (count($item_kat) === 1) {
                                            $harga_label   = rupiah($item_kat[0]['harga']);
                                            $harga_default = ($item_kat[0]['harga'] !== null && $item_kat[0]['harga'] !== '') ? (float)$item_kat[0]['harga'] : '';
                                            $paket_default = $item_kat[0]['nama_layanan'];
                                        } elseif (count($item_kat) > 1) {
                                            $harga_label   = $harga_min !== null ? 'Mulai ' . rupiah($harga_min) : 'Lihat pilihan paket';
                                            $harga_default = $harga_min !== null ? $harga_min : '';
                                            $paket_default = $item_kat[0]['nama_layanan'];
                                        } else {
                                            $harga_label   = 'Hubungi pemilik';
                                            $harga_default = '';
                                            $paket_default = '';
                                        }
                                        $id_pilihan_kat = (int)($nilai['pilihan'][$slug] ?? 0);
                                        ?>
                                        <div class="bk-cek-blok">
                                            <label class="form-check bk-cek">
                                                <span class="bk-cek-kiri">
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input mt-0"
                                                        name="layanan[]"
                                                        value="<?= e($slug) ?>"
                                                        data-nama="<?= e($teks) ?>"
                                                        data-harga-default="<?= e($harga_default) ?>"
                                                        data-paket-default="<?= e($paket_default) ?>"
                                                        data-jumlah-paket="<?= count($item_kat) ?>"
                                                        <?= $checked ? 'checked' : '' ?>
                                                    >
                                                    <span class="form-check-label"><?= e($teks) ?></span>
                                                </span>
                                                <span class="bk-cek-harga"><?= e($harga_label) ?></span>
                                            </label>

                                            <?php if ($slug !== 'pelaminan' && count($item_kat) >= 1): ?>
                                                <div class="bk-paket-sub<?= $checked ? '' : ' d-none' ?>" data-paket-bungkus="<?= e($slug) ?>">
                                                    <select name="pilihan[<?= e($slug) ?>]" class="form-select form-select-sm bk-paket-select" data-slug="<?= e($slug) ?>" aria-label="Pilih paket <?= e($teks) ?>">
                                                        <?php foreach ($item_kat as $idx_ik => $ik): ?>
                                                            <?php
                                                            $terpilih_ik = ($id_pilihan_kat > 0) ? ($id_pilihan_kat === (int)$ik['id_layanan']) : ($idx_ik === 0);
                                                            $ik_harga_num = ($ik['harga'] !== null && $ik['harga'] !== '') ? (float)$ik['harga'] : '';
                                                            ?>
                                                            <option
                                                                value="<?= (int)$ik['id_layanan'] ?>"
                                                                data-nama-paket="<?= e($ik['nama_layanan']) ?>"
                                                                data-harga="<?= e($ik_harga_num) ?>"
                                                                <?= $terpilih_ik ? 'selected' : '' ?>
                                                            >
                                                                <?= e($ik['nama_layanan']) ?> &mdash; <?= e(rupiah($ik['harga'])) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6 bk-grup">
                                    <label for="bk-tanggal" class="form-label mb-0">Tanggal acara</label>
                                    <input type="text" id="bk-tanggal" name="tanggal_acara" class="form-control bk-input-tanggal" value="<?= e($nilai['tanggal_acara']) ?>" placeholder="Pilih dari kalender" readonly required>
                                    <input type="hidden" id="bk-tanggal-iso" name="tanggal_iso" value="<?= e($nilai['tanggal_iso']) ?>">
                                </div>
                                <div class="col-md-6 bk-grup">
                                    <div class="row g-2">
                                        <div class="col-7">
                                            <label for="bk-fitting" class="form-label mb-0">Rencana fitting gaun</label>
                                            <input type="date" class="form-control" id="bk-fitting" name="tanggal_fitting" value="<?= e($nilai['tanggal_fitting']) ?>" placeholder="Perkiraan tanggal fitting">
                                        </div>
                                        <div class="col-5">
                                            <label for="bk-jam-fitting" class="form-label mb-0">Jam fitting</label>
                                            <input type="time" class="form-control" id="bk-jam-fitting" name="jam_fitting" value="<?= e($nilai['jam_fitting']) ?>" placeholder="Opsional">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bk-grup">
                                <label for="bk-pelaminan" class="form-label mb-0">Model pelaminan yang diminati</label>
                                <select id="bk-pelaminan" name="id_pelaminan" class="form-select">
                                    <option value="" data-harga="">[Pilih model pelaminan]</option>
                                    <?php foreach ($model_pelaminan as $m): ?>
                                        <?php $m_harga_num = ($m['harga'] !== null && $m['harga'] !== '') ? (float)$m['harga'] : ''; ?>
                                        <option
                                            value="<?= (int)$m['id_layanan'] ?>"
                                            data-nama-paket="<?= e($m['nama_layanan']) ?>"
                                            data-harga="<?= e($m_harga_num) ?>"
                                            <?= (int)$nilai['id_pelaminan'] === (int)$m['id_layanan'] ? 'selected' : '' ?>
                                        >
                                            <?= e($m['nama_layanan']) ?> &mdash; <?= e(rupiah($m['harga'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="bk-grup">
                                <label for="bk-lokasi" class="form-label mb-0">Lokasi acara (opsional)</label>
                                <input type="text" class="form-control" id="bk-lokasi" name="lokasi_acara" maxlength="255" value="<?= e($nilai['lokasi_acara']) ?>" placeholder="Alamat gedung, rumah, atau desa tempat acara">
                            </div>

                            <div class="bk-grup">
                                <label for="bk-catatan" class="form-label mb-0">Catatan tambahan</label>
                                <textarea id="bk-catatan" name="catatan" class="form-control" rows="3" placeholder="Tema warna atau permintaan khusus"><?= e($nilai['catatan']) ?></textarea>
                            </div>

                            <div class="bk-ringkasan-harga" id="bk-ringkasan-harga" aria-live="polite">
                                <div class="bk-ringkasan-kepala">
                                    <strong>Rincian &amp; perkiraan biaya</strong>
                                </div>
                                <div class="bk-harga-rincian" id="bk-harga-rincian">
                                    <p class="bk-harga-kosong mb-0">Pilih layanan di atas untuk melihat rincian dan total harga.</p>
                                </div>
                                <div class="bk-harga-total-baris">
                                    <span>Perkiraan total biaya</span>
                                    <strong id="bk-harga-total">Rp 0</strong>
                                </div>
                                <p class="bk-harga-catatan d-none mb-0" id="bk-harga-catatan">
                                    * Sebagian layanan bertanda konsultasi belum termasuk dalam total di atas.
                                </p>
                            </div>

                            <div class="bk-info-dp">
                                Pembayaran tidak dilakukan di website. Uang muka disepakati langsung dengan pemilik lewat WhatsApp.
                            </div>

                            <div class="bk-pratinjau">
                                <strong>Pratinjau pesan WhatsApp ke pemilik</strong>
                                <p id="bk-wa-pratinjau">
                                    Halo Restikey Pelaminan, saya <span data-prev="nama">[Nama lengkap]</span> ingin booking <span data-prev="layanan">[Layanan]</span> untuk acara tanggal <span data-prev="tanggal">[Tanggal acara]</span>. Mohon konfirmasinya.
                                </p>
                            </div>

                            <button type="submit" class="btn btn-primary rounded-pill w-100 tombol bk-tombol-penuh">Kirim Booking</button>
                        </form>

                        <?php
                        $wa_link_booking = 'https://wa.me/' . rawurlencode($wa_nomor);
                        $wa_terkunci     = '0';
                        if ($booking_tersimpan !== null) {
                            $teks_total_wa = $booking_tersimpan['total_estimasi'] > 0
                                ? ' (perkiraan total ' . rupiah($booking_tersimpan['total_estimasi']) . ')'
                                : '';
                            $wa_teks_tersimpan = 'Halo Restikey Pelaminan, saya ' . $booking_tersimpan['nama'] .
                                ' sudah mengirim booking (' . $booking_tersimpan['kode'] . ') untuk ' .
                                $booking_tersimpan['layanan_teks'] . $teks_total_wa . ' pada tanggal ' . $booking_tersimpan['tanggal_teks'] .
                                '. Mohon konfirmasinya.';
                            $wa_link_booking = 'https://wa.me/' . rawurlencode($wa_nomor) . '?text=' . rawurlencode($wa_teks_tersimpan);
                            $wa_terkunci     = '1';
                        }
                        ?>
                        <div class="bk-konfirmasi-wa">
                            <p>Setelah booking tersimpan, lanjutkan konfirmasi langsung ke pemilik:</p>
                            <a id="bk-link-wa" class="btn rounded-pill tombol bk-tombol-wa" href="<?= e($wa_link_booking) ?>" data-terkunci="<?= $wa_terkunci ?>" target="_blank" rel="noopener">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.7-5.2A8.5 8.5 0 1 1 21 12z"/></svg>
                                Konfirmasi via WhatsApp
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Kalender cek ketersediaan -->
                <div class="col-lg-5">
                    <aside class="card bk-kartu bk-kalender-kartu" aria-label="Kalender ketersediaan">
                        <h2>Cek ketersediaan</h2>
                        <div class="bk-bulan-baris">
                            <span class="bk-bulan-sub" id="bk-bulan-label">[Bulan Tahun]</span>
                            <div class="bk-bulan-nav">
                                <button type="button" id="bk-prev-bulan" aria-label="Bulan sebelumnya">&lsaquo;</button>
                                <button type="button" id="bk-next-bulan" aria-label="Bulan berikutnya">&rsaquo;</button>
                            </div>
                        </div>

                        <div class="bk-legenda">
                            <span><i class="bk-titik tersedia"></i> Tersedia</span>
                            <span><i class="bk-titik penuh"></i> Sudah dipesan</span>
                            <span><i class="bk-titik pilihan"></i> Pilihan Anda</span>
                        </div>

                        <div class="bk-kalender-hari" aria-hidden="true">
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                            <span>Min</span>
                        </div>
                        <div class="bk-kalender-tanggal" id="bk-kalender-grid" data-wa-nomor="<?= e($wa_nomor) ?>" data-penuh="<?= e(json_encode($tanggal_penuh)) ?>"></div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
