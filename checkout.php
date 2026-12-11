<?php
require_once 'koneksi.php';
require_once 'mail_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

// Wajib login sebelum masuk halaman checkout
if (!isset($_SESSION['user_id'])) {
    $current_url = basename($_SERVER['REQUEST_URI']);
    header('Location: login.php?redirect=' . urlencode($current_url));
    exit;
}

// Kamus teks ID / EN
$t = [
    'page_title'       => $lang === 'en' ? 'Complete Your Booking – bedly.' : 'Selesaikan Pemesanan – bedly.',
    'back_detail'      => $lang === 'en' ? 'Back to Hotel Detail' : 'Kembali ke Detail Hotel',
    'heading'          => $lang === 'en' ? 'Complete Your Booking' : 'Selesaikan Pemesanan',
    'err_required'     => $lang === 'en' ? 'Guest full name and WhatsApp/phone number are required.' : 'Nama lengkap tamu dan nomor WhatsApp/HP wajib diisi.',
    'err_failed'       => $lang === 'en' ? 'Failed to process booking. Please try again.' : 'Gagal memproses pesanan. Silakan coba lagi.',

    // Stepper
    'step1_title'      => $lang === 'en' ? 'Guest Details' : 'Detail Tamu',
    'step2_title'      => $lang === 'en' ? 'Promo & Payment' : 'Promo & Pembayaran',
    'step3_title'      => $lang === 'en' ? 'Review & Confirm' : 'Review & Konfirmasi',

    // Step 1: Data Tamu
    'sec_guest'        => $lang === 'en' ? 'Guest Information' : 'Informasi Tamu',
    'sec_guest_sub'    => $lang === 'en' ? 'Please fill in the guest details as shown on ID/Passport.' : 'Silakan isi data tamu sesuai KTP/Paspor.',
    'guest_name'       => $lang === 'en' ? 'Guest Full Name' : 'Nama Lengkap Tamu',
    'guest_name_ph'    => $lang === 'en' ? 'e.g. John Doe' : 'cth. Budi Santoso',
    'guest_phone'      => $lang === 'en' ? 'WhatsApp / Phone Number' : 'Nomor WhatsApp / HP',
    'guest_email'      => $lang === 'en' ? 'Email Address (optional)' : 'Alamat Email (opsional)',
    'guest_request'    => $lang === 'en' ? 'Special Requests (optional)' : 'Permintaan Khusus (opsional)',
    'guest_req_ph'     => $lang === 'en' ? 'e.g. Extra pillow, high floor, non-smoking room...' : 'cth. Bantal tambahan, lantai tinggi, kamar non-smoking...',

    // Step 2: Promo & Pembayaran
    'sec_promo'        => $lang === 'en' ? 'Promo Code' : 'Kode Promo',
    'promo_hint'       => $lang === 'en' ? 'Valid codes: <strong>BEDLYBARU</strong> (-10%), <strong>WEEKEND15</strong> (-15%), <strong>LIBURAN150</strong> (-Rp 150rb), <strong>RESORT20</strong> (-20%).' : 'Kode tersedia: <strong>BEDLYBARU</strong> (-10%), <strong>WEEKEND15</strong> (-15%), <strong>LIBURAN150</strong> (-Rp 150rb), <strong>RESORT20</strong> (-20%).',
    'promo_ph'         => $lang === 'en' ? 'Enter promo code...' : 'Masukkan kode promo...',
    'apply_btn'        => $lang === 'en' ? 'Apply' : 'Terapkan',
    'promo_ok'         => $lang === 'en' ? 'Promo applied! You saved' : 'Kode promo berhasil dipakai! Hemat',
    'promo_invalid'    => $lang === 'en' ? 'Invalid promo code. Try BEDLYBARU, WEEKEND15, LIBURAN150, or RESORT20.' : 'Kode promo tidak valid. Gunakan BEDLYBARU, WEEKEND15, LIBURAN150, atau RESORT20.',
    'sec_payment'      => $lang === 'en' ? 'Payment Method' : 'Metode Pembayaran',
    'sec_payment_sub'  => $lang === 'en' ? 'Select your preferred payment method below.' : 'Pilih metode pembayaran yang kamu inginkan.',
    'pay_va'           => $lang === 'en' ? 'Virtual Account Transfer' : 'Transfer Virtual Account',
    'pay_va_sub'       => 'BCA / Mandiri / BRI',
    'pay_qris'         => 'QRIS',
    'pay_qris_sub'     => 'GoPay / OVO / DANA / ShopeePay',
    'pay_card'         => $lang === 'en' ? 'Credit / Debit Card' : 'Kartu Kredit / Debit',
    'pay_card_sub'     => 'Visa & Mastercard',
    'pay_hotel'        => $lang === 'en' ? 'Pay at Hotel' : 'Bayar di Hotel',
    'pay_hotel_sub'    => $lang === 'en' ? 'Pay upon check-in' : 'Bayar saat check-in',

    // Step 3: Review & Konfirmasi
    'sec_review'       => $lang === 'en' ? 'Review Booking Details' : 'Review Detail Pemesanan',
    'sec_review_sub'   => $lang === 'en' ? 'Please check your information before confirming.' : 'Periksa kembali informasi sebelum konfirmasi.',
    'review_guest_sec' => $lang === 'en' ? 'Guest Information' : 'Informasi Tamu',
    'review_pay_sec'   => $lang === 'en' ? 'Payment & Promo' : 'Pembayaran & Promo',
    'edit_btn'         => $lang === 'en' ? 'Edit' : 'Ubah',
    'review_guest'     => $lang === 'en' ? 'Guest Name' : 'Nama Tamu',
    'review_phone'     => $lang === 'en' ? 'Phone' : 'No. HP',
    'review_email'     => 'Email',
    'review_request'   => $lang === 'en' ? 'Special Request' : 'Permintaan Khusus',
    'review_payment'   => $lang === 'en' ? 'Payment Method' : 'Metode Pembayaran',
    'review_promo'     => $lang === 'en' ? 'Promo Code' : 'Kode Promo',
    'promo_none'       => $lang === 'en' ? 'None' : 'Tidak digunakan',

    // Ringkasan kanan
    'summary_title'    => $lang === 'en' ? 'Booking Summary' : 'Ringkasan Pesanan',
    'room_type'        => $lang === 'en' ? 'Room Type' : 'Tipe Kamar',
    'duration_rooms'   => $lang === 'en' ? 'Duration & Rooms' : 'Durasi & Jumlah',
    'night_unit'       => $lang === 'en' ? 'Night' : 'Malam',
    'nights_unit'      => $lang === 'en' ? 'Nights' : 'Malam',
    'room_unit'        => $lang === 'en' ? 'Room' : 'Kamar',
    'rooms_unit'       => $lang === 'en' ? 'Rooms' : 'Kamar',
    'night_short'      => $lang === 'en' ? 'night' : 'mlm',
    'room_short'       => $lang === 'en' ? 'rm' : 'kmr',
    'promo_disc'       => $lang === 'en' ? 'Promo Discount (BEDLYBARU)' : 'Diskon Promo (BEDLYBARU)',
    'tax_fees'         => $lang === 'en' ? 'Taxes & Service Fees' : 'Pajak & Biaya Layanan',
    'included'         => $lang === 'en' ? 'Included' : 'Termasuk',
    'total_pay'        => $lang === 'en' ? 'Total Payment' : 'Total Pembayaran',

    // Tombol
    'btn_next'         => $lang === 'en' ? 'Continue' : 'Lanjutkan',
    'btn_back'         => $lang === 'en' ? 'Back' : 'Kembali',
    'confirm_btn'      => $lang === 'en' ? 'Confirm & Book Now' : 'Konfirmasi & Pesan Sekarang',
    'secure_note'      => $lang === 'en' ? 'Your booking data is encrypted and protected.' : 'Data pemesananmu aman dan terenkripsi.',
];

