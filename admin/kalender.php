<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'kalender';
$judul_halaman = 'Kalender Jadwal | Panel Pemilik Restikey Pelaminan';

$hari_ini_iso = date('Y-m-d');
$bulan_input  = (string)($_GET['bulan'] ?? '');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan_input)) {
    $bulan_input = date('Y-m');
}

$awal_bulan  = new DateTimeImmutable($bulan_input . '-01');
$rentang_min = $awal_bulan->modify('-6 months')->format('Y-m-d');
$rentang_max = $awal_bulan->modify('+24 months')->modify('last day of this month')->format('Y-m-d');
$min_ym      = substr($rentang_min, 0, 7);
$max_ym      = substr($rentang_max, 0, 7);

$peta_jenis = [
    'pemasangan_pelaminan' => ['kelas' => 'pelaminan', 'label' => 'Pemasangan pelaminan', 'singkat' => 'Pelaminan'],
    'fitting_baju'         => ['kelas' => 'fitting',   'label' => 'Fitting baju',         'singkat' => 'Fitting'],
    'keep_makeup'          => ['kelas' => 'makeup',    'label' => 'Keep makeup',          'singkat' => 'Keep makeup'],
    'sewa_baju'            => ['kelas' => 'sewa',      'label' => 'Sewa baju',            'singkat' => 'Sewa baju'],
    'hantaran'             => ['kelas' => 'hantaran',  'label' => 'Hantaran',             'singkat' => 'Hantaran'],
];

$label_status = [
    'menunggu'     => 'Menunggu',
    'dikonfirmasi' => 'Dikonfirmasi',
    'ditolak'      => 'Ditolak',
    'selesai'      => 'Selesai',
    'dibatalkan'   => 'Dibatalkan',
];

$format_wa_62 = static function (?string $nomor): string {
    $angka = preg_replace('/\D+/', '', (string)$nomor);
    if ($angka === '') {
        return '';
    }
    if (str_starts_with($angka, '0')) {
        return '62' . substr($angka, 1);
    }
    if (str_starts_with($angka, '8')) {
        return '62' . $angka;
    }
    return $angka;
};

$acara_per_iso     = [];
$pelaminan_per_iso = [];
$pemesanan_per_iso = [];
$bentrok_per_iso   = [];
$tampil_contoh     = false;
$pesan_db_error    = '';

