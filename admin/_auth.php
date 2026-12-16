<?php
require_once __DIR__ . '/../koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?redirect=' . urlencode('admin/index.php'));
    exit;
}

$admin_uid = (int)$_SESSION['user_id'];
$stmt_adm  = mysqli_prepare($koneksi, "SELECT id, nama, email, password, role FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_adm, 'i', $admin_uid);
mysqli_stmt_execute($stmt_adm);
$current_admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_adm));

if (!$current_admin || ($current_admin['role'] ?? 'user') !== 'admin') {
    $_SESSION['user_role'] = $current_admin['role'] ?? 'user';
    header('Location: ../index.php');
    exit;
}

$_SESSION['user_nama'] = $current_admin['nama'];
$_SESSION['user_role'] = 'admin';

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['admin_csrf'];

function admin_verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION['admin_csrf'] ?? '', $token);
}

function admin_set_flash(string $msg, string $type = 'success'): void {
    $_SESSION['admin_flash'] = ['msg' => $msg, 'type' => $type];
}

function admin_pop_flash(): ?array {
    if (empty($_SESSION['admin_flash'])) {
        return null;
    }
    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);
    return $flash;
}

function admin_redirect(string $url, string $msg = '', string $type = 'success'): void {
    if ($msg !== '') {
        admin_set_flash($msg, $type);
    }
    header('Location: ' . $url);
    exit;
}

function admin_img_src(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(https?://|/|data:)#i', $path)) {
        return $path;
    }
    return '../' . ltrim($path, './');
}

function admin_booking_badge_class(string $status): string {
    $s = strtolower(trim($status));
    if (str_contains($s, 'batal') || str_contains($s, 'cancel')) {
        return 'bg-danger-subtle text-danger border border-danger-subtle';
    }
    if (str_contains($s, 'menunggu') || str_contains($s, 'pending')) {
        return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
    }
    if (str_contains($s, 'check-in') || str_contains($s, 'checkin')) {
        return 'bg-primary-subtle text-primary border border-primary-subtle';
    }
    return 'bg-success-subtle text-success border border-success-subtle';
}

function admin_get_status_options(mysqli $koneksi): array {
    $defaults = ['Menunggu Pembayaran', 'Terkonfirmasi', 'Check-in', 'Selesai', 'Dibatalkan'];
    $res = mysqli_query($koneksi, "SHOW COLUMNS FROM bookings LIKE 'status'");
    if ($res && ($col = mysqli_fetch_assoc($res))) {
        $type = $col['Type'] ?? '';
        if (stripos($type, 'enum(') === 0 && preg_match_all("/'([^']+)'/", $type, $m)) {
            return $m[1];
        }
    }
    return $defaults;
}