// Ambil parameter booking
$hotel_id = (int)($_GET['hotel_id'] ?? $_POST['hotel_id'] ?? 0);
$tipe     = trim($_GET['tipe'] ?? $_POST['tipe'] ?? 'Superior Room (Tanpa Sarapan)');
$harga    = (int)($_GET['harga'] ?? $_POST['harga'] ?? 0);
$checkin  = $_GET['checkin'] ?? $_POST['checkin'] ?? date('Y-m-d');
$checkout = $_GET['checkout'] ?? $_POST['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$kamar    = max(1, (int)($_GET['kamar'] ?? $_POST['kamar'] ?? 1));

// Ambil data hotel dari database
$stmt = mysqli_prepare($koneksi, "SELECT * FROM hotels WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $hotel_id);
mysqli_stmt_execute($stmt);
$hotel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$hotel) {
    header('Location: index.php');
    exit;
}

$base_harga   = (int)$hotel['harga_per_malam'];
$valid_prices = [$base_harga, $base_harga + 250000, $base_harga + 600000];
if (!in_array($harga, $valid_prices, true)) {
    $harga = $base_harga;
}

// Ambil email user login untuk prefill
$uid = (int)$_SESSION['user_id'];
$user_email = '';
$uq = mysqli_prepare($koneksi, "SELECT email FROM users WHERE id = ? LIMIT 1");
if ($uq) {
    mysqli_stmt_bind_param($uq, 'i', $uid);
    mysqli_stmt_execute($uq);
    $urow = mysqli_fetch_assoc(mysqli_stmt_get_result($uq));
    $user_email = $urow['email'] ?? '';
}

// Hitung jumlah malam (minimal 1 malam, aman terhadap input tanggal tidak valid)
try {
    $tgl1 = new DateTime($checkin);
} catch (Exception $e) {
    $checkin = date('Y-m-d');
    $tgl1    = new DateTime($checkin);
}
try {
    $tgl2 = new DateTime($checkout);
} catch (Exception $e) {
    $checkout = date('Y-m-d', strtotime($checkin . ' +1 day'));
    $tgl2     = new DateTime($checkout);
}
if ($tgl2 <= $tgl1) {
    $checkout = date('Y-m-d', strtotime($checkin . ' +1 day'));
    $malam    = 1;
} else {
    $malam = max(1, (int)$tgl1->diff($tgl2)->days);
}

$subtotal    = $harga * $malam * $kamar;
$promo_input = strtoupper(trim($_POST['kode_promo'] ?? $_GET['promo'] ?? ''));
$diskon      = 0;
if ($promo_input === 'BEDLYBARU') {
    $diskon = (int)round($subtotal * 0.10);
} elseif ($promo_input === 'WEEKEND15') {
    $diskon = (int)round($subtotal * 0.15);
} elseif ($promo_input === 'LIBURAN150' && $subtotal >= 1000000) {
    $diskon = 150000;
} elseif ($promo_input === 'RESORT20') {
    $diskon = (int)round($subtotal * 0.20);
}
$total_bayar = max(0, $subtotal - $diskon);

$error             = '';
$nama_tamu         = trim($_POST['nama_tamu'] ?? ($_SESSION['user_nama'] ?? ''));
$no_hp             = trim($_POST['no_hp'] ?? '');
$email_tamu        = trim($_POST['email_tamu'] ?? $user_email);
$permintaan_khusus = trim($_POST['permintaan_khusus'] ?? '');
$metode            = $_POST['metode_pembayaran'] ?? 'Transfer Virtual Account (BCA / Mandiri / BRI)';

// Proses simpan pesanan ke tabel bookings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_pesan'])) {
    ensure_bedly_features_schema($koneksi);
    if ($nama_tamu === '' || $no_hp === '') {
        $error = $t['err_required'];
    } else {
        $kode_booking = 'BDL-' . date('ymd') . strtoupper(substr(uniqid(), -4));
        $promo_save   = $diskon > 0 ? $promo_input : null;
        $is_pay_hotel = ($metode === 'Bayar di Hotel saat Check-in');
        $init_status  = $is_pay_hotel ? 'Terkonfirmasi' : 'Menunggu Pembayaran';

        $ins = mysqli_prepare(
            $koneksi,
            "INSERT INTO bookings (kode_booking, user_id, hotel_id, tipe_kamar, checkin, checkout, jumlah_kamar, nama_tamu, no_hp, kode_promo, diskon, total_harga, metode_pembayaran, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $ins,
            'siisssisssiiss',
            $kode_booking,
            $uid,
            $hotel_id,
            $tipe,
            $checkin,
            $checkout,
            $kamar,
            $nama_tamu,
            $no_hp,
            $promo_save,
            $diskon,
            $total_bayar,
            $metode,
            $init_status
        );

        if (mysqli_stmt_execute($ins)) {
            if ($is_pay_hotel) {
                bedly_send_evoucher_email($koneksi, $kode_booking, $email_tamu, $lang);
                header('Location: pesanan.php?booked=' . urlencode($kode_booking));
            } else {
                header('Location: payment_gateway.php?kode=' . urlencode($kode_booking));
            }
            exit;
        } else {
            $error = $t['err_failed'];
        }
    }
}