try {
    $total_jadwal = 0;
    $cek_jadwal = $koneksi->query("SHOW TABLES LIKE 'jadwal'");
    if ($cek_jadwal && $cek_jadwal->num_rows > 0) {
        $total_jadwal = (int)$koneksi->query("SELECT COUNT(*) AS jml FROM jadwal")->fetch_assoc()['jml'];
    }

    if ($total_jadwal > 0) {
        // Deteksi kolom opsional pada tabel pemesanan agar query tetap aman
        $kolom_pes = [];
        $cek_pes = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
        if ($cek_pes && $cek_pes->num_rows > 0) {
            $res_kol = $koneksi->query("SHOW COLUMNS FROM pemesanan");
            while ($kol = $res_kol->fetch_assoc()) {
                $kolom_pes[$kol['Field']] = true;
            }
        }

        $sel_lokasi    = isset($kolom_pes['lokasi_acara']) ? 'p.lokasi_acara' : "NULL AS lokasi_acara";
        $sel_catatan   = isset($kolom_pes['catatan']) ? 'p.catatan' : "NULL AS catatan";
        $sel_tgl_acara = isset($kolom_pes['tanggal_acara']) ? 'p.tanggal_acara' : "NULL AS tanggal_acara";
        $sel_nama_pem  = isset($kolom_pes['nama_pemesan']) ? 'p.nama_pemesan' : "NULL AS nama_pemesan";
        $sel_deal      = isset($kolom_pes['harga_kesepakatan']) ? 'p.harga_kesepakatan' : "NULL AS harga_kesepakatan";
        $sel_dp        = isset($kolom_pes['dp_nominal']) ? 'p.dp_nominal' : "0 AS dp_nominal";
        $sel_cat_bayar = isset($kolom_pes['dp_catatan']) ? 'p.dp_catatan' : "NULL AS dp_catatan";

        $stmt = $koneksi->prepare(
            "SELECT j.id_jadwal, j.id_pemesanan, j.jenis, j.tanggal, j.tanggal_selesai, j.jam, j.keterangan,
                    p.kode_booking, p.status AS status_pemesanan,
                    {$sel_nama_pem}, {$sel_tgl_acara}, {$sel_lokasi}, {$sel_catatan},
                    {$sel_deal}, {$sel_dp}, {$sel_cat_bayar},
                    pl.nama_lengkap AS nama_pelanggan, pl.no_whatsapp
               FROM jadwal j
               LEFT JOIN pemesanan p ON p.id_pemesanan = j.id_pemesanan
               LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
              WHERE (p.status IS NULL OR p.status NOT IN ('dibatalkan', 'ditolak'))
                AND j.tanggal <= ?
                AND COALESCE(j.tanggal_selesai, j.tanggal) >= ?
              ORDER BY j.tanggal ASC, j.jam ASC, j.id_jadwal ASC"
        );
        $stmt->bind_param('ss', $rentang_max, $rentang_min);
        $stmt->execute();
        $baris_jadwal = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Ambil rincian layanan yang dipesan per id_pemesanan
        $layanan_per_pemesanan = [];
        $id_pemesanan_list = [];
        foreach ($baris_jadwal as $bj) {
            if (!empty($bj['id_pemesanan'])) {
                $id_pemesanan_list[(int)$bj['id_pemesanan']] = true;
            }
        }

        if (!empty($id_pemesanan_list)) {
            $cek_det = $koneksi->query("SHOW TABLES LIKE 'detail_pemesanan'");
            $cek_lay = $koneksi->query("SHOW TABLES LIKE 'layanan'");
            if ($cek_det && $cek_det->num_rows > 0 && $cek_lay && $cek_lay->num_rows > 0) {
                $ids          = array_keys($id_pemesanan_list);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $types        = str_repeat('i', count($ids));

                $stmt_det = $koneksi->prepare(
                    "SELECT dp.id_pemesanan, l.nama_layanan, l.harga, k.nama_kategori, k.slug
                       FROM detail_pemesanan dp
                       JOIN layanan l ON l.id_layanan = dp.id_layanan
                       LEFT JOIN kategori k ON k.id_kategori = l.id_kategori
                      WHERE dp.id_pemesanan IN ($placeholders)
                      ORDER BY k.id_kategori ASC, l.id_layanan ASC"
                );
                $stmt_det->bind_param($types, ...$ids);
                $stmt_det->execute();
                $baris_det = $stmt_det->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt_det->close();

                foreach ($baris_det as $bd) {
                    $id_p = (int)$bd['id_pemesanan'];
                    $harga_num = ($bd['harga'] !== null && $bd['harga'] !== '') ? (float)$bd['harga'] : null;
                    $layanan_per_pemesanan[$id_p][] = [
                        'nama'       => (string)$bd['nama_layanan'],
                        'kategori'   => (string)($bd['nama_kategori'] ?: 'Layanan'),
                        'slug'       => (string)($bd['slug'] ?? ''),
                        'harga'      => $harga_num,
                        'harga_teks' => rupiah($bd['harga']),
                    ];
                }
            }
        }

        $indeks_pemesanan_tgl = [];

        foreach ($baris_jadwal as $j) {
            if (empty($j['tanggal'])) {
                continue;
            }
            $mulai_raw   = max($j['tanggal'], $rentang_min);
            $selesai_raw = min($j['tanggal_selesai'] ?: $j['tanggal'], $rentang_max);
            $mulai       = new DateTimeImmutable($mulai_raw);
            $selesai     = new DateTimeImmutable($selesai_raw);
            $info        = $peta_jenis[$j['jenis']] ?? ['kelas' => 'pelaminan', 'label' => (string)$j['jenis'], 'singkat' => (string)$j['jenis']];
            $jam_str     = !empty($j['jam']) ? substr((string)$j['jam'], 0, 5) : '';
            $id_p        = !empty($j['id_pemesanan']) ? (int)$j['id_pemesanan'] : 0;

            $nama_tampil = trim((string)($j['nama_pemesan'] ?? ''));
            if ($nama_tampil === '') {
                $nama_tampil = (string)($j['nama_pelanggan'] ?? '');
            }

            $ket_bagian = [];
            if ($nama_tampil !== '') {
                $ket_bagian[] = $nama_tampil;
            }
            if (!empty($j['kode_booking'])) {
                $ket_bagian[] = (string)$j['kode_booking'];
            }
            if ($jam_str !== '') {
                $ket_bagian[] = $jam_str;
            }
            if (!empty($j['keterangan'])) {
                $ket_bagian[] = (string)$j['keterangan'];
            }

            for ($tgl = $mulai; $tgl <= $selesai; $tgl = $tgl->modify('+1 day')) {
                $iso = $tgl->format('Y-m-d');
                $acara_per_iso[$iso][] = [
                    'jenis'     => (string)$j['jenis'],
                    'kelas'     => $info['kelas'],
                    'label'     => $info['singkat'],
                    'pelanggan' => $nama_tampil,
                    'kode'      => (string)($j['kode_booking'] ?? ''),
                    'jam'       => $jam_str,
                    'ket'       => (string)($j['keterangan'] ?? ''),
                    'rincian'   => implode(' · ', $ket_bagian),
                ];

                if ($j['jenis'] === 'pemasangan_pelaminan' && in_array((string)($j['status_pemesanan'] ?? ''), ['menunggu', 'dikonfirmasi', ''], true)) {
                    $pelaminan_per_iso[$iso] = ($pelaminan_per_iso[$iso] ?? 0) + 1;
                }

                // Kelompokkan data pemesanan per tanggal tanpa duplikasi untuk satu id_pemesanan
                $kunci_grup = $id_p > 0 ? 'p_' . $id_p : 'j_' . (int)$j['id_jadwal'];
                if (!isset($indeks_pemesanan_tgl[$iso][$kunci_grup])) {
                    $daftar_lay = $id_p > 0 ? ($layanan_per_pemesanan[$id_p] ?? []) : [];
                    $total_estimasi = 0.0;
                    $ada_kosong = false;
                    foreach ($daftar_lay as $dl) {
                        if ($dl['harga'] !== null && $dl['harga'] > 0) {
                            $total_estimasi += $dl['harga'];
                        } else {
                            $ada_kosong = true;
                        }
                    }

                    $status_key = (string)($j['status_pemesanan'] ?? '');
                    $harga_deal = ($j['harga_kesepakatan'] !== null && $j['harga_kesepakatan'] !== '')
                        ? (float)$j['harga_kesepakatan']
                        : null;
                    $dp_val = (float)($j['dp_nominal'] ?? 0);
                    $total_acuan = $harga_deal !== null ? $harga_deal : ($total_estimasi > 0 ? $total_estimasi : null);
                    $sisa_bayar = $total_acuan !== null ? max(0.0, $total_acuan - $dp_val) : null;

                    $item_pesan = [
                        'id_pemesanan'       => $id_p,
                        'kode_booking'       => (string)($j['kode_booking'] ?? ''),
                        'nama'               => $nama_tampil !== '' ? $nama_tampil : (string)($j['keterangan'] ?: 'Jadwal tanpa nama'),
                        'no_whatsapp'        => (string)($j['no_whatsapp'] ?? ''),
                        'wa_62'              => $format_wa_62($j['no_whatsapp'] ?? ''),
                        'status'             => $status_key,
                        'status_label'       => $label_status[$status_key] ?? ($status_key !== '' ? ucfirst($status_key) : 'Terjadwal'),
                        'tanggal_acara'      => (string)($j['tanggal_acara'] ?: $iso),
                        'lokasi_acara'       => (string)($j['lokasi_acara'] ?? ''),
                        'catatan'            => (string)($j['catatan'] ?? ''),
                        'layanan'            => $daftar_lay,
                        'jadwal'             => [],
                        'harga_kesepakatan'  => $harga_deal,
                        'total_estimasi'     => $total_estimasi,
                        'ada_harga_kosong'   => $ada_kosong,
                        'dp_nominal'         => $dp_val,
                        'sisa_bayar'         => $sisa_bayar,
                        'dp_catatan'         => (string)($j['dp_catatan'] ?? ''),
                        'punya_pelaminan'    => false,
                    ];

                    $indeks_pemesanan_tgl[$iso][$kunci_grup] = count($pemesanan_per_iso[$iso] ?? []);
                    $pemesanan_per_iso[$iso][] = $item_pesan;
                }

                $pos = $indeks_pemesanan_tgl[$iso][$kunci_grup];
                $pemesanan_per_iso[$iso][$pos]['jadwal'][] = [
                    'jenis'      => (string)$j['jenis'],
                    'kelas'      => $info['kelas'],
                    'label'      => $info['label'],
                    'jam'        => $jam_str,
                    'keterangan' => (string)($j['keterangan'] ?? ''),
                ];
                if ($j['jenis'] === 'pemasangan_pelaminan') {
                    $pemesanan_per_iso[$iso][$pos]['punya_pelaminan'] = true;
                }
            }
        }

        // Ambil seluruh bentrok (item, kapasitas kategori, rentang jadwal, dan fitting) dari satu sumber kebenaran
        $data_bentrok_kl = cari_semua_bentrok($koneksi);
        foreach ($data_bentrok_kl['per_tanggal'] as $iso_bt => $info_bt) {
            if ($iso_bt < $rentang_min || $iso_bt > $rentang_max) {
                continue;
            }
            $bentrok_per_iso[$iso_bt] = [
                'ada_bentrok' => true,
                'id_pesanan'  => array_keys($info_bt['id_pesanan'] ?? []),
                'pesan'       => $info_bt['pesan'] ?? [],
            ];
        }
    } else {
        // Contoh tampilan awal saat tabel jadwal belum ada atau masih kosong
        $tampil_contoh = true;
        $bln_skrg      = new DateTimeImmutable(date('Y-m') . '-01');
        $jml_hari_skrg = (int)$bln_skrg->format('t');
        $ym_skrg       = $bln_skrg->format('Y-m');

        $contoh_data = [
            19 => [
                'nama' => 'Cyndi Ayu', 'kode' => 'RP-CONTOH-01', 'wa' => '085200001122',
                'status' => 'dikonfirmasi', 'lokasi' => 'Gedung Serbaguna Padang',
                'catatan' => 'Tema warna krem & emas klasik',
                'layanan' => [
                    ['nama' => 'Pelaminan Klasik Emas', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 4500000, 'harga_teks' => rupiah(4500000)],
                    ['nama' => 'Paket Makeup Akad',     'kategori' => 'Makeup',    'slug' => 'makeup',    'harga' => 1500000, 'harga_teks' => rupiah(1500000)],
                ],
                'jam' => '07:00',
            ],
            20 => [
                'nama' => 'Nadia Putri', 'kode' => 'RP-CONTOH-02', 'wa' => '085200003344',
                'status' => 'menunggu', 'lokasi' => 'Rumah Mempelai Wanita',
                'catatan' => 'Pemasangan H-1 sore',
                'layanan' => [
                    ['nama' => 'Pelaminan Adat Minang', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 5500000, 'harga_teks' => rupiah(5500000)],
                ],
                'jam' => '16:00',
            ],
            21 => [
                'nama' => 'Rani & Fajar', 'kode' => 'RP-CONTOH-03', 'wa' => '085200005566',
                'status' => 'dikonfirmasi', 'lokasi' => 'Aula Masjid Raya',
                'catatan' => '',
                'layanan' => [
                    ['nama' => 'Pelaminan Minimalis Putih', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 3800000, 'harga_teks' => rupiah(3800000)],
                ],
                'jam' => '08:00',
            ],
            24 => [
                'nama' => 'Siti Rahma', 'kode' => 'RP-CONTOH-04', 'wa' => '085200007788',
                'status' => 'dikonfirmasi', 'lokasi' => 'Tenda Halaman Rumah',
                'catatan' => 'Mohon bawa kursi tambahan',
                'layanan' => [
                    ['nama' => 'Pelaminan Klasik Emas', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 4500000, 'harga_teks' => rupiah(4500000)],
                    ['nama' => 'Sewa Gaun Pengantin',   'kategori' => 'Gaun',      'slug' => 'gaun',      'harga' => 2000000, 'harga_teks' => rupiah(2000000)],
                ],
                'jam' => '07:30',
            ],
            28 => [
                'nama' => 'Dina Lestari', 'kode' => 'RP-CONTOH-05', 'wa' => '085200009900',
                'status' => 'menunggu', 'lokasi' => 'Gedung Kartika',
                'catatan' => '',
                'layanan' => [
                    ['nama' => 'Pelaminan Modern Blush', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 4200000, 'harga_teks' => rupiah(4200000)],
                ],
                'jam' => '09:00',
            ],
            29 => [
                'nama' => 'Melati & Rizki', 'kode' => 'RP-CONTOH-06', 'wa' => '085200001234',
                'status' => 'dikonfirmasi', 'lokasi' => 'Balai Adat',
                'catatan' => 'Resepsi siang',
                'layanan' => [
                    ['nama' => 'Pelaminan Adat Minang', 'kategori' => 'Pelaminan', 'slug' => 'pelaminan', 'harga' => 5500000, 'harga_teks' => rupiah(5500000)],
                ],
                'jam' => '08:30',
            ],
        ];

        foreach ($contoh_data as $d_cth => $cth) {
            if ($d_cth > $jml_hari_skrg) {
                continue;
            }
            $iso = sprintf('%s-%02d', $ym_skrg, $d_cth);
            $total_cth = 0.0;
            foreach ($cth['layanan'] as $lc) {
                $total_cth += (float)$lc['harga'];
            }
            $acara_per_iso[$iso][] = [
                'jenis'     => 'pemasangan_pelaminan',
                'kelas'     => 'pelaminan',
                'label'     => 'Pelaminan',
                'pelanggan' => $cth['nama'],
                'kode'      => $cth['kode'],
                'jam'       => $cth['jam'],
                'ket'       => 'Contoh pemasangan pelaminan',
                'rincian'   => $cth['nama'] . ' · ' . $cth['kode'] . ' · ' . $cth['jam'],
            ];
            $pelaminan_per_iso[$iso] = 1;
            $pemesanan_per_iso[$iso][] = [
                'id_pemesanan'       => 0,
                'kode_booking'       => $cth['kode'],
                'nama'               => $cth['nama'],
                'no_whatsapp'        => $cth['wa'],
                'wa_62'              => $format_wa_62($cth['wa']),
                'status'             => $cth['status'],
                'status_label'       => $label_status[$cth['status']] ?? ucfirst($cth['status']),
                'tanggal_acara'      => $iso,
                'lokasi_acara'       => $cth['lokasi'],
                'catatan'            => $cth['catatan'],
                'layanan'            => $cth['layanan'],
                'jadwal'             => [
                    [
                        'jenis'      => 'pemasangan_pelaminan',
                        'kelas'      => 'pelaminan',
                        'label'      => 'Pemasangan pelaminan',
                        'jam'        => $cth['jam'],
                        'keterangan' => 'Contoh pemasangan pelaminan',
                    ],
                ],
                'harga_kesepakatan'  => $total_cth,
                'total_estimasi'     => $total_cth,
                'ada_harga_kosong'   => false,
                'dp_nominal'         => 1000000,
                'sisa_bayar'         => max(0.0, $total_cth - 1000000),
                'dp_catatan'         => 'Contoh data pembayaran',
                'punya_pelaminan'    => true,
            ];
        }
    }
} catch (mysqli_sql_exception $e) {
    $pesan_db_error = 'Gagal memuat data jadwal dari database.';
}

