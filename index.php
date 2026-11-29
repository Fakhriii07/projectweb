<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

// Kamus lengkap ID / EN untuk index.php
$t = [
    'page_title'     => $lang === 'en' ? 'bedly. – Compare Hotel Prices from Top Sites' : 'bedly. – Bandingkan Harga Hotel dari Berbagai Situs',
    'hero_title'     => $lang === 'en' ? 'Save up to 40% on your next hotel stay' : 'Hemat hingga 40% untuk menginap di hotel berikutnya',
    'hero_sub'       => $lang === 'en' ? 'We compare hotel prices from top booking sites in one place.' : 'Kami membandingkan harga hotel dari berbagai situs pemesanan dalam satu pencarian.',
    'dest_lbl'       => $lang === 'en' ? 'Destination' : 'Tujuan',
    'dest_ph'        => $lang === 'en' ? 'Where to? (Bali, Jakarta...)' : 'Mau ke mana? (Bali, Jakarta...)',
    'guests_rooms'   => $lang === 'en' ? 'Guests & rooms' : 'Tamu & kamar',
    'guest_unit'     => $lang === 'en' ? 'Guest' : 'Tamu',
    'guests_unit'    => $lang === 'en' ? 'Guests' : 'Tamu',
    'room_unit'      => $lang === 'en' ? 'Rm' : 'Kmr',
    'search_btn'     => $lang === 'en' ? 'Search' : 'Cari',
    'promo_lbl'      => $lang === 'en' ? 'Instant promo:' : 'Promo langsung:',

    // Filter bar
    'sort_rec'       => $lang === 'en' ? 'Sort: Our recommendations' : 'Urutkan: Rekomendasi kami',
    'sort_low'       => $lang === 'en' ? 'Price: Lowest first' : 'Harga: Termurah dulu',
    'sort_high'      => $lang === 'en' ? 'Price: Highest first' : 'Harga: Tertinggi dulu',
    'sort_rating'    => $lang === 'en' ? 'Rating: Highest' : 'Rating: Tertinggi',
    'price_lbl'      => $lang === 'en' ? 'Price per night' : 'Harga per malam',
    'max_prefix'     => $lang === 'en' ? 'Max.' : 'Maks.',
    'star_lbl'       => $lang === 'en' ? 'Hotel class (Stars)' : 'Kelas hotel (Bintang)',
    'star_unit'      => $lang === 'en' ? 'Stars' : 'Bintang',

    // Hasil pencarian
    'found'          => $lang === 'en' ? 'properties found' : 'akomodasi ditemukan',
    'in_word'        => $lang === 'en' ? 'in' : 'di',
    'all_indonesia'  => $lang === 'en' ? 'across Indonesia' : 'di seluruh Indonesia',
    'empty_title'    => $lang === 'en' ? 'No properties found' : 'Akomodasi tidak ditemukan',
    'empty_sub'      => $lang === 'en' ? 'Try changing your destination, price range, or star filter.' : 'Coba ubah kota tujuan, rentang harga, atau filter bintang.',
    'show_all'       => $lang === 'en' ? 'Show All Hotels' : 'Tampilkan Semua Hotel',

    // Kartu hotel & Deal box
    'fav_remove'     => $lang === 'en' ? 'Remove from Favorites' : 'Hapus Favorit',
    'fav_add'        => $lang === 'en' ? 'Save to Favorites' : 'Simpan Favorit',
    'reviews'        => $lang === 'en' ? 'reviews' : 'ulasan',
    'detail_btn'     => $lang === 'en' ? 'Quick room preview' : 'Pratinjau kamar',
    'cheapest_badge' => $lang === 'en' ? 'Our lowest price' : 'Harga termurah kami',
    'free_cancel'    => $lang === 'en' ? 'Free cancellation' : 'Bebas batal',
    'per_night'      => $lang === 'en' ? 'per night' : 'per malam',
    'inc_tax'        => $lang === 'en' ? 'Includes taxes' : 'Termasuk pajak',
    'view_deal'      => $lang === 'en' ? 'View Hotel & Rooms' : 'Lihat Hotel & Kamar',

    // Panel detail & paket kamar
    'tab_rooms'      => $lang === 'en' ? 'Compare Prices & Rooms' : 'Bandingkan Harga & Kamar',
    'tab_info'       => $lang === 'en' ? 'Info & Amenities' : 'Info & Fasilitas',
    'tab_reviews'    => $lang === 'en' ? 'Guest Reviews' : 'Ulasan Tamu',
    'room_sup'       => $lang === 'en' ? 'Superior Room (Room Only)' : 'Superior Room (Tanpa Sarapan)',
    'room_dlx'       => $lang === 'en' ? 'Deluxe Room + Breakfast for 2' : 'Deluxe Room + Sarapan 2 Orang',
    'room_exe'       => $lang === 'en' ? 'Executive Suite + Late Checkout' : 'Executive Suite + Late Checkout',
    'badge_cheapest' => $lang === 'en' ? 'Cheapest' : 'Termurah',
    'badge_popular'  => $lang === 'en' ? 'Best Seller' : 'Terlaris',
    'badge_luxury'   => $lang === 'en' ? 'Luxury' : 'Mewah',
    'room_perks'     => $lang === 'en' ? 'Free cancellation | Instant confirmation' : 'Pembatalan gratis | Konfirmasi instan',
    'select_deal'    => $lang === 'en' ? 'View Details' : 'Lihat Detail',
    'other_site'     => $lang === 'en' ? 'Other site comparison for standard room:' : 'Perbandingan situs lain untuk kamar standar:',
    'based_on'       => $lang === 'en' ? 'From' : 'Dari',
    'review_1_pre'   => $lang === 'en' ? 'Clean rooms, strategic location in' : 'Kamarnya bersih, lokasi strategis di',
    'review_1_post'  => $lang === 'en' ? ', fast check-in process.' : ', proses check-in cepat.',
    'review_2'       => $lang === 'en' ? 'Accurate price comparison and got the lowest deal directly through bedly.' : 'Perbandingan harganya akurat dan langsung dapat penawaran termurah lewat bedly.',
];

