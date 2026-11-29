<?php
require_once __DIR__ . '/lang.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simpan & baca pilihan bahasa (ID / EN) untuk seluruh halaman
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';
$host = "localhost";
$user = "root";
$pass = "";          // Kosongkan untuk default WampServer / XAMPP
$db   = "db_bedly";
// Jika di laptop tertentu MySQL memakai port 3308, ubah baris bawah jadi: mysqli_connect($host, $user, $pass, $db, 3308);
$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");

// Helper format Rupiah
function rupiah($angka) {
    return "Rp " . number_format((int)$angka, 0, ',', '.');
}
?>