$data_kalender = [
    'todayIso'        => $hari_ini_iso,
    'initialYm'       => $bulan_input,
    'minYm'           => $min_ym,
    'maxYm'           => $max_ym,
    'pelaminanPerIso' => (object)$pelaminan_per_iso,
    'acaraPerIso'     => (object)$acara_per_iso,
    'pemesananPerIso' => (object)$pemesanan_per_iso,
    'bentrokPerIso'   => (object)$bentrok_per_iso,
];

include __DIR__ . '/includes/layout_atas.php';
?>

<?php if ($pesan_db_error !== ''): ?>
    <div class="alert alert-danger bk-alert bk-alert-error kl2-alert" role="alert"><?= e($pesan_db_error) ?></div>
<?php endif; ?>

<div class="kl2-layout">
    <!-- Kartu kiri: Data pemesanan (otomatis menampilkan detail saat tanggal diklik) -->
    <section class="kl2-card kl2-form-card" aria-labelledby="kl2-form-judul" aria-live="polite">
        <div class="kl2-detail-head">
            <h1 id="kl2-form-judul" class="kl2-form-title">Data pemesanan</h1>
            <span class="kl2-count-chip d-none" id="kl2-detail-count"></span>
        </div>

        <div id="kl2-detail-container"></div>
    </section>

    <!-- Kartu kanan: Cek ketersediaan -->
    <aside class="kl2-card kl2-cal-card" id="kl2-kalender" aria-label="Cek ketersediaan">
        <h2 class="kl2-cal-title">Cek ketersediaan</h2>
        <p class="kl2-cal-sub">Tanggal bertitik merah sudah dipesan untuk pelaminan. Klik tanggal untuk melihat data pemesanan.</p>

        <div class="kl2-month-nav">
            <button type="button" class="kl2-nav-btn" id="kl2-prev-bulan" aria-label="Bulan sebelumnya">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 3.5L5.5 8l4.5 4.5"/>
                </svg>
            </button>
            <h3 class="kl2-month-label" id="kl2-bulan-label"></h3>
            <button type="button" class="kl2-nav-btn" id="kl2-next-bulan" aria-label="Bulan berikutnya">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 3.5L10.5 8 6 12.5"/>
                </svg>
            </button>
        </div>

        <div class="kl2-weekdays" aria-hidden="true">
            <span>SEN</span>
            <span>SEL</span>
            <span>RAB</span>
            <span>KAM</span>
            <span>JUM</span>
            <span>SAB</span>
            <span>MIN</span>
        </div>

        <div class="kl2-grid" id="kl2-grid" role="grid" aria-labelledby="kl2-bulan-label"></div>

        <div class="kl2-legend" aria-label="Keterangan kalender">
            <span><i class="kl2-dot tersedia"></i> Tersedia</span>
            <span><i class="kl2-dot dipesan"></i> Dipesan</span>
            <span><i class="kl2-dot hari-ini"></i> Hari ini</span>
            <span><i class="kl2-dot pilihan"></i> Pilihan</span>
        </div>

        <p class="kl2-month-summary" id="kl2-ringkasan-bulan"></p>

        <div class="kl2-selected-box" id="kl2-selected-box" aria-live="polite">
            <div class="kl2-selected-kicker">TANGGAL PILIHAN</div>
            <div class="kl2-selected-date" id="kl2-selected-date">—</div>
            <span class="kl2-status-pill is-tersedia" id="kl2-selected-status">Tersedia</span>
            <p class="kl2-selected-note d-none" id="kl2-selected-note"></p>
        </div>

        <div class="kl2-nearest-box" id="kl2-nearest-box">
            <span id="kl2-nearest-text"></span>
        </div>
    </aside>
