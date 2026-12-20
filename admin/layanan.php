<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

wajib_login_admin();

$halaman_admin = 'layanan';
$judul_halaman = 'Layanan dan Galeri | Panel Pemilik Restikey Pelaminan';

$pesan_sukses = '';
$pesan_error  = '';
$dir_img      = __DIR__ . '/../assets/img';
$dir_wedding  = $dir_img . '/wedding';

// Pastikan tabel galeri_wedding tersedia untuk menyimpan foto momen klien (Our Wedding).
try {
    $koneksi->query(
        "CREATE TABLE IF NOT EXISTS galeri_wedding (
            id_galeri INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(160) NOT NULL DEFAULT '',
            nama_file VARCHAR(255) NOT NULL,
            urutan INT NOT NULL DEFAULT 0,
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
} catch (mysqli_sql_exception $e) {
    // Biarkan ditangani saat fitur dipakai agar manajemen layanan tetap berjalan.
}

$form_layanan = [
    'id_kategori'      => '',
    'nama_layanan'     => '',
    'harga'            => '',
    'status'           => 'tersedia',
    'ukuran'           => '',
    'warna_tema'       => '',
    'waktu_pemasangan' => '',
    'isi_paket'        => '',
    'deskripsi'        => '',
];

$cari_foto_hero = static function (string $dir): string {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = $dir . '/hero.' . $ext;
        if (is_file($path)) {
            return 'hero.' . $ext;
        }
    }
    return '';
};

/**
 * Memvalidasi file gambar unggahan (JPG/PNG/WEBP, maks. 5 MB).
 *
 * @return array{ok: bool, ext: string, pesan: string}
 */
