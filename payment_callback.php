<?php
session_start();
require_once 'koneksi.php';
require_once 'payment_config.php';
require_once 'mail_helper.php';

ensure_bedly_features_schema($koneksi);

// 1. Handle Midtrans Server-to-Server Webhook (JSON)
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && stripos($contentType, 'application/json') !== false) {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data) || empty($data['order_id']) || empty($data['signature_key'])) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid payload']);
        exit;
    }

    $orderId    = (string)$data['order_id'];
    $statusCode = (string)($data['status_code'] ?? '');
    $grossAmt   = (string)($data['gross_amount'] ?? '');
    $sigKey     = (string)$data['signature_key'];

    if (!bedly_midtrans_enabled()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Midtrans server key not configured']);
        exit;
    }

    $expectedSig = hash('sha512', $orderId . $statusCode . $grossAmt . BEDLY_MIDTRANS_SERVER_KEY);
    if (!hash_equals($expectedSig, $sigKey)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid Midtrans signature']);
        exit;
    }

    $txStatus    = (string)($data['transaction_status'] ?? '');
    $fraudStatus = (string)($data['fraud_status'] ?? 'accept');
    $txId        = (string)($data['transaction_id'] ?? ('MT-' . strtoupper(substr(md5($orderId . time()), 0, 8))));

    $newStatus = null;
    if ($txStatus === 'capture') {
        $newStatus = ($fraudStatus === 'accept') ? 'Terkonfirmasi' : 'Menunggu Pembayaran';
    } elseif ($txStatus === 'settlement') {
        $newStatus = 'Terkonfirmasi';
    } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
        $newStatus = 'Dibatalkan';
    }

    if ($newStatus === 'Terkonfirmasi') {
        $stmt = mysqli_prepare($koneksi, "UPDATE bookings SET status = 'Terkonfirmasi', payment_ref = ?, paid_at = NOW() WHERE kode_booking = ?");
        mysqli_stmt_bind_param($stmt, 'ss', $txId, $orderId);
        mysqli_stmt_execute($stmt);
        bedly_send_evoucher_email($koneksi, $orderId);
    } elseif ($newStatus === 'Dibatalkan') {
        $stmt = mysqli_prepare($koneksi, "UPDATE bookings SET status = 'Dibatalkan', payment_ref = ?, cancelled_at = NOW() WHERE kode_booking = ? AND status = 'Menunggu Pembayaran'");
        mysqli_stmt_bind_param($stmt, 'ss', $txId, $orderId);
        mysqli_stmt_execute($stmt);
    }

    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'order_id' => $orderId, 'status' => $newStatus ?? 'unchanged']);
    exit;
}

// 2. Handle BedlyPay Sandbox / Signed Gateway Form Callback
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pesanan.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid    = (int)$_SESSION['user_id'];
$kode   = trim($_POST['kode_booking'] ?? '');
$action = trim($_POST['gateway_action'] ?? '');
$sig    = trim($_POST['signature'] ?? '');
$csrf   = $_POST['csrf_token'] ?? '';

if (!bedly_verify_csrf($csrf)) {
    $_SESSION['flash_error'] = 'Sesi pembayaran tidak valid (CSRF check gagal).';
    header('Location: payment_gateway.php?kode=' . urlencode($kode));
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT id, kode_booking, total_harga, status FROM bookings WHERE kode_booking = ? AND user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'si', $kode, $uid);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    $_SESSION['flash_error'] = 'Pesanan tidak ditemukan.';
    header('Location: pesanan.php');
    exit;
}

if (!in_array($action, ['pay', 'cancel'], true) || !bedly_verify_payment_signature($kode, (int)$booking['total_harga'], $action, $sig)) {
    $_SESSION['flash_error'] = 'Tanda tangan transaksi payment gateway tidak valid.';
    header('Location: payment_gateway.php?kode=' . urlencode($kode));
    exit;
}

if ($booking['status'] !== 'Menunggu Pembayaran') {
    header('Location: pesanan.php?booked=' . urlencode($kode));
    exit;
}

if ($action === 'pay') {
    $paymentRef = 'BDLPAY-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $upd = mysqli_prepare($koneksi, "UPDATE bookings SET status = 'Terkonfirmasi', payment_ref = ?, paid_at = NOW() WHERE id = ? AND user_id = ? AND status = 'Menunggu Pembayaran'");
    mysqli_stmt_bind_param($upd, 'sii', $paymentRef, $booking['id'], $uid);
    mysqli_stmt_execute($upd);
    bedly_send_evoucher_email($koneksi, $kode, '', $_SESSION['lang'] ?? 'id');
    header('Location: pesanan.php?paid=' . urlencode($kode));
    exit;
}

if ($action === 'cancel') {
    $upd = mysqli_prepare($koneksi, "UPDATE bookings SET status = 'Dibatalkan', cancelled_at = NOW() WHERE id = ? AND user_id = ? AND status = 'Menunggu Pembayaran'");
    mysqli_stmt_bind_param($upd, 'ii', $booking['id'], $uid);
    mysqli_stmt_execute($upd);
    header('Location: pesanan.php?cancelled=' . urlencode($kode));
    exit;
}
