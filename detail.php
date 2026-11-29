<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

$hotel_id = (int)($_GET['id'] ?? 0);
$checkin  = $_GET['checkin'] ?? date('Y-m-d');
$checkout = $_GET['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$tamu     = max(1, (int)($_GET['tamu'] ?? 2));
$kamar    = max(1, (int)($_GET['kamar'] ?? 1));

// Pastikan tanggal checkout minimal +1 hari dari checkin
if (strtotime($checkout) <= strtotime($checkin)) {
    $checkout = date('Y-m-d', strtotime($checkin . ' +1 day'));
}

// Ambil detail hotel dari database
$stmt = mysqli_prepare($koneksi, "SELECT * FROM hotels WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $hotel_id);
mysqli_stmt_execute($stmt);
$hotel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$hotel) {
    header('Location: index.php');
    exit;
}

// Cek status favorit
$fav_ids = [];
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $fq = mysqli_query($koneksi, "SELECT hotel_id FROM favorites WHERE user_id = $uid");
    if ($fq) {
        while ($fr = mysqli_fetch_assoc($fq)) {
            $fav_ids[] = (int)$fr['hotel_id'];
        }
    }
} else {
    $fav_ids = array_map('intval', $_SESSION['guest_favorites'] ?? []);
}
$is_fav = in_array((int)$hotel['id'], $fav_ids, true);