$page_title = $t['page_title'];
include 'navbar.php';
?>

<style>
/* ── Stepper Horizontal Rapi & Sejajar Container ── */
.checkout-stepper {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.checkout-stepper .step-item {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    cursor: default;
    flex-shrink: 0;
}
.checkout-stepper .step-item.done {
    cursor: pointer;
}
.checkout-stepper .step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    border: 2px solid var(--bedly-border);
    background: #fff;
    color: #9CA3AF;
    transition: all 0.25s ease;
    flex-shrink: 0;
}
.checkout-stepper .step-item.active .step-circle {
    border-color: var(--bedly-coral);
    background: var(--bedly-coral);
    color: #fff;
    box-shadow: 0 0 0 4px rgba(232, 85, 69, 0.14);
}
.checkout-stepper .step-item.done .step-circle {
    border-color: var(--bedly-coral);
    background: var(--bedly-coral);
    color: #fff;
}
.checkout-stepper .step-label {
    font-size: 0.88rem;
    font-weight: 600;
    color: #9CA3AF;
    transition: color 0.25s ease;
}
.checkout-stepper .step-item.active .step-label,
.checkout-stepper .step-item.done .step-label {
    color: var(--bedly-navy);
}
.checkout-stepper .step-connector {
    flex: 1;
    height: 2px;
    background: var(--bedly-border);
    transition: background 0.25s ease;
    min-width: 24px;
}
.checkout-stepper .step-connector.done {
    background: var(--bedly-coral);
}

