<?php
require_once __DIR__ . '/_auth.php';

$t = [
    'page_title'       => 'Dashboard Admin – bedly.',
    'heading'          => 'Dashboard Admin',
    'subheading'       => $lang === 'en' ? 'Summary of hotels, bookings, and registered users.' : 'Ringkasan data hotel, pesanan, dan pengguna terdaftar.',
    'add_hotel'        => $lang === 'en' ? 'Add Hotel' : 'Tambah Hotel',
    'stat_hotels'      => $lang === 'en' ? 'Total Hotels' : 'Total Hotel',
    'stat_bookings'    => $lang === 'en' ? 'Total Bookings' : 'Total Pesanan',
    'stat_revenue'     => $lang === 'en' ? 'Estimated Revenue' : 'Total Pendapatan',
    'stat_users'       => $lang === 'en' ? 'Registered Users' : 'Total Pengguna',
    'recent_bookings'  => $lang === 'en' ? 'Recent Bookings' : 'Pesanan Terbaru',
    'view_all'         => $lang === 'en' ? 'View All' : 'Lihat Semua',
    'no_bookings'      => $lang === 'en' ? 'No bookings yet.' : 'Belum ada pesanan masuk.',
    'col_code'         => $lang === 'en' ? 'Code' : 'Kode',
    'col_guest'        => $lang === 'en' ? 'Guest' : 'Tamu',
    'col_hotel'        => 'Hotel',
    'col_dates'        => $lang === 'en' ? 'Stay Dates' : 'Tanggal Inap',
    'col_total'        => 'Total',
    'col_status'       => 'Status',
    'quick_menu'       => $lang === 'en' ? 'Quick Shortcuts' : 'Pintasan Cepat',
    'mng_hotels_desc'  => $lang === 'en' ? 'Add, edit, or remove hotel listings & prices.' : 'Tambah, ubah, atau hapus daftar & harga hotel.',
    'mng_book_desc'    => $lang === 'en' ? 'Monitor bookings and update order status.' : 'Pantau transaksi masuk dan perbarui status pesanan.',
    'mng_users_desc'   => $lang === 'en' ? 'Manage registered accounts and admin roles.' : 'Kelola akun terdaftar dan atur hak akses admin.',
];

$total_hotels = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM hotels"))['c'] ?? 0);
$total_book   = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM bookings"))['c'] ?? 0);
$total_rev    = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_harga), 0) AS s FROM bookings WHERE LOWER(status) NOT LIKE '%batal%' AND LOWER(status) NOT LIKE '%cancel%'"))['s'] ?? 0);
$total_users  = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM users"))['c'] ?? 0);

$recent_q = mysqli_query(
    $koneksi,
    "SELECT b.kode_booking, b.nama_tamu, b.checkin, b.checkout, b.total_harga, b.status, h.nama_hotel
     FROM bookings b
     LEFT JOIN hotels h ON b.hotel_id = h.id
     ORDER BY b.created_at DESC
     LIMIT 8"
);
$recent_bookings = $recent_q ? mysqli_fetch_all($recent_q, MYSQLI_ASSOC) : [];

$page_title = $t['page_title'];
include __DIR__ . '/_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
        <p class="text-muted small mb-0"><?= $t['subheading'] ?></p>
    </div>
    <a href="hotels.php?action=add" class="btn btn-coral py-2 px-4 rounded-3">
        <i class="bi bi-plus-lg me-1"></i><?= $t['add_hotel'] ?>
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon"><i class="bi bi-building"></i></div>
            <div>
                <div class="small text-muted"><?= $t['stat_hotels'] ?></div>
                <div class="fs-4 fw-bold" style="color: var(--bedly-navy);"><?= number_format($total_hotels) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="small text-muted"><?= $t['stat_bookings'] ?></div>
                <div class="fs-4 fw-bold" style="color: var(--bedly-navy);"><?= number_format($total_book) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="small text-muted"><?= $t['stat_revenue'] ?></div>
                <div class="fs-5 fw-bold" style="color: var(--bedly-green);"><?= rupiah($total_rev) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div>
                <div class="small text-muted"><?= $t['stat_users'] ?></div>
                <div class="fs-4 fw-bold" style="color: var(--bedly-navy);"><?= number_format($total_users) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <a href="hotels.php" class="text-decoration-none d-block bg-white border rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-2 fw-bold mb-1" style="color: var(--bedly-navy);">
                <i class="bi bi-building" style="color: var(--bedly-coral);"></i>
                <span><?= $nav_t['hotels'] ?></span>
            </div>
            <div class="small text-muted"><?= $t['mng_hotels_desc'] ?></div>
        </a>
    </div>
    <div class="col-12 col-md-4">
        <a href="bookings.php" class="text-decoration-none d-block bg-white border rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-2 fw-bold mb-1" style="color: var(--bedly-navy);">
                <i class="bi bi-receipt" style="color: var(--bedly-coral);"></i>
                <span><?= $nav_t['bookings'] ?></span>
            </div>
            <div class="small text-muted"><?= $t['mng_book_desc'] ?></div>
        </a>
    </div>
    <div class="col-12 col-md-4">
        <a href="users.php" class="text-decoration-none d-block bg-white border rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-2 fw-bold mb-1" style="color: var(--bedly-navy);">
                <i class="bi bi-people" style="color: var(--bedly-coral);"></i>
                <span><?= $nav_t['users'] ?></span>
            </div>
            <div class="small text-muted"><?= $t['mng_users_desc'] ?></div>
        </a>
    </div>
</div>

<div class="bg-white border rounded-4 overflow-hidden">
    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
        <h2 class="h6 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['recent_bookings'] ?></h2>
        <a href="bookings.php" class="small fw-semibold text-decoration-none" style="color: var(--bedly-coral);">
            <?= $t['view_all'] ?> <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <?php if (empty($recent_bookings)): ?>
        <div class="p-4 text-center text-muted small"><?= $t['no_bookings'] ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 admin-table">
                <thead>
                    <tr>
                        <th class="ps-4"><?= $t['col_code'] ?></th>
                        <th><?= $t['col_guest'] ?></th>
                        <th><?= $t['col_hotel'] ?></th>
                        <th><?= $t['col_dates'] ?></th>
                        <th><?= $t['col_total'] ?></th>
                        <th class="pe-4"><?= $t['col_status'] ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_bookings as $rb): ?>
                        <tr>
                            <td class="ps-4"><span class="badge bg-dark"><?= htmlspecialchars($rb['kode_booking']) ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($rb['nama_tamu']) ?></td>
                            <td><?= htmlspecialchars($rb['nama_hotel'] ?? '-') ?></td>
                            <td class="text-nowrap small text-muted">
                                <?= date('d M', strtotime($rb['checkin'])) ?> – <?= date('d M Y', strtotime($rb['checkout'])) ?>
                            </td>
                            <td class="fw-bold text-nowrap" style="color: var(--bedly-green);"><?= rupiah($rb['total_harga']) ?></td>
                            <td class="pe-4">
                                <span class="badge <?= admin_booking_badge_class($rb['status']) ?>">
                                    <?= htmlspecialchars($rb['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