// Kamus teks ID / EN
$t = [
    'back_search'    => $lang === 'en' ? 'Back to Search Results' : 'Kembali ke Hasil Pencarian',
    'nav_overview'   => $lang === 'en' ? 'Overview & Amenities' : 'Penjelasan & Fasilitas',
    'nav_rooms'      => $lang === 'en' ? 'Room Types' : 'Jenis Kamar',
    'nav_location'   => $lang === 'en' ? 'Location' : 'Lokasi',
    'nav_reviews'    => $lang === 'en' ? 'Guest Reviews' : 'Ulasan Tamu',
    'reviews'        => $lang === 'en' ? 'reviews' : 'ulasan',
    'fav_saved'      => $lang === 'en' ? 'Saved' : 'Tersimpan',
    'fav_save'       => $lang === 'en' ? 'Save' : 'Simpan',
    'starts_from'    => $lang === 'en' ? 'Starts from' : 'Mulai dari',
    'per_night'      => $lang === 'en' ? 'per night' : 'per malam',
    'select_room_cta'=> $lang === 'en' ? 'Select Room' : 'Pilih Kamar',

    // Section Penjelasan Hotel
    'about_title'    => $lang === 'en' ? 'About This Property' : 'Penjelasan Hotel',
    'facilities_lbl' => $lang === 'en' ? 'Popular Amenities' : 'Fasilitas Unggulan',
    'checkin_policy' => $lang === 'en' ? 'Check-in from 14:00 | Check-out before 12:00' : 'Check-in mulai 14:00 | Check-out sebelum 12:00',

    // Section Jenis Kamar
    'rooms_title'    => $lang === 'en' ? 'Choose Your Room Type' : 'Pilih Jenis Kamar',
    'rooms_sub'      => $lang === 'en' ? 'Prices include taxes and free cancellation.' : 'Harga sudah termasuk pajak dan bebas pembatalan.',
    'update_dates'   => $lang === 'en' ? 'Update Stay' : 'Perbarui Jadwal',
    'guests_lbl'     => $lang === 'en' ? 'Guests' : 'Tamu',
    'rooms_lbl'      => $lang === 'en' ? 'Rooms' : 'Kamar',
    'free_cancel'    => $lang === 'en' ? 'Free cancellation' : 'Bebas pembatalan',
    'instant_conf'   => $lang === 'en' ? 'Instant confirmation' : 'Konfirmasi instan',
    'book_now'       => $lang === 'en' ? 'Book & Checkout' : 'Pesan & Checkout',
    'compare_other'  => $lang === 'en' ? 'Other sites:' : 'Situs lain:',

    // Paket Kamar
    'room_sup_name'  => $lang === 'en' ? 'Superior Room (Room Only)' : 'Superior Room (Tanpa Sarapan)',
    'room_sup_desc'  => $lang === 'en' ? '28 m² | 1 Queen Bed | City View | Free WiFi' : '28 m² | 1 Kasur Queen | Pemandangan Kota | WiFi Gratis',
    'room_dlx_name'  => $lang === 'en' ? 'Deluxe Room + Breakfast for 2' : 'Deluxe Room + Sarapan 2 Orang',
    'room_dlx_desc'  => $lang === 'en' ? '36 m² | 1 King Bed / Twin | Buffet Breakfast Included' : '36 m² | 1 Kasur King / Twin | Termasuk Sarapan Prasmanan',
    'room_exe_name'  => $lang === 'en' ? 'Executive Suite + Late Checkout' : 'Executive Suite + Late Checkout',
    'room_exe_desc'  => $lang === 'en' ? '54 m² | Living Area | Breakfast + Late Checkout until 15:00' : '54 m² | Ruang Tamu | Sarapan + Late Checkout s/d 15:00',
    'badge_cheapest' => $lang === 'en' ? 'Best Price' : 'Harga Termurah',
    'badge_popular'  => $lang === 'en' ? 'Most Popular' : 'Paling Laris',
    'badge_luxury'   => $lang === 'en' ? 'Suite' : 'Mewah',

    // Section Lokasi
    'loc_title'      => $lang === 'en' ? 'Hotel Location' : 'Lokasi Hotel',
    'open_gmaps'     => $lang === 'en' ? 'Open in Google Maps' : 'Buka di Google Maps',
    'nearby_title'   => $lang === 'en' ? 'Area Highlights' : 'Info Sekitar Lokasi',
    'nearby_1'       => $lang === 'en' ? 'Strategic access to city center & culinary spots' : 'Akses strategis ke pusat kota & area kuliner',
    'nearby_2'       => $lang === 'en' ? '24-hour airport & taxi pickup point available' : 'Tersedia titik jemput taksi & bandara 24 jam',
    'nearby_3'       => $lang === 'en' ? 'Close to shopping centers and local attractions' : 'Dekat dengan pusat perbelanjaan dan destinasi wisata',

    // Section Ulasan
    'rev_title'      => $lang === 'en' ? 'Verified Guest Reviews' : 'Ulasan Tamu Terverifikasi',
    'based_on'       => $lang === 'en' ? 'Based on' : 'Berdasarkan',
    'rev_1'          => $lang === 'en' ? 'Spacious room, very clean bathroom, and super friendly staff.' : 'Kamarnya luas, kamar mandi sangat bersih, dan stafnya ramah.',
    'rev_2'          => $lang === 'en' ? 'Great location and got the cheapest deal directly through bedly.' : 'Lokasinya strategis dan dapat harga termurah langsung lewat bedly.',
];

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

$harga = (int)$hotel['harga_per_malam'];
$diskon_persen = $hotel['harga_asli'] > $harga
    ? round((($hotel['harga_asli'] - $harga) / $hotel['harga_asli']) * 100)
    : 0;
$fasilitas_arr = array_filter(array_map('trim', explode(',', $hotel['fasilitas'])));
$rating_text = $hotel['rating'] >= 9.0
    ? ($lang === 'en' ? 'Excellent' : 'Luar Biasa')
    : ($lang === 'en' ? 'Very Good' : 'Sangat Bagus');

