<?php
require_once __DIR__ . '/_auth.php';

$t = [
    'page_title'   => ($lang === 'en' ? 'Manage Bookings' : 'Kelola Pesanan') . ' – Admin bedly.',
    'heading'      => $lang === 'en' ? 'Manage Bookings' : 'Kelola Pesanan',
    'subheading'   => $lang === 'en' ? 'Monitor all customer bookings and update reservation statuses.' : 'Pantau semua pesanan pelanggan dan perbarui status reservasi.',
    'search_ph'    => $lang === 'en' ? 'Search booking code, guest, or hotel...' : 'Cari kode booking, nama tamu, atau hotel...',
    'all_status'   => $lang === 'en' ? 'All Statuses' : 'Semua Status',
    'filter_btn'   => $lang === 'en' ? 'Filter' : 'Filter',
    'reset_btn'    => 'Reset',
    'col_code'     => $lang === 'en' ? 'Booking Code' : 'Kode Booking',
    'col_guest'    => $lang === 'en' ? 'Guest & Account' : 'Tamu & Akun',
    'col_hotel'    => $lang === 'en' ? 'Hotel & Stay' : 'Hotel & Jadwal',
    'col_total'    => $lang === 'en' ? 'Payment' : 'Pembayaran',
    'col_status'   => 'Status',
    'col_action'   => $lang === 'en' ? 'Actions' : 'Aksi',
    'save_btn'     => $lang === 'en' ? 'Save' : 'Simpan',
    'empty'        => $lang === 'en' ? 'No bookings match your filter.' : 'Tidak ada pesanan yang cocok.',
    'confirm_del'  => $lang === 'en' ? 'Delete this booking record permanently?' : 'Hapus data pesanan ini secara permanen?',
    'err_csrf'     => $lang === 'en' ? 'Invalid security token.' : 'Token keamanan tidak valid.',
    'msg_updated'  => $lang === 'en' ? 'Booking status updated.' : 'Status pesanan berhasil diperbarui.',
    'msg_deleted'  => $lang === 'en' ? 'Booking deleted.' : 'Pesanan berhasil dihapus.',
    'err_status'   => $lang === 'en' ? 'Failed to update booking status.' : 'Gagal memperbarui status pesanan.',
    'rooms_lbl'    => $lang === 'en' ? 'rm' : 'kmr',
];

$status_options = admin_get_status_options($koneksi);

$q             = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$back_query    = http_build_query(array_filter(['q' => $q, 'status' => $status_filter]));
$back_url      = 'bookings.php' . ($back_query !== '' ? '?' . $back_query : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        admin_redirect($back_url, $t['err_csrf'], 'danger');
    }

    $post_act   = $_POST['post_action'] ?? '';
    $booking_id = (int)($_POST['booking_id'] ?? 0);

    if ($post_act === 'update_status' && $booking_id > 0) {
        $new_status = trim($_POST['new_status'] ?? '');
        if ($new_status !== '' && in_array($new_status, $status_options, true)) {
            $upd = mysqli_prepare($koneksi, "UPDATE bookings SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, 'si', $new_status, $booking_id);
            if (mysqli_stmt_execute($upd)) {
                admin_redirect($back_url, $t['msg_updated'], 'success');
            }
        }
        admin_redirect($back_url, $t['err_status'], 'danger');
    }

    if ($post_act === 'delete' && $booking_id > 0) {
        $del = mysqli_prepare($koneksi, "DELETE FROM bookings WHERE id = ?");
        mysqli_stmt_bind_param($del, 'i', $booking_id);
        mysqli_stmt_execute($del);
        admin_redirect($back_url, $t['msg_deleted'], 'success');
    }
}

$where  = [];
$params = [];
$types  = '';

if ($q !== '') {
    $like     = "%{$q}%";
    $where[]  = "(b.kode_booking LIKE ? OR b.nama_tamu LIKE ? OR b.no_hp LIKE ? OR h.nama_hotel LIKE ? OR u.nama LIKE ?)";
    $params   = array_merge($params, [$like, $like, $like, $like, $like]);
    $types   .= 'sssss';
}
if ($status_filter !== '') {
    $where[]  = "b.status = ?";
    $params[] = $status_filter;
    $types   .= 's';
}

