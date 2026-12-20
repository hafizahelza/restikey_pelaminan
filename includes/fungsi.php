<?php
// Fungsi bantu yang dipakai di banyak halaman.

// Mengamankan teks sebelum ditampilkan di HTML.
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Mengubah angka menjadi format rupiah. Harga kosong berarti ditanyakan ke pemilik.
function rupiah($angka) {
    if ($angka === null || $angka === '') {
        return 'Hubungi pemilik untuk harga';
    }
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Memastikan sesi PHP sudah berjalan sebelum mengakses token CSRF.
function pastikan_sesi(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Membuat (atau mengembalikan) token CSRF aktif pada sesi pengguna.
function buat_token_csrf(): string {
    pastikan_sesi();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Memvalidasi token CSRF dari permintaan POST terhadap token di sesi.
function cek_token_csrf(?string $token = null): bool {
    pastikan_sesi();
    $token_sesi = (string)($_SESSION['csrf_token'] ?? '');
    if ($token_sesi === '') {
        return false;
    }
    $token_kirim = $token !== null ? $token : (string)($_POST['csrf_token'] ?? '');
    if ($token_kirim === '') {
        return false;
    }
    return hash_equals($token_sesi, $token_kirim);
}

// Memvalidasi dan menormalkan nomor WhatsApp (hanya angka, 9-15 digit, awalan 0 jadi 62).
// Mengembalikan nomor ternormalisasi, atau null jika tidak valid.
function validasi_whatsapp(string $nomor): ?string {
    $bersih = trim($nomor);
    if ($bersih === '') {
        return null;
    }
    // Hapus spasi dan tanda hubung yang umum diketik pengguna, tolak huruf atau simbol lain
    $bersih = preg_replace('/[\s\-]+/', '', $bersih);
    if ($bersih === '' || !ctype_digit($bersih)) {
        return null;
    }
    $panjang = strlen($bersih);
    if ($panjang < 9 || $panjang > 15) {
        return null;
    }
    if (str_starts_with($bersih, '0')) {
        $bersih = '62' . substr($bersih, 1);
    }
    return $bersih;
}

// Memuat pengaturan umum website dari config/pengaturan.php.
function ambil_pengaturan(): array {
    static $cache = null;
    if ($cache === null) {
        $path = __DIR__ . '/../config/pengaturan.php';
        $data = is_file($path) ? require $path : [];
        $cache = is_array($data) ? $data : [];
    }
    return $cache;
}

// Memuat aturan kapasitas jadwal dari config/aturan_jadwal.php.
function ambil_aturan_jadwal(): array {
    static $cache = null;
    if ($cache === null) {
        $path = __DIR__ . '/../config/aturan_jadwal.php';
        $data = is_file($path) ? require $path : [];
        $cache = is_array($data) ? $data : [];
    }
    return $cache;
}

// Memformat tanggal YYYY-MM-DD menjadi teks singkat Indonesia (mis. "24 Des 2026").
function format_tanggal_singkat_id(string $tgl_iso): string {
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tgl_iso);
    if (!$dt || $dt->format('Y-m-d') !== $tgl_iso) {
        return $tgl_iso;
    }
    return $dt->format('j') . ' ' . ($bulan[(int)$dt->format('n')] ?? $dt->format('M')) . ' ' . $dt->format('Y');
}

// Memperluas rentang tanggal jadwal [mulai, selesai] menjadi daftar YYYY-MM-DD (maks 366 hari per baris).
function perluas_rentang_tanggal(string $mulai_iso, ?string $selesai_iso = null, ?string $batas_bawah = null): array {
    $mulai   = DateTimeImmutable::createFromFormat('Y-m-d', $mulai_iso);
    $akhir_s = ($selesai_iso !== null && $selesai_iso !== '') ? $selesai_iso : $mulai_iso;
    $selesai = DateTimeImmutable::createFromFormat('Y-m-d', $akhir_s);
    if (!$mulai || !$selesai || $selesai < $mulai) {
        return [];
    }
    if ($batas_bawah !== null && $batas_bawah !== '') {
        $min_dt = DateTimeImmutable::createFromFormat('Y-m-d', $batas_bawah);
        if ($min_dt) {
            if ($selesai < $min_dt) {
                return [];
            }
            if ($mulai < $min_dt) {
                $mulai = $min_dt;
            }
        }
    }
    $batas_atas = $mulai->modify('+366 days');
    if ($selesai > $batas_atas) {
        $selesai = $batas_atas;
    }
    $daftar = [];
    for ($tgl = $mulai; $tgl <= $selesai; $tgl = $tgl->modify('+1 day')) {
        $daftar[] = $tgl->format('Y-m-d');
    }
    return $daftar;
}

// Mengecek apakah satu tanggal berada dalam aturan bentrok untuk pesanan aktif.
// SATU SUMBER KEBENARAN BENTROK:
// - Pesanan aktif = pemesanan.status IN ('menunggu', 'dikonfirmasi').
// - Status 'ditolak', 'dibatalkan', dan 'selesai' tidak dihitung.
// - Tidak memakai kolom status harga (Konsultasi/Sepakat).
// - Memperhitungkan tanggal_acara dan rentang jadwal.tanggal s.d. tanggal_selesai (kecuali fitting_baju).
// - Memeriksa bentrok item (id_layanan sama), bentrok kapasitas kategori (config/aturan_jadwal.php),
//   dan bentrok fitting (tanggal & jam yang sama).
function cari_semua_bentrok(mysqli $koneksi): array {
    $hasil = [
        'per_pesanan'            => [],
        'per_tanggal'            => [],
        'jumlah_pesanan_bentrok' => 0,
    ];

    $cek_pes = $koneksi->query("SHOW TABLES LIKE 'pemesanan'");
    if (!$cek_pes || $cek_pes->num_rows === 0) {
        return $hasil;
    }

    $semua_aturan = ambil_aturan_jadwal();

    // 1. Ambil seluruh pesanan aktif ('menunggu', 'dikonfirmasi')
    $res_pes = $koneksi->query(
        "SELECT id_pemesanan, kode_booking, tanggal_acara, status
           FROM pemesanan
          WHERE status IN ('menunggu', 'dikonfirmasi')
          ORDER BY tanggal_acara ASC, id_pemesanan ASC"
    );
    $pesanan_map = [];
    while ($rp = $res_pes->fetch_assoc()) {
        $id_p = (int)$rp['id_pemesanan'];
        $pesanan_map[$id_p] = [
            'id_pemesanan'  => $id_p,
            'kode_booking'  => (string)$rp['kode_booking'],
            'tanggal_acara' => (string)$rp['tanggal_acara'],
            'status'        => (string)$rp['status'],
        ];
    }

    // 2. Ambil seluruh layanan per pesanan aktif
    $layanan_per_pesanan = [];
    $cek_det = $koneksi->query("SHOW TABLES LIKE 'detail_pemesanan'");
    $cek_lay = $koneksi->query("SHOW TABLES LIKE 'layanan'");
    if (!empty($pesanan_map) && $cek_det && $cek_det->num_rows > 0 && $cek_lay && $cek_lay->num_rows > 0) {
        $ids_aktif    = array_keys($pesanan_map);
        $placeholders = implode(',', array_fill(0, count($ids_aktif), '?'));
        $types        = str_repeat('i', count($ids_aktif));
        $stmt_det = $koneksi->prepare(
            "SELECT dp.id_pemesanan, l.id_layanan, l.nama_layanan, l.id_kategori, k.nama_kategori, k.slug
               FROM detail_pemesanan dp
               JOIN layanan l ON l.id_layanan = dp.id_layanan
               JOIN kategori k ON k.id_kategori = l.id_kategori
              WHERE dp.id_pemesanan IN ($placeholders)"
        );
        $stmt_det->bind_param($types, ...$ids_aktif);
        $stmt_det->execute();
        $baris_det = $stmt_det->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_det->close();

        foreach ($baris_det as $bd) {
            $id_p = (int)$bd['id_pemesanan'];
            $layanan_per_pesanan[$id_p][] = [
                'id_layanan'    => (int)$bd['id_layanan'],
                'nama_layanan'  => (string)$bd['nama_layanan'],
                'id_kategori'   => (int)$bd['id_kategori'],
                'nama_kategori' => (string)$bd['nama_kategori'],
                'slug'          => (string)$bd['slug'],
            ];
        }
    }

    // 3. Ambil seluruh jadwal untuk pesanan aktif (dan jadwal fitting mandiri)
    $jadwal_non_fitting = [];
    $slot_fitting       = []; // ['YYYY-MM-DD|HH:MM'][] = ['id_pemesanan'=>int, 'kode'=>string, 'status'=>string]
    $cek_jdw = $koneksi->query("SHOW TABLES LIKE 'jadwal'");
    if ($cek_jdw && $cek_jdw->num_rows > 0) {
        $res_jdw = $koneksi->query(
            "SELECT j.id_jadwal, j.id_pemesanan, j.jenis, j.tanggal, j.tanggal_selesai, j.jam, j.keterangan
               FROM jadwal j
          LEFT JOIN pemesanan p ON p.id_pemesanan = j.id_pemesanan
              WHERE (j.id_pemesanan IS NULL AND j.jenis = 'fitting_baju')
                 OR p.status IN ('menunggu', 'dikonfirmasi')"
        );
        while ($rj = $res_jdw->fetch_assoc()) {
            $jenis = (string)$rj['jenis'];
            $id_p  = $rj['id_pemesanan'] !== null ? (int)$rj['id_pemesanan'] : 0;
            $tgl_m = (string)($rj['tanggal'] ?? '');
            if ($tgl_m === '') {
                continue;
            }
            if ($jenis === 'fitting_baju') {
                $jam_str = !empty($rj['jam']) ? substr((string)$rj['jam'], 0, 5) : '';
                if ($jam_str !== '') {
                    $kode_f = ($id_p > 0 && isset($pesanan_map[$id_p]))
                        ? $pesanan_map[$id_p]['kode_booking']
                        : (string)($rj['keterangan'] ?: 'Jadwal fitting mandiri');
                    $status_f = ($id_p > 0 && isset($pesanan_map[$id_p]))
                        ? $pesanan_map[$id_p]['status']
                        : 'dikonfirmasi';
                    $slot_fitting[$tgl_m . '|' . $jam_str][] = [
                        'id_jadwal'    => (int)$rj['id_jadwal'],
                        'id_pemesanan' => $id_p,
                        'kode'         => $kode_f,
                        'status'       => $status_f,
                        'tanggal'      => $tgl_m,
                        'jam'          => $jam_str,
                    ];
                }
            } elseif ($id_p > 0 && isset($pesanan_map[$id_p])) {
                $jadwal_non_fitting[$id_p][] = [
                    'jenis'           => $jenis,
                    'tanggal'         => $tgl_m,
                    'tanggal_selesai' => !empty($rj['tanggal_selesai']) ? (string)$rj['tanggal_selesai'] : null,
                ];
            }
        }
    }

    // 4. Petakan pemakaian per tanggal untuk item (id_layanan) & kategori (slug)
    $pakai_item = []; // [$iso][$id_layanan][$id_pemesanan] = $info_lay
    $pakai_kat  = []; // [$iso][$slug][$id_pemesanan] = $info_kat

    foreach ($pesanan_map as $id_p => $info_p) {
        $daftar_lay = $layanan_per_pesanan[$id_p] ?? [];
        $tgl_acara  = $info_p['tanggal_acara'];

        foreach ($daftar_lay as $lay) {
            $id_lay = $lay['id_layanan'];
            $slug   = $lay['slug'];
            $aturan = $semua_aturan[$slug] ?? ['kapasitas' => 1, 'cakupan' => 'layanan', 'jenis' => ''];
            $jenis_aturan = (string)($aturan['jenis'] ?? '');

            $kumpulan_tgl = [];
            if ($tgl_acara !== '') {
                $kumpulan_tgl[$tgl_acara] = true;
            }
            foreach ($jadwal_non_fitting[$id_p] ?? [] as $jdw) {
                if ($jenis_aturan === '' || $jdw['jenis'] === $jenis_aturan) {
                    foreach (perluas_rentang_tanggal($jdw['tanggal'], $jdw['tanggal_selesai']) as $t_iso) {
                        $kumpulan_tgl[$t_iso] = true;
                    }
                }
            }

            foreach (array_keys($kumpulan_tgl) as $t_iso) {
                $pakai_item[$t_iso][$id_lay][$id_p] = $lay;
                $pakai_kat[$t_iso][$slug][$id_p]    = [
                    'id_kategori'   => $lay['id_kategori'],
                    'nama_kategori' => $lay['nama_kategori'],
                    'slug'          => $slug,
                    'kapasitas'     => max(1, (int)($aturan['kapasitas'] ?? 1)),
                    'cakupan'       => (string)($aturan['cakupan'] ?? 'layanan'),
                ];
            }
        }
    }

    // Helper menambahkan catatan bentrok tanpa duplikasi pesan identik
    $dedup_pesanan = [];
    $dedup_tanggal = [];
    $tambah_bentrok_pesanan = static function (int $id_p, array $item) use (&$hasil, &$dedup_pesanan): void {
        $kunci = $id_p . '|' . $item['tipe'] . '|' . $item['tanggal'] . '|' . $item['id_lawan'] . '|' . ($item['id_layanan'] ?? 0) . '|' . ($item['slug'] ?? '') . '|' . ($item['jam'] ?? '');
        if (isset($dedup_pesanan[$kunci])) {
            return;
        }
        $dedup_pesanan[$kunci] = true;
        $hasil['per_pesanan'][$id_p][] = $item;
    };
    $tambah_bentrok_tanggal = static function (string $iso, string $pesan, array $ids) use (&$hasil, &$dedup_tanggal): void {
        if (!isset($hasil['per_tanggal'][$iso])) {
            $hasil['per_tanggal'][$iso] = [
                'ada_bentrok' => true,
                'id_pesanan'  => [],
                'pesan'       => [],
            ];
        }
        foreach ($ids as $id_v) {
            if ($id_v > 0) {
                $hasil['per_tanggal'][$iso]['id_pesanan'][$id_v] = true;
            }
        }
        $kunci_t = $iso . '|' . $pesan;
        if (!isset($dedup_tanggal[$kunci_t])) {
            $dedup_tanggal[$kunci_t] = true;
            $hasil['per_tanggal'][$iso]['pesan'][] = $pesan;
        }
    };

    // Simpan pasangan (tanggal, id_a, id_b, slug) yang sudah tercatat bentrok item agar tidak dobel di bentrok kategori
    $pasangan_item_tercatat = [];

    // 5. Deteksi bentrok item (id_layanan sama di tanggal yang sama)
    foreach ($pakai_item as $iso => $per_layanan) {
        $tgl_teks = format_tanggal_singkat_id($iso);
        foreach ($per_layanan as $id_lay => $daftar_pes) {
            if (count($daftar_pes) < 2) {
                continue;
            }
            $ids_list   = array_keys($daftar_pes);
            $contoh_lay = reset($daftar_pes);
            $nama_lay   = $contoh_lay['nama_layanan'];
            $slug_lay   = $contoh_lay['slug'];

            $kode_semua = array_map(static fn($ip) => $pesanan_map[$ip]['kode_booking'], $ids_list);
            $tambah_bentrok_tanggal($iso, $nama_lay . ' (' . implode(', ', $kode_semua) . ')', $ids_list);

            foreach ($ids_list as $id_a) {
                foreach ($ids_list as $id_b) {
                    if ($id_a === $id_b) {
                        continue;
                    }
                    $pasangan_item_tercatat[$iso . '|' . $id_a . '|' . $id_b . '|' . $slug_lay] = true;
                    $kode_b   = $pesanan_map[$id_b]['kode_booking'];
                    $status_b = $pesanan_map[$id_b]['status'];
                    $tambah_bentrok_pesanan($id_a, [
                        'tipe'          => 'item',
                        'tanggal'       => $iso,
                        'jam'           => '',
                        'id_layanan'    => $id_lay,
                        'nama_layanan'  => $nama_lay,
                        'id_kategori'   => $contoh_lay['id_kategori'],
                        'slug'          => $slug_lay,
                        'nama_kategori' => $contoh_lay['nama_kategori'],
                        'id_lawan'      => $id_b,
                        'kode_lawan'    => $kode_b,
                        'status_lawan'  => $status_b,
                        'pesan'         => $nama_lay . ' juga dipesan di ' . $kode_b . ' (' . $tgl_teks . ')',
                    ]);
                }
            }
        }
    }

    // 6. Deteksi bentrok kapasitas kategori (mis. dua pelaminan berbeda di hari yang sama)
    foreach ($pakai_kat as $iso => $per_slug) {
        $tgl_teks = format_tanggal_singkat_id($iso);
        foreach ($per_slug as $slug => $daftar_pes) {
            $meta = reset($daftar_pes);
            if ($meta['cakupan'] !== 'kategori') {
                continue;
            }
            $kapasitas = (int)$meta['kapasitas'];
            if (count($daftar_pes) <= $kapasitas) {
                continue;
            }
            $ids_list   = array_keys($daftar_pes);
            $nama_kat   = $meta['nama_kategori'];
            $kode_semua = array_map(static fn($ip) => $pesanan_map[$ip]['kode_booking'], $ids_list);
            $tambah_bentrok_tanggal($iso, 'Kapasitas ' . strtolower($nama_kat) . ' penuh (' . implode(', ', $kode_semua) . ')', $ids_list);

            foreach ($ids_list as $id_a) {
                foreach ($ids_list as $id_b) {
                    if ($id_a === $id_b) {
                        continue;
                    }
                    if (isset($pasangan_item_tercatat[$iso . '|' . $id_a . '|' . $id_b . '|' . $slug])) {
                        continue;
                    }
                    $kode_b   = $pesanan_map[$id_b]['kode_booking'];
                    $status_b = $pesanan_map[$id_b]['status'];
                    $tambah_bentrok_pesanan($id_a, [
                        'tipe'          => 'kapasitas',
                        'tanggal'       => $iso,
                        'jam'           => '',
                        'id_layanan'    => 0,
                        'nama_layanan'  => '',
                        'id_kategori'   => $meta['id_kategori'],
                        'slug'          => $slug,
                        'nama_kategori' => $nama_kat,
                        'id_lawan'      => $id_b,
                        'kode_lawan'    => $kode_b,
                        'status_lawan'  => $status_b,
                        'pesan'         => 'Kategori ' . $nama_kat . ' bentrok kapasitas di ' . $kode_b . ' (' . $tgl_teks . ')',
                    ]);
                }
            }
        }
    }

    // 7. Deteksi bentrok fitting (tanggal dan jam sama)
    foreach ($slot_fitting as $kunci_slot => $daftar_fit) {
        if (count($daftar_fit) < 2) {
            continue;
        }
        $contoh_f = $daftar_fit[0];
        $iso      = $contoh_f['tanggal'];
        $jam_f    = $contoh_f['jam'];
        $tgl_teks = format_tanggal_singkat_id($iso);
        $ids_fit  = array_values(array_filter(array_map(static fn($f) => (int)$f['id_pemesanan'], $daftar_fit)));
        $kode_fit = array_map(static fn($f) => $f['kode'], $daftar_fit);
        $tambah_bentrok_tanggal($iso, 'Fitting jam ' . $jam_f . ' (' . implode(', ', $kode_fit) . ')', $ids_fit);

        foreach ($daftar_fit as $i => $fa) {
            if ($fa['id_pemesanan'] <= 0) {
                continue;
            }
            foreach ($daftar_fit as $j => $fb) {
                if ($i === $j) {
                    continue;
                }
                if ($fa['id_pemesanan'] === $fb['id_pemesanan'] && $fa['id_jadwal'] === $fb['id_jadwal']) {
                    continue;
                }
                $tambah_bentrok_pesanan($fa['id_pemesanan'], [
                    'tipe'          => 'fitting',
                    'tanggal'       => $iso,
                    'jam'           => $jam_f,
                    'id_layanan'    => 0,
                    'nama_layanan'  => '',
                    'id_kategori'   => 0,
                    'slug'          => 'fitting',
                    'nama_kategori' => 'Fitting baju',
                    'id_lawan'      => $fb['id_pemesanan'],
                    'kode_lawan'    => $fb['kode'],
                    'status_lawan'  => $fb['status'],
                    'pesan'         => 'Jadwal fitting jam ' . $jam_f . ' bentrok dengan ' . $fb['kode'] . ' (' . $tgl_teks . ')',
                ]);
            }
        }
    }

    $hasil['jumlah_pesanan_bentrok'] = count($hasil['per_pesanan']);
    return $hasil;
}

// Mengecek bentrok kandidat layanan pada satu atau beberapa tanggal terhadap pesanan aktif.
// Memisahkan hasil bentrok dengan pesanan 'dikonfirmasi' vs 'menunggu'.
function cek_bentrok_untuk_layanan(
    mysqli $koneksi,
    array $daftar_id_layanan,
    array $daftar_tanggal,
    ?int $kecuali_id_pemesanan = null
): array {
    $hasil = [
        'dikonfirmasi' => [],
        'menunggu'     => [],
    ];

    $ids = [];
    foreach ($daftar_id_layanan as $v) {
        $iv = (int)$v;
        if ($iv > 0) {
            $ids[$iv] = $iv;
        }
    }
    $tgls = [];
    foreach ($daftar_tanggal as $t) {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', (string)$t);
        if ($dt && $dt->format('Y-m-d') === (string)$t) {
            $tgls[(string)$t] = (string)$t;
        }
    }
    if (empty($ids) || empty($tgls)) {
        return $hasil;
    }

    $ids_list     = array_values($ids);
    $placeholders = implode(',', array_fill(0, count($ids_list), '?'));
    $types_ids    = str_repeat('i', count($ids_list));

    $stmt_info = $koneksi->prepare(
        "SELECT l.id_layanan, l.nama_layanan, l.id_kategori, k.nama_kategori, k.slug
           FROM layanan l
           JOIN kategori k ON k.id_kategori = l.id_kategori
          WHERE l.id_layanan IN ($placeholders)"
    );
    $stmt_info->bind_param($types_ids, ...$ids_list);
    $stmt_info->execute();
    $kandidat_layanan = $stmt_info->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_info->close();

    if (empty($kandidat_layanan)) {
        return $hasil;
    }

    $semua_aturan = ambil_aturan_jadwal();
    $tgl_min      = min($tgls);
    $tgl_max      = max($tgls);

    // Ambil pesanan aktif lain yang berpotensi bersinggungan pada rentang [tgl_min, tgl_max]
    $sql_lain = "SELECT p.id_pemesanan, p.kode_booking, p.tanggal_acara, p.status,
                        dp.id_layanan, l.nama_layanan, l.id_kategori, k.nama_kategori, k.slug
                   FROM pemesanan p
                   JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
                   JOIN layanan l ON l.id_layanan = dp.id_layanan
                   JOIN kategori k ON k.id_kategori = l.id_kategori
                  WHERE p.status IN ('menunggu', 'dikonfirmasi')
                    AND (
                        (p.tanggal_acara BETWEEN ? AND ?)
                        OR EXISTS (
                            SELECT 1
                              FROM jadwal j
                             WHERE j.id_pemesanan = p.id_pemesanan
                               AND j.jenis <> 'fitting_baju'
                               AND j.tanggal <= ?
                               AND COALESCE(j.tanggal_selesai, j.tanggal) >= ?
                        )
                    )";
    $types_lain  = 'ssss';
    $params_lain = [$tgl_min, $tgl_max, $tgl_max, $tgl_min];
    if ($kecuali_id_pemesanan !== null && $kecuali_id_pemesanan > 0) {
        $sql_lain     .= ' AND p.id_pemesanan <> ?';
        $types_lain   .= 'i';
        $params_lain[] = $kecuali_id_pemesanan;
    }

    $stmt_lain = $koneksi->prepare($sql_lain);
    $stmt_lain->bind_param($types_lain, ...$params_lain);
    $stmt_lain->execute();
    $baris_lain = $stmt_lain->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_lain->close();

    if (empty($baris_lain)) {
        return $hasil;
    }

    // Ambil jadwal non-fitting milik pesanan lain yang muncul
    $id_lain_set = [];
    foreach ($baris_lain as $bl) {
        $id_lain_set[(int)$bl['id_pemesanan']] = (int)$bl['id_pemesanan'];
    }
    $jadwal_lain = [];
    if (!empty($id_lain_set)) {
        $ids_l = array_values($id_lain_set);
        $ph_l  = implode(',', array_fill(0, count($ids_l), '?'));
        $tp_l  = str_repeat('i', count($ids_l));
        $stmt_jl = $koneksi->prepare(
            "SELECT id_pemesanan, jenis, tanggal, tanggal_selesai
               FROM jadwal
              WHERE id_pemesanan IN ($ph_l) AND jenis <> 'fitting_baju'"
        );
        $stmt_jl->bind_param($tp_l, ...$ids_l);
        $stmt_jl->execute();
        $res_jl = $stmt_jl->get_result();
        while ($jl = $res_jl->fetch_assoc()) {
            $jadwal_lain[(int)$jl['id_pemesanan']][] = [
                'jenis'           => (string)$jl['jenis'],
                'tanggal'         => (string)$jl['tanggal'],
                'tanggal_selesai' => !empty($jl['tanggal_selesai']) ? (string)$jl['tanggal_selesai'] : null,
            ];
        }
        $stmt_jl->close();
    }

    // Petakan pemakaian pesanan aktif lain per tanggal target
    $pakai_item_tgl = []; // [$iso][$id_lay][$id_p] = info
    $pakai_kat_tgl  = []; // [$iso][$slug][$id_p] = info
    foreach ($baris_lain as $bl) {
        $id_p  = (int)$bl['id_pemesanan'];
        $slug  = (string)$bl['slug'];
        $aturan = $semua_aturan[$slug] ?? ['kapasitas' => 1, 'cakupan' => 'layanan', 'jenis' => ''];
        $jenis_a = (string)($aturan['jenis'] ?? '');

        $tgl_pakai = [];
        if (isset($tgls[(string)$bl['tanggal_acara']])) {
            $tgl_pakai[(string)$bl['tanggal_acara']] = true;
        }
        foreach ($jadwal_lain[$id_p] ?? [] as $jl) {
            if ($jenis_a === '' || $jl['jenis'] === $jenis_a) {
                foreach (perluas_rentang_tanggal($jl['tanggal'], $jl['tanggal_selesai'], $tgl_min) as $ti) {
                    if (isset($tgls[$ti])) {
                        $tgl_pakai[$ti] = true;
                    }
                }
            }
        }

        $info_p = [
            'id_pemesanan' => $id_p,
            'kode_booking' => (string)$bl['kode_booking'],
            'status'       => (string)$bl['status'],
            'nama_layanan' => (string)$bl['nama_layanan'],
        ];
        foreach (array_keys($tgl_pakai) as $ti) {
            $pakai_item_tgl[$ti][(int)$bl['id_layanan']][$id_p] = $info_p;
            $pakai_kat_tgl[$ti][$slug][$id_p]                   = $info_p;
        }
    }

    $sudah_catat = [];
    foreach ($kandidat_layanan as $kand) {
        $id_lay   = (int)$kand['id_layanan'];
        $nama_lay = (string)$kand['nama_layanan'];
        $slug     = (string)$kand['slug'];
        $nama_kat = (string)$kand['nama_kategori'];
        $aturan   = $semua_aturan[$slug] ?? ['kapasitas' => 1, 'cakupan' => 'layanan', 'jenis' => ''];
        $kapasitas = max(1, (int)($aturan['kapasitas'] ?? 1));
        $cakupan   = (string)($aturan['cakupan'] ?? 'layanan');

        foreach ($tgls as $iso) {
            $tgl_teks = format_tanggal_singkat_id($iso);
            // Cek bentrok item (id_layanan sama)
            $pes_item = $pakai_item_tgl[$iso][$id_lay] ?? [];
            $konf_item = array_filter($pes_item, static fn($x) => $x['status'] === 'dikonfirmasi');
            $tung_item = array_filter($pes_item, static fn($x) => $x['status'] === 'menunggu');

            if (count($konf_item) >= $kapasitas) {
                foreach ($konf_item as $ip) {
                    $key = 'dikonfirmasi|' . $iso . '|' . $id_lay . '|' . $ip['id_pemesanan'];
                    if (!isset($sudah_catat[$key])) {
                        $sudah_catat[$key] = true;
                        $hasil['dikonfirmasi'][] = [
                            'tipe'         => 'item',
                            'tanggal'      => $iso,
                            'id_layanan'   => $id_lay,
                            'nama_layanan' => $nama_lay,
                            'kode_lawan'   => $ip['kode_booking'],
                            'pesan'        => $nama_lay . ' sudah dikonfirmasi di ' . $ip['kode_booking'] . ' (' . $tgl_teks . ')',
                        ];
                    }
                }
            } elseif (count($pes_item) >= $kapasitas && !empty($tung_item)) {
                foreach ($tung_item as $ip) {
                    $key = 'menunggu|' . $iso . '|' . $id_lay . '|' . $ip['id_pemesanan'];
                    if (!isset($sudah_catat[$key])) {
                        $sudah_catat[$key] = true;
                        $hasil['menunggu'][] = [
                            'tipe'         => 'item',
                            'tanggal'      => $iso,
                            'id_layanan'   => $id_lay,
                            'nama_layanan' => $nama_lay,
                            'kode_lawan'   => $ip['kode_booking'],
                            'pesan'        => $nama_lay . ' juga dipesan di ' . $ip['kode_booking'] . ' (' . $tgl_teks . ', menunggu)',
                        ];
                    }
                }
            }

            // Cek bentrok kapasitas kategori (mis. pelaminan berbeda di hari yang sama)
            if ($cakupan === 'kategori') {
                $pes_kat  = $pakai_kat_tgl[$iso][$slug] ?? [];
                $konf_kat = array_filter($pes_kat, static fn($x) => $x['status'] === 'dikonfirmasi');
                $tung_kat = array_filter($pes_kat, static fn($x) => $x['status'] === 'menunggu');

                if (count($konf_kat) >= $kapasitas) {
                    foreach ($konf_kat as $ip) {
                        $key_item = 'dikonfirmasi|' . $iso . '|' . $id_lay . '|' . $ip['id_pemesanan'];
                        $key_kat  = 'dikonfirmasi_kat|' . $iso . '|' . $slug . '|' . $ip['id_pemesanan'];
                        if (!isset($sudah_catat[$key_item]) && !isset($sudah_catat[$key_kat])) {
                            $sudah_catat[$key_kat] = true;
                            $hasil['dikonfirmasi'][] = [
                                'tipe'         => 'kapasitas',
                                'tanggal'      => $iso,
                                'id_layanan'   => $id_lay,
                                'nama_layanan' => $nama_lay,
                                'kode_lawan'   => $ip['kode_booking'],
                                'pesan'        => 'Kategori ' . $nama_kat . ' sudah penuh oleh ' . $ip['kode_booking'] . ' (' . $tgl_teks . ')',
                            ];
                        }
                    }
                } elseif (count($pes_kat) >= $kapasitas && !empty($tung_kat)) {
                    foreach ($tung_kat as $ip) {
                        $key_item = 'menunggu|' . $iso . '|' . $id_lay . '|' . $ip['id_pemesanan'];
                        $key_kat  = 'menunggu_kat|' . $iso . '|' . $slug . '|' . $ip['id_pemesanan'];
                        if (!isset($sudah_catat[$key_item]) && !isset($sudah_catat[$key_kat])) {
                            $sudah_catat[$key_kat] = true;
                            $hasil['menunggu'][] = [
                                'tipe'         => 'kapasitas',
                                'tanggal'      => $iso,
                                'id_layanan'   => $id_lay,
                                'nama_layanan' => $nama_lay,
                                'kode_lawan'   => $ip['kode_booking'],
                                'pesan'        => 'Kategori ' . $nama_kat . ' juga diajukan di ' . $ip['kode_booking'] . ' (' . $tgl_teks . ', menunggu)',
                            ];
                        }
                    }
                }
            }
        }
    }

    return $hasil;
}

// Mengecek bentrok jadwal fitting baju pada tanggal dan jam tertentu terhadap pesanan aktif
// maupun jadwal fitting mandiri. Memisahkan hasil 'dikonfirmasi' vs 'menunggu'.
function cek_bentrok_fitting(
    mysqli $koneksi,
    string $tanggal_fitting,
    string $jam_fitting,
    ?int $kecuali_id_pemesanan = null
): array {
    $hasil = [
        'dikonfirmasi' => [],
        'menunggu'     => [],
    ];
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal_fitting);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal_fitting) {
        return $hasil;
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam_fitting)) {
        return $hasil;
    }

    $cek_jdw = $koneksi->query("SHOW TABLES LIKE 'jadwal'");
    if (!$cek_jdw || $cek_jdw->num_rows === 0) {
        return $hasil;
    }

    $jam_sql = $jam_fitting . ':00';
    $sql = "SELECT j.id_jadwal, j.id_pemesanan, j.keterangan, p.kode_booking, p.status
              FROM jadwal j
         LEFT JOIN pemesanan p ON p.id_pemesanan = j.id_pemesanan
             WHERE j.jenis = 'fitting_baju'
               AND j.tanggal = ?
               AND j.jam = ?
               AND (
                   j.id_pemesanan IS NULL
                   OR p.status IN ('menunggu', 'dikonfirmasi')
               )";
    $types  = 'ss';
    $params = [$tanggal_fitting, $jam_sql];
    if ($kecuali_id_pemesanan !== null && $kecuali_id_pemesanan > 0) {
        $sql     .= ' AND (j.id_pemesanan IS NULL OR j.id_pemesanan <> ?)';
        $types   .= 'i';
        $params[] = $kecuali_id_pemesanan;
    }

    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $tgl_teks = format_tanggal_singkat_id($tanggal_fitting);
    foreach ($baris as $r) {
        $id_p   = $r['id_pemesanan'] !== null ? (int)$r['id_pemesanan'] : 0;
        $status = $id_p > 0 ? (string)$r['status'] : 'dikonfirmasi';
        $kode   = ($id_p > 0 && !empty($r['kode_booking']))
            ? (string)$r['kode_booking']
            : (string)($r['keterangan'] ?: 'Jadwal fitting mandiri');

        $info = [
            'id_jadwal'    => (int)$r['id_jadwal'],
            'id_pemesanan' => $id_p,
            'tanggal'      => $tanggal_fitting,
            'jam'          => $jam_fitting,
            'kode_lawan'   => $kode,
            'pesan'        => 'Jadwal fitting jam ' . $jam_fitting . ' (' . $tgl_teks . ') sudah dipakai di ' . $kode,
        ];
        if ($status === 'dikonfirmasi') {
            $hasil['dikonfirmasi'][] = $info;
        } else {
            $hasil['menunggu'][] = $info;
        }
    }

    return $hasil;
}