// Daftar pilihan jenis kamar
$daftar_kamar = [
    [
        'nama'      => $t['room_sup_name'],
        'spec'      => $t['room_sup_desc'],
        'harga'     => $harga,
        'harga_old' => (int)$hotel['harga_asli'],
        'lain'      => 'Agoda ' . rupiah($harga + 95000),
        'badge'     => $t['badge_cheapest'],
        'badge_cls' => 'bg-success',
    ],
    [
        'nama'      => $t['room_dlx_name'],
        'spec'      => $t['room_dlx_desc'],
        'harga'     => $harga + 250000,
        'harga_old' => $harga + 350000,
        'lain'      => 'Traveloka ' . rupiah($harga + 390000),
        'badge'     => $t['badge_popular'],
        'badge_cls' => 'bg-primary',
    ],
    [
        'nama'      => $t['room_exe_name'],
        'spec'      => $t['room_exe_desc'],
        'harga'     => $harga + 600000,
        'harga_old' => $harga + 780000,
        'lain'      => 'Booking.com ' . rupiah($harga + 820000),
        'badge'     => $t['badge_luxury'],
        'badge_cls' => 'bg-dark',
    ],
];

$maps_query = urlencode($hotel['nama_hotel'] . ', ' . $hotel['alamat'] . ', ' . $hotel['kota']);
$checkout_base = "checkout.php?hotel_id={$hotel['id']}&checkin=" . urlencode($checkin) . "&checkout=" . urlencode($checkout) . "&kamar={$kamar}";

$page_title = $hotel['nama_hotel'] . ' – bedly.';
include 'navbar.php';
?>

