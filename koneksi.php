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

// Validasi password: min. 6 karakter, wajib ada huruf besar & angka
function bedly_validate_password(string $password): bool {
    return strlen($password) >= 6
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

// Helper CSRF token global
function bedly_csrf_token(): string {
    if (empty($_SESSION['bedly_csrf'])) {
        $_SESSION['bedly_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['bedly_csrf'];
}

function bedly_verify_csrf(?string $token = null): bool {
    $val = $token ?? ($_POST['csrf_token'] ?? '');
    return is_string($val) && hash_equals($_SESSION['bedly_csrf'] ?? '', $val);
}

// Pastikan kolom verifikasi email, payment gateway, pembatalan, & tabel reviews tersedia
function ensure_bedly_features_schema(mysqli $koneksi): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $userCols = [
        'is_verified'    => "TINYINT(1) NOT NULL DEFAULT 1",
        'verify_token'   => "VARCHAR(64) DEFAULT NULL",
        'verify_expires' => "DATETIME DEFAULT NULL",
    ];
    foreach ($userCols as $col => $def) {
        $chk = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE '$col'");
        if ($chk && mysqli_num_rows($chk) === 0) {
            mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN $col $def");
        }
    }

    $bookCols = [
        'payment_ref'  => "VARCHAR(100) DEFAULT NULL",
        'paid_at'      => "DATETIME DEFAULT NULL",
        'cancelled_at' => "DATETIME DEFAULT NULL",
    ];
    foreach ($bookCols as $col => $def) {
        $chk = mysqli_query($koneksi, "SHOW COLUMNS FROM bookings LIKE '$col'");
        if ($chk && mysqli_num_rows($chk) === 0) {
            mysqli_query($koneksi, "ALTER TABLE bookings ADD COLUMN $col $def");
        }
    }

    $stCol = mysqli_query($koneksi, "SHOW COLUMNS FROM bookings LIKE 'status'");
    if ($stCol && ($row = mysqli_fetch_assoc($stCol))) {
        if (stripos($row['Type'] ?? '', 'enum(') === 0) {
            mysqli_query($koneksi, "ALTER TABLE bookings MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran'");
        }
    }

    mysqli_query(
        $koneksi,
        "CREATE TABLE IF NOT EXISTS reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            hotel_id INT NOT NULL,
            user_id INT NOT NULL,
            nama_pengulas VARCHAR(100) NOT NULL DEFAULT 'Tamu Bedly',
            rating TINYINT NOT NULL,
            komentar TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $revCols = [
        'nama_pengulas' => "VARCHAR(100) NOT NULL DEFAULT 'Tamu Bedly'",
        'rating'        => "TINYINT NOT NULL DEFAULT 5",
        'komentar'      => "TEXT NOT NULL",
        'created_at'    => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    ];
    foreach ($revCols as $col => $def) {
        $chk = mysqli_query($koneksi, "SHOW COLUMNS FROM reviews LIKE '$col'");
        if ($chk && mysqli_num_rows($chk) === 0) {
            mysqli_query($koneksi, "ALTER TABLE reviews ADD COLUMN $col $def");
        }
    }

    mysqli_query(
        $koneksi,
        "CREATE TABLE IF NOT EXISTS support_chats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            sender_role VARCHAR(16) NOT NULL,
            sender_name VARCHAR(100) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    mysqli_query(
        $koneksi,
        "CREATE TABLE IF NOT EXISTS partner_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            nama_properti VARCHAR(150) NOT NULL,
            tipe_properti VARCHAR(50) NOT NULL DEFAULT 'Hotel',
            kota VARCHAR(100) NOT NULL,
            alamat TEXT NOT NULL,
            bintang TINYINT NOT NULL DEFAULT 4,
            harga_per_malam INT NOT NULL,
            fasilitas TEXT NOT NULL,
            deskripsi TEXT NOT NULL,
            gambar VARCHAR(255) NOT NULL,
            nama_pemilik VARCHAR(120) NOT NULL,
            email_bisnis VARCHAR(150) NOT NULL,
            no_hp VARCHAR(40) NOT NULL,
            no_ktp VARCHAR(40) NOT NULL,
            nama_bank VARCHAR(80) NOT NULL,
            no_rekening VARCHAR(60) NOT NULL,
            izin_usaha VARCHAR(120) DEFAULT NULL,
            komisi_persen TINYINT NOT NULL DEFAULT 15,
            status VARCHAR(40) NOT NULL DEFAULT 'Menunggu Verifikasi',
            catatan_admin TEXT DEFAULT NULL,
            hotel_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}
?>