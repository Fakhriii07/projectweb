<?php
require_once __DIR__ . '/_auth.php';

$t = [
    'page_title'    => ($lang === 'en' ? 'Manage Users' : 'Kelola Pengguna') . ' – Admin bedly.',
    'heading'       => $lang === 'en' ? 'Manage Users' : 'Kelola Pengguna',
    'subheading'    => $lang === 'en' ? 'Manage registered accounts and assign admin access.' : 'Kelola akun terdaftar dan atur hak akses admin.',
    'add_btn'       => $lang === 'en' ? 'Add User' : 'Tambah Pengguna',
    'back_list'     => $lang === 'en' ? 'Back to User List' : 'Kembali ke Daftar Pengguna',
    'add_title'     => $lang === 'en' ? 'Add New User' : 'Tambah Pengguna Baru',
    'edit_title'    => $lang === 'en' ? 'Edit User' : 'Edit Data Pengguna',
    'search_ph'     => $lang === 'en' ? 'Search name or email...' : 'Cari nama atau email...',
    'all_roles'     => $lang === 'en' ? 'All Roles' : 'Semua Role',
    'filter_btn'    => $lang === 'en' ? 'Filter' : 'Filter',
    'reset_btn'     => 'Reset',
    'name_lbl'      => $lang === 'en' ? 'Full Name' : 'Nama Lengkap',
    'email_lbl'     => $lang === 'en' ? 'Email Address' : 'Alamat Email',
    'role_lbl'      => 'Role',
    'pass_lbl'      => $lang === 'en' ? 'Password' : 'Kata Sandi',
    'pass_hint_add' => $lang === 'en' ? 'Min. 6 chars, 1 uppercase, 1 number' : 'Min. 6 karakter, 1 huruf besar, 1 angka',
    'pass_hint_edt' => $lang === 'en' ? 'Leave blank to keep current password' : 'Kosongkan jika tidak ingin mengubah kata sandi',
    'save_btn'      => $lang === 'en' ? 'Save User' : 'Simpan Pengguna',
    'cancel_btn'    => $lang === 'en' ? 'Cancel' : 'Batal',
    'col_user'      => $lang === 'en' ? 'User' : 'Pengguna',
    'col_role'      => 'Role',
    'col_bookings'  => $lang === 'en' ? 'Bookings' : 'Pesanan',
    'col_action'    => $lang === 'en' ? 'Actions' : 'Aksi',
    'you_badge'     => $lang === 'en' ? 'You' : 'Kamu',
    'empty'         => $lang === 'en' ? 'No users found.' : 'Tidak ada pengguna ditemukan.',
    'confirm_del'   => $lang === 'en' ? 'Delete this user permanently?' : 'Hapus pengguna ini secara permanen?',
    'err_csrf'      => $lang === 'en' ? 'Invalid security token.' : 'Token keamanan tidak valid.',
    'err_self_act'  => $lang === 'en' ? 'You cannot delete or demote your own currently active account.' : 'Tidak dapat menghapus atau menurunkan role akunmu sendiri yang sedang aktif.',
    'err_fields'    => $lang === 'en' ? 'Name and valid email are required.' : 'Nama lengkap dan email valid wajib diisi.',
    'err_pass'      => $lang === 'en' ? 'Password must be at least 6 characters with 1 uppercase letter and 1 number.' : 'Kata sandi minimal 6 karakter dan wajib mengandung huruf besar serta angka.',
    'err_dup_email' => $lang === 'en' ? 'This email is already used by another account.' : 'Email sudah digunakan oleh akun lain.',
    'err_has_book'  => $lang === 'en' ? 'Cannot delete user because they still have booking records.' : 'Pengguna tidak bisa dihapus karena masih memiliki riwayat pesanan.',
    'msg_added'     => $lang === 'en' ? 'User created successfully.' : 'Pengguna berhasil ditambahkan.',
    'msg_updated'   => $lang === 'en' ? 'User updated successfully.' : 'Data pengguna berhasil diperbarui.',
    'msg_deleted'   => $lang === 'en' ? 'User deleted successfully.' : 'Pengguna berhasil dihapus.',
];