// Terjemahan otomatis untuk nama fasilitas umum dari database saat mode EN
$fasilitas_en = [
    'Kolam Renang'         => 'Swimming Pool',
    'WiFi Gratis'          => 'Free WiFi',
    'Sarapan'              => 'Breakfast',
    'Sarapan Gratis'       => 'Free Breakfast',
    'Parkir Gratis'        => 'Free Parking',
    'Restoran'             => 'Restaurant',
    'Pusat Kebugaran'      => 'Fitness Center',
    'Akses Pantai'         => 'Beach Access',
    'Pantai Pribadi'       => 'Private Beach',
    'Resepsionis 24 Jam'   => '24-Hour Front Desk',
    'Antar-Jemput Bandara' => 'Airport Shuttle',
    'Ruang Meeting'        => 'Meeting Room',
    'Layanan Kamar'        => 'Room Service',
];

$page_title = $t['page_title'];
include 'navbar.php';

// Parameter pencarian & filter
$q         = trim($_GET['q'] ?? '');
$checkin   = $_GET['checkin'] ?? date('Y-m-d');
$checkout  = $_GET['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$tamu      = max(1, (int)($_GET['tamu'] ?? 2));
$kamar     = max(1, (int)($_GET['kamar'] ?? 1));
$bintang   = (int)($_GET['bintang'] ?? 0);
$max_harga = (int)($_GET['max_harga'] ?? 0);
$sort      = $_GET['sort'] ?? 'rekomendasi';

// Daftar kota autocomplete
$kota_res = mysqli_query($koneksi, "SELECT DISTINCT kota FROM hotels ORDER BY kota ASC");
$daftar_kota = [];
while ($rk = mysqli_fetch_assoc($kota_res)) {
    $daftar_kota[] = $rk['kota'];
}

// Daftar ID favorit
$fav_ids = [];
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $fq = mysqli_query($koneksi, "SELECT hotel_id FROM favorites WHERE user_id = $uid");
    while ($fr = mysqli_fetch_assoc($fq)) {
        $fav_ids[] = (int)$fr['hotel_id'];
    }
} else {
    $fav_ids = $_SESSION['guest_favorites'] ?? [];
}