$validasi_gambar_unggah = static function (?array $file, bool $wajib = true): array {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($wajib) {
            return ['ok' => false, 'ext' => '', 'pesan' => 'Silakan pilih file gambar terlebih dahulu.'];
        }
        return ['ok' => true, 'ext' => '', 'pesan' => ''];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'ext' => '', 'pesan' => 'Gagal mengunggah file gambar. Pastikan ukuran file tidak terlalu besar.'];
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['ok' => false, 'ext' => '', 'pesan' => 'Ukuran gambar maksimal 5 MB.'];
    }

    $ext_asal  = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $finfo     = new finfo(FILEINFO_MIME_TYPE);
    $mime      = $finfo->file($file['tmp_name']);
    $peta_mime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($peta_mime[$mime]) || !in_array($ext_asal, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['ok' => false, 'ext' => '', 'pesan' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    return ['ok' => true, 'ext' => $peta_mime[$mime], 'pesan' => ''];
};

// Muat daftar kategori layanan (Pelaminan, Makeup, Gaun, Hantaran, dll.)
$daftar_kategori = [];
try {
    $daftar_kategori = $koneksi->query(
        "SELECT id_kategori, nama_kategori, slug FROM kategori ORDER BY id_kategori ASC"
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $pesan_error = 'Gagal memuat kategori layanan dari database.';
}

$pesan_csrf_gagal = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_token_csrf()) {
        $pesan_error = 'Token keamanan tidak valid atau sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.';
        $pesan_csrf_gagal = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$pesan_csrf_gagal) {
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'tambah_layanan') {
        $form_layanan = [
            'id_kategori'      => trim((string)($_POST['id_kategori'] ?? '')),
            'nama_layanan'     => trim((string)($_POST['nama_layanan'] ?? '')),
            'harga'            => trim((string)($_POST['harga'] ?? '')),
            'status'           => trim((string)($_POST['status'] ?? 'tersedia')),
            'ukuran'           => trim((string)($_POST['ukuran'] ?? '')),
            'warna_tema'       => trim((string)($_POST['warna_tema'] ?? '')),
            'waktu_pemasangan' => trim((string)($_POST['waktu_pemasangan'] ?? '')),
            'isi_paket'        => trim((string)($_POST['isi_paket'] ?? '')),
            'deskripsi'        => trim((string)($_POST['deskripsi'] ?? '')),
        ];

        $id_kategori_int = (int)$form_layanan['id_kategori'];
        $kategori_valid  = array_map(static fn($k) => (int)$k['id_kategori'], $daftar_kategori);
        $harga_bersih    = preg_replace('/[^\d]/', '', $form_layanan['harga']);
        $raw_foto        = $_FILES['foto_layanan'] ?? null;
        $daftar_foto_up  = [];
        if ($raw_foto && isset($raw_foto['name'])) {
            if (is_array($raw_foto['name'])) {
                for ($fi = 0; $fi < count($raw_foto['name']); $fi++) {
                    if (($raw_foto['error'][$fi] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $daftar_foto_up[] = [
                        'name'     => $raw_foto['name'][$fi],
                        'type'     => $raw_foto['type'][$fi],
                        'tmp_name' => $raw_foto['tmp_name'][$fi],
                        'error'    => $raw_foto['error'][$fi],
                        'size'     => $raw_foto['size'][$fi],
                    ];
                }
            } elseif (($raw_foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $daftar_foto_up[] = $raw_foto;
            }
        }
        $foto_valid_list = [];
        $cek_foto        = ['ok' => true, 'ext' => '', 'pesan' => ''];
        foreach ($daftar_foto_up as $satu_f) {
            $hasil_cek_f = $validasi_gambar_unggah($satu_f, true);
            if (!$hasil_cek_f['ok']) {
                $cek_foto = ['ok' => false, 'ext' => '', 'pesan' => $satu_f['name'] . ': ' . $hasil_cek_f['pesan']];
                break;
            }
            $foto_valid_list[] = ['file' => $satu_f, 'ext' => $hasil_cek_f['ext']];
        }

        if (!in_array($id_kategori_int, $kategori_valid, true)) {
            $pesan_error = 'Silakan pilih kategori layanan yang tersedia.';
        } elseif ($form_layanan['nama_layanan'] === '') {
            $pesan_error = 'Nama layanan wajib diisi.';
        } elseif ($harga_bersih === '' || !ctype_digit($harga_bersih)) {
            $pesan_error = 'Harga layanan harus berupa angka yang valid.';
        } elseif (!in_array($form_layanan['status'], ['tersedia', 'nonaktif'], true)) {
            $pesan_error = 'Status layanan tidak valid.';
        } elseif (!$cek_foto['ok']) {
            $pesan_error = $cek_foto['pesan'];
        } else {
            $harga_angka = (int)$harga_bersih;
            try {
                // Periksa kolom yang tersedia di tabel layanan agar aman terhadap struktur tabel
                $kolom_db = [];
                $res_kol  = $koneksi->query("SHOW COLUMNS FROM layanan");
                while ($kol = $res_kol->fetch_assoc()) {
                    $kolom_db[$kol['Field']] = true;
                }

                $nilai_simpan = [
                    'id_kategori'      => ['i', $id_kategori_int],
                    'nama_layanan'     => ['s', $form_layanan['nama_layanan']],
                    'harga'            => ['i', $harga_angka],
                    'status'           => ['s', $form_layanan['status']],
                    'ukuran'           => ['s', $form_layanan['ukuran']],
                    'warna_tema'       => ['s', $form_layanan['warna_tema']],
                    'waktu_pemasangan' => ['s', $form_layanan['waktu_pemasangan']],
                    'isi_paket'        => ['s', $form_layanan['isi_paket']],
                    'deskripsi'        => ['s', $form_layanan['deskripsi']],
                ];

                if (isset($kolom_db['slug'])) {
                    $slug_dasar = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $form_layanan['nama_layanan']), '-'));
                    if ($slug_dasar === '') {
                        $slug_dasar = 'layanan';
                    }
                    $nilai_simpan['slug'] = ['s', $slug_dasar . '-' . substr((string)time(), -4)];
                }

                $daftar_kolom = [];
                $placeholder  = [];
                $tipe_bind    = '';
                $param_bind   = [];

                foreach ($nilai_simpan as $nama_kol => [$tipe, $isi]) {
                    if (isset($kolom_db[$nama_kol])) {
                        $daftar_kolom[] = "`$nama_kol`";
                        $placeholder[]  = '?';
                        $tipe_bind     .= $tipe;
                        $param_bind[]   = $isi;
                    }
                }

                $sql_ins = "INSERT INTO layanan (" . implode(', ', $daftar_kolom) . ") VALUES (" . implode(', ', $placeholder) . ")";
                $stmt    = $koneksi->prepare($sql_ins);
                $stmt->bind_param($tipe_bind, ...$param_bind);
                $stmt->execute();
                $id_layanan_baru = (int)$koneksi->insert_id;
                $stmt->close();

                // Simpan satu atau beberapa foto layanan opsional jika diunggah
                if (!empty($foto_valid_list) && $id_layanan_baru > 0) {
                    if (!is_dir($dir_img)) {
                        mkdir($dir_img, 0755, true);
                    }
                    $cek_tabel_foto = $koneksi->query("SHOW TABLES LIKE 'foto_layanan'");
                    if ($cek_tabel_foto && $cek_tabel_foto->num_rows > 0) {
                        $stmt_foto = $koneksi->prepare(
                            "INSERT INTO foto_layanan (id_layanan, nama_file, urutan) VALUES (?, ?, ?)"
                        );
                        $urutan_ke = 1;
                        foreach ($foto_valid_list as $fv) {
                            $nama_file_foto = 'layanan-' . $id_layanan_baru . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $fv['ext'];
                            $tujuan_foto    = $dir_img . '/' . $nama_file_foto;
                            if (move_uploaded_file($fv['file']['tmp_name'], $tujuan_foto)) {
                                $stmt_foto->bind_param('isi', $id_layanan_baru, $nama_file_foto, $urutan_ke);
                                $stmt_foto->execute();
                                $urutan_ke++;
                            }
                        }
                        $stmt_foto->close();
                    }
                }

                $pesan_sukses = 'Layanan "' . $form_layanan['nama_layanan'] . '" berhasil ditambahkan.';
                $form_layanan = [
                    'id_kategori'      => '',
                    'nama_layanan'     => '',
                    'harga'            => '',
                    'status'           => 'tersedia',
                    'ukuran'           => '',
                    'warna_tema'       => '',
                    'waktu_pemasangan' => '',
                    'isi_paket'        => '',
                    'deskripsi'        => '',
                ];
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menyimpan layanan baru ke database.';
            }
        }
    } elseif ($aksi === 'edit_layanan') {
        $id_layanan       = (int)($_POST['id_layanan'] ?? 0);
        $id_kategori_int  = (int)($_POST['id_kategori'] ?? 0);
        $nama_layanan     = trim((string)($_POST['nama_layanan'] ?? ''));
        $harga_bersih     = preg_replace('/[^\d]/', '', trim((string)($_POST['harga'] ?? '')));
        $status_edit      = trim((string)($_POST['status'] ?? 'tersedia'));
        $ukuran           = trim((string)($_POST['ukuran'] ?? ''));
        $warna_tema       = trim((string)($_POST['warna_tema'] ?? ''));
        $waktu_pemasangan = trim((string)($_POST['waktu_pemasangan'] ?? ''));
        $isi_paket        = trim((string)($_POST['isi_paket'] ?? ''));
        $deskripsi        = trim((string)($_POST['deskripsi'] ?? ''));
        $hapus_foto_lama  = !empty($_POST['hapus_foto_layanan']);
        $file_foto        = $_FILES['foto_layanan_edit'] ?? null;
        $cek_foto         = $validasi_gambar_unggah($file_foto, false);
        $kategori_valid   = array_map(static fn($k) => (int)$k['id_kategori'], $daftar_kategori);

        if ($id_layanan <= 0) {
            $pesan_error = 'ID layanan tidak valid.';
        } elseif (!in_array($id_kategori_int, $kategori_valid, true)) {
            $pesan_error = 'Silakan pilih kategori layanan yang tersedia.';
        } elseif ($nama_layanan === '') {
            $pesan_error = 'Nama layanan wajib diisi.';
        } elseif ($harga_bersih === '' || !ctype_digit($harga_bersih)) {
            $pesan_error = 'Harga layanan harus berupa angka yang valid.';
        } elseif (!in_array($status_edit, ['tersedia', 'nonaktif'], true)) {
            $pesan_error = 'Status layanan tidak valid.';
        } elseif (!$cek_foto['ok']) {
            $pesan_error = $cek_foto['pesan'];
        } else {
            $harga_angka = (int)$harga_bersih;
            try {
                $kolom_db = [];
                $res_kol  = $koneksi->query("SHOW COLUMNS FROM layanan");
                while ($kol = $res_kol->fetch_assoc()) {
                    $kolom_db[$kol['Field']] = true;
                }

                $nilai_update = [
                    'id_kategori'      => ['i', $id_kategori_int],
                    'nama_layanan'     => ['s', $nama_layanan],
                    'harga'            => ['i', $harga_angka],
                    'status'           => ['s', $status_edit],
                    'ukuran'           => ['s', $ukuran],
                    'warna_tema'       => ['s', $warna_tema],
                    'waktu_pemasangan' => ['s', $waktu_pemasangan],
                    'isi_paket'        => ['s', $isi_paket],
                    'deskripsi'        => ['s', $deskripsi],
                ];

                $set_klausa = [];
                $tipe_bind  = '';
                $param_bind = [];
                foreach ($nilai_update as $nama_kol => [$tipe, $isi]) {
                    if (isset($kolom_db[$nama_kol])) {
                        $set_klausa[] = "`$nama_kol` = ?";
                        $tipe_bind   .= $tipe;
                        $param_bind[] = $isi;
                    }
                }
                $tipe_bind   .= 'i';
                $param_bind[] = $id_layanan;

                $sql_upd = "UPDATE layanan SET " . implode(', ', $set_klausa) . " WHERE id_layanan = ?";
                $stmt    = $koneksi->prepare($sql_upd);
                $stmt->bind_param($tipe_bind, ...$param_bind);
                $stmt->execute();
                $stmt->close();

                // Kelola penggantian atau penghapusan foto layanan utama jika tabel foto_layanan tersedia
                $cek_tabel_foto = $koneksi->query("SHOW TABLES LIKE 'foto_layanan'");
                if ($cek_tabel_foto && $cek_tabel_foto->num_rows > 0 && ($cek_foto['ext'] !== '' || $hapus_foto_lama)) {
                    $stmt_lama = $koneksi->prepare(
                        "SELECT id_foto, nama_file
                           FROM foto_layanan
                          WHERE id_layanan = ?
                          ORDER BY urutan ASC, id_foto ASC
                          LIMIT 1"
                    );
                    $stmt_lama->bind_param('i', $id_layanan);
                    $stmt_lama->execute();
                    $foto_lama = $stmt_lama->get_result()->fetch_assoc();
                    $stmt_lama->close();

                    if ($cek_foto['ext'] !== '') {
                        if (!is_dir($dir_img)) {
                            mkdir($dir_img, 0755, true);
                        }
                        $nama_file_baru = 'layanan-' . $id_layanan . '-' . time() . '.' . $cek_foto['ext'];
                        $tujuan_baru    = $dir_img . '/' . $nama_file_baru;

                        if (move_uploaded_file($file_foto['tmp_name'], $tujuan_baru)) {
                            if ($foto_lama) {
                                $stmt_uf = $koneksi->prepare("UPDATE foto_layanan SET nama_file = ? WHERE id_foto = ?");
                                $id_foto_lama = (int)$foto_lama['id_foto'];
                                $stmt_uf->bind_param('si', $nama_file_baru, $id_foto_lama);
                                $stmt_uf->execute();
                                $stmt_uf->close();

                                $lama_aman = basename((string)$foto_lama['nama_file']);
                                if ($lama_aman !== '' && $lama_aman !== $nama_file_baru && is_file($dir_img . '/' . $lama_aman)) {
                                    unlink($dir_img . '/' . $lama_aman);
                                }
                            } else {
                                $urutan_awal = 1;
                                $stmt_if = $koneksi->prepare(
                                    "INSERT INTO foto_layanan (id_layanan, nama_file, urutan) VALUES (?, ?, ?)"
                                );
                                $stmt_if->bind_param('isi', $id_layanan, $nama_file_baru, $urutan_awal);
                                $stmt_if->execute();
                                $stmt_if->close();
                            }
                        } else {
                            $pesan_error = 'Data layanan diperbarui, tetapi gagal menyimpan foto baru.';
                        }
                    } elseif ($hapus_foto_lama && $foto_lama) {
                        $id_foto_lama = (int)$foto_lama['id_foto'];
                        $lama_aman    = basename((string)$foto_lama['nama_file']);

                        $stmt_df = $koneksi->prepare("DELETE FROM foto_layanan WHERE id_foto = ?");
                        $stmt_df->bind_param('i', $id_foto_lama);
                        $stmt_df->execute();
                        $stmt_df->close();

                        if ($lama_aman !== '' && is_file($dir_img . '/' . $lama_aman)) {
                            unlink($dir_img . '/' . $lama_aman);
                        }
                    }
                }

                if ($pesan_error === '') {
                    $pesan_sukses = 'Perubahan pada layanan "' . $nama_layanan . '" berhasil disimpan.';
                }
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menyimpan perubahan layanan ke database.';
            }
        }
    } elseif ($aksi === 'ubah_status_layanan') {
        $id_layanan  = (int)($_POST['id_layanan'] ?? 0);
        $status_baru = (string)($_POST['status'] ?? '');

        if ($id_layanan <= 0 || !in_array($status_baru, ['tersedia', 'nonaktif'], true)) {
            $pesan_error = 'Permintaan perubahan status layanan tidak valid.';
        } else {
            try {
                $stmt = $koneksi->prepare("UPDATE layanan SET status = ? WHERE id_layanan = ?");
                $stmt->bind_param('si', $status_baru, $id_layanan);
                $stmt->execute();
                $stmt->close();
                $pesan_sukses = 'Status layanan berhasil diperbarui.';
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal memperbarui status layanan.';
            }
        }
    } elseif ($aksi === 'hapus_layanan') {
        $id_layanan = (int)($_POST['id_layanan'] ?? 0);
        if ($id_layanan <= 0) {
            $pesan_error = 'ID layanan tidak valid.';
        } else {
            try {
                // Periksa apakah layanan sudah dipakai pada riwayat pemesanan
                $jml_pakai = 0;
                $cek_det = $koneksi->query("SHOW TABLES LIKE 'detail_pemesanan'");
                if ($cek_det && $cek_det->num_rows > 0) {
                    $stmt_cek_p = $koneksi->prepare("SELECT COUNT(*) AS jml FROM detail_pemesanan WHERE id_layanan = ?");
                    $stmt_cek_p->bind_param('i', $id_layanan);
                    $stmt_cek_p->execute();
                    $jml_pakai = (int)($stmt_cek_p->get_result()->fetch_assoc()['jml'] ?? 0);
                    $stmt_cek_p->close();
                }

                if ($jml_pakai > 0) {
                    $stmt_non = $koneksi->prepare("UPDATE layanan SET status = 'nonaktif' WHERE id_layanan = ?");
                    $stmt_non->bind_param('i', $id_layanan);
                    $stmt_non->execute();
                    $stmt_non->close();
                    $pesan_sukses = 'Layanan sudah dipakai pada ' . $jml_pakai . ' riwayat pemesanan sehingga tidak dihapus, melainkan diubah statusnya menjadi nonaktif.';
                } else {
                    // Hapus file foto fisik jika ada
                    $cek_tbl_f = $koneksi->query("SHOW TABLES LIKE 'foto_layanan'");
                    if ($cek_tbl_f && $cek_tbl_f->num_rows > 0) {
                        $stmt_af = $koneksi->prepare("SELECT nama_file FROM foto_layanan WHERE id_layanan = ?");
                        $stmt_af->bind_param('i', $id_layanan);
                        $stmt_af->execute();
                        $semua_f = $stmt_af->get_result()->fetch_all(MYSQLI_ASSOC);
                        $stmt_af->close();

                        foreach ($semua_f as $sf) {
                            $nama_aman = basename((string)$sf['nama_file']);
                            if ($nama_aman !== '' && is_file($dir_img . '/' . $nama_aman)) {
                                unlink($dir_img . '/' . $nama_aman);
                            }
                        }

                        $stmt_df_all = $koneksi->prepare("DELETE FROM foto_layanan WHERE id_layanan = ?");
                        $stmt_df_all->bind_param('i', $id_layanan);
                        $stmt_df_all->execute();
                        $stmt_df_all->close();
                    }

                    $stmt_dl = $koneksi->prepare("DELETE FROM layanan WHERE id_layanan = ?");
                    $stmt_dl->bind_param('i', $id_layanan);
                    $stmt_dl->execute();
                    $stmt_dl->close();
                    $pesan_sukses = 'Layanan beserta fotonya berhasil dihapus.';
                }
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menghapus layanan dari database.';
            }
        }
    } elseif ($aksi === 'unggah_foto_layanan') {
        $id_layanan = (int)($_POST['id_layanan'] ?? 0);
        $files      = $_FILES['foto_galeri_layanan'] ?? null;

        if ($id_layanan <= 0) {
            $pesan_error = 'ID layanan tidak valid.';
        } elseif (!$files || !isset($files['name'])) {
            $pesan_error = 'Silakan pilih minimal satu foto untuk diunggah.';
        } else {
            $daftar_file = [];
            if (is_array($files['name'])) {
                for ($i = 0; $i < count($files['name']); $i++) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $daftar_file[] = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                }
            } elseif (($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $daftar_file[] = $files;
            }

            if (empty($daftar_file)) {
                $pesan_error = 'Silakan pilih minimal satu foto layanan (JPG, PNG, atau WEBP).';
            } else {
                if (!is_dir($dir_img)) {
                    mkdir($dir_img, 0755, true);
                }
                $stmt_max = $koneksi->prepare("SELECT COALESCE(MAX(urutan), 0) AS maks FROM foto_layanan WHERE id_layanan = ?");
                $stmt_max->bind_param('i', $id_layanan);
                $stmt_max->execute();
                $urutan_skrg = (int)($stmt_max->get_result()->fetch_assoc()['maks'] ?? 0);
                $stmt_max->close();

                $berhasil = 0;
                $gagal_ps = [];
                $stmt_ins = $koneksi->prepare("INSERT INTO foto_layanan (id_layanan, nama_file, urutan) VALUES (?, ?, ?)");
                foreach ($daftar_file as $satu) {
                    $cek = $validasi_gambar_unggah($satu, true);
                    if (!$cek['ok']) {
                        $gagal_ps[] = $satu['name'] . ': ' . $cek['pesan'];
                        continue;
                    }
                    $nama_baru = 'layanan-' . $id_layanan . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $cek['ext'];
                    $tujuan    = $dir_img . '/' . $nama_baru;
                    if (!move_uploaded_file($satu['tmp_name'], $tujuan)) {
                        $gagal_ps[] = $satu['name'] . ': Gagal menyimpan file.';
                        continue;
                    }
                    $urutan_skrg++;
                    $stmt_ins->bind_param('isi', $id_layanan, $nama_baru, $urutan_skrg);
                    $stmt_ins->execute();
                    $berhasil++;
                }
                $stmt_ins->close();

                if ($berhasil > 0) {
                    $pesan_sukses = $berhasil . ' foto layanan berhasil ditambahkan.';
                }
                if (!empty($gagal_ps)) {
                    $pesan_error = implode(' ', $gagal_ps);
                }
            }
        }
    } elseif ($aksi === 'hapus_foto_layanan_item') {
        $id_foto = (int)($_POST['id_foto'] ?? 0);
        if ($id_foto <= 0) {
            $pesan_error = 'ID foto tidak valid.';
        } else {
            try {
                $stmt_cf = $koneksi->prepare("SELECT nama_file FROM foto_layanan WHERE id_foto = ? LIMIT 1");
                $stmt_cf->bind_param('i', $id_foto);
                $stmt_cf->execute();
                $row_f = $stmt_cf->get_result()->fetch_assoc();
                $stmt_cf->close();

                if ($row_f) {
                    $nama_aman = basename((string)$row_f['nama_file']);
                    $stmt_del = $koneksi->prepare("DELETE FROM foto_layanan WHERE id_foto = ?");
                    $stmt_del->bind_param('i', $id_foto);
                    $stmt_del->execute();
                    $stmt_del->close();

                    if ($nama_aman !== '' && is_file($dir_img . '/' . $nama_aman)) {
                        unlink($dir_img . '/' . $nama_aman);
                    }
                    $pesan_sukses = 'Foto layanan berhasil dihapus.';
                } else {
                    $pesan_error = 'Foto layanan tidak ditemukan.';
                }
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menghapus foto layanan.';
            }
        }
    } elseif ($aksi === 'urutkan_foto_layanan') {
        $id_layanan = (int)($_POST['id_layanan'] ?? 0);
        $urutan_map = isset($_POST['urutan']) && is_array($_POST['urutan']) ? $_POST['urutan'] : [];
        if ($id_layanan <= 0 || empty($urutan_map)) {
            $pesan_error = 'Data urutan foto tidak valid.';
        } else {
            try {
                $stmt_u = $koneksi->prepare("UPDATE foto_layanan SET urutan = ? WHERE id_foto = ? AND id_layanan = ?");
                foreach ($urutan_map as $id_foto_raw => $nilai_u) {
                    $id_f_int = (int)$id_foto_raw;
                    $urut_int = max(0, (int)$nilai_u);
                    if ($id_f_int > 0) {
                        $stmt_u->bind_param('iii', $urut_int, $id_f_int, $id_layanan);
                        $stmt_u->execute();
                    }
                }
                $stmt_u->close();
                $pesan_sukses = 'Urutan foto layanan berhasil disimpan.';
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menyimpan urutan foto layanan.';
            }
        }
    } elseif ($aksi === 'unggah_foto_hero') {
        $file     = $_FILES['foto_hero'] ?? null;
        $cek_hero = $validasi_gambar_unggah($file, true);

        if (!$cek_hero['ok']) {
            $pesan_error = $cek_hero['pesan'];
        } else {
            if (!is_dir($dir_img)) {
                mkdir($dir_img, 0755, true);
            }
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext_lama) {
                $lama = $dir_img . '/hero.' . $ext_lama;
                if (is_file($lama)) {
                    unlink($lama);
                }
            }
            $tujuan = $dir_img . '/hero.' . $cek_hero['ext'];
            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                $pesan_sukses = 'Foto utama pelaminan berhasil diperbarui dan langsung tampil di halaman depan.';
            } else {
                $pesan_error = 'Gagal menyimpan file gambar ke folder assets/img/.';
            }
        }
    } elseif ($aksi === 'hapus_foto_hero') {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext_lama) {
            $lama = $dir_img . '/hero.' . $ext_lama;
            if (is_file($lama)) {
                unlink($lama);
            }
        }
        $pesan_sukses = 'Foto utama pelaminan dihapus. Tampilan depan kembali memakai penanda sementara.';
    } elseif ($aksi === 'unggah_wedding') {
        $judul_wedding = trim((string)($_POST['judul_wedding'] ?? ''));
        $files         = $_FILES['foto_wedding'] ?? null;

        if (!$files || !isset($files['name'])) {
            $pesan_error = 'Silakan pilih minimal satu foto untuk diunggah.';
        } else {
            // Normalisasi unggahan tunggal maupun banyak file sekaligus
            $daftar_file = [];
            if (is_array($files['name'])) {
                $total_file = count($files['name']);
                for ($i = 0; $i < $total_file; $i++) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $daftar_file[] = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                }
            } elseif (($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $daftar_file[] = $files;
            }

            if (empty($daftar_file)) {
                $pesan_error = 'Silakan pilih minimal satu foto pernikahan (JPG, PNG, atau WEBP).';
            } else {
                if (!is_dir($dir_wedding)) {
                    mkdir($dir_wedding, 0755, true);
                }
                $berhasil_unggah = 0;
                $gagal_pesan     = [];

                foreach ($daftar_file as $satu_file) {
                    $cek = $validasi_gambar_unggah($satu_file, true);
                    if (!$cek['ok']) {
                        $gagal_pesan[] = $satu_file['name'] . ': ' . $cek['pesan'];
                        continue;
                    }
                    $nama_file_baru = 'wedding-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $cek['ext'];
                    $tujuan         = $dir_wedding . '/' . $nama_file_baru;
                    if (!move_uploaded_file($satu_file['tmp_name'], $tujuan)) {
                        $gagal_pesan[] = $satu_file['name'] . ': Gagal menyimpan file.';
                        continue;
                    }
                    try {
                        $stmt_w = $koneksi->prepare(
                            "INSERT INTO galeri_wedding (judul, nama_file) VALUES (?, ?)"
                        );
                        $stmt_w->bind_param('ss', $judul_wedding, $nama_file_baru);
                        $stmt_w->execute();
                        $stmt_w->close();
                        $berhasil_unggah++;
                    } catch (mysqli_sql_exception $e) {
                        if (is_file($tujuan)) {
                            unlink($tujuan);
                        }
                        $gagal_pesan[] = $satu_file['name'] . ': Gagal menyimpan data ke database.';
                    }
                }

                if ($berhasil_unggah > 0) {
                    $pesan_sukses = $berhasil_unggah . ' foto berhasil ditambahkan ke Gallery Our Wedding.';
                }
                if (!empty($gagal_pesan)) {
                    $pesan_error = implode(' ', $gagal_pesan);
                }
            }
        }
    } elseif ($aksi === 'hapus_wedding') {
        $id_galeri = (int)($_POST['id_galeri'] ?? 0);
        if ($id_galeri <= 0) {
            $pesan_error = 'Permintaan hapus foto tidak valid.';
        } else {
            try {
                $stmt_cari = $koneksi->prepare("SELECT nama_file FROM galeri_wedding WHERE id_galeri = ? LIMIT 1");
                $stmt_cari->bind_param('i', $id_galeri);
                $stmt_cari->execute();
                $row_w = $stmt_cari->get_result()->fetch_assoc();
                $stmt_cari->close();

                if ($row_w) {
                    $nama_aman = basename((string)$row_w['nama_file']);
                    $stmt_del  = $koneksi->prepare("DELETE FROM galeri_wedding WHERE id_galeri = ?");
                    $stmt_del->bind_param('i', $id_galeri);
                    $stmt_del->execute();
                    $stmt_del->close();

                    $path_hapus = $dir_wedding . '/' . $nama_aman;
                    if ($nama_aman !== '' && is_file($path_hapus)) {
                        unlink($path_hapus);
                    }
                    $pesan_sukses = 'Foto berhasil dihapus dari Gallery Our Wedding.';
                } else {
                    $pesan_error = 'Foto tidak ditemukan di database.';
                }
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menghapus foto dari database.';
            }
        }
    }
}

