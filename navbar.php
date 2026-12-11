<?php
require_once __DIR__ . '/lang.php';

$current_page = basename($_SERVER['PHP_SELF']);

// Hitung jumlah hotel favorit (aman untuk user login maupun tamu)
$fav_count = 0;
if (function_exists('get_user_favorite_ids') && isset($koneksi)) {
    $fav_count = count(get_user_favorite_ids($koneksi));
} elseif (isset($_SESSION['user_id']) && isset($koneksi)) {
    $uid_nav = (int)$_SESSION['user_id'];
    $q_fav   = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM favorites WHERE user_id = $uid_nav");
    if ($q_fav) {
        $fav_count = (int)(mysqli_fetch_assoc($q_fav)['total'] ?? 0);
    }
} elseif (!empty($_SESSION['guest_favorites'])) {
    $fav_count = count($_SESSION['guest_favorites']);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'bedly.') ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css?v=10" rel="stylesheet">
</head>
<body>

<nav id="mainNavbar" class="navbar navbar-expand-lg navbar-bedly <?= $current_page === 'index.php' ? 'navbar-hero-top fixed-top' : 'sticky-top' ?>">
    <div class="container">
        <a class="brand-logo" href="index.php">bedly<span class="brand-dot">.</span></a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarBedly" aria-controls="navbarBedly" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarBedly">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-2 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 <?= $current_page === 'index.php' ? 'active' : '' ?>" href="index.php">
                        <i class="bi bi-building"></i>
                        <span><?= t('cari_hotel') ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 <?= $current_page === 'favorit.php' ? 'active' : '' ?>" href="favorit.php">
                        <i class="bi <?= $current_page === 'favorit.php' ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
                        <span><?= t('favorit') ?></span>
                        <?php if ($fav_count > 0): ?>
                            <span class="badge rounded-pill bg-danger"><?= $fav_count ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 <?= $current_page === 'pesanan.php' ? 'active' : '' ?>" href="pesanan.php">
                        <i class="bi bi-bag-check"></i>
                        <span><?= t('pesanan_saya') ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 <?= $current_page === 'mitra.php' ? 'active' : '' ?>" href="mitra.php">
                        <i class="bi bi-briefcase"></i>
                        <span><?= $lang === 'en' ? 'Become a Partner' : 'Jadi Mitra' ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 <?= $current_page === 'bantuan.php' ? 'active' : '' ?>" href="bantuan.php">
                        <i class="bi bi-headset"></i>
                        <span><?= $lang === 'en' ? 'Help' : 'Bantuan' ?></span>
                    </a>
                </li>

                <!-- Dropdown Ganti Bahasa (ID / EN) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-inline-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-globe2"></i>
                        <span><?= strtoupper($lang) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                        <li>
                            <a class="dropdown-item small <?= $lang === 'id' ? 'active' : '' ?>" href="<?= htmlspecialchars(lang_url('id')) ?>">
                                Bahasa Indonesia (ID)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small <?= $lang === 'en' ? 'active' : '' ?>" href="<?= htmlspecialchars(lang_url('en')) ?>">
                                English (EN)
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Menu Akun -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown ms-lg-2">
                        <button class="btn btn-navy btn-sm rounded-pill px-3 py-2 dropdown-toggle d-inline-flex align-items-center gap-2"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i>
                            <span><?= htmlspecialchars($_SESSION['user_nama'] ?? 'Akun') ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2">
                            <?php if (($_SESSION['user_role'] ?? 'user') === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item small fw-semibold" href="admin/index.php">
                                        <i class="bi bi-speedometer2 me-2" style="color: var(--bedly-coral);"></i><?= t('admin_panel') ?>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item small" href="pesanan.php">
                                    <i class="bi bi-bag-check me-2"></i><?= t('pesanan_saya') ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item small" href="ganti.php">
                                    <i class="bi bi-key me-2"></i><?= t('ganti_sandi') ?>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item small text-danger" href="logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i><?= t('keluar') ?>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-lg-2 d-flex gap-2 mt-2 mt-lg-0">
                        <a href="login.php" class="btn btn-outline-dark btn-nav-login btn-sm rounded-pill px-3 py-2 fw-semibold">
                            <?= t('masuk') ?>
                        </a>
                        <a href="register.php" class="btn btn-coral btn-sm rounded-pill px-3 py-2">
                            <?= t('daftar') ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>