<main class="container my-4">
    <!-- Breadcrumb & Tombol Kembali -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <a href="index.php?q=<?= urlencode($hotel['kota']) ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>&tamu=<?= $tamu ?>&kamar=<?= $kamar ?>"
           class="text-decoration-none small fw-semibold" style="color: var(--bedly-navy);">
            <i class="bi bi-arrow-left me-1"></i><?= $t['back_search'] ?>
        </a>
        <div class="d-flex gap-2 small">
            <a href="#penjelasan" class="btn btn-light border btn-sm rounded-pill px-3"><?= $t['nav_overview'] ?></a>
            <a href="#jenis-kamar" class="btn btn-light border btn-sm rounded-pill px-3"><?= $t['nav_rooms'] ?></a>
            <a href="#lokasi" class="btn btn-light border btn-sm rounded-pill px-3"><?= $t['nav_location'] ?></a>
        </div>
    </div>

    <!-- HEADER & FOTO UTAMA HOTEL -->
    <section class="bg-white border rounded-4 overflow-hidden shadow-sm mb-4">
        <div class="row g-0">
            <div class="col-12 col-lg-7 position-relative" style="min-height: 320px; max-height: 420px;">
                <img src="<?= htmlspecialchars($hotel['gambar']) ?>"
                     alt="<?= htmlspecialchars($hotel['nama_hotel']) ?>"
                     class="w-100 h-100 object-fit-cover">
                <?php if ($diskon_persen > 0): ?>
                    <span class="badge bg-danger position-absolute top-0 start-0 m-3 px-3 py-2 fs-6">
                        -<?= $diskon_persen ?>%
                    </span>
                <?php endif; ?>
            </div>

            <div class="col-12 col-lg-5 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="text-warning small">
                                <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$hotel['bintang']) ?>
                            </span>
                            <span class="small text-muted ms-1">Hotel | <?= htmlspecialchars($hotel['kota']) ?></span>
                        </div>
                        <a href="favorit.php?toggle=<?= $hotel['id'] ?>&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                           class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="bi <?= $is_fav ? 'bi-heart-fill text-danger' : 'bi-heart' ?> me-1"></i>
                            <?= $is_fav ? $t['fav_saved'] : $t['fav_save'] ?>
                        </a>
                    </div>

                    <h1 class="h3 fw-bold mb-2" style="color: var(--bedly-navy);">
                        <?= htmlspecialchars($hotel['nama_hotel']) ?>
                    </h1>

                    <p class="small text-muted mb-3">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= htmlspecialchars($hotel['alamat']) ?>, <?= htmlspecialchars($hotel['kota']) ?>
                    </p>

                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="rating-pill fs-6 px-2 py-1"><?= number_format($hotel['rating'], 1) ?></span>
                        <div>
                            <div class="fw-bold small"><?= $rating_text ?></div>
                            <div class="small text-muted">(<?= number_format($hotel['jumlah_ulasan'], 0, ',', '.') ?> <?= $t['reviews'] ?>)</div>
                        </div>
                    </div>
                </div>

                <div class="trivago-deal-box mt-2">
                    <div class="d-flex justify-content-between align-items-end gap-2">
                        <div>
                            <span class="small text-muted d-block"><?= $t['starts_from'] ?></span>
                            <?php if ($hotel['harga_asli'] > $harga): ?>
                                <span class="price-strike d-block"><?= rupiah($hotel['harga_asli']) ?></span>
                            <?php endif; ?>
                            <span class="price-main lh-1"><?= rupiah($harga) ?></span>
                            <small class="text-muted d-block"><?= $t['per_night'] ?></small>
                        </div>
                        <a href="#jenis-kamar" class="btn btn-deal px-4 py-2 rounded-3">
                            <?= $t['select_room_cta'] ?> <i class="bi bi-arrow-down ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 1. PENJELASAN HOTEL & FASILITAS -->
    <section id="penjelasan" class="bg-white border rounded-4 p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
            <h2 class="h5 fw-bold mb-0" style="color: var(--bedly-navy);">
                <i class="bi bi-info-circle-fill text-primary me-2"></i><?= $t['about_title'] ?>
            </h2>
            <span class="small text-muted"><i class="bi bi-clock me-1"></i><?= $t['checkin_policy'] ?></span>
        </div>

        <p class="text-secondary mb-4" style="line-height: 1.7;">
            <?= htmlspecialchars($hotel['deskripsi']) ?>
        </p>

        <h3 class="h6 fw-bold mb-3"><?= $t['facilities_lbl'] ?></h3>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($fasilitas_arr as $fas):
                $fas_tampil = ($lang === 'en' && isset($fasilitas_en[$fas])) ? $fasilitas_en[$fas] : $fas;
            ?>
                <span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-semibold">
                    <i class="bi bi-check-circle-fill text-success me-1"></i><?= htmlspecialchars($fas_tampil) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 2. PILIHAN JENIS KAMAR & TOMBOL CHECKOUT -->
    <section id="jenis-kamar" class="bg-white border rounded-4 p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h2 class="h5 fw-bold mb-1" style="color: var(--bedly-navy);">
                    <i class="bi bi-door-open-fill text-success me-2"></i><?= $t['rooms_title'] ?>
                </h2>
                <p class="small text-muted mb-0"><?= $t['rooms_sub'] ?></p>
            </div>
        </div>

        <!-- Bar Ubah Tanggal & Jumlah Kamar -->
        <form method="GET" action="detail.php#jenis-kamar" class="bg-light border rounded-3 p-3 mb-4">
            <input type="hidden" name="id" value="<?= $hotel['id'] ?>">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1">Check-in</label>
                    <input type="date" name="checkin" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($checkin) ?>" min="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1">Check-out</label>
                    <input type="date" name="checkout" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($checkout) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1"><?= $t['guests_lbl'] ?></label>
                    <select name="tamu" class="form-select form-select-sm">
                        <?php for ($i = 1; $i <= 6; $i++): ?>
                            <option value="<?= $i ?>" <?= $tamu === $i ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1"><?= $t['rooms_lbl'] ?></label>
                    <select name="kamar" class="form-select form-select-sm">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <option value="<?= $i ?>" <?= $kamar === $i ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-navy btn-sm w-100 py-2">
                        <?= $t['update_dates'] ?>
                    </button>
                </div>
            </div>
        </form>

        <!-- Daftar Kartu Tipe Kamar -->
        <div class="d-flex flex-column gap-3">
            <?php foreach ($daftar_kamar as $dk): ?>
                <div class="border rounded-4 p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <span class="badge <?= $dk['badge_cls'] ?> mb-2"><?= $dk['badge'] ?></span>
                        <h3 class="h6 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $dk['nama'] ?></h3>
                        <p class="small text-muted mb-2"><?= $dk['spec'] ?></p>
                        <div class="d-flex flex-wrap gap-3 small text-success fw-semibold">
                            <span><i class="bi bi-check2-circle me-1"></i><?= $t['free_cancel'] ?></span>
                            <span><i class="bi bi-lightning-charge me-1"></i><?= $t['instant_conf'] ?></span>
                        </div>
                    </div>

                    <div class="text-md-end border-top border-md-0 pt-3 pt-md-0 flex-shrink-0">
                        <div class="small text-muted mb-1"><?= $t['compare_other'] ?> <span class="text-decoration-line-through"><?= $dk['lain'] ?></span></div>
                        <div class="fw-bold fs-4 lh-1 mb-1" style="color: var(--bedly-green);"><?= rupiah($dk['harga']) ?></div>
                        <div class="small text-muted mb-3"><?= $t['per_night'] ?></div>
                        <a href="<?= $checkout_base ?>&tipe=<?= urlencode($dk['nama']) ?>&harga=<?= $dk['harga'] ?>"
                           class="btn btn-deal px-4 py-2 rounded-3 w-100 w-md-auto">
                            <?= $t['book_now'] ?> <i class="bi bi-chevron-right ms-1"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 3. LOKASI & PETA -->
    <section id="lokasi" class="bg-white border rounded-4 p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h2 class="h5 fw-bold mb-1" style="color: var(--bedly-navy);">
                    <i class="bi bi-geo-alt-fill text-danger me-2"></i><?= $t['loc_title'] ?>
                </h2>
                <p class="small text-muted mb-0"><?= htmlspecialchars($hotel['alamat']) ?>, <?= htmlspecialchars($hotel['kota']) ?></p>
            </div>
            <a href="https://www.google.com/maps/search/?api=1&query=<?= $maps_query ?>"
               target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i><?= $t['open_gmaps'] ?>
            </a>
        </div>

        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-8">
                <div class="ratio ratio-16x9 rounded-3 overflow-hidden border" style="max-height: 320px;">
                    <iframe
                        src="https://maps.google.com/maps?q=<?= $maps_query ?>&t=&z=15&ie=UTF8&iwloc=&output=embed"
                        loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="bg-light border rounded-3 p-3 small">
                    <h3 class="h6 fw-bold mb-3"><?= $t['nearby_title'] ?></h3>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2 text-secondary">
                        <li><i class="bi bi-pin-map-fill text-danger me-2"></i><?= $t['nearby_1'] ?></li>
                        <li><i class="bi bi-airplane-fill text-primary me-2"></i><?= $t['nearby_2'] ?></li>
                        <li><i class="bi bi-bag-fill text-success me-2"></i><?= $t['nearby_3'] ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. ULASAN TAMU -->
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5 fw-bold mb-3" style="color: var(--bedly-navy);">
            <i class="bi bi-chat-square-quote-fill text-warning me-2"></i><?= $t['rev_title'] ?>
        </h2>
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md-3 text-center border-end-md">
                <div class="display-5 fw-bold" style="color: var(--bedly-green);"><?= number_format($hotel['rating'], 1) ?></div>
                <div class="fw-bold"><?= $rating_text ?></div>
                <small class="text-muted"><?= $t['based_on'] ?> <?= number_format($hotel['jumlah_ulasan'], 0, ',', '.') ?> <?= $t['reviews'] ?></small>
            </div>
            <div class="col-12 col-md-9">
                <div class="border rounded-3 p-3 mb-2 small bg-light">
                    <strong>Rina S.</strong> <span class="text-warning">★★★★★</span>
                    <p class="mb-0 text-muted mt-1"><?= $t['rev_1'] ?></p>
                </div>
                <div class="border rounded-3 p-3 small bg-light">
                    <strong>Dimas P.</strong> <span class="text-warning">★★★★★</span>
                    <p class="mb-0 text-muted mt-1"><?= $t['rev_2'] ?></p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>