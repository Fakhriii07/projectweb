<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

// Wajib login untuk melihat riwayat pesanan
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=pesanan.php');
    exit;
}

// Helper SVG QR Code deterministik berbasis kode booking (tampil tajam & jalan offline)
function renderVoucherQR(string $kode, string $color = '#0A1121'): string {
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
            $isFinder = false;
            $fill = false;

            // 3 kotak sudut khas QR Code (kiri atas, kanan atas, kiri bawah)
            $corners = [[0, 0], [$size - 7, 0], [0, $size - 7]];
            foreach ($corners as [$cx, $cy]) {
                if ($x >= $cx && $x < $cx + 7 && $y >= $cy && $y < $cy + 7) {
                    $isFinder = true;
                    $lx = $x - $cx;
                    $ly = $y - $cy;
                    if ($lx === 0 || $lx === 6 || $ly === 0 || $ly === 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4)) {
                        $fill = true;
                    }
                }
            }

            // Area tenang 1 kotak di sekitar finder
            if (!$isFinder) {
                $quiet = ($x <= 7 && $y <= 7) || ($x >= $size - 8 && $y <= 7) || ($x <= 7 && $y >= $size - 8);
                if (!$quiet) {
                    $fill = ($bits[$bitIdx % strlen($bits)] === '1');
                    $bitIdx++;
                }
            }

            if ($fill) {
                $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"{$color}\"/>";
            }
        }
    }

    return "<svg width=\"148\" height=\"148\" viewBox=\"0 0 {$size} {$size}\" shape-rendering=\"crispEdges\" xmlns=\"http://www.w3.org/2000/svg\">{$rects}</svg>";
}

// Kamus teks ID / EN untuk pesanan.php
$t = [
    'page_title'       => $lang === 'en' ? 'My Bookings – bedly.' : 'Pesanan Saya – bedly.',
    'heading'          => $lang === 'en' ? 'My Bookings' : 'Pesanan Saya',
    'history_count'    => $lang === 'en' ? 'hotel booking history' : 'riwayat reservasi hotel',
    'book_again'       => $lang === 'en' ? 'Book Another Hotel' : 'Pesan Hotel Lagi',

    // Alert sukses dari checkout.php
    'booked_title'     => $lang === 'en' ? 'Booking Confirmed!' : 'Pemesanan Berhasil!',
    'booked_desc'      => $lang === 'en' ? 'Your booking code is' : 'Kode booking kamu adalah',

    // State kosong
    'empty_title'      => $lang === 'en' ? 'No hotel bookings yet' : 'Belum ada pesanan hotel',
    'empty_sub'        => $lang === 'en' ? 'Find your dream hotel and use promo code <strong>BEDLYBARU</strong> for 10% off.' : 'Cari hotel impianmu dan gunakan promo <strong>BEDLYBARU</strong> untuk diskon 10%.',
    'explore_btn'      => $lang === 'en' ? 'Explore Hotels Now' : 'Cari Hotel Sekarang',

    // Kartu pesanan
    'status_confirmed' => $lang === 'en' ? 'Confirmed' : 'Terkonfirmasi',
    'room_unit'        => $lang === 'en' ? 'Room' : 'Kamar',
    'rooms_unit'       => $lang === 'en' ? 'Rooms' : 'Kamar',
    'total_paid'       => $lang === 'en' ? 'Total Paid' : 'Total Dibayar',
    'view_voucher'     => $lang === 'en' ? 'View E-Voucher' : 'Lihat E-Voucher',

    // Modal E-Voucher (sesuai desain baru)
    'official_voucher' => $lang === 'en' ? 'Official E-voucher' : 'E-voucher resmi',
    'stamp_paid'       => $lang === 'en' ? 'PAID' : 'LUNAS',
    'guest_lbl'        => $lang === 'en' ? 'Guest' : 'Tamu',
    'room_lbl'         => $lang === 'en' ? 'Room' : 'Kamar',
    'total_paid_lbl'   => $lang === 'en' ? 'Total paid' : 'Total dibayar',
    'show_at_checkin'  => $lang === 'en' ? 'Show this code at check-in' : 'Tunjukkan kode ini saat check-in',
    'close_btn'        => $lang === 'en' ? 'Close' : 'Tutup',
    'print_btn'        => $lang === 'en' ? 'Print Voucher' : 'Cetak Voucher',
];