/* ── Panel Langkah ── */
.step-panel {
    display: none;
    animation: stepFadeIn 0.25s ease;
}
.step-panel.active {
    display: block;
}
@keyframes stepFadeIn {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Header Ikon Card Netral ── */
.step-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #F3F4F6;
    color: var(--bedly-navy);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}

/* ── Opsi Metode Pembayaran (Selaras Tema) ── */
.pay-option {
    cursor: pointer;
    border: 1px solid var(--bedly-border);
    border-radius: 12px;
    padding: 0.85rem 1rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    background: #fff;
}
.pay-option:hover {
    border-color: #B8C1CC;
    background: #FAFAFA;
}
.pay-option.selected {
    border-color: var(--bedly-coral);
    background: #FFF6F5;
    box-shadow: 0 0 0 1px var(--bedly-coral);
}
.pay-option .pay-icon {
    width: 38px;
    height: 38px;
    border-radius: 9px;
    background: #F3F4F6;
    color: var(--bedly-navy);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
    transition: all 0.2s ease;
}
.pay-option.selected .pay-icon {
    background: rgba(232, 85, 69, 0.12);
    color: var(--bedly-coral);
}
.pay-option input[type="radio"] {
    display: none;
}
.pay-option .pay-check {
    color: var(--bedly-coral);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.pay-option.selected .pay-check {
    opacity: 1;
}

/* ── Tabel Review ── */
.review-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    padding: 0.5rem 0;
    border-bottom: 1px solid #F1F3F5;
    font-size: 0.88rem;
}
.review-row:last-child {
    border-bottom: none;
}
.review-row .review-label {
    color: #6B7280;
    flex-shrink: 0;
}
.review-row .review-value {
    font-weight: 600;
    color: var(--bedly-navy);
    text-align: right;
    word-break: break-word;
}

/* ── Ringkasan Kanan Sticky di Desktop ── */
@media (min-width: 992px) {
    .checkout-summary-sticky {
        position: sticky;
        top: 84px;
    }
}
@media (max-width: 575.98px) {
    .checkout-stepper {
        gap: 0.4rem;
    }
    .checkout-stepper .step-item {
        flex-direction: column;
        gap: 0.35rem;
        text-align: center;
    }
    .checkout-stepper .step-label {
        font-size: 0.72rem;
    }
    .checkout-stepper .step-connector {
        margin-bottom: 1.1rem;
        min-width: 16px;
    }
}
</style>