// Mengembalikan status bentrok setiap layanan tersedia pada tanggal tertentu.
// Dipakai oleh api/tanggal-penuh.php untuk menandai dropdown booking setelah tanggal dipilih.
function status_layanan_pada_tanggal(mysqli $koneksi, string $tanggal): array {
    $hasil = [
        'dikonfirmasi' => [],
        'menunggu'     => [],
    ];
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        return $hasil;
    }

    $res_lay = $koneksi->query(
        "SELECT l.id_layanan, l.id_kategori, k.slug
           FROM layanan l
           JOIN kategori k ON k.id_kategori = l.id_kategori
          WHERE l.status = 'tersedia'
            AND TRIM(l.nama_layanan) NOT LIKE '[%'"
    );
    $daftar_lay = $res_lay->fetch_all(MYSQLI_ASSOC);
    if (empty($daftar_lay)) {
        return $hasil;
    }

    $semua_ids = array_map(static fn($r) => (int)$r['id_layanan'], $daftar_lay);
    $bentrok   = cek_bentrok_untuk_layanan($koneksi, $semua_ids, [$tanggal]);

    $set_konf = [];
    $set_tung = [];
    foreach ($bentrok['dikonfirmasi'] as $b) {
        $set_konf[(int)$b['id_layanan']] = true;
    }
    foreach ($bentrok['menunggu'] as $b) {
        $id_l = (int)$b['id_layanan'];
        if (!isset($set_konf[$id_l])) {
            $set_tung[$id_l] = true;
        }
    }

    $hasil['dikonfirmasi'] = array_keys($set_konf);
    $hasil['menunggu']     = array_keys($set_tung);
    return $hasil;
}

