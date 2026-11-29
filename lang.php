<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simpan pilihan bahasa saat tombol ID / EN diklik
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

$translations = [
    'id' => [
        // Navbar
        'cari_hotel'         => 'Cari Hotel',
        'favorit'            => 'Favorit',
        'pesanan_saya'       => 'Pesanan Saya',
        'masuk'              => 'Masuk',
        'daftar'             => 'Daftar',
        'ganti_sandi'        => 'Ganti Kata Sandi',
        'admin_panel'        => 'Panel Admin',
        'keluar'             => 'Keluar',

        // Halaman Utama (index.php)
        'hero_title'         => 'Bandingkan harga hotel terbaik dari berbagai situs',
        'hero_subtitle'      => 'Temukan penawaran termurah untuk liburan maupun perjalanan bisnismu.',
        'tujuan'             => 'Tujuan / Nama Hotel',
        'placeholder_tujuan' => 'Mau menginap di mana?',
        'checkin'            => 'Check-in',
        'checkout'           => 'Check-out',
        'kamar'              => 'Kamar',
        'tombol_cari'        => 'Cari Hotel',
        'semua_kota'         => 'Semua Kota',
        'urutkan'            => 'Urutkan:',
        'hotel_ditemukan'    => 'hotel ditemukan',
        'per_malam'          => '/ malam',
        'lihat_penawaran'    => 'Lihat Penawaran',

        // Favorit & Footer
        'favorit_judul'      => 'Hotel Favorit Saya',
        'favorit_kosong'     => 'Belum ada hotel favorit yang disimpan.',
        'footer_desc'        => 'Platform perbandingan harga hotel terpercaya untuk perjalananmu.',
        'hak_cipta'          => 'Hak cipta dilindungi.'
    ],
    'en' => [
        // Navbar
        'cari_hotel'         => 'Find Hotels',
        'favorit'            => 'Favorites',
        'pesanan_saya'       => 'My Bookings',
        'masuk'              => 'Log in',
        'daftar'             => 'Sign up',
        'ganti_sandi'        => 'Change Password',
        'admin_panel'        => 'Admin Panel',
        'keluar'             => 'Log out',

        // Home Page (index.php)
        'hero_title'         => 'Compare top hotel prices across booking sites',
        'hero_subtitle'      => 'Find the lowest deals for your holidays and business trips.',
        'tujuan'             => 'Destination / Hotel Name',
        'placeholder_tujuan' => 'Where are you going?',
        'checkin'            => 'Check-in',
        'checkout'           => 'Check-out',
        'kamar'              => 'Rooms',
        'tombol_cari'        => 'Search Hotels',
        'semua_kota'         => 'All Cities',
        'urutkan'            => 'Sort by:',
        'hotel_ditemukan'    => 'hotels found',
        'per_malam'          => '/ night',
        'lihat_penawaran'    => 'View Deal',

        // Favorites & Footer
        'favorit_judul'      => 'My Favorite Hotels',
        'favorit_kosong'     => 'No favorite hotels saved yet.',
        'footer_desc'        => 'Trusted hotel price comparison platform for your trips.',
        'hak_cipta'          => 'All rights reserved.'
    ]
];

function t(string $key): string {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $translations['id'][$key] ?? $key;
}

// Menjaga filter URL (misal ?kota=Bali) tetap ada saat ganti bahasa
function lang_url(string $target_lang): string {
    $params = $_GET;
    $params['lang'] = $target_lang;
    return '?' . http_build_query($params);
}