</div>

<section class="kl2-month-list-card" id="kl2-month-list-card" aria-labelledby="kl2-month-list-title">
    <div class="kl2-month-list-head">
        <h2 id="kl2-month-list-title">Rincian jadwal bulan ini</h2>
        <div class="kl2-type-legend" aria-label="Jenis jadwal">
            <span><i class="kl2-type-dot pelaminan"></i> Pelaminan</span>
            <span><i class="kl2-type-dot fitting"></i> Fitting</span>
            <span><i class="kl2-type-dot makeup"></i> Keep makeup</span>
            <span><i class="kl2-type-dot sewa"></i> Sewa baju</span>
            <span><i class="kl2-type-dot hantaran"></i> Hantaran</span>
            <a class="kl2-order-link" href="jadwal.php">Kelola jadwal &rarr;</a>
        </div>
    </div>
    <div class="kl2-month-list-body" id="kl2-month-list-body"></div>
</section>

<?php if ($tampil_contoh): ?>
    <p class="kl2-footnote">
        Data pada kalender hanya contoh tampilan karena tabel jadwal masih kosong. Klik salah satu tanggal bertitik merah untuk melihat contoh data pemesanan. Sistem menandai tanggal yang memiliki dua pemasangan pelaminan atau lebih sebagai bentrok.
    </p>
<?php endif; ?>

