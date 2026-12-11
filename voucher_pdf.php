<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=pesanan.php');
    exit;
}

ensure_bedly_features_schema($koneksi);

$lang = $_SESSION['lang'] ?? 'id';
$uid  = (int)$_SESSION['user_id'];
$kode = trim($_GET['kode'] ?? '');

if ($kode === '') {
    header('Location: pesanan.php');
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT b.*, h.nama_hotel, h.kota, h.alamat, h.bintang, u.email AS user_email
     FROM bookings b
     JOIN hotels h ON b.hotel_id = h.id
     JOIN users u ON b.user_id = u.id
     WHERE b.kode_booking = ? AND b.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'si', $kode, $uid);
mysqli_stmt_execute($stmt);
$b = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$b || $b['status'] !== 'Terkonfirmasi') {
    header('Location: pesanan.php');
    exit;
}

function renderInvoiceQR(string $kode, string $color = '#0F172A'): string {
    $hash = hash('sha256', $kode . 'bedly-secret');
    $bits = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $bits .= str_pad(base_convert($hash[$i], 16, 2), 4, '0', STR_PAD_LEFT);
    }
    $size = 21;
    $rects = '';
    $bitIdx = 0;
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $inTopLeft     = ($x < 7 && $y < 7);
            $inTopRight    = ($x >= $size - 7 && $y < 7);
            $inBottomLeft  = ($x < 7 && $y >= $size - 7);
            $isFinder = $inTopLeft || $inTopRight || $inBottomLeft;
            $fill = false;
            if ($isFinder) {
                $lx = $inTopRight ? $x - ($size - 7) : $x;
                $ly = $inBottomLeft ? $y - ($size - 7) : $y;
                if ($lx === 0 || $lx === 6 || $ly === 0 || $ly === 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4)) {
                    $fill = true;
                }
            } else {
                $fill = ($bits[$bitIdx % strlen($bits)] === '1');
                $bitIdx++;
            }
            if ($fill) {
                $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"{$color}\"/>";
            }
        }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21 21" width="118" height="118" shape-rendering="crispEdges">'
         . '<rect width="21" height="21" fill="#ffffff"/>' . $rects . '</svg>';
}