$sql = "SELECT b.*, h.nama_hotel, h.kota, u.nama AS user_nama, u.email AS user_email
        FROM bookings b
        LEFT JOIN hotels h ON b.hotel_id = h.id
        LEFT JOIN users u ON b.user_id = u.id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY b.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = $t['page_title'];
include __DIR__ . '/_header.php';
?>

<div class="mb-3">
    <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
    <p class="text-muted small mb-0"><?= $t['subheading'] ?></p>
</div>

<form method="GET" action="bookings.php" class="bg-white border rounded-4 p-3 mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <input type="text" name="q" class="form-control" placeholder="<?= htmlspecialchars($t['search_ph']) ?>" value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-12 col-md-3">
            <select name="status" class="form-select">
                <option value=""><?= $t['all_status'] ?></option>
                <?php foreach ($status_options as $st_opt): ?>
                    <option value="<?= htmlspecialchars($st_opt) ?>" <?= $status_filter === $st_opt ? 'selected' : '' ?>>
                        <?= htmlspecialchars($st_opt) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-coral py-2 px-4 rounded-3"><?= $t['filter_btn'] ?></button>
        </div>
        <?php if ($q !== '' || $status_filter !== ''): ?>
            <div class="col-auto">
                <a href="bookings.php" class="btn btn-outline-secondary py-2 px-3 rounded-3"><?= $t['reset_btn'] ?></a>
            </div>
        <?php endif; ?>
    </div>
</form>

<div class="bg-white border rounded-4 overflow-hidden">
    <?php if (empty($bookings)): ?>
        <div class="p-5 text-center text-muted small"><?= $t['empty'] ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 admin-table">
                <thead>
                    <tr>
                        <th class="ps-4"><?= $t['col_code'] ?></th>
                        <th><?= $t['col_guest'] ?></th>
                        <th><?= $t['col_hotel'] ?></th>
                        <th><?= $t['col_total'] ?></th>
                        <th><?= $t['col_status'] ?></th>
                        <th class="text-end pe-4"><?= $t['col_action'] ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b):
                        $row_statuses = in_array($b['status'], $status_options, true) ? $status_options : array_merge([$b['status']], $status_options);
                    ?>
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-dark"><?= htmlspecialchars($b['kode_booking']) ?></span>
                                <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                    <?= date('d M Y H:i', strtotime($b['created_at'])) ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--bedly-navy);"><?= htmlspecialchars($b['nama_tamu']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($b['no_hp']) ?></div>
                                <?php if (!empty($b['user_email'])): ?>
                                    <div class="small text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($b['user_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($b['nama_hotel'] ?? '-') ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($b['tipe_kamar']) ?> (<?= (int)$b['jumlah_kamar'] ?> <?= $t['rooms_lbl'] ?>)</div>
                                <div class="small text-muted text-nowrap" style="font-size: 0.75rem;">
                                    <?= date('d M', strtotime($b['checkin'])) ?> – <?= date('d M Y', strtotime($b['checkout'])) ?>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-bold" style="color: var(--bedly-green);"><?= rupiah($b['total_harga']) ?></div>
                                <?php if (!empty($b['kode_promo'])): ?>
                                    <div class="small text-success" style="font-size: 0.74rem;">
                                        <?= htmlspecialchars($b['kode_promo']) ?> (-<?= rupiah($b['diskon']) ?>)
                                    </div>
                                <?php endif; ?>
                                <div class="small text-muted text-truncate" style="max-width: 170px; font-size: 0.74rem;" title="<?= htmlspecialchars($b['metode_pembayaran']) ?>">
                                    <?= htmlspecialchars($b['metode_pembayaran']) ?>
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="<?= htmlspecialchars($back_url) ?>" class="d-flex align-items-center gap-1">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                    <input type="hidden" name="post_action" value="update_status">
                                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                    <select name="new_status" class="form-select form-select-sm" style="min-width: 155px;">
                                        <?php foreach ($row_statuses as $st_opt): ?>
                                            <option value="<?= htmlspecialchars($st_opt) ?>" <?= $b['status'] === $st_opt ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($st_opt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-navy rounded-3 px-2" title="<?= htmlspecialchars($t['save_btn']) ?>">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            </td>
                            <td class="text-end pe-4">
                                <form method="POST" action="<?= htmlspecialchars($back_url) ?>" class="d-inline" data-confirm="<?= htmlspecialchars($t['confirm_del']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                    <input type="hidden" name="post_action" value="delete">
                                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