<script>
(function () {
    var DATA = <?= json_encode($data_kalender, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    var NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    var NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    var todayIso = DATA.todayIso;
    var partsInit = DATA.initialYm.split('-');
    var viewYear = parseInt(partsInit[0], 10);
    var viewMonth = parseInt(partsInit[1], 10) - 1;
    var pelaminanMap = DATA.pelaminanPerIso || {};
    var acaraMap = DATA.acaraPerIso || {};
    var pemesananMap = DATA.pemesananPerIso || {};
    var bentrokMap = DATA.bentrokPerIso || {};

    var elGrid = document.getElementById('kl2-grid');
    var elMonthLabel = document.getElementById('kl2-bulan-label');
    var elPrevBtn = document.getElementById('kl2-prev-bulan');
    var elNextBtn = document.getElementById('kl2-next-bulan');
    var elMonthSummary = document.getElementById('kl2-ringkasan-bulan');
    var elSelectedDate = document.getElementById('kl2-selected-date');
    var elSelectedStatus = document.getElementById('kl2-selected-status');
    var elSelectedNote = document.getElementById('kl2-selected-note');
    var elNearestText = document.getElementById('kl2-nearest-text');
    var elDetailContainer = document.getElementById('kl2-detail-container');
    var elDetailCount = document.getElementById('kl2-detail-count');
    var elMonthListBody = document.getElementById('kl2-month-list-body');
    var elCalendarCard = document.getElementById('kl2-kalender');

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function toIso(y, m, d) {
        return y + '-' + pad2(m + 1) + '-' + pad2(d);
    }

    function toYm(y, m) {
        return y + '-' + pad2(m + 1);
    }

    function parseIso(iso) {
        var p = iso.split('-');
        return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    }

    function formatShortId(iso) {
        if (!iso || iso.length < 10) return '—';
        var dt = parseIso(iso);
        return dt.getDate() + ' ' + NAMA_BULAN[dt.getMonth()] + ' ' + dt.getFullYear();
    }

    function formatFullId(iso) {
        if (!iso || iso.length < 10) return '—';
        var dt = parseIso(iso);
        return NAMA_HARI[dt.getDay()] + ', ' + dt.getDate() + ' ' + NAMA_BULAN[dt.getMonth()] + ' ' + dt.getFullYear();
    }

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function isPelaminanBooked(iso) {
        return (pelaminanMap[iso] || 0) > 0;
    }

    function hasAnyBooking(iso) {
        var list = pemesananMap[iso] || [];
        return list.length > 0;
    }

    function findNearestAvailable(startIso) {
        var dt = parseIso(startIso);
        if (startIso < todayIso) {
            dt = parseIso(todayIso);
        }
        for (var i = 0; i < 366; i++) {
            var iso = toIso(dt.getFullYear(), dt.getMonth(), dt.getDate());
            var ym = toYm(dt.getFullYear(), dt.getMonth());
            if (ym > DATA.maxYm) break;
            if (!isPelaminanBooked(iso)) {
                return iso;
            }
            dt.setDate(dt.getDate() + 1);
        }
        return null;
    }

    function chooseDefaultDate() {
        var ym = toYm(viewYear, viewMonth);
        var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        // Utamakan tanggal ter-booking mulai hari ini agar detail pemesanan langsung terlihat
        for (var d = 1; d <= daysInMonth; d++) {
            var iso = toIso(viewYear, viewMonth, d);
            if (iso >= todayIso && hasAnyBooking(iso)) {
                return iso;
            }
        }
        for (var d2 = 1; d2 <= daysInMonth; d2++) {
            var iso2 = toIso(viewYear, viewMonth, d2);
            if (hasAnyBooking(iso2)) {
                return iso2;
            }
        }
        var monthStart = toIso(viewYear, viewMonth, 1);
        var fallback = monthStart < todayIso ? todayIso : monthStart;
        var nearest = findNearestAvailable(fallback);
        if (nearest && nearest.slice(0, 7) === ym) {
            return nearest;
        }
        return fallback;
    }

    var selectedIso = chooseDefaultDate();

    function syncUrlMonth() {
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location.href);
            url.searchParams.set('bulan', toYm(viewYear, viewMonth));
            window.history.replaceState(null, '', url.toString());
        }
    }

    function navigateMonth(delta) {
        var nextDate = new Date(viewYear, viewMonth + delta, 1);
        var nextYm = toYm(nextDate.getFullYear(), nextDate.getMonth());
        if (nextYm < DATA.minYm || nextYm > DATA.maxYm) {
            window.location.href = 'kalender.php?bulan=' + encodeURIComponent(nextYm);
            return;
        }
        viewYear = nextDate.getFullYear();
        viewMonth = nextDate.getMonth();
        syncUrlMonth();
        render();
    }

    function selectDate(iso, switchMonthIfNeeded) {
        selectedIso = iso;
        if (switchMonthIfNeeded) {
            var dt = parseIso(iso);
            var targetYm = toYm(dt.getFullYear(), dt.getMonth());
            if (targetYm !== toYm(viewYear, viewMonth)) {
                if (targetYm < DATA.minYm || targetYm > DATA.maxYm) {
                    window.location.href = 'kalender.php?bulan=' + encodeURIComponent(targetYm);
                    return;
                }
                viewYear = dt.getFullYear();
                viewMonth = dt.getMonth();
                syncUrlMonth();
            }
        }
        render();
    }

    function makeField(labelText, valueText, extraClass) {
        var wrap = document.createElement('div');
        wrap.className = 'kl2-field';

        var label = document.createElement('div');
        label.className = 'kl2-label';
        label.textContent = labelText;

        var box = document.createElement('div');
        box.className = 'kl2-readonly-box' + (extraClass ? ' ' + extraClass : '');
        box.textContent = valueText;

        wrap.appendChild(label);
        wrap.appendChild(box);
        return wrap;
    }

    function renderBookingDetailCard() {
        if (!elDetailContainer) return;
        elDetailContainer.innerHTML = '';

        var bookings = pemesananMap[selectedIso] || [];
        var pelCount = pelaminanMap[selectedIso] || 0;

        if (elDetailCount) {
            if (bookings.length > 0) {
                elDetailCount.textContent = bookings.length + ' pemesanan';
                elDetailCount.classList.remove('d-none');
            } else {
                elDetailCount.textContent = '';
                elDetailCount.classList.add('d-none');
            }
        }

        if (bookings.length === 0) {
            var emptyWrap = document.createElement('div');
            emptyWrap.className = 'kl2-empty-state';

            var emptyField = makeField('Tanggal acara', formatShortId(selectedIso), 'kl2-input-date');
            emptyWrap.appendChild(emptyField);

            var msgBox = document.createElement('div');
            msgBox.className = 'kl2-empty-box';

            var pill = document.createElement('span');
            pill.className = 'kl2-status-pill is-tersedia';
            pill.textContent = 'Belum ada pemesanan';

            var title = document.createElement('p');
            title.className = 'kl2-empty-title';
            title.textContent = 'Tanggal ' + formatShortId(selectedIso) + ' masih kosong.';

            var desc = document.createElement('p');
            desc.className = 'kl2-empty-desc';
            desc.textContent = 'Klik tanggal bertitik merah pada kalender untuk melihat siapa yang memesan dan layanan apa saja yang dipesan.';

            msgBox.appendChild(pill);
            msgBox.appendChild(title);
            msgBox.appendChild(desc);
            emptyWrap.appendChild(msgBox);
            elDetailContainer.appendChild(emptyWrap);
            return;
        }

        bookings.forEach(function (bk, idx) {
            var block = document.createElement('article');
            block.className = 'kl2-booking-item' + (idx > 0 ? ' has-divider' : '');

            // Baris atas: Kode booking + status (+ penanda bentrok bila ada)
            var metaRow = document.createElement('div');
            metaRow.className = 'kl2-booking-meta';

            if (bk.kode_booking) {
                var codeEl = document.createElement('span');
                codeEl.className = 'kl2-booking-code';
                codeEl.textContent = bk.kode_booking;
                metaRow.appendChild(codeEl);
            }

            var badgesRight = document.createElement('div');
            badgesRight.className = 'kl2-booking-badges';

            var statusPill = document.createElement('span');
            statusPill.className = 'kl2-order-status is-' + (bk.status || 'default');
            statusPill.textContent = bk.status_label || 'Terjadwal';
            badgesRight.appendChild(statusPill);

            var infoBentrokTgl = bentrokMap[selectedIso] || null;
            var idBentrokList = (infoBentrokTgl && Array.isArray(infoBentrokTgl.id_pesanan)) ? infoBentrokTgl.id_pesanan : [];
            if ((pelCount >= 2 && bk.punya_pelaminan) || (bk.id_pemesanan > 0 && idBentrokList.indexOf(bk.id_pemesanan) !== -1)) {
                var conflictPill = document.createElement('span');
                conflictPill.className = 'kl2-ev-badge bentrok';
                conflictPill.textContent = 'Bentrok';
                badgesRight.appendChild(conflictPill);
            }

            metaRow.appendChild(badgesRight);
            block.appendChild(metaRow);

            // Nama lengkap pemesan
            block.appendChild(makeField('Nama lengkap', bk.nama || '—'));

            // Nomor WhatsApp + tautan chat cepat
            if (bk.no_whatsapp) {
                var waField = document.createElement('div');
                waField.className = 'kl2-field';

                var waLabel = document.createElement('div');
                waLabel.className = 'kl2-label';
                waLabel.textContent = 'Nomor WhatsApp';

                var waBox = document.createElement('div');
                waBox.className = 'kl2-readonly-box kl2-wa-box';

                var waNum = document.createElement('span');
                waNum.textContent = bk.no_whatsapp;
                waBox.appendChild(waNum);

                if (bk.wa_62) {
                    var waLink = document.createElement('a');
                    waLink.className = 'kl2-wa-link';
                    var waMsg = 'Halo ' + (bk.nama || '') + ', kami dari Restikey Pelaminan terkait pemesanan ' +
                        (bk.kode_booking ? '(' + bk.kode_booking + ') ' : '') +
                        'untuk tanggal ' + formatShortId(bk.tanggal_acara || selectedIso) + '.';
                    waLink.href = 'https://wa.me/' + encodeURIComponent(bk.wa_62) + '?text=' + encodeURIComponent(waMsg);
                    waLink.target = '_blank';
                    waLink.rel = 'noopener';
                    waLink.textContent = 'Chat WA';
                    waBox.appendChild(waLink);
                }

                waField.appendChild(waLabel);
                waField.appendChild(waBox);
                block.appendChild(waField);
            }

            // Daftar layanan yang dipesan (tampilan checklist tercentang sesuai desain)
            var layField = document.createElement('div');
            layField.className = 'kl2-field';

            var layLabel = document.createElement('div');
            layLabel.className = 'kl2-label';
            layLabel.textContent = 'Layanan';
            layField.appendChild(layLabel);

            var layList = document.createElement('div');
            layList.className = 'kl2-layanan-list';

            if (bk.layanan && bk.layanan.length > 0) {
                bk.layanan.forEach(function (lay) {
                    var row = document.createElement('div');
                    row.className = 'kl2-ordered-item';

                    var left = document.createElement('div');
                    left.className = 'kl2-ordered-left';

                    var checkMark = document.createElement('span');
                    checkMark.className = 'kl2-check-static';
                    checkMark.setAttribute('aria-hidden', 'true');

                    var nameWrap = document.createElement('span');
                    nameWrap.className = 'kl2-check-text';
                    nameWrap.textContent = lay.nama;

                    left.appendChild(checkMark);
                    left.appendChild(nameWrap);

                    var priceEl = document.createElement('span');
                    priceEl.className = 'kl2-ordered-price';
                    priceEl.textContent = lay.harga !== null && lay.harga > 0 ? lay.harga_teks : 'Konsultasi';

                    row.appendChild(left);
                    row.appendChild(priceEl);
                    layList.appendChild(row);
                });
            } else if (bk.jadwal && bk.jadwal.length > 0) {
                bk.jadwal.forEach(function (jd) {
                    var rowJ = document.createElement('div');
                    rowJ.className = 'kl2-ordered-item';
                    var leftJ = document.createElement('div');
                    leftJ.className = 'kl2-ordered-left';
                    var markJ = document.createElement('span');
                    markJ.className = 'kl2-check-static';
                    markJ.setAttribute('aria-hidden', 'true');
                    var txtJ = document.createElement('span');
                    txtJ.className = 'kl2-check-text';
                    txtJ.textContent = jd.keterangan || jd.label;
                    leftJ.appendChild(markJ);
                    leftJ.appendChild(txtJ);
                    rowJ.appendChild(leftJ);
                    layList.appendChild(rowJ);
                });
            } else {
                var noLay = document.createElement('div');
                noLay.className = 'kl2-muted-text';
                noLay.textContent = 'Belum ada rincian layanan tercatat.';
                layList.appendChild(noLay);
            }

            layField.appendChild(layList);
            block.appendChild(layField);

            // Tanggal acara
            block.appendChild(makeField('Tanggal acara', formatShortId(bk.tanggal_acara || selectedIso), 'kl2-input-date'));

            // Jadwal pada tanggal yang diklik (jenis, jam, keterangan)
            if (bk.jadwal && bk.jadwal.length > 0) {
                var jdField = document.createElement('div');
                jdField.className = 'kl2-field';

                var jdLabel = document.createElement('div');
                jdLabel.className = 'kl2-label';
                jdLabel.textContent = 'Jadwal pada tanggal ini';
                jdField.appendChild(jdLabel);

                var jdList = document.createElement('div');
                jdList.className = 'kl2-jadwal-pills';
                bk.jadwal.forEach(function (jd) {
                    var pillJ = document.createElement('span');
                    pillJ.className = 'kl2-ev-badge ' + jd.kelas;
                    var parts = [jd.label];
                    if (jd.jam) parts.push(jd.jam);
                    if (jd.keterangan && jd.keterangan !== jd.label) parts.push(jd.keterangan);
                    pillJ.textContent = parts.join(' · ');
                    jdList.appendChild(pillJ);
                });
                jdField.appendChild(jdList);
                block.appendChild(jdField);
            }

            // Lokasi & catatan tambahan bila ada
            if (bk.lokasi_acara) {
                block.appendChild(makeField('Lokasi acara', bk.lokasi_acara));
            }
            if (bk.catatan) {
                block.appendChild(makeField('Catatan', bk.catatan, 'kl2-readonly-note'));
            }

            // Ringkasan biaya / DP bila tersedia
            var totalAcuan = bk.harga_kesepakatan !== null ? bk.harga_kesepakatan : (bk.total_estimasi > 0 ? bk.total_estimasi : null);
            if (totalAcuan !== null || bk.dp_nominal > 0) {
                var payBox = document.createElement('div');
                payBox.className = 'kl2-pay-box';

                var payLabel = bk.harga_kesepakatan !== null ? 'Harga kesepakatan' : 'Perkiraan biaya';
                var addPayRow = function (k, v, isBold) {
                    var r = document.createElement('div');
                    r.className = 'kl2-pay-row' + (isBold ? ' is-bold' : '');
                    var kl = document.createElement('span');
                    kl.textContent = k;
                    var vl = document.createElement('span');
                    vl.textContent = v;
                    r.appendChild(kl);
                    r.appendChild(vl);
                    payBox.appendChild(r);
                };

                if (totalAcuan !== null) {
                    addPayRow(payLabel, formatRupiah(totalAcuan) + (bk.harga_kesepakatan === null && bk.ada_harga_kosong ? ' (+ konsultasi)' : ''), false);
                }
                addPayRow('Uang muka (DP)', formatRupiah(bk.dp_nominal || 0), false);
                if (bk.sisa_bayar !== null) {
                    addPayRow('Sisa pembayaran', formatRupiah(bk.sisa_bayar), true);
                }
                if (bk.dp_catatan) {
                    var payNote = document.createElement('div');
                    payNote.className = 'kl2-pay-note';
                    payNote.textContent = bk.dp_catatan;
                    payBox.appendChild(payNote);
                }
                block.appendChild(payBox);
            }

            // Tautan menuju halaman kelola pemesanan
            if (bk.id_pemesanan > 0) {
                var foot = document.createElement('div');
                foot.className = 'kl2-booking-foot';
                var linkOrder = document.createElement('a');
                linkOrder.className = 'kl2-order-link';
                linkOrder.href = 'pesanan.php' + (bk.status ? '?status=' + encodeURIComponent(bk.status) : '');
                linkOrder.textContent = 'Kelola di halaman Pemesanan →';
                foot.appendChild(linkOrder);
                block.appendChild(foot);
            }

            elDetailContainer.appendChild(block);
        });
    }

    function renderSelectedPanel() {
        if (elSelectedDate) elSelectedDate.textContent = formatFullId(selectedIso);

        var pelCount = pelaminanMap[selectedIso] || 0;
        var bookings = pemesananMap[selectedIso] || [];
        var infoBentrokSel = bentrokMap[selectedIso] || null;

        if (elSelectedStatus) {
            elSelectedStatus.className = 'kl2-status-pill';
            if (infoBentrokSel && infoBentrokSel.ada_bentrok) {
                elSelectedStatus.classList.add('is-bentrok');
                elSelectedStatus.textContent = 'Bentrok';
            } else if (pelCount >= 2) {
                elSelectedStatus.classList.add('is-bentrok');
                elSelectedStatus.textContent = 'Bentrok (' + pelCount + ' pelaminan)';
            } else if (pelCount === 1) {
                elSelectedStatus.classList.add('is-dipesan');
                elSelectedStatus.textContent = 'Sudah dipesan';
            } else if (bookings.length > 0) {
                elSelectedStatus.classList.add('is-parsial');
                elSelectedStatus.textContent = 'Ada jadwal non-pelaminan';
            } else {
                elSelectedStatus.classList.add('is-tersedia');
                elSelectedStatus.textContent = 'Tersedia';
            }
        }

        if (elSelectedNote) {
            if (infoBentrokSel && Array.isArray(infoBentrokSel.pesan) && infoBentrokSel.pesan.length > 0) {
                elSelectedNote.textContent = 'Bentrok: ' + infoBentrokSel.pesan.join('; ');
                elSelectedNote.classList.remove('d-none');
            } else if (bookings.length > 0) {
                var names = bookings.map(function (b) { return b.nama; }).filter(Boolean);
                elSelectedNote.textContent = names.length > 0
                    ? 'Pemesan: ' + names.join(', ')
                    : 'Lihat rincian pemesanan pada kartu di sebelah kiri.';
                elSelectedNote.classList.remove('d-none');
            } else {
                elSelectedNote.textContent = '';
                elSelectedNote.classList.add('d-none');
            }
        }
    }

    function renderNearest() {
        var nearest = findNearestAvailable(todayIso);
        if (!elNearestText) return;
        elNearestText.innerHTML = '';

        if (!nearest) {
            elNearestText.textContent = 'Belum ditemukan tanggal kosong untuk pelaminan dalam rentang kalender ini.';
            return;
        }

        var prefix = document.createTextNode('Tanggal kosong terdekat untuk pelaminan: ');
        var strong = document.createElement('strong');
        strong.className = 'kl2-nearest-date';
        strong.textContent = formatShortId(nearest);

        var sep = document.createTextNode(' · ');
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'kl2-nearest-btn';
        btn.textContent = 'pilih';
        btn.addEventListener('click', function () {
            selectDate(nearest, true);
        });

        elNearestText.appendChild(prefix);
        elNearestText.appendChild(strong);
        elNearestText.appendChild(sep);
        elNearestText.appendChild(btn);
    }

    function renderMonthList(daysInMonth) {
        if (!elMonthListBody) return;
        elMonthListBody.innerHTML = '';
        var hasAny = false;

        for (var d = 1; d <= daysInMonth; d++) {
            var iso = toIso(viewYear, viewMonth, d);
            var events = acaraMap[iso] || [];
            if (events.length === 0) continue;
            hasAny = true;

            var pelCount = pelaminanMap[iso] || 0;
            var btnRow = document.createElement('button');
            btnRow.type = 'button';
            btnRow.className = 'kl2-list-row' + (iso === selectedIso ? ' is-active' : '');
            (function (targetIso) {
                btnRow.addEventListener('click', function () {
                    selectDate(targetIso, false);
                    var cardForm = document.querySelector('.kl2-form-card');
                    if (cardForm) {
                        cardForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            })(iso);

            var dateEl = document.createElement('strong');
            dateEl.className = 'kl2-list-date';
            dateEl.textContent = d + ' ' + NAMA_BULAN[viewMonth];

            var badgesWrap = document.createElement('div');
            badgesWrap.className = 'kl2-list-badges';

            events.forEach(function (ev) {
                var b = document.createElement('span');
                b.className = 'kl2-ev-badge ' + ev.kelas;
                b.textContent = ev.label + (ev.pelanggan ? ' · ' + ev.pelanggan : '');
                if (ev.rincian) b.title = ev.label + ': ' + ev.rincian;
                badgesWrap.appendChild(b);
            });

            var infoBentrokRow = bentrokMap[iso] || null;
            if ((infoBentrokRow && infoBentrokRow.ada_bentrok) || pelCount >= 2) {
                var conflictBadge = document.createElement('span');
                conflictBadge.className = 'kl2-ev-badge bentrok';
                conflictBadge.textContent = 'Bentrok';
                if (infoBentrokRow && Array.isArray(infoBentrokRow.pesan) && infoBentrokRow.pesan.length > 0) {
                    conflictBadge.title = infoBentrokRow.pesan.join('; ');
                }
                badgesWrap.appendChild(conflictBadge);
            }

            btnRow.appendChild(dateEl);
            btnRow.appendChild(badgesWrap);
            elMonthListBody.appendChild(btnRow);
        }

        if (!hasAny) {
            var empty = document.createElement('p');
            empty.className = 'kl2-list-empty';
            empty.textContent = 'Belum ada jadwal pada bulan ini.';
            elMonthListBody.appendChild(empty);
        }
    }

    function render() {
        if (elMonthLabel) {
            elMonthLabel.textContent = NAMA_BULAN[viewMonth] + ' ' + viewYear;
        }
        elGrid.innerHTML = '';

        var firstDay = new Date(viewYear, viewMonth, 1);
        var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        var offset = (firstDay.getDay() + 6) % 7;

        for (var i = 0; i < offset; i++) {
            var spacer = document.createElement('span');
            spacer.className = 'kl2-cell-empty';
            spacer.setAttribute('aria-hidden', 'true');
            elGrid.appendChild(spacer);
        }

        var bookedDaysCount = 0;

        for (var d = 1; d <= daysInMonth; d++) {
            var iso = toIso(viewYear, viewMonth, d);
            var isPast = iso < todayIso;
            var isToday = iso === todayIso;
            var pelCount = pelaminanMap[iso] || 0;
            var isBooked = pelCount > 0;
            var isOtherScheduled = !isBooked && hasAnyBooking(iso);
            var infoBentrokDay = bentrokMap[iso] || null;
            var isConflict = pelCount >= 2 || Boolean(infoBentrokDay && infoBentrokDay.ada_bentrok);
            var isSelected = iso === selectedIso;

            if (isBooked) {
                bookedDaysCount++;
            }

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'kl2-day';
            btn.textContent = String(d);
            btn.setAttribute('aria-label', formatFullId(iso) + (isConflict ? ', bentrok jadwal' : (isBooked ? ', sudah dipesan untuk pelaminan' : (isOtherScheduled ? ', ada jadwal' : ', tersedia'))));

            // Tanggal lewat tetap bisa diklik jika punya riwayat pemesanan
            if (isPast) {
                btn.classList.add('is-past');
                if (!isBooked && !isOtherScheduled) {
                    btn.disabled = true;
                }
            }
            if (isBooked) {
                btn.classList.add('is-booked');
            } else if (isOtherScheduled) {
                btn.classList.add('is-other-booked');
            }
            if (isConflict) {
                btn.classList.add('is-conflict');
                if (infoBentrokDay && Array.isArray(infoBentrokDay.pesan) && infoBentrokDay.pesan.length > 0) {
                    btn.title = 'Bentrok: ' + infoBentrokDay.pesan.join('; ');
                } else {
                    btn.title = 'Bentrok: ' + pelCount + ' pemasangan pelaminan';
                }
            } else if (isBooked) {
                btn.title = 'Klik untuk melihat data pemesanan';
            } else if (isOtherScheduled) {
                btn.title = 'Ada jadwal non-pelaminan. Klik untuk melihat detail.';
            }
            if (isToday) {
                btn.classList.add('is-today');
                btn.setAttribute('aria-current', 'date');
            }
            if (isSelected) {
                btn.classList.add('is-selected');
                btn.setAttribute('aria-pressed', 'true');
            } else {
                btn.setAttribute('aria-pressed', 'false');
            }

            if (!btn.disabled) {
                (function (targetIso) {
                    btn.addEventListener('click', function () {
                        selectDate(targetIso, false);
                    });
                })(iso);
            }

            elGrid.appendChild(btn);
        }

        if (elMonthSummary) {
            if (bookedDaysCount === 0) {
                elMonthSummary.textContent = 'Belum ada tanggal bulan ini yang dipesan untuk pelaminan.';
            } else {
                elMonthSummary.textContent = bookedDaysCount + ' tanggal bulan ini sudah dipesan untuk pelaminan.';
            }
        }

        renderBookingDetailCard();
        renderSelectedPanel();
        renderNearest();
        renderMonthList(daysInMonth);
    }

    if (elPrevBtn) {
        elPrevBtn.addEventListener('click', function () { navigateMonth(-1); });
    }
    if (elNextBtn) {
        elNextBtn.addEventListener('click', function () { navigateMonth(1); });
    }

    render();
})();
</script>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
