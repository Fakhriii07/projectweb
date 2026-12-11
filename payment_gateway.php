<?php
session_start();
require_once 'koneksi.php';
require_once 'payment_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=pesanan.php');
    exit;
}

ensure_bedly_features_schema($koneksi);

if (!isset($_SESSION['lang'])) $_SESSION['lang'] = 'id';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'];

$kode = trim($_GET['kode'] ?? '');
if ($kode === '') {
    header('Location: pesanan.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT b.*, h.nama_hotel, h.kota, h.gambar
     FROM bookings b
     JOIN hotels h ON b.hotel_id = h.id
     WHERE b.kode_booking = ? AND b.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'si', $kode, $uid);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    header('Location: pesanan.php');
    exit;
}

if ($booking['status'] === 'Terkonfirmasi') {
    header('Location: pesanan.php?booked=' . urlencode($kode));
    exit;
}

if ($booking['status'] === 'Dibatalkan') {
    header('Location: pesanan.php?cancelled=' . urlencode($kode));
    exit;
}

$uStmt = mysqli_prepare($koneksi, "SELECT nama, email FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($uStmt, 'i', $uid);
mysqli_stmt_execute($uStmt);
$userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($uStmt)) ?: ['nama' => $_SESSION['user_nama'] ?? 'Tamu', 'email' => ''];

$snapData = bedly_midtrans_create_snap_token($booking, $userRow);
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$metode   = $booking['metode_pembayaran'];
$isVA     = stripos($metode, 'Virtual Account') !== false;
$isQRIS   = stripos($metode, 'QRIS') !== false;
$vaRaw    = '8808' . substr(preg_replace('/\D/', '', md5($booking['kode_booking'])) . '0123456789', 0, 12);
$vaPretty = trim(chunk_split($vaRaw, 4, ' '));

$csrfToken = bedly_csrf_token();
$paySig    = bedly_payment_signature($booking['kode_booking'], (int)$booking['total_harga'], 'pay');
$cancelSig = bedly_payment_signature($booking['kode_booking'], (int)$booking['total_harga'], 'cancel');

