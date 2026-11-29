<?php
require_once __DIR__ . '/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=UTF-8');

$lang = $_SESSION['lang'] ?? 'id';
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
$msg  = trim((string)($data['message'] ?? $_POST['message'] ?? ''));

if ($msg === '') {
    echo json_encode([
        'reply'       => $lang === 'en' ? 'Please type your question first.' : 'Silakan ketik pertanyaanmu terlebih dahulu.',
        'cards'       => [],
        'suggestions' => [],
    ]);
    exit;
}

$q_lower = function_exists('mb_strtolower') ? mb_strtolower($msg, 'UTF-8') : strtolower($msg);

$hasAny = static function (string $haystack, array $needles): bool {
    foreach ($needles as $n) {
        if ($n !== '' && str_contains($haystack, $n)) {
            return true;
        }
    }
    return false;
};

$defaultSuggestions = $lang === 'en'
    ? ['How to book', 'Promo code', 'Payment methods', 'Hotel recommendations', 'My bookings']
    : ['Cara pesan hotel', 'Kode promo', 'Metode pembayaran', 'Rekomendasi hotel', 'Cek pesanan saya'];

$reply       = '';
$cards       = [];
$suggestions = $defaultSuggestions;

// 1. Cek kode booking spesifik (BDL-...)
if (preg_match('/\b(BDL-[A-Z0-9]+)\b/i', $msg, $m)) {
    $kode = strtoupper($m[1]);
    if (!isset($_SESSION['user_id'])) {
        $reply = $lang === 'en'
            ? "To protect your privacy, please log in first to check booking {$kode}."
            : "Demi keamanan data, silakan masuk (login) terlebih dahulu untuk mengecek pesanan {$kode}.";
        $cards[] = [
            'title' => $lang === 'en' ? 'Log in to bedly.' : 'Masuk ke Akun bedly.',
            'sub'   => $lang === 'en' ? 'View your booking details & e-voucher' : 'Lihat detail pesanan & e-voucher kamu',
            'badge' => 'Login',
            'url'   => 'login.php?redirect=' . urlencode('pesanan.php'),
        ];
    } else {
        $uid = (int)$_SESSION['user_id'];
        $st  = mysqli_prepare(
            $koneksi,
            "SELECT b.kode_booking, b.checkin, b.checkout, b.total_harga, b.status, h.nama_hotel
             FROM bookings b
             LEFT JOIN hotels h ON b.hotel_id = h.id
             WHERE b.kode_booking = ? AND b.user_id = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($st, 'si', $kode, $uid);
        mysqli_stmt_execute($st);
        $bk = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if ($bk) {
            $dates = date('d M', strtotime($bk['checkin'])) . ' – ' . date('d M Y', strtotime($bk['checkout']));
            $reply = $lang === 'en'
                ? "Here is the status for booking {$bk['kode_booking']}:"
                : "Berikut informasi pesanan {$bk['kode_booking']}:";
            $cards[] = [
                'title' => ($bk['nama_hotel'] ?? 'Hotel') . ' (' . $bk['kode_booking'] . ')',
                'sub'   => $dates . ' • ' . rupiah($bk['total_harga']),
                'badge' => $bk['status'],
                'url'   => 'pesanan.php',
            ];
        } else {
            $reply = $lang === 'en'
                ? "Booking code {$kode} was not found under your account. Make sure you are logged in with the account used to book."
                : "Kode booking {$kode} tidak ditemukan di akunmu. Pastikan kamu login dengan akun yang dipakai saat memesan.";
            $cards[] = [
                'title' => $lang === 'en' ? 'Open My Bookings' : 'Buka Pesanan Saya',
                'sub'   => $lang === 'en' ? 'Check all your booking history' : 'Lihat semua riwayat pesananmu',
                'badge' => 'E-Voucher',
                'url'   => 'pesanan.php',
            ];
        }
    }
}
// 2. Cek pesanan / e-voucher saya
elseif ($hasAny($q_lower, ['pesanan saya', 'cek pesanan', 'my booking', 'my bookings', 'e-voucher', 'evoucher', 'voucher saya', 'status pesanan', 'riwayat'])) {
    if (!isset($_SESSION['user_id'])) {
        $reply = $lang === 'en'
            ? 'Please log in first to view your bookings and download your e-voucher.'
            : 'Silakan login terlebih dahulu untuk melihat daftar pesanan dan membuka e-voucher kamu.';
        $cards[] = [
            'title' => $lang === 'en' ? 'Log in Now' : 'Masuk Sekarang',
            'sub'   => $lang === 'en' ? 'Access My Bookings & E-Voucher' : 'Akses halaman Pesanan Saya & E-Voucher',
            'badge' => 'Login',
            'url'   => 'login.php?redirect=' . urlencode('pesanan.php'),
        ];
    } else {
        $uid = (int)$_SESSION['user_id'];
        $st  = mysqli_prepare(
            $koneksi,
            "SELECT b.kode_booking, b.checkin, b.checkout, b.total_harga, b.status, h.nama_hotel
             FROM bookings b
             LEFT JOIN hotels h ON b.hotel_id = h.id
             WHERE b.user_id = ?
             ORDER BY b.created_at DESC
             LIMIT 2"
        );
        mysqli_stmt_bind_param($st, 'i', $uid);
        mysqli_stmt_execute($st);
        $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);

        if (!empty($rows)) {
            $reply = $lang === 'en'
                ? 'Here are your latest bookings. Click one to open My Bookings & view your E-Voucher:'
                : 'Ini 2 pesanan terakhirmu. Klik salah satu untuk membuka Pesanan Saya & melihat E-Voucher:';
            foreach ($rows as $r) {
                $dates   = date('d M', strtotime($r['checkin'])) . ' – ' . date('d M Y', strtotime($r['checkout']));
                $cards[] = [
                    'title' => ($r['nama_hotel'] ?? 'Hotel') . ' (' . $r['kode_booking'] . ')',
                    'sub'   => $dates . ' • ' . rupiah($r['total_harga']),
                    'badge' => $r['status'],
                    'url'   => 'pesanan.php',
                ];
            }
        } else {
            $reply = $lang === 'en'
                ? "You don't have any hotel bookings yet. Explore hotels and use code BEDLYBARU for 10% off!"
                : 'Kamu belum memiliki pesanan hotel. Yuk cari hotel impianmu dan pakai kode promo BEDLYBARU untuk diskon 10%!';
            $cards[] = [
                'title' => $lang === 'en' ? 'Explore Hotels' : 'Cari Hotel Sekarang',
                'sub'   => $lang === 'en' ? 'Compare prices & find deals' : 'Bandingkan harga & dapatkan promo terbaik',
                'badge' => 'Explore',
                'url'   => 'index.php',
            ];
        }
    }
}
// 3. Promo & Diskon
elseif ($hasAny($q_lower, ['promo', 'diskon', 'potongan', 'kupon', 'bedlybaru', 'discount', 'coupon', 'hemat'])) {
    $reply = $lang === 'en'
        ? "Use promo code BEDLYBARU on Step 2 (Promo & Payment) during checkout to get an instant 10% discount on your total stay!"
        : "Kamu bisa pakai kode promo BEDLYBARU pada Langkah 2 (Promo & Pembayaran) di halaman checkout untuk langsung mendapatkan potongan harga 10%!";
    $suggestions = $lang === 'en'
        ? ['How to book', 'Payment methods', 'Hotel recommendations']
        : ['Cara pesan hotel', 'Metode pembayaran', 'Rekomendasi hotel'];
}
// 4. Metode Pembayaran
elseif ($hasAny($q_lower, ['bayar', 'pembayaran', 'transfer', 'qris', 'kartu', 'kredit', 'debit', 'virtual account', 'gopay', 'ovo', 'dana', 'shopeepay', 'payment', 'pay at hotel'])) {
    $reply = $lang === 'en'
        ? "bedly. supports 4 payment methods:\n• Virtual Account Transfer (BCA / Mandiri / BRI)\n• QRIS (GoPay / OVO / DANA / ShopeePay)\n• Credit / Debit Card (Visa & Mastercard)\n• Pay at Hotel upon Check-in"
        : "bedly. menyediakan 4 pilihan metode pembayaran:\n• Transfer Virtual Account (BCA / Mandiri / BRI)\n• QRIS (GoPay / OVO / DANA / ShopeePay)\n• Kartu Kredit / Debit (Visa & Mastercard)\n• Bayar di Hotel saat Check-in";
    $suggestions = $lang === 'en'
        ? ['Promo code', 'How to book', 'Check-in & cancellation']
        : ['Kode promo', 'Cara pesan hotel', 'Jam check-in & batal'];
}
// 5. Cara Pesan
elseif ($hasAny($q_lower, ['cara pesan', 'cara booking', 'how to book', 'pesan hotel', 'langkah', 'checkout', 'alur'])) {
    $reply = $lang === 'en'
        ? "Booking a hotel on bedly. is easy:\n1. Search by destination & dates on the Home page.\n2. Open a hotel and choose your room type.\n3. Complete the 3-step checkout (Guest Details → Promo & Payment → Review & Confirm).\n4. View & print your E-Voucher in My Bookings!"
        : "Cara pesan hotel di bedly. gampang banget:\n1. Cari kota tujuan & tanggal menginap di Beranda.\n2. Buka detail hotel lalu pilih tipe kamar.\n3. Lengkapi checkout 3 langkah (Detail Tamu → Promo & Pembayaran → Review & Konfirmasi).\n4. E-Voucher langsung tersedia di menu Pesanan Saya!";
    $suggestions = $lang === 'en'
        ? ['Promo code', 'Payment methods', 'Hotel recommendations']
        : ['Kode promo', 'Metode pembayaran', 'Rekomendasi hotel'];
}
// 6. Jam Check-in, Check-out, & Pembatalan
elseif ($hasAny($q_lower, ['check-in', 'checkin', 'check-out', 'checkout', 'jam', 'batal', 'cancel', 'refund', 'reschedule', 'ubah jadwal'])) {
    $reply = $lang === 'en'
        ? "Standard policy across partner hotels:\n• Check-in: from 14:00\n• Check-out: before 12:00\n• Most rooms include Free Cancellation & Instant Confirmation.\nFor schedule changes or cancellations, contact our team with your BDL booking code."
        : "Ketentuan standar hotel di bedly.:\n• Check-in: mulai pukul 14:00\n• Check-out: sebelum pukul 12:00\n• Sebagian besar kamar sudah dilengkapi Bebas Pembatalan & Konfirmasi Instan.\nUntuk perubahan jadwal atau pembatalan, siapkan kode booking BDL kamu dan hubungi tim bantuan kami.";
    $suggestions = $lang === 'en'
        ? ['Contact support', 'My bookings', 'How to book']
        : ['Hubungi CS', 'Cek pesanan saya', 'Cara pesan hotel'];
}
// 7. Akun, Password, Favorit
elseif ($hasAny($q_lower, ['akun', 'login', 'masuk', 'daftar', 'register', 'sandi', 'password', 'favorit', 'favorite', 'simpan', 'account'])) {
    $reply = $lang === 'en'
        ? "Need help with your account?\n• Log in / Register to sync favorite hotels & view bookings.\n• Change your password anytime via the Account menu → Change Password."
        : "Butuh bantuan soal akun?\n• Masuk / Daftar agar hotel favorit tersimpan & pesanan tercatat.\n• Untuk mengganti kata sandi, buka menu Akun di pojok kanan atas → Ganti Kata Sandi.";
    $cards[] = [
        'title' => isset($_SESSION['user_id']) ? ($lang === 'en' ? 'Change Password' : 'Ganti Kata Sandi') : ($lang === 'en' ? 'Log in / Sign up' : 'Masuk / Daftar Akun'),
        'sub'   => isset($_SESSION['user_id']) ? ($lang === 'en' ? 'Update your account password' : 'Perbarui kata sandi akunmu') : ($lang === 'en' ? 'Access all bedly. features' : 'Akses penuh fitur pemesanan bedly.'),
        'badge' => $lang === 'en' ? 'Account' : 'Akun',
        'url'   => isset($_SESSION['user_id']) ? 'ganti.php' : 'login.php',
    ];
}
// 8. Rekomendasi / Cari Hotel (berdasarkan kota atau harga dari DB)
elseif ($hasAny($q_lower, ['hotel', 'rekomendasi', 'recommend', 'murah', 'cheap', 'termurah', 'terbaik', 'best', 'menginap', 'cari', 'bali', 'jakarta', 'bandung', 'yogyakarta', 'jogja', 'surabaya', 'lombok', 'semarang', 'medan', 'malang'])) {
    $matchedCity = '';
    $cityRes     = mysqli_query($koneksi, "SELECT DISTINCT kota FROM hotels");
    if ($cityRes) {
        while ($cr = mysqli_fetch_assoc($cityRes)) {
            $cityLower = strtolower($cr['kota']);
            if ($cityLower !== '' && str_contains($q_lower, $cityLower)) {
                $matchedCity = $cr['kota'];
                break;
            }
        }
    }
    if ($matchedCity === '' && str_contains($q_lower, 'jogja')) {
        $matchedCity = 'Yogyakarta';
    }

    if ($matchedCity !== '') {
        $like = "%{$matchedCity}%";
        $st   = mysqli_prepare($koneksi, "SELECT id, nama_hotel, kota, rating, bintang, harga_per_malam FROM hotels WHERE kota LIKE ? ORDER BY rating DESC, harga_per_malam ASC LIMIT 3");
        mysqli_stmt_bind_param($st, 's', $like);
        mysqli_stmt_execute($st);
        $hotelRows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
        $reply = $lang === 'en'
            ? "Here are top hotel recommendations in {$matchedCity}:"
            : "Berikut rekomendasi hotel pilihan di {$matchedCity}:";
    } elseif ($hasAny($q_lower, ['murah', 'termurah', 'cheap', 'budget', 'hemat'])) {
        $qRes      = mysqli_query($koneksi, "SELECT id, nama_hotel, kota, rating, bintang, harga_per_malam FROM hotels ORDER BY harga_per_malam ASC LIMIT 3");
        $hotelRows = $qRes ? mysqli_fetch_all($qRes, MYSQLI_ASSOC) : [];
        $reply = $lang === 'en'
            ? 'Here are the most affordable hotel deals right now:'
            : 'Ini pilihan hotel dengan harga paling terjangkau saat ini:';
    } else {
        $qRes      = mysqli_query($koneksi, "SELECT id, nama_hotel, kota, rating, bintang, harga_per_malam FROM hotels ORDER BY rating DESC, harga_per_malam ASC LIMIT 3");
        $hotelRows = $qRes ? mysqli_fetch_all($qRes, MYSQLI_ASSOC) : [];
        $reply = $lang === 'en'
            ? 'Here are our top-rated hotel recommendations for your stay:'
            : 'Ini rekomendasi hotel dengan rating terbaik untuk menginap:';
    }

    foreach ($hotelRows as $hr) {
        $cards[] = [
            'title' => $hr['nama_hotel'],
            'sub'   => $hr['kota'] . ' • ★ ' . number_format((float)$hr['rating'], 1) . ' • ' . rupiah($hr['harga_per_malam']) . ($lang === 'en' ? '/night' : '/malam'),
            'badge' => (int)$hr['bintang'] . '★',
            'url'   => 'detail.php?id=' . (int)$hr['id'],
        ];
    }

    if (empty($cards)) {
        $reply = $lang === 'en'
            ? 'No matching hotels were found right now. Try browsing all available hotels on the Home page.'
            : 'Belum ada hotel yang cocok saat ini. Coba lihat semua daftar hotel di halaman Beranda.';
    }
}
// 9. Hubungi CS / Bantuan Lanjutan
elseif ($hasAny($q_lower, ['customer service', 'admin', 'hubungi', 'kontak', 'contact', 'operator', 'human', 'whatsapp', 'email', 'komplain', 'keluhan']) || preg_match('/\b(cs|wa)\b/i', $q_lower)) {
    $reply = $lang === 'en'
        ? "Need to talk with our Customer Care team?\n• Email: support@bedly.id\n• WhatsApp Care: +62 811-2233-4455 (24/7)\nPlease include your BDL booking code for faster assistance."
        : "Perlu terhubung dengan tim Customer Care bedly.?\n• Email: support@bedly.id\n• WhatsApp Care: 0811-2233-4455 (Aktif 24 Jam)\nSertakan kode booking BDL agar tim kami bisa membantu lebih cepat.";
}
// 10. Sapaan / Terima Kasih
elseif ($hasAny($q_lower, ['halo', 'hello', 'pagi', 'siang', 'sore', 'malam', 'makasih', 'terima kasih', 'thanks', 'thank you']) || preg_match('/\b(hi|hai)\b/i', $q_lower)) {
    $isThanks = $hasAny($q_lower, ['makasih', 'terima kasih', 'thanks', 'thank you']);
    if ($isThanks) {
        $reply = $lang === 'en'
            ? "You're welcome! Let me know anytime if you need help with hotels, promos, or bookings."
            : "Sama-sama! Kabari lagi ya kalau butuh bantuan seputar hotel, promo, atau pesananmu.";
    } else {
        $reply = $lang === 'en'
            ? 'Hello! Welcome to bedly. Help Assistant. How can I help you today?'
            : 'Halo! Selamat datang di Asisten Bantuan bedly. Ada yang bisa dibantu hari ini?';
    }
}
// 11. Fallback
else {
    $reply = $lang === 'en'
        ? "Sorry, I didn't quite catch that. Try choosing one of the help topics below, typing a city name (e.g. Bali), or entering your booking code (e.g. BDL-...)."
        : "Maaf, saya belum menangkap maksudmu. Coba pilih topik cepat di bawah, ketik nama kota (misal: Bali), atau masukkan kode booking kamu (misal: BDL-...).";
}

echo json_encode([
    'reply'       => $reply,
    'cards'       => $cards,
    'suggestions' => $suggestions,
]);