<main class="container my-4">
    <!-- Breadcrumb & Judul -->
    <div class="mb-3">
        <a href="detail.php?id=<?= $hotel_id ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>&kamar=<?= $kamar ?>"
           class="text-decoration-none small fw-semibold" style="color: var(--bedly-navy);">
            <i class="bi bi-arrow-left me-1"></i><?= $t['back_detail'] ?>
        </a>
        <h1 class="h4 fw-bold mt-2 mb-0" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small">
            <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- ══════════ STEPPER ══════════ -->
    <div class="bg-white border rounded-4 px-3 px-md-4 py-3 mb-4">
        <div class="checkout-stepper">
            <div class="step-item active" data-step="1" onclick="jumpStep(1)">
                <div class="step-circle">1</div>
                <div class="step-label"><?= $t['step1_title'] ?></div>
            </div>
            <div class="step-connector" data-conn="1"></div>
            <div class="step-item" data-step="2" onclick="jumpStep(2)">
                <div class="step-circle">2</div>
                <div class="step-label"><?= $t['step2_title'] ?></div>
            </div>
            <div class="step-connector" data-conn="2"></div>
            <div class="step-item" data-step="3" onclick="jumpStep(3)">
                <div class="step-circle">3</div>
                <div class="step-label"><?= $t['step3_title'] ?></div>
            </div>
        </div>
    </div>

    <form method="POST" action="checkout.php" id="checkoutForm">
        <input type="hidden" name="hotel_id" value="<?= $hotel_id ?>">
        <input type="hidden" name="tipe" value="<?= htmlspecialchars($tipe) ?>">
        <input type="hidden" name="harga" value="<?= $harga ?>">
        <input type="hidden" name="checkin" value="<?= htmlspecialchars($checkin) ?>">
        <input type="hidden" name="checkout" value="<?= htmlspecialchars($checkout) ?>">
        <input type="hidden" name="kamar" value="<?= $kamar ?>">

        <div class="row g-4 align-items-start">
            <!-- ══════════ KOLOM KIRI: ALUR 3 LANGKAH ══════════ -->
            <div class="col-12 col-lg-7">

                <!-- STEP 1: Detail Tamu -->
                <div class="step-panel active" id="step1">
                    <div class="bg-white border rounded-4 p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="step-icon-box">
                                <i class="bi bi-person-vcard"></i>
                            </div>
                            <div>
                                <h2 class="h6 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['sec_guest'] ?></h2>
                                <small class="text-muted"><?= $t['sec_guest_sub'] ?></small>
                            </div>
                        </div>
                        <hr class="mt-0 mb-3">

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold"><?= $t['guest_name'] ?> <span class="text-danger">*</span></label>
                                <input type="text" name="nama_tamu" id="inp_nama" class="form-control"
                                       placeholder="<?= htmlspecialchars($t['guest_name_ph']) ?>"
                                       value="<?= htmlspecialchars($nama_tamu) ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold"><?= $t['guest_phone'] ?> <span class="text-danger">*</span></label>
                                <input type="tel" name="no_hp" id="inp_hp" class="form-control"
                                       placeholder="0812xxxxxxxx" value="<?= htmlspecialchars($no_hp) ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold"><?= $t['guest_email'] ?></label>
                                <input type="email" name="email_tamu" id="inp_email" class="form-control"
                                       placeholder="email@example.com" value="<?= htmlspecialchars($email_tamu) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold"><?= $t['guest_request'] ?></label>
                                <textarea name="permintaan_khusus" id="inp_request" class="form-control" rows="3"
                                          placeholder="<?= htmlspecialchars($t['guest_req_ph']) ?>"><?= htmlspecialchars($permintaan_khusus) ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end pt-3 mt-3 border-top">
                            <button type="button" class="btn btn-coral py-2 px-4 rounded-3" onclick="goStep(2)">
                                <?= $t['btn_next'] ?> <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Promo & Pembayaran -->
                <div class="step-panel" id="step2">
                    <!-- Kode Promo -->
                    <div class="bg-white border rounded-4 p-4 mb-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="step-icon-box">
                                <i class="bi bi-ticket-perforated"></i>
                            </div>
                            <div>
                                <h2 class="h6 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['sec_promo'] ?></h2>
                                <small class="text-muted"><?= $t['promo_hint'] ?></small>
                            </div>
                        </div>

                        <div class="input-group">
                            <input type="text" name="kode_promo" id="inp_promo" class="form-control text-uppercase"
                                   placeholder="<?= htmlspecialchars($t['promo_ph']) ?>" value="<?= htmlspecialchars($promo_input) ?>">
                            <button type="button" id="btnApplyPromo" class="btn btn-coral px-4" onclick="applyPromo()">
                                <?= $t['apply_btn'] ?>
                            </button>
                        </div>
                        <div id="promoFeedback" class="small mt-2">
                            <?php if ($promo_input !== '' && $diskon > 0): ?>
                                <span class="text-success fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i><?= $t['promo_ok'] ?> <?= rupiah($diskon) ?>.
                                </span>
                            <?php elseif ($promo_input !== ''): ?>
                                <span class="text-danger">
                                    <i class="bi bi-x-circle me-1"></i><?= $t['promo_invalid'] ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div class="bg-white border rounded-4 p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="step-icon-box">
                                <i class="bi bi-credit-card"></i>
                            </div>
                            <div>
                                <h2 class="h6 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['sec_payment'] ?></h2>
                                <small class="text-muted"><?= $t['sec_payment_sub'] ?></small>
                            </div>
                        </div>
                        <hr class="mt-0 mb-3">

                        <div class="d-flex flex-column gap-2">
                            <?php
                            $opsi = [
                                ['val' => 'Transfer Virtual Account (BCA / Mandiri / BRI)', 'label' => $t['pay_va'],    'sub' => $t['pay_va_sub'],    'icon' => 'bi-bank'],
                                ['val' => 'QRIS (GoPay / OVO / DANA / ShopeePay)',          'label' => $t['pay_qris'],  'sub' => $t['pay_qris_sub'],  'icon' => 'bi-qr-code-scan'],
                                ['val' => 'Kartu Kredit / Debit Visa & Mastercard',         'label' => $t['pay_card'],  'sub' => $t['pay_card_sub'],  'icon' => 'bi-credit-card-2-front'],
                                ['val' => 'Bayar di Hotel saat Check-in',                   'label' => $t['pay_hotel'], 'sub' => $t['pay_hotel_sub'], 'icon' => 'bi-building-check'],
                            ];
                            foreach ($opsi as $i => $o):
                                $sel = $metode === $o['val'] ? 'selected' : '';
                            ?>
                                <label class="pay-option <?= $sel ?>" id="payopt<?= $i ?>">
                                    <input type="radio" name="metode_pembayaran" value="<?= htmlspecialchars($o['val']) ?>"
                                           <?= $sel ? 'checked' : '' ?> onchange="selectPay(<?= $i ?>)">
                                    <div class="pay-icon">
                                        <i class="bi <?= $o['icon'] ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small" style="color: var(--bedly-navy);"><?= htmlspecialchars($o['label']) ?></div>
                                        <div class="text-muted" style="font-size: 0.78rem;"><?= htmlspecialchars($o['sub']) ?></div>
                                    </div>
                                    <i class="bi bi-check-circle-fill ms-auto fs-5 pay-check"></i>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top">
                            <button type="button" class="btn btn-outline-secondary py-2 px-4 rounded-3" onclick="goStep(1)">
                                <i class="bi bi-arrow-left me-1"></i><?= $t['btn_back'] ?>
                            </button>
                            <button type="button" class="btn btn-coral py-2 px-4 rounded-3" onclick="goStep(3)">
                                <?= $t['btn_next'] ?> <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Review & Konfirmasi -->
                <div class="step-panel" id="step3">
                    <div class="bg-white border rounded-4 p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="step-icon-box">
                                <i class="bi bi-clipboard-check"></i>
                            </div>
                            <div>
                                <h2 class="h6 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['sec_review'] ?></h2>
                                <small class="text-muted"><?= $t['sec_review_sub'] ?></small>
                            </div>
                        </div>
                        <hr class="mt-0 mb-3">

                        <!-- Ringkasan Data Tamu -->
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold" style="color: var(--bedly-navy);"><?= $t['review_guest_sec'] ?></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                        style="color: var(--bedly-coral);" onclick="goStep(1)">
                                    <i class="bi bi-pencil me-1"></i><?= $t['edit_btn'] ?>
                                </button>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_guest'] ?></span>
                                <span class="review-value" id="rv_nama"><?= htmlspecialchars($nama_tamu ?: '-') ?></span>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_phone'] ?></span>
                                <span class="review-value" id="rv_hp"><?= htmlspecialchars($no_hp ?: '-') ?></span>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_email'] ?></span>
                                <span class="review-value" id="rv_email"><?= htmlspecialchars($email_tamu ?: '-') ?></span>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_request'] ?></span>
                                <span class="review-value" id="rv_request"><?= htmlspecialchars($permintaan_khusus ?: '-') ?></span>
                            </div>
                        </div>

                        <!-- Ringkasan Pembayaran & Promo -->
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold" style="color: var(--bedly-navy);"><?= $t['review_pay_sec'] ?></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                        style="color: var(--bedly-coral);" onclick="goStep(2)">
                                    <i class="bi bi-pencil me-1"></i><?= $t['edit_btn'] ?>
                                </button>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_payment'] ?></span>
                                <span class="review-value" id="rv_payment"><?= htmlspecialchars($metode) ?></span>
                            </div>
                            <div class="review-row">
                                <span class="review-label"><?= $t['review_promo'] ?></span>
                                <span class="review-value" id="rv_promo">
                                    <?= $diskon > 0 ? '<span class="text-success">BEDLYBARU (-10%)</span>' : htmlspecialchars($t['promo_none']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="bg-light border rounded-3 px-3 py-2 small text-muted mb-3">
                            <i class="bi bi-lock-fill me-1"></i><?= $t['secure_note'] ?>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                            <button type="button" class="btn btn-outline-secondary py-2 px-4 rounded-3" onclick="goStep(2)">
                                <i class="bi bi-arrow-left me-1"></i><?= $t['btn_back'] ?>
                            </button>
                            <button type="submit" name="konfirmasi_pesan" class="btn btn-coral py-2 px-4 rounded-3">
                                <i class="bi bi-shield-check me-1"></i><?= $t['confirm_btn'] ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══════════ KOLOM KANAN: RINGKASAN PESANAN (SELALU TAMPIL) ══════════ -->
            <div class="col-12 col-lg-5">
                <div class="bg-white border rounded-4 p-4 shadow-sm checkout-summary-sticky">
                    <div class="d-flex gap-3 pb-3 border-bottom">
                        <img src="<?= htmlspecialchars($hotel['gambar']) ?>" alt="<?= htmlspecialchars($hotel['nama_hotel']) ?>"
                             class="rounded-3 object-fit-cover flex-shrink-0" style="width: 92px; height: 92px;">
                        <div>
                            <span class="badge bg-light text-dark border small mb-1"><?= htmlspecialchars($hotel['kota']) ?></span>
                            <h3 class="h6 fw-bold mb-1" style="color: var(--bedly-navy);"><?= htmlspecialchars($hotel['nama_hotel']) ?></h3>
                            <div class="small text-warning">
                                <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$hotel['bintang']) ?>
                            </div>
                        </div>
                    </div>

                    <div class="py-3 border-bottom small">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="text-muted"><?= $t['room_type'] ?></span>
                            <strong class="text-end"><?= htmlspecialchars($tipe) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="text-muted">Check-in</span>
                            <strong class="text-nowrap"><?= date('d M Y', strtotime($checkin)) ?> (14:00)</strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="text-muted">Check-out</span>
                            <strong class="text-nowrap"><?= date('d M Y', strtotime($checkout)) ?> (12:00)</strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted"><?= $t['duration_rooms'] ?></span>
                            <strong class="text-nowrap">
                                <?= $malam ?> <?= $malam > 1 ? $t['nights_unit'] : $t['night_unit'] ?>,
                                <?= $kamar ?> <?= $kamar > 1 ? $t['rooms_unit'] : $t['room_unit'] ?>
                            </strong>
                        </div>
                    </div>

                    <div class="pt-3 small">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="text-muted"><?= rupiah($harga) ?> × <?= $malam ?> <?= $t['night_short'] ?> × <?= $kamar ?> <?= $t['room_short'] ?></span>
                            <span class="text-nowrap"><?= rupiah($subtotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between gap-2 text-success fw-semibold mb-2 <?= $diskon > 0 ? '' : 'd-none' ?>" id="summaryDiscountRow">
                            <span><?= $t['promo_disc'] ?></span>
                            <span class="text-nowrap" id="summaryDiscountAmt">- <?= rupiah($diskon) ?></span>
                        </div>
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="text-muted"><?= $t['tax_fees'] ?></span>
                            <span class="text-success fw-semibold"><?= $t['included'] ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-bold fs-6"><?= $t['total_pay'] ?></span>
                            <span class="fw-bold fs-4 text-nowrap" style="color: var(--bedly-green);" id="summaryTotal"><?= rupiah($total_bayar) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</main>

<?php include 'footer.php'; ?>

<script>
const SUBTOTAL      = <?= (int)$subtotal ?>;
const TXT_PROMO_OK  = <?= json_encode($t['promo_ok']) ?>;
const TXT_PROMO_ERR = <?= json_encode($t['promo_invalid']) ?>;
const TXT_PROMO_NON = <?= json_encode($t['promo_none']) ?>;

let currentStep = 1;

function formatRupiah(num) {
    return 'Rp ' + Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function goStep(step) {
    // Validasi Step 1 sebelum lanjut
    if (step > 1 && currentStep === 1) {
        const nama = document.getElementById('inp_nama');
        const hp   = document.getElementById('inp_hp');
        let valid  = true;

        if (!nama.value.trim()) {
            nama.classList.add('is-invalid');
            nama.focus();
            valid = false;
        } else {
            nama.classList.remove('is-invalid');
        }

        if (!hp.value.trim()) {
            hp.classList.add('is-invalid');
            if (valid) hp.focus();
            valid = false;
        } else {
            hp.classList.remove('is-invalid');
        }

        if (!valid) return;
    }

    // Sinkronkan ringkasan di Step 3
    if (step === 3) {
        document.getElementById('rv_nama').textContent    = document.getElementById('inp_nama').value.trim() || '-';
        document.getElementById('rv_hp').textContent      = document.getElementById('inp_hp').value.trim() || '-';
        document.getElementById('rv_email').textContent   = document.getElementById('inp_email').value.trim() || '-';
        document.getElementById('rv_request').textContent = document.getElementById('inp_request').value.trim() || '-';

        const checkedPay = document.querySelector('input[name="metode_pembayaran"]:checked');
        if (checkedPay) {
            const lbl = checkedPay.closest('.pay-option').querySelector('.fw-semibold');
            document.getElementById('rv_payment').textContent = lbl ? lbl.textContent.trim() : checkedPay.value;
        }

        const promoCode = document.getElementById('inp_promo').value.trim().toUpperCase();
        const rvPromo   = document.getElementById('rv_promo');
        const promoRes  = calcPromo(promoCode);
        if (promoRes.valid && promoRes.diskon > 0) {
            rvPromo.innerHTML = '<span class="text-success">' + promoCode + ' (' + promoRes.label + ')</span>';
        } else {
            rvPromo.textContent = TXT_PROMO_NON;
        }
    }

    currentStep = step;

    // Tampilkan panel step aktif
    document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('step' + step).classList.add('active');

    // Perbarui state stepper
    document.querySelectorAll('.step-item').forEach(el => {
        const s      = parseInt(el.dataset.step, 10);
        const circle = el.querySelector('.step-circle');
        el.classList.remove('active', 'done');

        if (s === step) {
            el.classList.add('active');
            circle.textContent = s;
        } else if (s < step) {
            el.classList.add('done');
            circle.innerHTML = '<i class="bi bi-check-lg"></i>';
        } else {
            circle.textContent = s;
        }
    });

    document.querySelectorAll('.step-connector').forEach(conn => {
        const c = parseInt(conn.dataset.conn, 10);
        conn.classList.toggle('done', c < step);
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function jumpStep(targetStep) {
    if (targetStep < currentStep) {
        goStep(targetStep);
    }
}

function selectPay(idx) {
    document.querySelectorAll('.pay-option').forEach((el, i) => {
        el.classList.toggle('selected', i === idx);
    });
}

function calcPromo(code) {
    if (code === 'BEDLYBARU') {
        return { valid: true, diskon: Math.round(SUBTOTAL * 0.10), label: '-10%' };
    }
    if (code === 'WEEKEND15') {
        return { valid: true, diskon: Math.round(SUBTOTAL * 0.15), label: '-15%' };
    }
    if (code === 'LIBURAN150') {
        if (SUBTOTAL < 1000000) {
            return { valid: false, diskon: 0, msg: 'Kode LIBURAN150 memerlukan minimal transaksi Rp 1.000.000.' };
        }
        return { valid: true, diskon: 150000, label: '-Rp 150.000' };
    }
    if (code === 'RESORT20') {
        return { valid: true, diskon: Math.round(SUBTOTAL * 0.20), label: '-20%' };
    }
    return { valid: false, diskon: 0, msg: TXT_PROMO_ERR };
}

function applyPromo() {
    const promoInput = document.getElementById('inp_promo');
    const code       = promoInput.value.trim().toUpperCase();
    promoInput.value = code;

    const feedback = document.getElementById('promoFeedback');
    const discRow  = document.getElementById('summaryDiscountRow');
    const discAmt  = document.getElementById('summaryDiscountAmt');
    const totalEl  = document.getElementById('summaryTotal');

    if (code === '') {
        feedback.innerHTML = '';
        discRow.classList.add('d-none');
        totalEl.textContent = formatRupiah(SUBTOTAL);
        return;
    }

    const res = calcPromo(code);
    if (res.valid) {
        const total = Math.max(0, SUBTOTAL - res.diskon);
        feedback.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>' + code + ' (' + res.label + ') — ' + TXT_PROMO_OK + ' ' + formatRupiah(res.diskon) + '.</span>';
        discAmt.textContent = '- ' + formatRupiah(res.diskon);
        discRow.classList.remove('d-none');
        totalEl.textContent = formatRupiah(total);
    } else {
        feedback.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>' + (res.msg || TXT_PROMO_ERR) + '</span>';
        discRow.classList.add('d-none');
        totalEl.textContent = formatRupiah(SUBTOTAL);
    }
}

// Hapus status error saat user mengetik
document.querySelectorAll('#inp_nama, #inp_hp').forEach(el => {
    el.addEventListener('input', () => el.classList.remove('is-invalid'));
});

// Cegah Enter pada input promo men-submit seluruh form
document.getElementById('inp_promo').addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        e.preventDefault();
        applyPromo();
    }
});

// Cegah Enter di Step 1 men-submit form sebelum waktunya
document.querySelectorAll('#step1 input').forEach(el => {
    el.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            goStep(2);
        }
    });
});
</script>