$t = [
    'id' => [
        'title'        => 'Pembayaran – bedly.',
        'badge'        => 'Pembayaran Terenkripsi',
        'heading'      => 'Selesaikan Pembayaran',
        'sub'          => 'Pesanan Anda telah diamankan. Silakan konfirmasi pembayaran sebelum batas waktu berakhir.',
        'timer_lbl'    => 'Batas waktu pembayaran',
        'total'        => 'Total Pembayaran',
        'method'       => 'Metode Pembayaran',
        'kode'         => 'Kode Booking',
        'summary'      => 'Ringkasan Pesanan',
        'guest'        => 'Nama Tamu',
        'pay_now'      => 'Bayar & Konfirmasi Sekarang',
        'cancel_pay'   => 'Batalkan Pesanan',
        'back'         => 'Pesanan Saya',
        'va_label'     => 'Nomor Virtual Account',
        'va_hint'      => 'Transfer sesuai nominal tagihan ke nomor VA di atas, lalu klik konfirmasi pembayaran.',
        'qris_label'   => 'Pindai QRIS untuk Membayar',
        'qris_hint'    => 'Mendukung GoPay, OVO, DANA, ShopeePay, dan seluruh aplikasi mobile banking.',
        'card_label'   => 'Verifikasi Kartu Kredit / Debit (3D Secure)',
        'midtrans_btn' => 'Bayar via Midtrans Snap',
        'copy'         => 'Salin',
        'copied'       => 'Tersalin!',
    ],
    'en' => [
        'title'        => 'Payment – bedly.',
        'badge'        => 'Encrypted Checkout',
        'heading'      => 'Complete Your Payment',
        'sub'          => 'Your room is reserved. Confirm your payment below before the timer expires.',
        'timer_lbl'    => 'Payment time remaining',
        'total'        => 'Total Amount',
        'method'       => 'Payment Method',
        'kode'         => 'Booking Code',
        'summary'      => 'Order Summary',
        'guest'        => 'Guest Name',
        'pay_now'      => 'Pay & Confirm Now',
        'cancel_pay'   => 'Cancel Booking',
        'back'         => 'My Bookings',
        'va_label'     => 'Virtual Account Number',
        'va_hint'      => 'Transfer the exact total to the VA number above, then click confirm payment.',
        'qris_label'   => 'Scan QRIS to Pay',
        'qris_hint'    => 'Supports GoPay, OVO, DANA, ShopeePay, and all mobile banking apps.',
        'card_label'   => 'Credit / Debit Card Verification (3D Secure)',
        'midtrans_btn' => 'Pay with Midtrans Snap',
        'copy'         => 'Copy',
        'copied'       => 'Copied!',
    ],
][$lang];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['title'] ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css?v=10" rel="stylesheet">
    <style>
        .gw-card {
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }
        .gw-timer-pill {
            background: #FFF1F0;
            color: var(--bedly-coral);
            border: 1px solid #FADBD8;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
        }
        .gw-va-box {
            background: #F8FAFC;
            border: 1px dashed #CBD5E1;
            border-radius: 12px;
            padding: 1.25rem;
        }
        .gw-virtual-card {
            background: linear-gradient(135deg, #182442 0%, #2B3D6B 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 1.35rem;
            box-shadow: 0 10px 24px rgba(24, 36, 66, 0.22);
        }
        .gw-amount {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #0F172A;
            letter-spacing: -0.03em;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-bedly sticky-top">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="brand-logo" href="index.php">bedly<span class="brand-dot">.</span></a>
            <div class="d-flex align-items-center gap-3">
                <span class="small text-muted d-none d-sm-inline">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i><?= $t['badge'] ?>
                </span>
                <a href="pesanan.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i><?= $t['back'] ?>
                </a>
            </div>
        </div>
    </nav>

    <main class="container my-4 my-md-5" style="max-width: 980px;">
        <?php if ($flashError): ?>
            <div class="alert alert-danger rounded-3 small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($flashError) ?>
            </div>
        <?php endif; ?>

        <!-- Header Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
                <p class="small text-muted mb-0"><?= $t['sub'] ?></p>
            </div>
            <div class="gw-timer-pill d-inline-flex align-items-center gap-2">
                <i class="bi bi-clock"></i>
                <span><?= $t['timer_lbl'] ?>: <strong id="gwTimer">23:59:59</strong></span>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- KOLOM KIRI: INSTRUKSI & TOMBOL BAYAR -->
            <div class="col-12 col-lg-7">
                <div class="gw-card p-4">
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                        <div>
                            <div class="small text-muted"><?= $t['method'] ?></div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($metode) ?></div>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-2 font-monospace">
                            <?= htmlspecialchars($booking['kode_booking']) ?>
                        </span>
                    </div>

                    <?php if ($isVA): ?>
                        <div class="gw-va-box mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted fw-semibold"><?= $t['va_label'] ?></span>
                                <span class="badge bg-white text-dark border">BCA / Mandiri / BRI</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fs-3 fw-bold font-monospace text-dark" style="letter-spacing: 1px;">
                                    <?= htmlspecialchars($vaPretty) ?>
                                </div>
                                <button type="button" id="copyVaBtn" class="btn btn-navy btn-sm rounded-pill px-3">
                                    <i class="bi bi-clipboard me-1"></i><span><?= $t['copy'] ?></span>
                                </button>
                            </div>
                            <p class="small text-muted mt-3 mb-0">
                                <i class="bi bi-info-circle me-1"></i><?= $t['va_hint'] ?>
                            </p>
                        </div>

                    <?php elseif ($isQRIS): ?>
                        <div class="gw-va-box text-center mb-4">
                            <div class="fw-bold small text-dark mb-3"><?= $t['qris_label'] ?></div>
                            <div id="qrisPreview" class="d-inline-block bg-white p-3 rounded-4 border shadow-sm mb-3"></div>
                            <div class="d-flex justify-content-center flex-wrap gap-1 mb-2">
                                <span class="badge bg-white text-secondary border">GoPay</span>
                                <span class="badge bg-white text-secondary border">OVO</span>
                                <span class="badge bg-white text-secondary border">DANA</span>
                                <span class="badge bg-white text-secondary border">ShopeePay</span>
                            </div>
                            <p class="small text-muted mb-0"><?= $t['qris_hint'] ?></p>
                        </div>

                    <?php else: ?>
                        <div class="mb-4">
                            <div class="small text-muted fw-semibold mb-2"><?= $t['card_label'] ?></div>
                            <div class="gw-virtual-card">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="small text-white-50 fw-semibold">BEDLY SECURE CARD</span>
                                    <i class="bi bi-credit-card-2-front fs-4"></i>
                                </div>
                                <div class="fs-5 font-monospace fw-bold mb-3" style="letter-spacing: 2px;">
                                    4111 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 1111
                                </div>
                                <div class="d-flex justify-content-between small text-white-50">
                                    <span><?= htmlspecialchars(strtoupper($booking['nama_tamu'])) ?></span>
                                    <span>12/28 &middot; 3DS VERIFIED</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($snapData && !empty($snapData['token'])): ?>
                        <button type="button" id="midtransPayBtn" class="btn btn-navy w-100 py-3 rounded-3 fw-bold mb-3">
                            <i class="bi bi-wallet2 me-2"></i><?= $t['midtrans_btn'] ?>
                        </button>
                    <?php endif; ?>

                    <form method="POST" action="payment_callback.php" class="mb-2">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="kode_booking" value="<?= htmlspecialchars($booking['kode_booking']) ?>">
                        <input type="hidden" name="gateway_action" value="pay">
                        <input type="hidden" name="signature" value="<?= htmlspecialchars($paySig) ?>">
                        <button type="submit" class="btn btn-coral w-100 py-3 rounded-3 fs-6">
                            <i class="bi bi-check-circle-fill me-2"></i><?= $t['pay_now'] ?>
                        </button>
                    </form>

                    <form method="POST" action="payment_callback.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="kode_booking" value="<?= htmlspecialchars($booking['kode_booking']) ?>">
                        <input type="hidden" name="gateway_action" value="cancel">
                        <input type="hidden" name="signature" value="<?= htmlspecialchars($cancelSig) ?>">
                        <button type="submit" class="btn btn-link text-danger text-decoration-none w-100 btn-sm mt-1 fw-semibold"
                                onclick="return confirm('Batalkan pembayaran dan pesanan ini?')">
                            <i class="bi bi-x-circle me-1"></i><?= $t['cancel_pay'] ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- KOLOM KANAN: RINGKASAN PESANAN -->
            <div class="col-12 col-lg-5">
                <div class="gw-card p-4">
                    <h2 class="h6 fw-bold mb-3" style="color: var(--bedly-navy);"><?= $t['summary'] ?></h2>

                    <div class="d-flex gap-3 align-items-center pb-3 mb-3 border-bottom">
                        <img src="<?= htmlspecialchars($booking['gambar']) ?>" alt="<?= htmlspecialchars($booking['nama_hotel']) ?>"
                             class="rounded-3 object-fit-cover flex-shrink-0" style="width: 72px; height: 72px;">
                        <div>
                            <div class="fw-bold text-dark lh-sm mb-1"><?= htmlspecialchars($booking['nama_hotel']) ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($booking['kota']) ?></div>
                            <div class="small text-secondary fw-medium"><?= htmlspecialchars($booking['tipe_kamar']) ?></div>
                        </div>
                    </div>

                    <div class="small d-flex flex-column gap-2 pb-3 mb-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted"><?= $t['guest'] ?></span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($booking['nama_tamu']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Check-in</span>
                            <span class="fw-semibold text-dark"><?= date('d M Y', strtotime($booking['checkin'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Check-out</span>
                            <span class="fw-semibold text-dark"><?= date('d M Y', strtotime($booking['checkout'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted"><?= $lang === 'en' ? 'Rooms' : 'Jumlah Kamar' ?></span>
                            <span class="fw-semibold text-dark"><?= (int)$booking['jumlah_kamar'] ?></span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold text-muted small"><?= $t['total'] ?></span>
                        <span class="fs-3 gw-amount"><?= rupiah($booking['total_harga']) ?></span>
                    </div>

                    <div class="mt-3 pt-3 border-top small text-muted text-center">
                        <i class="bi bi-lock-fill me-1"></i>HMAC-SHA256 Signed Payment Gateway
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    (function(){
        // Countdown timer 24 jam
        const timerEl = document.getElementById('gwTimer');
        let secs = 23 * 3600 + 59 * 60 + 59;
        if (timerEl) {
            setInterval(() => {
                if (secs > 0) secs--;
                const h = String(Math.floor(secs / 3600)).padStart(2, '0');
                const m = String(Math.floor((secs % 3600) / 60)).padStart(2, '0');
                const s = String(secs % 60).padStart(2, '0');
                timerEl.textContent = h + ':' + m + ':' + s;
            }, 1000);
        }

        // Copy VA
        const copyBtn = document.getElementById('copyVaBtn');
        if (copyBtn) {
            copyBtn.addEventListener('click', () => {
                navigator.clipboard?.writeText(<?= json_encode($vaRaw) ?>);
                const span = copyBtn.querySelector('span');
                const orig = span.textContent;
                span.textContent = <?= json_encode($t['copied']) ?>;
                setTimeout(() => { span.textContent = orig; }, 1500);
            });
        }

        // QRIS SVG
        const el = document.getElementById('qrisPreview');
        if (el) {
            const seed = <?= json_encode($booking['kode_booking']) ?>;
            const size = 160, cells = 21, cell = size / cells;
            let hash = 0;
            for (let i = 0; i < seed.length; i++) hash = ((hash << 5) - hash + seed.charCodeAt(i)) | 0;
            let svg = '<svg width="'+size+'" height="'+size+'" viewBox="0 0 '+size+' '+size+'" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#fff"/>';
            for (let r = 0; r < cells; r++) {
                for (let c = 0; c < cells; c++) {
                    const finder = (r < 7 && c < 7) || (r < 7 && c >= cells - 7) || (r >= cells - 7 && c < 7);
                    let fill = false;
                    if (finder) {
                        const lr = r >= cells - 7 ? r - (cells - 7) : r;
                        const lc = c >= cells - 7 ? c - (cells - 7) : c;
                        fill = lr === 0 || lr === 6 || lc === 0 || lc === 6 || (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4);
                    } else {
                        fill = ((Math.abs(hash * (r + 1) * (c + 3)) + r * 17 + c * 31) % 3) === 0;
                    }
                    if (fill) svg += '<rect x="'+(c*cell).toFixed(1)+'" y="'+(r*cell).toFixed(1)+'" width="'+cell.toFixed(1)+'" height="'+cell.toFixed(1)+'" fill="#0F172A"/>';
                }
            }
            el.innerHTML = svg + '</svg>';
        }
    })();
    </script>
    <?php if ($snapData && !empty($snapData['token'])): ?>
    <script src="<?= BEDLY_MIDTRANS_IS_PRODUCTION ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' ?>" data-client-key="<?= htmlspecialchars(BEDLY_MIDTRANS_CLIENT_KEY) ?>"></script>
    <script>
        document.getElementById('midtransPayBtn')?.addEventListener('click', function () {
            window.snap.pay(<?= json_encode($snapData['token']) ?>, {
                onSuccess: function () { window.location.href = 'pesanan.php?paid=<?= urlencode($booking['kode_booking']) ?>'; },
                onPending: function () { window.location.reload(); },
                onError: function () { alert('Pembayaran Midtrans gagal.'); }
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