$uid         = (int)$_SESSION['user_id'];
$booked_code = trim($_GET['booked'] ?? '');

$sql = "SELECT b.*, h.nama_hotel, h.kota, h.alamat, h.gambar, h.bintang
        FROM bookings b
        JOIN hotels h ON b.hotel_id = h.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = $t['page_title'];
include 'navbar.php';
?>

<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
                <i class="bi bi-bag-check-fill text-success me-2"></i><?= $t['heading'] ?>
            </h1>
            <p class="text-muted small mb-0">
                <strong><?= count($bookings) ?></strong> <?= $t['history_count'] ?>
            </p>
        </div>
        <a href="index.php" class="btn btn-coral btn-sm rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i><?= $t['book_again'] ?>
        </a>
    </div>

    <?php if ($booked_code !== ''): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 rounded-3">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>
                <strong><?= $t['booked_title'] ?></strong> <?= $t['booked_desc'] ?>
                <span class="badge bg-dark ms-1"><?= htmlspecialchars($booked_code) ?></span>.
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <div class="text-center bg-white rounded-4 p-5 border">
            <i class="bi bi-suitcase-lg fs-1 text-muted"></i>
            <h2 class="h5 fw-bold mt-3"><?= $t['empty_title'] ?></h2>
            <p class="text-muted small mb-3"><?= $t['empty_sub'] ?></p>
            <a href="index.php" class="btn btn-coral rounded-pill px-4"><?= $t['explore_btn'] ?></a>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($bookings as $b):
                $jml_kamar   = (int)$b['jumlah_kamar'];
                $label_kamar = $jml_kamar > 1 ? $t['rooms_unit'] : $t['room_unit'];
                $status_text = ($b['status'] === 'Terkonfirmasi') ? $t['status_confirmed'] : $b['status'];
            ?>
                <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
                    <div class="row g-0">
                        <div class="col-12 col-md-3">
                            <img src="<?= htmlspecialchars($b['gambar']) ?>" alt="<?= htmlspecialchars($b['nama_hotel']) ?>"
                                 class="w-100 h-100 object-fit-cover" style="min-height: 180px; max-height: 220px;">
                        </div>

                        <div class="col-12 col-md-6 p-3 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-dark"><?= htmlspecialchars($b['kode_booking']) ?></span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($status_text) ?>
                                    </span>
                                </div>
                                <h2 class="h5 fw-bold mb-1" style="color: var(--bedly-navy);">
                                    <?= htmlspecialchars($b['nama_hotel']) ?>
                                </h2>
                                <p class="small text-muted mb-1">
                                    <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($b['kota']) ?>
                                </p>
                                <p class="small text-secondary fw-medium mb-2">
                                    <i class="bi bi-door-open me-1"></i><?= htmlspecialchars($b['tipe_kamar']) ?>
                                </p>
                            </div>

                            <div class="small bg-light rounded-3 p-2 border">
                                <span class="me-3"><strong>Check-in:</strong> <?= date('d M Y', strtotime($b['checkin'])) ?></span>
                                <span class="me-3"><strong>Check-out:</strong> <?= date('d M Y', strtotime($b['checkout'])) ?></span>
                                <span><strong><?= $label_kamar ?>:</strong> <?= $jml_kamar ?></span>
                            </div>
                        </div>

                        <div class="col-12 col-md-3 p-3 bg-light border-start-md d-flex flex-column justify-content-between">
                            <div>
                                <div class="small text-muted"><?= $t['total_paid'] ?></div>
                                <div class="fw-bold fs-5" style="color: var(--bedly-green);"><?= rupiah($b['total_harga']) ?></div>
                                <div class="small text-muted text-truncate"><?= htmlspecialchars($b['metode_pembayaran']) ?></div>
                            </div>
                            <button type="button" class="btn btn-navy btn-sm w-100 rounded-3 mt-3"
                                    data-bs-toggle="modal" data-bs-target="#voucher-<?= $b['id'] ?>">
                                <i class="bi bi-qr-code me-1"></i><?= $t['view_voucher'] ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- MODAL E-VOUCHER (Gaya Tiket Putih Bersih + Tema bedly.) -->
                <div class="modal fade" id="voucher-<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
                        <div class="modal-content rounded-4 border-0 shadow-lg bg-white">
                            <div class="modal-body p-4">
                                <!-- Baris Atas: Logo bedly. & Stempel LUNAS -->
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <div class="brand-logo fs-3 lh-1">bedly<span class="brand-dot">.</span></div>
                                        <small class="text-muted"><?= $t['official_voucher'] ?></small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="display: inline-block; border: 2px solid var(--bedly-green); color: var(--bedly-green); font-weight: 800; font-size: 0.85rem; letter-spacing: 0.08em; padding: 0.25rem 0.75rem; border-radius: 6px; transform: rotate(6deg);">
                                            <?= $t['stamp_paid'] ?>
                                        </span>
                                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                </div>

                                <!-- Nama & Alamat Hotel -->
                                <h3 class="h5 fw-bold mb-1" style="color: var(--bedly-navy);">
                                    <?= htmlspecialchars($b['nama_hotel']) ?>
                                </h3>
                                <p class="small text-muted mb-3">
                                    <?= htmlspecialchars($b['alamat']) ?>, <?= htmlspecialchars($b['kota']) ?>
                                </p>

                                <!-- Daftar Rincian Tamu & Jadwal -->
                                <div class="small d-flex flex-column gap-2 mb-4">
                                    <div>
                                        <span class="text-muted"><?= $t['guest_lbl'] ?>:</span>
                                        <strong style="color: var(--bedly-navy);"><?= htmlspecialchars($b['nama_tamu']) ?></strong>
                                    </div>
                                    <div>
                                        <span class="text-muted">Check-in:</span>
                                        <strong style="color: var(--bedly-navy);"><?= date('d F Y', strtotime($b['checkin'])) ?></strong>
                                    </div>
                                    <div>
                                        <span class="text-muted">Check-out:</span>
                                        <strong style="color: var(--bedly-navy);"><?= date('d F Y', strtotime($b['checkout'])) ?></strong>
                                    </div>
                                    <div>
                                        <span class="text-muted"><?= $t['room_lbl'] ?>:</span>
                                        <strong style="color: var(--bedly-navy);"><?= htmlspecialchars($b['tipe_kamar']) ?> (<?= $jml_kamar ?> <?= $label_kamar ?>)</strong>
                                    </div>
                                    <div>
                                        <span class="text-muted"><?= $t['total_paid_lbl'] ?>:</span>
                                        <strong style="color: var(--bedly-green);"><?= rupiah($b['total_harga']) ?></strong>
                                    </div>
                                </div>

                                <!-- QR Code & Kode Booking di Bagian Bawah -->
                                <div class="text-center pt-2">
                                    <div class="d-inline-block p-2 bg-white">
                                        <?= renderVoucherQR($b['kode_booking'], '#0A1121') ?>
                                    </div>
                                    <div class="fw-bold font-monospace fs-6 mt-2" style="letter-spacing: 0.12em; color: var(--bedly-navy);">
                                        <?= htmlspecialchars($b['kode_booking']) ?>
                                    </div>
                                    <small class="text-muted d-block mt-1"><?= $t['show_at_checkin'] ?></small>
                                </div>
                            </div>

                            <div class="modal-footer border-0 pt-0 px-4 pb-4 justify-content-center gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                                    <?= $t['close_btn'] ?>
                                </button>
                                <button type="button" class="btn btn-coral btn-sm rounded-pill px-4" onclick="window.print()">
                                    <i class="bi bi-printer me-1"></i><?= $t['print_btn'] ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>