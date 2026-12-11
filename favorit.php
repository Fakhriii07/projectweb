<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

// Proses tambah/hapus favorit (?toggle=ID&back=URL)
if (isset($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    if ($toggle_id > 0) {
        if (isset($_SESSION['user_id'])) {
            $uid = (int)$_SESSION['user_id'];
            $cek = mysqli_prepare($koneksi, "SELECT id FROM favorites WHERE user_id = ? AND hotel_id = ? LIMIT 1");
            mysqli_stmt_bind_param($cek, 'ii', $uid, $toggle_id);
            mysqli_stmt_execute($cek);
            $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

            if ($ada) {
                $del = mysqli_prepare($koneksi, "DELETE FROM favorites WHERE user_id = ? AND hotel_id = ?");
                mysqli_stmt_bind_param($del, 'ii', $uid, $toggle_id);
                mysqli_stmt_execute($del);
            } else {
                $ins = mysqli_prepare($koneksi, "INSERT INTO favorites (user_id, hotel_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($ins, 'ii', $uid, $toggle_id);
                mysqli_stmt_execute($ins);
            }
        } else {
            $_SESSION['guest_favorites'] = $_SESSION['guest_favorites'] ?? [];
            if (in_array($toggle_id, $_SESSION['guest_favorites'])) {
                $_SESSION['guest_favorites'] = array_values(array_diff($_SESSION['guest_favorites'], [$toggle_id]));
            } else {
                $_SESSION['guest_favorites'][] = $toggle_id;
            }
        }
    }

    $back = $_GET['back'] ?? 'favorit.php';
    if (stripos($back, 'http') === 0 || strpos($back, '//') === 0) {
        $back = 'favorit.php';
    }
    header('Location: ' . $back);
    exit;
}

// Kamus teks ID / EN untuk favorit.php
$t = [
    'page_title'  => $lang === 'en' ? 'My Favorite Hotels – bedly.' : 'Hotel Favorit Saya – bedly.',
    'title'       => $lang === 'en' ? 'My Favorite Hotels' : 'Hotel Favorit Saya',
    'saved_count' => $lang === 'en' ? 'saved properties' : 'akomodasi tersimpan',
    'find_more'   => $lang === 'en' ? 'Find Hotels' : 'Cari Hotel',
    'guest_info'  => $lang === 'en' ? 'Log in to save your favorite hotels permanently across sessions.' : 'Masuk ke akunmu agar daftar hotel favorit tersimpan permanen.',
    'login_now'   => $lang === 'en' ? 'Log in' : 'Masuk',
    'empty_title' => $lang === 'en' ? 'No favorite hotels yet' : 'Belum ada hotel favorit',
    'empty_sub'   => $lang === 'en' ? 'Click the heart icon on any hotel card to save it here for later.' : 'Klik ikon hati pada kartu hotel untuk menyimpannya di sini.',
    'explore_btn' => $lang === 'en' ? 'Explore Hotels' : 'Mulai Cari Hotel',
    'remove_fav'  => $lang === 'en' ? 'Remove from Favorites' : 'Hapus dari Favorit',
    'reviews'     => $lang === 'en' ? 'reviews' : 'ulasan',
    'per_night'   => $lang === 'en' ? 'per night' : 'per malam',
    'inc_tax'     => $lang === 'en' ? 'Includes taxes' : 'Termasuk pajak',
    'view_deal'   => $lang === 'en' ? 'View Hotel' : 'Lihat Hotel',
];

$page_title = $t['page_title'];
include 'navbar.php';

// Ambil daftar ID favorit user saat ini
$fav_ids = [];
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $fq = mysqli_query($koneksi, "SELECT hotel_id FROM favorites WHERE user_id = $uid");
    while ($fr = mysqli_fetch_assoc($fq)) {
        $fav_ids[] = (int)$fr['hotel_id'];
    }
} else {
    $fav_ids = array_map('intval', $_SESSION['guest_favorites'] ?? []);
}

// Ambil detail hotel berdasarkan daftar ID favorit
$hotels = [];
if (!empty($fav_ids)) {
    $ids_str = implode(',', $fav_ids);
    $res = mysqli_query($koneksi, "SELECT * FROM hotels WHERE id IN ($ids_str) ORDER BY FIELD(id, $ids_str)");
    if ($res) {
        $hotels = mysqli_fetch_all($res, MYSQLI_ASSOC);
    }
}
?>

<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
                <i class="bi bi-heart-fill text-danger me-2"></i><?= $t['title'] ?>
            </h1>
            <p class="text-muted small mb-0">
                <strong><?= count($hotels) ?></strong> <?= $t['saved_count'] ?>
            </p>
        </div>
        <a href="index.php" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-search me-1"></i><?= $t['find_more'] ?>
        </a>
    </div>

    <?php if (!isset($_SESSION['user_id']) && !empty($hotels)): ?>
        <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 rounded-3 py-2 px-3 mb-3 small">
            <span><i class="bi bi-info-circle text-primary me-1"></i><?= $t['guest_info'] ?></span>
            <a href="login.php?redirect=favorit.php" class="btn btn-navy btn-sm rounded-pill px-3"><?= $t['login_now'] ?></a>
        </div>
    <?php endif; ?>

    <?php if (empty($hotels)): ?>
        <div class="text-center bg-white rounded-4 p-5 border">
            <i class="bi bi-heart fs-1 text-muted"></i>
            <h2 class="h5 fw-bold mt-3"><?= $t['empty_title'] ?></h2>
            <p class="text-muted small mb-3"><?= $t['empty_sub'] ?></p>
            <a href="index.php" class="btn btn-coral rounded-pill px-4"><?= $t['explore_btn'] ?></a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($hotels as $h):
                $harga = (int)$h['harga_per_malam'];
                $rating_text = $h['rating'] >= 9.0
                    ? ($lang === 'en' ? 'Excellent' : 'Luar Biasa')
                    : ($lang === 'en' ? 'Very Good' : 'Sangat Bagus');
                $detail_url = "detail.php?id={$h['id']}";
            ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="trivago-card h-100 d-flex flex-column overflow-hidden">
                        <div class="position-relative" style="height: 195px;">
                            <a href="<?= $detail_url ?>" class="d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($h['gambar']) ?>"
                                     alt="<?= htmlspecialchars($h['nama_hotel']) ?>"
                                     class="w-100 h-100 object-fit-cover" loading="lazy">
                            </a>
                            <a href="favorit.php?toggle=<?= $h['id'] ?>&back=favorit.php"
                               class="btn btn-light btn-sm rounded-circle position-absolute top-0 end-0 m-2 shadow-sm"
                               title="<?= $t['remove_fav'] ?>">
                                <i class="bi bi-heart-fill text-danger"></i>
                            </a>
                        </div>

                        <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="text-warning" style="font-size: 0.78rem;">
                                        <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$h['bintang']) ?>
                                    </span>
                                    <span class="small text-muted">Hotel | <?= htmlspecialchars($h['kota']) ?></span>
                                </div>

                                <h2 class="h6 fw-bold mb-1">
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
                            </div>

                            <div class="pt-3 border-top d-flex justify-content-between align-items-end gap-2">
                                <div>
                                    <?php if ($h['harga_asli'] > $harga): ?>
                                        <div class="price-strike small"><?= rupiah($h['harga_asli']) ?></div>
                                    <?php endif; ?>
                                    <div class="fw-bold fs-5 lh-1" style="color: var(--bedly-green);"><?= rupiah($harga) ?></div>
                                    <small class="text-muted"><?= $t['per_night'] ?> | <?= $t['inc_tax'] ?></small>
                                </div>

                                <a href="<?= $detail_url ?>" class="btn btn-deal btn-sm px-3 py-2 rounded-3 text-nowrap">
                                    <?= $t['view_deal'] ?> <i class="bi bi-chevron-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>