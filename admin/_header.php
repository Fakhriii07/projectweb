<?php
$admin_page = basename($_SERVER['PHP_SELF']);
$flash      = admin_pop_flash();

$nav_t = [
    'admin_badge' => 'Admin',
    'dashboard'   => 'Dashboard',
    'hotels'      => $lang === 'en' ? 'Manage Hotels' : 'Kelola Hotel',
    'bookings'    => $lang === 'en' ? 'Manage Bookings' : 'Kelola Pesanan',
    'users'       => $lang === 'en' ? 'Manage Users' : 'Kelola Pengguna',
    'view_site'   => $lang === 'en' ? 'View Site' : 'Lihat Situs',
    'change_pass' => $lang === 'en' ? 'Change Password' : 'Ganti Sandi',
    'logout'      => $lang === 'en' ? 'Log out' : 'Keluar',
];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Admin – bedly.') ?></title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../style.css?v=6" rel="stylesheet">
    <style>
        .admin-badge {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: rgba(232, 85, 69, 0.12);
            color: var(--bedly-coral);
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
        }
        .admin-nav-strip {
            background: #ffffff;
            border-bottom: 1px solid var(--bedly-border);
        }
        .admin-nav-tabs {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            gap: 0.4rem;
            scrollbar-width: none;
        }
        .admin-nav-tabs::-webkit-scrollbar {
            display: none;
        }
        .admin-tab-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 0.95rem;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            color: #4B5563;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .admin-tab-link:hover {
            background: #F3F4F6;
            color: var(--bedly-navy);
        }
        .admin-tab-link.active {
            background: #FFF6F5;
            color: var(--bedly-coral);
        }
        .stat-card {
            background: #ffffff;
            border: 1px solid var(--bedly-border);
            border-radius: 14px;
            padding: 1.15rem 1.25rem;
        }
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #F3F4F6;
            color: var(--bedly-navy);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
        }
        .admin-table th {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #6B7280;
            font-weight: 700;
            background: #F9FAFB;
            border-bottom: 1px solid var(--bedly-border);
            white-space: nowrap;
        }
        .admin-table td {
            vertical-align: middle;
            font-size: 0.88rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-bedly sticky-top">
    <div class="container">
        <div class="d-flex align-items-center gap-2">
            <a class="brand-logo" href="index.php">bedly<span class="brand-dot">.</span></a>
            <span class="admin-badge"><?= $nav_t['admin_badge'] ?></span>
        </div>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarAdmin">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-2 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2" href="../index.php">
                        <i class="bi bi-box-arrow-up-right"></i>
                        <span><?= $nav_t['view_site'] ?></span>
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-inline-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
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

                <li class="nav-item dropdown ms-lg-1">
                    <button class="btn btn-navy btn-sm rounded-pill px-3 py-2 dropdown-toggle d-inline-flex align-items-center gap-2"
                            type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-badge"></i>
                        <span><?= htmlspecialchars($current_admin['nama']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2">
                        <li>
                            <a class="dropdown-item small" href="../ganti.php">
                                <i class="bi bi-key me-2"></i><?= $nav_t['change_pass'] ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item small text-danger" href="../logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i><?= $nav_t['logout'] ?>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="admin-nav-strip py-2">
    <div class="container">
        <div class="admin-nav-tabs">
            <a href="index.php" class="admin-tab-link <?= $admin_page === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i><span><?= $nav_t['dashboard'] ?></span>
            </a>
            <a href="hotels.php" class="admin-tab-link <?= $admin_page === 'hotels.php' ? 'active' : '' ?>">
                <i class="bi bi-building"></i><span><?= $nav_t['hotels'] ?></span>
            </a>
            <a href="bookings.php" class="admin-tab-link <?= $admin_page === 'bookings.php' ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i><span><?= $nav_t['bookings'] ?></span>
            </a>
            <a href="users.php" class="admin-tab-link <?= $admin_page === 'users.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span><?= $nav_t['users'] ?></span>
            </a>
            <a href="mitra.php" class="admin-tab-link <?= $admin_page === 'mitra.php' ? 'active' : '' ?>">
                <i class="bi bi-briefcase"></i><span><?= $lang === 'en' ? 'Partner Properties' : 'Mitra Properti' ?></span>
            </a>
            <a href="bantuan.php" class="admin-tab-link <?= $admin_page === 'bantuan.php' ? 'active' : '' ?>">
                <i class="bi bi-chat-dots"></i><span><?= $lang === 'en' ? 'Support Chat' : 'Chat Bantuan' ?></span>
            </a>
        </div>
    </div>
</div>

<main class="container my-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : 'success') ?> alert-dismissible fade show small rounded-3 py-2 px-3 mb-3" role="alert">
            <i class="bi <?= $flash['type'] === 'danger' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?> me-1"></i>
            <?= htmlspecialchars($flash['msg']) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
