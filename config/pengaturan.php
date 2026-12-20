<?php
// Pengaturan umum Restikey Pelaminan.
// Ganti nilai di bawah sesuai data asli pemilik usaha.
// Kosongkan string (mis. instagram, facebook, jam_operasional) agar barisnya otomatis disembunyikan.

return [
    // Nomor WhatsApp pemilik (format internasional 62, tanpa tanda + atau 0 di depan)
    'wa_nomor'        => '6285840630578',
    'wa_tampil'       => '085840630578',

    // Akun media sosial resmi pemilik
    'instagram'       => 'https://www.instagram.com/restikey.mua.decoration',
    'facebook'        => 'https://www.facebook.com/share/1PSz9hmF4o/',

    // Jam operasional studio (isi jika sudah ditetapkan, biarkan kosong untuk menyembunyikan)
    'jam_operasional' => '',

    // Daftar testimoni asli pelanggan (awalnya kosong).
    // Format tiap item: ['isi' => '...', 'nama' => '...', 'layanan' => '...']
    'testimoni'       => [],
];
