<?php
// Aturan kapasitas jadwal per hari untuk pengecekan bentrok di server.
// Ubah angka kapasitas sesuai jumlah tim atau stok barang milik Restikey Pelaminan.
//
// Cakupan ('cakupan'):
// - 'kategori' : kapasitas dihitung untuk seluruh pesanan yang memakai kategori tersebut di tanggal yang sama.
// - 'layanan'  : kapasitas dihitung per item/paket layanan (id_layanan) di tanggal yang sama.

return [
    'pelaminan' => [
        'kapasitas' => 1,
        'cakupan'   => 'kategori',
        'jenis'     => 'pemasangan_pelaminan',
    ],
    'makeup' => [
        'kapasitas' => 1,
        'cakupan'   => 'kategori',
        'jenis'     => 'keep_makeup',
    ],
    'gaun' => [
        'kapasitas' => 1,
        'cakupan'   => 'layanan',
        'jenis'     => 'sewa_baju',
    ],
    'hantaran' => [
        'kapasitas' => 1,
        'cakupan'   => 'layanan',
        'jenis'     => 'hantaran',
    ],
];