// Query filter aman (Prepared Statement)
$where = [];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(nama_hotel LIKE ? OR kota LIKE ? OR alamat LIKE ?)";
    $like = "%{$q}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($bintang >= 3 && $bintang <= 5) {
    $where[] = "bintang = ?";
    $params[] = $bintang;
    $types .= 'i';
}
if ($max_harga > 0) {
    $where[] = "harga_per_malam <= ?";
    $params[] = $max_harga;
    $types .= 'i';
}

$sql = "SELECT * FROM hotels";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

switch ($sort) {
    case 'termurah':
        $sql .= " ORDER BY harga_per_malam ASC";
        break;
    case 'termahal':
        $sql .= " ORDER BY harga_per_malam DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY rating DESC, jumlah_ulasan DESC";
        break;
    default:
        $sql .= " ORDER BY rating DESC, harga_per_malam ASC";
        break;
}

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$hotels = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!-- HERO PUTIH BERSIH + SEARCH BAR MELAYANG -->
<section class="trivago-hero pt-4 pb-3">
    <div class="container">
        <div class="mb-3">
            <h1 class="fw-bold fs-3 fs-md-2 mb-1" style="color: var(--bedly-navy);">
                <?= $t['hero_title'] ?>
            </h1>
            <p class="text-muted mb-0 small fs-6"><?= $t['hero_sub'] ?></p>
        </div>

        <form method="GET" action="index.php" class="trivago-search-bar p-2 p-lg-1">
            <div class="row g-0 align-items-center">
                <!-- Segmen Tujuan -->
                <div class="col-12 col-lg-4 search-segment search-divider">
                    <label for="inputDest"><i class="bi bi-search me-1"></i><?= $t['dest_lbl'] ?></label>
                    <input id="inputDest" type="text" name="q" list="kotaList" class="form-control"
                           placeholder="<?= $t['dest_ph'] ?>" value="<?= htmlspecialchars($q) ?>">
                    <datalist id="kotaList">
                        <?php foreach ($daftar_kota as $dk): ?>
                            <option value="<?= htmlspecialchars($dk) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <!-- Segmen Check-in -->
                <div class="col-6 col-lg-2 search-segment search-divider">
                    <label for="inputIn"><i class="bi bi-calendar-event me-1"></i>Check-in</label>
                    <input id="inputIn" type="date" name="checkin" class="form-control"
                           value="<?= htmlspecialchars($checkin) ?>" min="<?= date('Y-m-d') ?>">
                </div>

                <!-- Segmen Check-out -->
                <div class="col-6 col-lg-2 search-segment search-divider">
                    <label for="inputOut"><i class="bi bi-calendar-check me-1"></i>Check-out</label>
                    <input id="inputOut" type="date" name="checkout" class="form-control"
                           value="<?= htmlspecialchars($checkout) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>

                <!-- Segmen Tamu & Kamar -->
                <div class="col-12 col-lg-2 search-segment">
                    <label><i class="bi bi-people me-1"></i><?= $t['guests_rooms'] ?></label>
                    <div class="d-flex gap-2">
                        <select name="tamu" class="form-select form-select-sm">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?= $i ?>" <?= $tamu === $i ? 'selected' : '' ?>>
                                    <?= $i ?> <?= $i > 1 ? $t['guests_unit'] : $t['guest_unit'] ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <select name="kamar" class="form-select form-select-sm">
                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                <option value="<?= $i ?>" <?= $kamar === $i ? 'selected' : '' ?>>
                                    <?= $i ?> <?= $t['room_unit'] ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <!-- Tombol Cari -->
                <div class="col-12 col-lg-2 p-2">
                    <button type="submit" class="btn btn-coral w-100 py-2 py-lg-3 rounded-3 fs-6">
                        <?= $t['search_btn'] ?>
                    </button>
                </div>
            </div>

            <?php if ($bintang): ?><input type="hidden" name="bintang" value="<?= $bintang ?>"><?php endif; ?>
            <?php if ($max_harga): ?><input type="hidden" name="max_harga" value="<?= $max_harga ?>"><?php endif; ?>
            <?php if ($sort !== 'rekomendasi'): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>
        </form>

        <!-- Baris Mitra Situs Perbandingan (Logo Only) -->
        <?php
        // Tempelkan link/URL gambar logo masing-masing mitra di kolom 'logo' di bawah ini:
        $mitra_logos = [
            ['nama' => 'Booking.com', 'logo' => 'https://upload.wikimedia.org/wikipedia/commons/e/e3/Booking.com_logo2.png?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original'],
            ['nama' => 'Trivago',     'logo' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b9/Trivago_logo_2023.svg/960px-Trivago_logo_2023.svg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=thumbnail'],
            ['nama' => 'Agoda',       'logo' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a4/Agoda_logo_2019.svg/3840px-Agoda_logo_2019.svg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=thumbnail'],
            ['nama' => 'tiket.com',   'logo' => 'https://upload.wikimedia.org/wikipedia/commons/4/4d/Tiket.com_logo.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original'],
            ['nama' => 'Expedia',     'logo' => 'https://upload.wikimedia.org/wikipedia/commons/3/3b/Expedia_Logo_2023.svg?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original'],
            ['nama' => 'Trip.com',    'logo' => 'https://upload.wikimedia.org/wikipedia/commons/f/f2/Trip-logo-h-default-lg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=originals'],
        ];
        ?>
        <div class="partner-strip mt-3 pt-1">
            <?php foreach ($mitra_logos as $m): ?>
                <?php if ($m['logo'] !== ''): ?>
                    <span class="partner-logo-slot" title="<?= htmlspecialchars($m['nama']) ?>">
                        <img src="<?= htmlspecialchars($m['logo']) ?>"
                             alt="<?= htmlspecialchars($m['nama']) ?>"
                             class="partner-logo-img">
                    </span>
                <?php else: ?>
                    <span class="partner-logo-placeholder" title="<?= htmlspecialchars($m['nama']) ?>">
                        <i class="bi bi-image"></i>
                        <span><?= htmlspecialchars($m['nama']) ?></span>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
            <span class="small text-muted ms-auto d-none d-md-inline">
                <?= $t['promo_lbl'] ?> <strong class="text-danger">BEDLYBARU</strong> (-10%)
            </span>
        </div>
    </div>
</section>

<!-- STICKY FILTER BAR BERBENTUK PIL -->
<section class="filter-bar-sticky py-2">
    <div class="container">
        <form method="GET" action="index.php" class="filter-scroll align-items-center py-1">
            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
            <input type="hidden" name="checkin" value="<?= htmlspecialchars($checkin) ?>">
            <input type="hidden" name="checkout" value="<?= htmlspecialchars($checkout) ?>">
            <input type="hidden" name="tamu" value="<?= $tamu ?>">
            <input type="hidden" name="kamar" value="<?= $kamar ?>">

            <select name="sort" class="filter-pill" onchange="this.form.submit()">
                <option value="rekomendasi" <?= $sort === 'rekomendasi' ? 'selected' : '' ?>><?= $t['sort_rec'] ?></option>
                <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>><?= $t['sort_low'] ?></option>
                <option value="termahal" <?= $sort === 'termahal' ? 'selected' : '' ?>><?= $t['sort_high'] ?></option>
                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>><?= $t['sort_rating'] ?></option>
            </select>

            <select name="max_harga" class="filter-pill" onchange="this.form.submit()">
                <option value="0"><?= $t['price_lbl'] ?></option>
                <option value="750000" <?= $max_harga === 750000 ? 'selected' : '' ?>><?= $t['max_prefix'] ?> Rp 750.000</option>
                <option value="1500000" <?= $max_harga === 1500000 ? 'selected' : '' ?>><?= $t['max_prefix'] ?> Rp 1.500.000</option>
                <option value="2500000" <?= $max_harga === 2500000 ? 'selected' : '' ?>><?= $t['max_prefix'] ?> Rp 2.500.000</option>
            </select>

            <select name="bintang" class="filter-pill" onchange="this.form.submit()">
                <option value="0"><?= $t['star_lbl'] ?></option>
                <option value="5" <?= $bintang === 5 ? 'selected' : '' ?>>★★★★★ <?= $lang === 'en' ? '5 ' . $t['star_unit'] : $t['star_unit'] . ' 5' ?></option>
                <option value="4" <?= $bintang === 4 ? 'selected' : '' ?>>★★★★ <?= $lang === 'en' ? '4 ' . $t['star_unit'] : $t['star_unit'] . ' 4' ?></option>
                <option value="3" <?= $bintang === 3 ? 'selected' : '' ?>>★★★ <?= $lang === 'en' ? '3 ' . $t['star_unit'] : $t['star_unit'] . ' 3' ?></option>
            </select>

            <?php foreach (['Bali', 'Jakarta', 'Yogyakarta', 'Bandung', 'Surabaya'] as $pop): ?>
                <a href="index.php?q=<?= urlencode($pop) ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>"
                   class="btn btn-sm rounded-pill flex-shrink-0 <?= strtolower($q) === strtolower($pop) ? 'btn-navy' : 'filter-pill' ?>">
                    <?= $pop ?>
                </a>
            <?php endforeach; ?>

            <?php if ($q !== '' || $bintang > 0 || $max_harga > 0 || $sort !== 'rekomendasi'): ?>
                <a href="index.php" class="btn btn-sm btn-outline-danger rounded-pill flex-shrink-0">
                    <i class="bi bi-x-lg me-1"></i>Reset
                </a>
            <?php endif; ?>
        </form>
    </div>
</section>

<!-- DAFTAR HASIL PERBANDINGAN HOTEL -->
<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="small text-muted">
            <strong class="text-dark fs-6"><?= count($hotels) ?> <?= $t['found'] ?></strong>
            <?= $q !== '' ? $t['in_word'] . ' <strong>' . htmlspecialchars($q) . '</strong>' : $t['all_indonesia'] ?>
            | <?= date('d M', strtotime($checkin)) ?> – <?= date('d M Y', strtotime($checkout)) ?>
        </div>
    </div>

    <?php if (empty($hotels)): ?>
        <div class="text-center bg-white rounded-4 p-5 border">
            <i class="bi bi-building-slash fs-1 text-muted"></i>
            <h2 class="h5 fw-bold mt-3"><?= $t['empty_title'] ?></h2>
            <p class="text-muted small mb-3"><?= $t['empty_sub'] ?></p>
            <a href="index.php" class="btn btn-coral rounded-pill px-4"><?= $t['show_all'] ?></a>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($hotels as $h):
                $harga = (int)$h['harga_per_malam'];
                $diskon_persen = $h['harga_asli'] > $harga
                    ? round((($h['harga_asli'] - $harga) / $h['harga_asli']) * 100)
                    : 0;
                $fasilitas_arr = array_filter(array_map('trim', explode(',', $h['fasilitas'])));
                $is_fav = in_array((int)$h['id'], $fav_ids);

                $harga_agoda     = $harga + 95000;
                $harga_traveloka = $harga + 145000;
                $harga_booking   = $harga + 190000;

                $paket_kamar = [
                    ['nama' => $t['room_sup'], 'harga' => $harga, 'situs' => 'bedly. Direct', 'badge' => $t['badge_cheapest']],
                    ['nama' => $t['room_dlx'], 'harga' => $harga + 250000, 'situs' => 'Traveloka', 'badge' => $t['badge_popular']],
                    ['nama' => $t['room_exe'], 'harga' => $harga + 600000, 'situs' => 'Booking.com', 'badge' => $t['badge_luxury']],
                ];

                $rating_text = $h['rating'] >= 9.0 ? ($lang === 'en' ? 'Excellent' : 'Luar Biasa') : ($lang === 'en' ? 'Very Good' : 'Sangat Bagus');
                $detail_url  = "detail.php?id={$h['id']}&checkin=" . urlencode($checkin) . "&checkout=" . urlencode($checkout) . "&tamu={$tamu}&kamar={$kamar}";
            ?>
            <article class="trivago-card">
                <div class="row g-0">
                    <!-- KOLOM 1: FOTO HOTEL (Klik ke detail.php) -->
                    <div class="col-12 col-md-4 col-lg-3">
                        <div class="hotel-img-wrap">
                            <a href="<?= $detail_url ?>" class="d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($h['gambar']) ?>" alt="<?= htmlspecialchars($h['nama_hotel']) ?>" loading="lazy">
                            </a>
                            <?php if ($diskon_persen > 0): ?>
                                <span class="badge bg-danger position-absolute top-0 start-0 m-2 px-2 py-1">
                                    -<?= $diskon_persen ?>%
                                </span>
                            <?php endif; ?>
                            <a href="favorit.php?toggle=<?= $h['id'] ?>&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                               class="btn btn-light btn-sm rounded-circle position-absolute top-0 end-0 m-2 shadow-sm"
                               title="<?= $is_fav ? $t['fav_remove'] : $t['fav_add'] ?>">
                                <i class="bi <?= $is_fav ? 'bi-heart-fill text-danger' : 'bi-heart text-dark' ?>"></i>
                            </a>
                        </div>
                    </div>

                    <!-- KOLOM 2: DETAIL HOTEL & RINGKASAN PERBANDINGAN -->
                    <div class="col-12 col-md-5 col-lg-5 p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="text-warning" style="font-size: 0.78rem;">
                                    <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$h['bintang']) ?>
                                </span>
                                <span class="small text-muted">Hotel | <?= htmlspecialchars($h['kota']) ?></span>
                            </div>

                            <h2 class="h5 fw-bold mb-1">
                                <a href="<?= $detail_url ?>" class="text-decoration-none" style="color: #0A1121;">
                                    <?= htmlspecialchars($h['nama_hotel']) ?>
                                </a>
                            </h2>

                            <p class="small text-muted mb-2">
                                <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($h['alamat']) ?>
                            </p>

                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="rating-pill"><?= number_format($h['rating'], 1) ?></span>
                                <span class="small fw-bold"><?= $rating_text ?></span>
                                <span class="small text-muted">(<?= number_format($h['jumlah_ulasan'], 0, ',', '.') ?> <?= $t['reviews'] ?>)</span>
                            </div>

                            <!-- Fasilitas ringkas -->
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <?php foreach (array_slice($fasilitas_arr, 0, 3) as $fas):
                                    $fas_tampil = ($lang === 'en' && isset($fasilitas_en[$fas])) ? $fasilitas_en[$fas] : $fas;
                                ?>
                                    <span class="badge bg-light text-secondary border fw-normal">
                                        <?= htmlspecialchars($fas_tampil) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Cuplikan Perbandingan Situs Lain -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                            <div class="d-flex gap-2 flex-wrap">
                                <div class="mini-compare-box">
                                    <span class="text-muted">Agoda</span>
                                    <strong class="ms-1"><?= rupiah($harga_agoda) ?></strong>
                                </div>
                                <div class="mini-compare-box">
                                    <span class="text-muted">Traveloka</span>
                                    <strong class="ms-1"><?= rupiah($harga_traveloka) ?></strong>
                                </div>
                            </div>
                            <button class="btn btn-link btn-sm text-decoration-none fw-bold p-0" style="color: var(--bedly-navy);"
                                    type="button" data-bs-toggle="collapse" data-bs-target="#detail-<?= $h['id'] ?>">
                                <?= $t['detail_btn'] ?> <i class="bi bi-chevron-down"></i>
                            </button>
                        </div>
                    </div>

                    <!-- KOLOM 3: KOTAK DEAL UTAMA (Klik ke detail.php) -->
                    <div class="col-12 col-md-3 col-lg-4 p-3 d-flex flex-column justify-content-center border-start-md">
                        <div class="trivago-deal-box h-100 d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bg-danger-subtle text-danger fw-bold mb-1"><?= $t['cheapest_badge'] ?></span>
                                    <div class="fw-bold small" style="color: var(--bedly-navy);">bedly. Direct</div>
                                </div>
                                <span class="small text-success fw-semibold">
                                    <i class="bi bi-check-lg"></i> <?= $t['free_cancel'] ?>
                                </span>
                            </div>

                            <div class="my-2">
                                <?php if ($h['harga_asli'] > $harga): ?>
                                    <span class="price-strike me-1"><?= rupiah($h['harga_asli']) ?></span>
                                <?php endif; ?>
                                <div class="price-main lh-1"><?= rupiah($harga) ?></div>
                                <div class="small text-muted"><?= $t['per_night'] ?> | <?= $t['inc_tax'] ?></div>
                            </div>

                            <a href="<?= $detail_url ?>" class="btn btn-deal w-100 py-2 rounded-3 mt-2">
                                <?= $t['view_deal'] ?> <i class="bi bi-chevron-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- PANEL PRATINJAU INLINE -->
                <div class="collapse border-top bg-white" id="detail-<?= $h['id'] ?>">
                    <div class="p-3">
                        <ul class="nav nav-tabs nav-fill mb-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-semibold small" data-bs-toggle="tab" data-bs-target="#tab-kamar-<?= $h['id'] ?>" type="button">
                                    <i class="bi bi-tags me-1"></i><?= $t['tab_rooms'] ?>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold small" data-bs-toggle="tab" data-bs-target="#tab-fas-<?= $h['id'] ?>" type="button">
                                    <i class="bi bi-info-circle me-1"></i><?= $t['tab_info'] ?>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold small" data-bs-toggle="tab" data-bs-target="#tab-ulasan-<?= $h['id'] ?>" type="button">
                                    <i class="bi bi-chat-left-text me-1"></i><?= $t['tab_reviews'] ?>
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="tab-kamar-<?= $h['id'] ?>">
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($paket_kamar as $pk): ?>
                                        <div class="border rounded-3 p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 bg-light">
                                            <div>
                                                <span class="badge bg-dark me-1"><?= $pk['badge'] ?></span>
                                                <span class="small fw-bold text-primary"><?= $pk['situs'] ?></span>
                                                <div class="fw-bold mt-1"><?= $pk['nama'] ?></div>
                                                <small class="text-success"><i class="bi bi-check2"></i> <?= $t['room_perks'] ?></small>
                                            </div>
                                            <div class="d-flex flex-sm-column align-items-center align-items-sm-end justify-content-between gap-2">
                                                <div class="fw-bold fs-5"><?= rupiah($pk['harga']) ?></div>
                                                <a href="<?= $detail_url ?>#jenis-kamar" class="btn btn-deal btn-sm rounded-3 px-3">
                                                    <?= $t['select_deal'] ?> <i class="bi bi-chevron-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="small text-muted text-end pt-1">
                                        <?= $t['other_site'] ?> Booking.com <?= rupiah($harga_booking) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-fas-<?= $h['id'] ?>">
                                <p class="small text-secondary mb-3"><?= htmlspecialchars($h['deskripsi']) ?></p>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ($fasilitas_arr as $fas):
                                        $fas_tampil = ($lang === 'en' && isset($fasilitas_en[$fas])) ? $fasilitas_en[$fas] : $fas;
                                    ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                            <i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($fas_tampil) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-ulasan-<?= $h['id'] ?>">
                                <div class="row g-3 align-items-center">
                                    <div class="col-12 col-md-4 text-center">
                                        <div class="display-6 fw-bold" style="color: var(--bedly-green);"><?= number_format($h['rating'], 1) ?></div>
                                        <div class="fw-bold"><?= $rating_text ?></div>
                                        <small class="text-muted"><?= $t['based_on'] ?> <?= number_format($h['jumlah_ulasan'], 0, ',', '.') ?> <?= $t['reviews'] ?></small>
                                    </div>
                                    <div class="col-12 col-md-8">
                                        <div class="border rounded-3 p-2 mb-2 small">
                                            <strong>Rina S.</strong> <span class="text-warning">★★★★★</span>
                                            <p class="mb-0 text-muted"><?= $t['review_1_pre'] ?> <?= htmlspecialchars($h['kota']) ?><?= $t['review_1_post'] ?></p>
                                        </div>
                                        <div class="border rounded-3 p-2 small">
                                            <strong>Dimas P.</strong> <span class="text-warning">★★★★★</span>
                                            <p class="mb-0 text-muted"><?= $t['review_2'] ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>