// Mengecek apakah suatu layanan masih tersedia (belum dikonfirmasi di pesanan lain) pada tanggal tertentu.
// Menggunakan satu sumber kebenaran cek_bentrok_untuk_layanan().
function tanggal_tersedia(
    mysqli $koneksi,
    int $id_layanan,
    string $tanggal,
    ?int $kecuali_id_pemesanan = null
): bool {
    if ($id_layanan <= 0) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        return false;
    }
    $bentrok = cek_bentrok_untuk_layanan($koneksi, [$id_layanan], [$tanggal], $kecuali_id_pemesanan);
    return empty($bentrok['dikonfirmasi']);
}

// Mengembalikan daftar tanggal penuh (YYYY-MM-DD) mulai hari ini untuk sekumpulan id_layanan.
// Hanya memperhitungkan pesanan berstatus 'dikonfirmasi' serta rentang jadwal.tanggal s.d. tanggal_selesai.
function daftar_tanggal_penuh(mysqli $koneksi, array $daftar_id_layanan): array {
    $ids = [];
    foreach ($daftar_id_layanan as $id_val) {
        $id_int = (int)$id_val;
        if ($id_int > 0) {
            $ids[$id_int] = $id_int;
        }
    }
    if (empty($ids)) {
        return [];
    }

    $ids_list     = array_values($ids);
    $placeholders = implode(',', array_fill(0, count($ids_list), '?'));
    $types_ids    = str_repeat('i', count($ids_list));

    $stmt_info = $koneksi->prepare(
        "SELECT l.id_layanan, l.id_kategori, k.slug
           FROM layanan l
           JOIN kategori k ON k.id_kategori = l.id_kategori
          WHERE l.id_layanan IN ($placeholders)"
    );
    $stmt_info->bind_param($types_ids, ...$ids_list);
    $stmt_info->execute();
    $baris_info = $stmt_info->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_info->close();

    if (empty($baris_info)) {
        return [];
    }

    $semua_aturan  = ambil_aturan_jadwal();
    $hari_ini_str  = date('Y-m-d');
    $tanggal_penuh = [];

    foreach ($baris_info as $info) {
        $id_layanan  = (int)$info['id_layanan'];
        $id_kategori = (int)$info['id_kategori'];
        $slug        = (string)$info['slug'];
        $aturan      = $semua_aturan[$slug] ?? [
            'kapasitas' => 1,
            'cakupan'   => 'layanan',
            'jenis'     => '',
        ];

        $kapasitas = max(1, (int)($aturan['kapasitas'] ?? 1));
        $cakupan   = (string)($aturan['cakupan'] ?? 'layanan');
        $jenis     = (string)($aturan['jenis'] ?? '');

        if ($cakupan === 'kategori') {
            $sql = "SELECT DISTINCT p.id_pemesanan, p.tanggal_acara, j.tanggal AS jdw_mulai, j.tanggal_selesai AS jdw_selesai
                      FROM pemesanan p
                      JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
                      JOIN layanan l ON l.id_layanan = dp.id_layanan
                 LEFT JOIN jadwal j
                        ON j.id_pemesanan = p.id_pemesanan
                       AND (? = '' OR j.jenis = ?)
                       AND j.jenis <> 'fitting_baju'
                     WHERE p.status = 'dikonfirmasi'
                       AND l.id_kategori = ?
                       AND (
                           p.tanggal_acara >= ?
                           OR (j.tanggal IS NOT NULL AND COALESCE(j.tanggal_selesai, j.tanggal) >= ?)
                       )";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param('ssiss', $jenis, $jenis, $id_kategori, $hari_ini_str, $hari_ini_str);
        } else {
            $sql = "SELECT DISTINCT p.id_pemesanan, p.tanggal_acara, j.tanggal AS jdw_mulai, j.tanggal_selesai AS jdw_selesai
                      FROM pemesanan p
                      JOIN detail_pemesanan dp ON dp.id_pemesanan = p.id_pemesanan
                 LEFT JOIN jadwal j
                        ON j.id_pemesanan = p.id_pemesanan
                       AND (? = '' OR j.jenis = ?)
                       AND j.jenis <> 'fitting_baju'
                     WHERE p.status = 'dikonfirmasi'
                       AND dp.id_layanan = ?
                       AND (
                           p.tanggal_acara >= ?
                           OR (j.tanggal IS NOT NULL AND COALESCE(j.tanggal_selesai, j.tanggal) >= ?)
                       )";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param('ssiss', $jenis, $jenis, $id_layanan, $hari_ini_str, $hari_ini_str);
        }

        $stmt->execute();
        $baris_pakai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $hitung_per_tgl = [];
        foreach ($baris_pakai as $bp) {
            $id_p = (int)$bp['id_pemesanan'];
            if (!empty($bp['tanggal_acara']) && $bp['tanggal_acara'] >= $hari_ini_str) {
                $hitung_per_tgl[$bp['tanggal_acara']][$id_p] = true;
            }
            if (!empty($bp['jdw_mulai'])) {
                foreach (perluas_rentang_tanggal((string)$bp['jdw_mulai'], $bp['jdw_selesai'] ?? null, $hari_ini_str) as $t_iso) {
                    $hitung_per_tgl[$t_iso][$id_p] = true;
                }
            }
        }

        foreach ($hitung_per_tgl as $tgl_iso => $peta_pesanan) {
            if (count($peta_pesanan) >= $kapasitas) {
                $tanggal_penuh[$tgl_iso] = true;
            }
        }
    }

    $hasil = array_keys($tanggal_penuh);
    sort($hasil);
    return $hasil;
}