$foto_hero_file = $cari_foto_hero($dir_img);

$daftar_wedding = [];
try {
    $daftar_wedding = $koneksi->query(
        "SELECT id_galeri, judul, nama_file, dibuat_pada
           FROM galeri_wedding
          ORDER BY urutan ASC, id_galeri DESC"
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $daftar_wedding = [];
}

$daftar_layanan = [];
$kolom_layanan_tersedia = [];
$ada_tabel_foto = false;
try {
    $res_kol_list = $koneksi->query("SHOW COLUMNS FROM layanan");
    while ($kol = $res_kol_list->fetch_assoc()) {
        $kolom_layanan_tersedia[$kol['Field']] = true;
    }

    $cek_tbl_foto = $koneksi->query("SHOW TABLES LIKE 'foto_layanan'");
    $ada_tabel_foto = ($cek_tbl_foto && $cek_tbl_foto->num_rows > 0);

    $kolom_select = [
        'l.id_layanan',
        'l.id_kategori',
        'l.nama_layanan',
        'l.harga',
        'l.status',
        'k.nama_kategori',
    ];
    foreach (['ukuran', 'warna_tema', 'waktu_pemasangan', 'isi_paket', 'deskripsi'] as $kol_ops) {
        if (isset($kolom_layanan_tersedia[$kol_ops])) {
            $kolom_select[] = "l.`$kol_ops`";
        }
    }
    if ($ada_tabel_foto) {
        $kolom_select[] = "(SELECT f.nama_file FROM foto_layanan f WHERE f.id_layanan = l.id_layanan ORDER BY f.urutan ASC, f.id_foto ASC LIMIT 1) AS foto_utama";
    }

    $daftar_layanan = $koneksi->query(
        "SELECT " . implode(', ', $kolom_select) . "
           FROM layanan l
           JOIN kategori k ON k.id_kategori = l.id_kategori
          ORDER BY k.id_kategori ASC, l.id_layanan DESC"
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $pesan_error = 'Gagal memuat daftar layanan dari database.';
}

include __DIR__ . '/includes/layout_atas.php';
?>

<div class="adm-kepala">
    <div class="label-kecil">Katalog</div>
    <h1>Layanan dan galeri</h1>
    <p>Kelola ketersediaan paket pelaminan, makeup, gaun pengantin, dan hantaran yang tampil di website.</p>
</div>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger bk-alert bk-alert-error" role="alert"><?= e($pesan_error) ?></div>
<?php endif; ?>
<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success bk-alert bk-alert-sukses" role="status"><?= e($pesan_sukses) ?></div>
<?php endif; ?>

<section class="card adm-kartu mb-4">
    <div class="adm-kartu-kepala">
        <h2>Foto utama beranda (pelaminan)</h2>
        <a class="tautan-garis" href="../index.php" target="_blank" rel="noopener">Lihat beranda</a>
    </div>
    <p class="adm-sub">Foto ini tampil sebagai latar belakang utama di halaman awal website. Gunakan foto berkualitas baik format JPG, PNG, atau WEBP (maks. 5 MB).</p>

    <div class="d-flex flex-wrap gap-4 align-items-center">
        <div style="width:150px; aspect-ratio:4/5; border-radius:999px 999px 14px 14px; border:2px solid var(--emas); background:var(--blush-tua); overflow:hidden; display:flex; align-items:center; justify-content:center; text-align:center; color:#6b5a5e; font-size:12px; flex-shrink:0;">
            <?php if ($foto_hero_file !== ''): ?>
                <img src="../assets/img/<?= e($foto_hero_file) ?>?v=<?= filemtime($dir_img . '/' . $foto_hero_file) ?>" alt="Pratinjau foto utama pelaminan" style="width:100%; height:100%; object-fit:cover; display:block;">
            <?php else: ?>
                <span class="p-2">Belum ada foto utama</span>
            <?php endif; ?>
        </div>

        <div class="flex-grow-1 d-flex flex-column gap-3" style="min-width:240px;">
            <form method="post" action="layanan.php" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                <input type="hidden" name="aksi" value="unggah_foto_hero">
                <input type="file" name="foto_hero" class="form-control form-control-sm w-auto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">Simpan foto utama</button>
            </form>

            <?php if ($foto_hero_file !== ''): ?>
                <form method="post" action="layanan.php">
                    <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                    <input type="hidden" name="aksi" value="hapus_foto_hero">
                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">Hapus foto utama</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="card adm-kartu mb-4" id="galeri-wedding">
    <div class="adm-kartu-kepala">
        <h2>Gallery Our Wedding (foto klien)</h2>
        <a class="tautan-garis" href="../index.php#our-wedding" target="_blank" rel="noopener">Lihat di beranda</a>
    </div>
    <p class="adm-sub">Unggah foto momen pernikahan atau acara pelanggan yang sudah menggunakan jasa Restikey Pelaminan. Anda bisa memilih beberapa foto sekaligus (JPG, PNG, atau WEBP, maks. 5 MB per foto).</p>

    <form method="post" action="layanan.php#galeri-wedding" enctype="multipart/form-data" class="row g-3 mb-4">
        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
        <input type="hidden" name="aksi" value="unggah_wedding">
        <div class="col-md-5 bk-grup">
            <label for="ow-judul" class="form-label mb-0">Keterangan singkat (opsional)</label>
            <input type="text" class="form-control" id="ow-judul" name="judul_wedding" maxlength="160" placeholder="Contoh: Akad &amp; Resepsi Andi &amp; Siti">
        </div>
        <div class="col-md-5 bk-grup">
            <label for="ow-file" class="form-label mb-0">Pilih foto pernikahan</label>
            <input type="file" class="form-control" id="ow-file" name="foto_wedding[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary rounded-pill w-100 py-2 fw-bold">Unggah</button>
        </div>
    </form>

    <?php if (empty($daftar_wedding)): ?>
        <p class="adm-kosong mb-0">Belum ada foto klien yang diunggah. Saat ini halaman beranda menampilkan bingkai contoh sementara.</p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($daftar_wedding as $fw): ?>
                <?php $nama_aman = basename((string)$fw['nama_file']); ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="adm-ow-item">
                        <div class="adm-ow-thumb">
                            <img src="../assets/img/wedding/<?= e($nama_aman) ?>" alt="<?= e($fw['judul'] !== '' ? $fw['judul'] : 'Foto pernikahan klien Restikey Pelaminan') ?>" loading="lazy">
                        </div>
                        <div class="adm-ow-meta">
                            <div class="adm-ow-judul" title="<?= e($fw['judul']) ?>">
                                <?= $fw['judul'] !== '' ? e($fw['judul']) : 'Tanpa keterangan' ?>
                            </div>
                            <form method="post" action="layanan.php#galeri-wedding" onsubmit="return confirm('Hapus foto ini dari Gallery Our Wedding?');">
                                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                <input type="hidden" name="aksi" value="hapus_wedding">
                                <input type="hidden" name="id_galeri" value="<?= (int)$fw['id_galeri'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold w-100">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card adm-kartu mb-4">
    <div class="adm-kartu-kepala">
        <h2>Tambah layanan baru</h2>
        <a class="tautan-garis" href="../layanan.php" target="_blank" rel="noopener">Lihat katalog</a>
    </div>
    <p class="adm-sub">Tambahkan paket baru untuk kategori pelaminan, makeup, gaun pengantin, atau hantaran.</p>

    <?php if (empty($daftar_kategori)): ?>
        <p class="adm-kosong">Data kategori belum tersedia di database.</p>
    <?php else: ?>
        <form method="post" action="layanan.php" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
            <input type="hidden" name="aksi" value="tambah_layanan">

            <div class="col-md-6 bk-grup">
                <label for="ly-kategori" class="form-label mb-0">Kategori layanan</label>
                <select id="ly-kategori" name="id_kategori" class="form-select" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($daftar_kategori as $kat): ?>
                        <option value="<?= (int)$kat['id_kategori'] ?>" <?= (string)$kat['id_kategori'] === $form_layanan['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-nama" class="form-label mb-0">Nama layanan</label>
                <input type="text" class="form-control" id="ly-nama" name="nama_layanan" value="<?= e($form_layanan['nama_layanan']) ?>" placeholder="Contoh: Pelaminan Adat Kerinci Gold" required>
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-harga" class="form-label mb-0">Harga (Rp)</label>
                <input type="number" class="form-control" id="ly-harga" name="harga" value="<?= e($form_layanan['harga']) ?>" min="0" step="1000" placeholder="Contoh: 5500000" required>
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-status" class="form-label mb-0">Status ketersediaan</label>
                <select id="ly-status" name="status" class="form-select">
                    <option value="tersedia" <?= $form_layanan['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="nonaktif" <?= $form_layanan['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-ukuran" class="form-label mb-0">Ukuran (opsional)</label>
                <input type="text" class="form-control" id="ly-ukuran" name="ukuran" value="<?= e($form_layanan['ukuran']) ?>" placeholder="Contoh: 6 x 4 meter">
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-warna" class="form-label mb-0">Warna dan tema (opsional)</label>
                <input type="text" class="form-control" id="ly-warna" name="warna_tema" value="<?= e($form_layanan['warna_tema']) ?>" placeholder="Contoh: Merah marun dan emas">
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-waktu" class="form-label mb-0">Waktu pemasangan / persiapan (opsional)</label>
                <input type="text" class="form-control" id="ly-waktu" name="waktu_pemasangan" value="<?= e($form_layanan['waktu_pemasangan']) ?>" placeholder="Contoh: H-1 sebelum acara">
            </div>

            <div class="col-md-6 bk-grup">
                <label for="ly-foto" class="form-label mb-0">Foto layanan (bisa lebih dari satu, JPG/PNG/WEBP maks. 5 MB)</label>
                <input type="file" class="form-control" id="ly-foto" name="foto_layanan[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
            </div>

            <div class="col-12 bk-grup">
                <label for="ly-paket" class="form-label mb-0">Sudah termasuk / isi paket (opsional)</label>
                <textarea id="ly-paket" name="isi_paket" class="form-control" rows="2" placeholder="Contoh: Pelaminan utama, taman mini, kursi pengantin, karpet jalan"><?= e($form_layanan['isi_paket']) ?></textarea>
            </div>

            <div class="col-12 bk-grup">
                <label for="ly-deskripsi" class="form-label mb-0">Deskripsi singkat (opsional)</label>
                <textarea id="ly-deskripsi" name="deskripsi" class="form-control" rows="2" placeholder="Penjelasan singkat mengenai layanan ini"><?= e($form_layanan['deskripsi']) ?></textarea>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">Simpan layanan baru</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card adm-kartu" id="daftar-layanan">
    <div class="adm-kartu-kepala">
        <h2>Daftar layanan</h2>
        <a class="tautan-garis" href="../layanan.php" target="_blank" rel="noopener">Lihat di website</a>
    </div>

    <?php if (empty($daftar_layanan)): ?>
        <p class="adm-kosong">Belum ada layanan yang tersimpan di database.</p>
    <?php else: ?>
        <div class="table-responsive adm-tabel-bungkus">
            <table class="table align-middle mb-0 adm-tabel">
                <thead>
                    <tr>
                        <th>Nama layanan</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_layanan as $item): ?>
                        <?php
                        $status_tujuan = $item['status'] === 'tersedia' ? 'nonaktif' : 'tersedia';
                        $foto_item     = basename((string)($item['foto_utama'] ?? ''));
                        $foto_url      = ($foto_item !== '' && is_file($dir_img . '/' . $foto_item))
                            ? '../assets/img/' . $foto_item
                            : '';
                        ?>
                        <tr>
                            <td>
                                <a href="../detail-layanan.php?id=<?= (int)$item['id_layanan'] ?>" target="_blank" rel="noopener">
                                    <?= e($item['nama_layanan']) ?>
                                </a>
                            </td>
                            <td><?= e($item['nama_kategori']) ?></td>
                            <td class="harga-tabel"><?= e(rupiah($item['harga'])) ?></td>
                            <td>
                                <span class="badge rounded-pill adm-status <?= $item['status'] === 'tersedia' ? 'tersedia' : 'nonaktif' ?>">
                                    <?= e(ucfirst($item['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm rounded-pill px-3 fw-bold btn-edit-layanan"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditLayanan"
                                        data-id="<?= (int)$item['id_layanan'] ?>"
                                        data-kategori="<?= (int)$item['id_kategori'] ?>"
                                        data-nama="<?= e($item['nama_layanan']) ?>"
                                        data-harga="<?= (int)$item['harga'] ?>"
                                        data-status="<?= e($item['status']) ?>"
                                        data-ukuran="<?= e($item['ukuran'] ?? '') ?>"
                                        data-warna="<?= e($item['warna_tema'] ?? '') ?>"
                                        data-waktu="<?= e($item['waktu_pemasangan'] ?? '') ?>"
                                        data-paket="<?= e($item['isi_paket'] ?? '') ?>"
                                        data-deskripsi="<?= e($item['deskripsi'] ?? '') ?>"
                                        data-foto-url="<?= e($foto_url) ?>"
                                    >
                                        Edit
                                    </button>
                                    <?php if ($ada_tabel_foto): ?>
                                        <a href="layanan.php?foto=<?= (int)$item['id_layanan'] ?>#kelola-foto-layanan" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                                            Foto
                                        </a>
                                    <?php endif; ?>
                                    <form method="post" action="layanan.php#daftar-layanan">
                                        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                        <input type="hidden" name="aksi" value="ubah_status_layanan">
                                        <input type="hidden" name="id_layanan" value="<?= (int)$item['id_layanan'] ?>">
                                        <input type="hidden" name="status" value="<?= e($status_tujuan) ?>">
                                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                                            <?= $status_tujuan === 'tersedia' ? 'Aktifkan' : 'Nonaktifkan' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="layanan.php#daftar-layanan" onsubmit="return confirm('Hapus layanan ini? Jika sudah dipakai pada pesanan, statusnya akan diubah menjadi nonaktif.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                        <input type="hidden" name="aksi" value="hapus_layanan">
                                        <input type="hidden" name="id_layanan" value="<?= (int)$item['id_layanan'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
// Panel kelola banyak foto untuk layanan yang dipilih (?foto=ID)
$id_kelola_foto = filter_input(INPUT_GET, 'foto', FILTER_VALIDATE_INT);
if (!$id_kelola_foto && isset($_POST['id_layanan']) && in_array((string)($_POST['aksi'] ?? ''), ['unggah_foto_layanan', 'hapus_foto_layanan_item', 'urutkan_foto_layanan'], true)) {
    $id_kelola_foto = (int)$_POST['id_layanan'];
}
$layanan_kelola_foto = null;
$daftar_foto_layanan = [];
if ($ada_tabel_foto && $id_kelola_foto && $id_kelola_foto > 0) {
    foreach ($daftar_layanan as $dl) {
        if ((int)$dl['id_layanan'] === (int)$id_kelola_foto) {
            $layanan_kelola_foto = $dl;
            break;
        }
    }
    if ($layanan_kelola_foto) {
        $stmt_fl = $koneksi->prepare(
            "SELECT id_foto, nama_file, urutan FROM foto_layanan WHERE id_layanan = ? ORDER BY urutan ASC, id_foto ASC"
        );
        $stmt_fl->bind_param('i', $id_kelola_foto);
        $stmt_fl->execute();
        $daftar_foto_layanan = $stmt_fl->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_fl->close();
    }
}
?>

<?php if ($layanan_kelola_foto): ?>
    <section class="card adm-kartu mt-4" id="kelola-foto-layanan">
        <div class="adm-kartu-kepala">
            <h2>Kelola foto: <?= e($layanan_kelola_foto['nama_layanan']) ?></h2>
            <a class="tautan-garis" href="layanan.php#daftar-layanan">Tutup panel foto</a>
        </div>
        <p class="adm-sub">Unggah beberapa foto sekaligus (JPG, PNG, atau WEBP, maks. 5 MB per foto), atur urutan tampilnya, atau hapus foto yang tidak diperlukan.</p>

        <form method="post" action="layanan.php?foto=<?= (int)$id_kelola_foto ?>#kelola-foto-layanan" enctype="multipart/form-data" class="row g-3 mb-4">
            <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
            <input type="hidden" name="aksi" value="unggah_foto_layanan">
            <input type="hidden" name="id_layanan" value="<?= (int)$id_kelola_foto ?>">
            <div class="col-md-9 bk-grup">
                <label for="fl-tambah" class="form-label mb-0">Tambah foto baru (boleh pilih beberapa file)</label>
                <input type="file" id="fl-tambah" name="foto_galeri_layanan[]" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary rounded-pill w-100 py-2 fw-bold">Unggah foto</button>
            </div>
        </form>

        <?php if (empty($daftar_foto_layanan)): ?>
            <p class="adm-kosong mb-0">Belum ada foto untuk layanan ini.</p>
        <?php else: ?>
            <form method="post" action="layanan.php?foto=<?= (int)$id_kelola_foto ?>#kelola-foto-layanan" id="form-urut-foto" class="mb-3">
                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                <input type="hidden" name="aksi" value="urutkan_foto_layanan">
                <input type="hidden" name="id_layanan" value="<?= (int)$id_kelola_foto ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-4 fw-bold">Simpan urutan foto</button>
            </form>

            <div class="row g-3">
                <?php foreach ($daftar_foto_layanan as $fl): ?>
                    <?php $nama_aman_fl = basename((string)$fl['nama_file']); ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="adm-ow-item">
                            <div class="adm-ow-thumb">
                                <img src="../assets/img/<?= e($nama_aman_fl) ?>" alt="Foto <?= e($layanan_kelola_foto['nama_layanan']) ?>" loading="lazy">
                            </div>
                            <div class="adm-ow-meta">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <label for="urut-<?= (int)$fl['id_foto'] ?>" class="small fw-bold mb-0">Urutan</label>
                                    <input
                                        type="number"
                                        id="urut-<?= (int)$fl['id_foto'] ?>"
                                        name="urutan[<?= (int)$fl['id_foto'] ?>]"
                                        form="form-urut-foto"
                                        class="form-control form-control-sm"
                                        min="0"
                                        value="<?= (int)$fl['urutan'] ?>"
                                    >
                                </div>
                                <form method="post" action="layanan.php?foto=<?= (int)$id_kelola_foto ?>#kelola-foto-layanan" onsubmit="return confirm('Hapus foto ini dari layanan?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                                    <input type="hidden" name="aksi" value="hapus_foto_layanan_item">
                                    <input type="hidden" name="id_layanan" value="<?= (int)$id_kelola_foto ?>">
                                    <input type="hidden" name="id_foto" value="<?= (int)$fl['id_foto'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold w-100">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<!-- Modal edit layanan -->
<div class="modal fade" id="modalEditLayanan" tabindex="-1" aria-labelledby="modalEditLayananLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:18px; border:1px solid var(--garis);">
            <form method="post" action="layanan.php#daftar-layanan" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(buat_token_csrf()) ?>">
                <input type="hidden" name="aksi" value="edit_layanan">
                <input type="hidden" name="id_layanan" id="edit-id-layanan" value="">

                <div class="modal-header border-bottom" style="border-color:var(--garis)!important;">
                    <div>
                        <div class="label-kecil mb-1">Perbarui data</div>
                        <h2 class="modal-title fs-4 mb-0" id="modalEditLayananLabel">Edit layanan</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6 bk-grup">
                            <label for="edit-kategori" class="form-label mb-0">Kategori layanan</label>
                            <select id="edit-kategori" name="id_kategori" class="form-select" required>
                                <?php foreach ($daftar_kategori as $kat): ?>
                                    <option value="<?= (int)$kat['id_kategori'] ?>"><?= e($kat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 bk-grup">
                            <label for="edit-nama" class="form-label mb-0">Nama layanan</label>
                            <input type="text" class="form-control" id="edit-nama" name="nama_layanan" required>
                        </div>

                        <div class="col-md-6 bk-grup">
                            <label for="edit-harga" class="form-label mb-0">Harga (Rp)</label>
                            <input type="number" class="form-control" id="edit-harga" name="harga" min="0" step="1000" required>
                        </div>

                        <div class="col-md-6 bk-grup">
                            <label for="edit-status" class="form-label mb-0">Status ketersediaan</label>
                            <select id="edit-status" name="status" class="form-select">
                                <option value="tersedia">Tersedia</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>

                        <?php if (isset($kolom_layanan_tersedia['ukuran'])): ?>
                            <div class="col-md-6 bk-grup">
                                <label for="edit-ukuran" class="form-label mb-0">Ukuran (opsional)</label>
                                <input type="text" class="form-control" id="edit-ukuran" name="ukuran" placeholder="Contoh: 6 x 4 meter">
                            </div>
                        <?php endif; ?>

                        <?php if (isset($kolom_layanan_tersedia['warna_tema'])): ?>
                            <div class="col-md-6 bk-grup">
                                <label for="edit-warna" class="form-label mb-0">Warna dan tema (opsional)</label>
                                <input type="text" class="form-control" id="edit-warna" name="warna_tema" placeholder="Contoh: Merah marun dan emas">
                            </div>
                        <?php endif; ?>

                        <?php if (isset($kolom_layanan_tersedia['waktu_pemasangan'])): ?>
                            <div class="col-md-6 bk-grup">
                                <label for="edit-waktu" class="form-label mb-0">Waktu pemasangan / persiapan (opsional)</label>
                                <input type="text" class="form-control" id="edit-waktu" name="waktu_pemasangan" placeholder="Contoh: H-1 sebelum acara">
                            </div>
                        <?php endif; ?>

                        <?php if ($ada_tabel_foto): ?>
                            <div class="col-md-6 bk-grup">
                                <label for="edit-foto" class="form-label mb-0">Ganti / unggah foto baru (opsional)</label>
                                <input type="file" class="form-control" id="edit-foto" name="foto_layanan_edit" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            </div>

                            <div class="col-12" id="edit-foto-preview-wrap" hidden>
                                <div class="d-flex flex-wrap align-items-center gap-3 p-2 rounded-3" style="background:var(--gading); border:1px solid var(--garis);">
                                    <img id="edit-foto-preview" src="" alt="Foto layanan saat ini" style="width:88px; height:66px; object-fit:cover; border-radius:10px; border:1px solid var(--garis);">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="edit-hapus-foto" name="hapus_foto_layanan" value="1">
                                        <label class="form-check-label small fw-bold" for="edit-hapus-foto">Hapus foto saat ini</label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($kolom_layanan_tersedia['isi_paket'])): ?>
                            <div class="col-12 bk-grup">
                                <label for="edit-paket" class="form-label mb-0">Sudah termasuk / isi paket (opsional)</label>
                                <textarea id="edit-paket" name="isi_paket" class="form-control" rows="2"></textarea>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($kolom_layanan_tersedia['deskripsi'])): ?>
                            <div class="col-12 bk-grup">
                                <label for="edit-deskripsi" class="form-label mb-0">Deskripsi singkat (opsional)</label>
                                <textarea id="edit-deskripsi" name="deskripsi" class="form-control" rows="2"></textarea>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="modal-footer border-top" style="border-color:var(--garis)!important;">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalEditLayanan');
    if (!modalEl) return;

    function setVal(id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val || '';
    }

    modalEl.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn) return;

        setVal('edit-id-layanan', btn.getAttribute('data-id'));
        setVal('edit-kategori', btn.getAttribute('data-kategori'));
        setVal('edit-nama', btn.getAttribute('data-nama'));
        setVal('edit-harga', btn.getAttribute('data-harga'));
        setVal('edit-status', btn.getAttribute('data-status') || 'tersedia');
        setVal('edit-ukuran', btn.getAttribute('data-ukuran'));
        setVal('edit-warna', btn.getAttribute('data-warna'));
        setVal('edit-waktu', btn.getAttribute('data-waktu'));
        setVal('edit-paket', btn.getAttribute('data-paket'));
        setVal('edit-deskripsi', btn.getAttribute('data-deskripsi'));

        var inputFoto = document.getElementById('edit-foto');
        if (inputFoto) inputFoto.value = '';

        var cekHapus = document.getElementById('edit-hapus-foto');
        if (cekHapus) cekHapus.checked = false;

        var wrapFoto = document.getElementById('edit-foto-preview-wrap');
        var imgFoto  = document.getElementById('edit-foto-preview');
        var fotoUrl  = btn.getAttribute('data-foto-url') || '';
        if (wrapFoto && imgFoto) {
            if (fotoUrl !== '') {
                imgFoto.src = fotoUrl;
                wrapFoto.hidden = false;
            } else {
                imgFoto.src = '';
                wrapFoto.hidden = true;
            }
        }
    });
});
</script>

<?php include __DIR__ . '/includes/layout_bawah.php'; ?>