$action  = $_GET['action'] ?? 'list';
$edit_id = (int)($_GET['id'] ?? 0);
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        admin_redirect('users.php', $t['err_csrf'], 'danger');
    }

    $post_act = $_POST['post_action'] ?? '';
    $uid_post = (int)($_POST['user_id'] ?? 0);

    if ($post_act === 'toggle_role' && $uid_post > 0) {
        if ($uid_post === (int)$current_admin['id']) {
            admin_redirect('users.php', $t['err_self_act'], 'danger');
        }
        $target_role = ($_POST['target_role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $upd = mysqli_prepare($koneksi, "UPDATE users SET role = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'si', $target_role, $uid_post);
        mysqli_stmt_execute($upd);
        admin_redirect('users.php', $t['msg_updated'], 'success');
    }

    if ($post_act === 'delete' && $uid_post > 0) {
        if ($uid_post === (int)$current_admin['id']) {
            admin_redirect('users.php', $t['err_self_act'], 'danger');
        }
        $chk = mysqli_prepare($koneksi, "SELECT COUNT(*) AS cnt FROM bookings WHERE user_id = ?");
        mysqli_stmt_bind_param($chk, 'i', $uid_post);
        mysqli_stmt_execute($chk);
        $cnt = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'] ?? 0);

        if ($cnt > 0) {
            admin_redirect('users.php', $t['err_has_book'], 'danger');
        }

        $del_fav = mysqli_prepare($koneksi, "DELETE FROM favorites WHERE user_id = ?");
        mysqli_stmt_bind_param($del_fav, 'i', $uid_post);
        mysqli_stmt_execute($del_fav);

        $del = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($del, 'i', $uid_post);
        mysqli_stmt_execute($del);
        admin_redirect('users.php', $t['msg_deleted'], 'success');
    }

    if ($post_act === 'save') {
        $nama     = trim($_POST['nama'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $password = $_POST['password'] ?? '';

        if ($uid_post === (int)$current_admin['id'] && $role !== 'admin') {
            $error = $t['err_self_act'];
        } elseif ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = $t['err_fields'];
        } elseif ($uid_post === 0 && !bedly_validate_password($password)) {
            $error = $t['err_pass'];
        } elseif ($uid_post > 0 && $password !== '' && !bedly_validate_password($password)) {
            $error = $t['err_pass'];
        } else {
            $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($cek, 'si', $email, $uid_post);
            mysqli_stmt_execute($cek);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
                $error = $t['err_dup_email'];
            }
        }

        if ($error === '') {
            if ($uid_post > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd  = mysqli_prepare($koneksi, "UPDATE users SET nama = ?, email = ?, role = ?, password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'ssssi', $nama, $email, $role, $hash, $uid_post);
                } else {
                    $upd  = mysqli_prepare($koneksi, "UPDATE users SET nama = ?, email = ?, role = ? WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'sssi', $nama, $email, $role, $uid_post);
                }
                mysqli_stmt_execute($upd);
                admin_redirect('users.php', $t['msg_updated'], 'success');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = mysqli_prepare($koneksi, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, 'ssss', $nama, $email, $hash, $role);
                mysqli_stmt_execute($ins);
                admin_redirect('users.php', $t['msg_added'], 'success');
            }
        } else {
            $action  = $uid_post > 0 ? 'edit' : 'add';
            $edit_id = $uid_post;
        }
    }
}

$form_user = [
    'id'    => $edit_id,
    'nama'  => $_POST['nama'] ?? '',
    'email' => $_POST['email'] ?? '',
    'role'  => $_POST['role'] ?? 'user',
];

if ($action === 'edit' && $edit_id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $st = mysqli_prepare($koneksi, "SELECT id, nama, email, role FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($st, 'i', $edit_id);
    mysqli_stmt_execute($st);
    $found = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$found) {
        admin_redirect('users.php');
    }
    $form_user = $found;
}

$q           = trim($_GET['q'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$users       = [];

if ($action === 'list') {
    $where  = [];
    $params = [];
    $types  = '';

    if ($q !== '') {
        $like     = "%{$q}%";
        $where[]  = "(u.nama LIKE ? OR u.email LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $types   .= 'ss';
    }
    if (in_array($role_filter, ['user', 'admin'], true)) {
        $where[]  = "u.role = ?";
        $params[] = $role_filter;
        $types   .= 's';
    }

    $sql = "SELECT u.id, u.nama, u.email, u.role, COUNT(b.id) AS total_bookings
            FROM users u
            LEFT JOIN bookings b ON u.id = b.user_id";
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " GROUP BY u.id, u.nama, u.email, u.role ORDER BY u.id DESC";

    $st = mysqli_prepare($koneksi, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }
    mysqli_stmt_execute($st);
    $users = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
}

$page_title = $t['page_title'];
include __DIR__ . '/_header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="mb-3">
        <a href="users.php" class="text-decoration-none small fw-semibold" style="color: var(--bedly-navy);">
            <i class="bi bi-arrow-left me-1"></i><?= $t['back_list'] ?>
        </a>
        <h1 class="h4 fw-bold mt-2 mb-0" style="color: var(--bedly-navy);">
            <?= $action === 'edit' ? $t['edit_title'] : $t['add_title'] ?>
        </h1>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small rounded-3">
            <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="users.php" class="bg-white border rounded-4 p-4" style="max-width: 640px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <input type="hidden" name="post_action" value="save">
        <input type="hidden" name="user_id" value="<?= (int)($form_user['id'] ?? $edit_id) ?>">

        <div class="mb-3">
            <label class="form-label small fw-semibold"><?= $t['name_lbl'] ?> <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($form_user['nama']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold"><?= $t['email_lbl'] ?> <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($form_user['email']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold"><?= $t['role_lbl'] ?></label>
            <select name="role" class="form-select">
                <option value="user" <?= ($form_user['role'] ?? 'user') === 'user' ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= ($form_user['role'] ?? 'user') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">
                <?= $t['pass_lbl'] ?> <?= $action === 'add' ? '<span class="text-danger">*</span>' : '' ?>
            </label>
            <input type="password" name="password" class="form-control"
                   placeholder="<?= htmlspecialchars($action === 'edit' ? $t['pass_hint_edt'] : $t['pass_hint_add']) ?>"
                   <?= $action === 'add' ? 'required' : '' ?>>
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
            <a href="users.php" class="btn btn-outline-secondary py-2 px-4 rounded-3"><?= $t['cancel_btn'] ?></a>
            <button type="submit" class="btn btn-coral py-2 px-4 rounded-3">
                <i class="bi bi-check-lg me-1"></i><?= $t['save_btn'] ?>
            </button>
        </div>
    </form>

<?php else: ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
            <p class="text-muted small mb-0"><?= $t['subheading'] ?></p>
        </div>
        <a href="users.php?action=add" class="btn btn-coral py-2 px-4 rounded-3">
            <i class="bi bi-person-plus me-1"></i><?= $t['add_btn'] ?>
        </a>
    </div>

    <form method="GET" action="users.php" class="bg-white border rounded-4 p-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <input type="text" name="q" class="form-control" placeholder="<?= htmlspecialchars($t['search_ph']) ?>" value="<?= htmlspecialchars($q) ?>">
            </div>
            <div class="col-12 col-md-3">
                <select name="role" class="form-select">
                    <option value=""><?= $t['all_roles'] ?></option>
                    <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-coral py-2 px-4 rounded-3"><?= $t['filter_btn'] ?></button>
            </div>
            <?php if ($q !== '' || $role_filter !== ''): ?>
                <div class="col-auto">
                    <a href="users.php" class="btn btn-outline-secondary py-2 px-3 rounded-3"><?= $t['reset_btn'] ?></a>
                </div>
            <?php endif; ?>
        </div>
    </form>

    <div class="bg-white border rounded-4 overflow-hidden">
        <?php if (empty($users)): ?>
            <div class="p-5 text-center text-muted small"><?= $t['empty'] ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 admin-table">
                    <thead>
                        <tr>
                            <th class="ps-4"><?= $t['col_user'] ?></th>
                            <th><?= $t['col_role'] ?></th>
                            <th><?= $t['col_bookings'] ?></th>
                            <th class="text-end pe-4"><?= $t['col_action'] ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u):
                            $is_self  = ((int)$u['id'] === (int)$current_admin['id']);
                            $is_admin = (($u['role'] ?? 'user') === 'admin');
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold" style="color: var(--bedly-navy);">
                                        <?= htmlspecialchars($u['nama']) ?>
                                        <?php if ($is_self): ?>
                                            <span class="badge bg-light text-dark border ms-1"><?= $t['you_badge'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted"><?= htmlspecialchars($u['email']) ?></div>
                                </td>
                                <td>
                                    <?php if ($is_admin): ?>
                                        <span class="badge" style="background: rgba(232,85,69,0.12); color: var(--bedly-coral);">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border">User</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$u['total_bookings'] ?></td>
                                <td class="text-end pe-4 text-nowrap">
                                    <?php if (!$is_self): ?>
                                        <form method="POST" action="users.php" class="d-inline me-1">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                            <input type="hidden" name="post_action" value="toggle_role">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="target_role" value="<?= $is_admin ? 'user' : 'admin' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3">
                                                <?= $is_admin ? 'Set User' : 'Set Admin' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="users.php?action=edit&id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-navy rounded-3 me-1" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if (!$is_self): ?>
                                        <form method="POST" action="users.php" class="d-inline" data-confirm="<?= htmlspecialchars($t['confirm_del']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                            <input type="hidden" name="post_action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/_footer.php'; ?>