$tglIn  = new DateTime($b['checkin']);
$tglOut = new DateTime($b['checkout']);
$malam  = max(1, (int)$tglIn->diff($tglOut)->days);
$subtotal = (int)$b['total_harga'] + (int)($b['diskon'] ?? 0);
$autoDownload = isset($_GET['download']) && $_GET['download'] === '1';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice &amp; E-Voucher <?= htmlspecialchars($b['kode_booking']) ?> – bedly.</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #EEF2F6;
            color: #0F172A;
            margin: 0;
        }
        .invoice-toolbar {
            background: #182442;
            color: #fff;
            padding: 0.85rem 1.5rem;
        }
        .invoice-sheet {
            background: #ffffff;
            width: 100%;
            max-width: 794px;
            margin: 24px auto 40px;
            padding: 40px 44px;
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            border: 1px solid #E2E8F0;
        }
        .brand-logo {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.9rem;
            letter-spacing: -0.8px;
            color: #182442;
        }
        .brand-dot { color: #E85545; }
        .paid-stamp {
            display: inline-block;
            border: 2px solid #008234;
            color: #008234;
            font-weight: 800;
            font-size: 0.85rem;
            letter-spacing: 0.1em;
            padding: 0.25rem 0.85rem;
            border-radius: 6px;
        }
        .inv-table th {
            background: #F8FAFC;
            color: #475569;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
            border-bottom: 1px solid #E2E8F0;
        }
        .inv-table td {
            vertical-align: middle;
            font-size: 0.9rem;
            border-bottom: 1px solid #F1F5F9;
        }
        .tabular { font-variant-numeric: tabular-nums; }
        @media print {
            body { background: #ffffff; }
            .invoice-toolbar { display: none !important; }
            .invoice-sheet {
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-toolbar d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="pesanan.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i><?= $lang === 'en' ? 'Back' : 'Kembali' ?>
            </a>
            <span class="small text-white-50">E-Voucher &amp; Invoice: <strong class="text-white"><?= htmlspecialchars($b['kode_booking']) ?></strong></span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btnDownloadPdf" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold" style="background:#E85545;border-color:#E85545;">
                <i class="bi bi-file-earmark-pdf me-1"></i><?= $lang === 'en' ? 'Download PDF' : 'Unduh PDF' ?>
            </button>
            <button type="button" onclick="window.print()" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-printer me-1"></i><?= $lang === 'en' ? 'Print' : 'Cetak' ?>
            </button>
        </div>
    </div>

    <div id="invoiceContent" class="invoice-sheet">
        <!-- Header Invoice -->
        <div class="d-flex justify-content-between align-items-start pb-4 mb-4 border-bottom">
            <div>
                <div class="brand-logo lh-1 mb-1">bedly<span class="brand-dot">.</span></div>
                <div class="small text-muted">Official Hotel E-Voucher &amp; Payment Invoice</div>
            </div>
            <div class="text-end">
                <div class="paid-stamp mb-2"><?= $lang === 'en' ? 'PAID' : 'LUNAS' ?></div>
                <div class="small text-muted">No. Invoice / Booking</div>
                <div class="fw-bold font-monospace"><?= htmlspecialchars($b['kode_booking']) ?></div>
            </div>
        </div>

        <!-- Info Tamu & Hotel -->
        <div class="row g-4 mb-4">
            <div class="col-6">
                <div class="small text-uppercase text-muted fw-bold mb-1" style="font-size:0.72rem;letter-spacing:0.05em;">
                    <?= $lang === 'en' ? 'Billed To / Guest' : 'Data Tamu' ?>
                </div>
                <div class="fw-bold text-dark"><?= htmlspecialchars($b['nama_tamu']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($b['user_email']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($b['no_hp']) ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="small text-uppercase text-muted fw-bold mb-1" style="font-size:0.72rem;letter-spacing:0.05em;">
                    <?= $lang === 'en' ? 'Hotel Property' : 'Properti Hotel' ?>
                </div>
                <div class="fw-bold text-dark"><?= htmlspecialchars($b['nama_hotel']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($b['alamat']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($b['kota']) ?></div>
            </div>
        </div>

        <!-- Jadwal Menginap -->
        <div class="row g-3 mb-4 p-3 rounded-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
            <div class="col-3">
                <div class="small text-muted">Check-in</div>
                <div class="fw-bold small"><?= date('d M Y', strtotime($b['checkin'])) ?></div>
                <div class="text-muted" style="font-size:0.72rem;">14:00 WIB</div>
            </div>
            <div class="col-3">
                <div class="small text-muted">Check-out</div>
                <div class="fw-bold small"><?= date('d M Y', strtotime($b['checkout'])) ?></div>
                <div class="text-muted" style="font-size:0.72rem;">12:00 WIB</div>
            </div>
            <div class="col-3">
                <div class="small text-muted"><?= $lang === 'en' ? 'Duration' : 'Durasi' ?></div>
                <div class="fw-bold small"><?= $malam ?> <?= $lang === 'en' ? 'Night(s)' : 'Malam' ?></div>
            </div>
            <div class="col-3">
                <div class="small text-muted"><?= $lang === 'en' ? 'Payment Method' : 'Pembayaran' ?></div>
                <div class="fw-bold small text-truncate"><?= htmlspecialchars($b['metode_pembayaran']) ?></div>
            </div>
        </div>

        <!-- Tabel Rincian Invoice -->
        <table class="table inv-table mb-4">
            <thead>
                <tr>
                    <th><?= $lang === 'en' ? 'Description' : 'Deskripsi Pesanan' ?></th>
                    <th class="text-center"><?= $lang === 'en' ? 'Rooms' : 'Kamar' ?></th>
                    <th class="text-center"><?= $lang === 'en' ? 'Nights' : 'Malam' ?></th>
                    <th class="text-end"><?= $lang === 'en' ? 'Amount' : 'Total' ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($b['nama_hotel']) ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($b['tipe_kamar']) ?></div>
                    </td>
                    <td class="text-center tabular"><?= (int)$b['jumlah_kamar'] ?></td>
                    <td class="text-center tabular"><?= $malam ?></td>
                    <td class="text-end fw-semibold tabular"><?= rupiah($subtotal) ?></td>
                </tr>
                <?php if ((int)$b['diskon'] > 0): ?>
                <tr>
                    <td colspan="3" class="text-muted">
                        <?= $lang === 'en' ? 'Promo Discount' : 'Diskon Kode Promo' ?>
                        <?= !empty($b['kode_promo']) ? '(' . htmlspecialchars($b['kode_promo']) . ')' : '' ?>
                    </td>
                    <td class="text-end text-success fw-semibold tabular">-<?= rupiah($b['diskon']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="3" class="fw-bold text-dark pt-3" style="border-bottom:0;">
                        <?= $lang === 'en' ? 'Total Paid' : 'Total Dibayar (Termasuk Pajak)' ?>
                    </td>
                    <td class="text-end fw-bold fs-5 pt-3 tabular" style="color:#182442;border-bottom:0;">
                        <?= rupiah($b['total_harga']) ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Footer QR & Catatan -->
        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
            <div class="small text-muted" style="max-width: 72%;">
                <div class="fw-bold text-dark mb-1"><?= $lang === 'en' ? 'Check-in Instructions' : 'Petunjuk Check-in' ?></div>
                <p class="mb-1">Tunjukkan E-Voucher / Invoice PDF ini beserta kartu identitas (KTP/Paspor) saat check-in di resepsionis hotel.</p>
                <?php if (!empty($b['payment_ref'])): ?>
                    <div class="font-monospace" style="font-size:0.74rem;">Payment Ref: <?= htmlspecialchars($b['payment_ref']) ?></div>
                <?php endif; ?>
            </div>
            <div class="text-center">
                <?= renderInvoiceQR($b['kode_booking'], '#182442') ?>
                <div class="font-monospace fw-bold mt-1" style="font-size:0.72rem;letter-spacing:1px;"><?= htmlspecialchars($b['kode_booking']) ?></div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadVoucherPdf() {
            const el = document.getElementById('invoiceContent');
            if (typeof html2pdf === 'undefined') {
                window.print();
                return;
            }
            const opt = {
                margin:       [10, 10, 10, 10],
                filename:     <?= json_encode('E-Voucher-' . $b['kode_booking'] . '.pdf') ?>,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            html2pdf().set(opt).from(el).save();
        }
        document.getElementById('btnDownloadPdf')?.addEventListener('click', downloadVoucherPdf);
        <?php if ($autoDownload): ?>
        window.addEventListener('load', () => setTimeout(downloadVoucherPdf, 350));
        <?php endif; ?>
    </script>
</body>
</html>
