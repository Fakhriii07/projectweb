<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=ganti.php');
    exit;
}

$t = [
    'page_title' => $lang === 'en' ? 'Change Password – bedly.' : 'Ganti Kata Sandi – bedly.',
    'heading'    => $lang === 'en' ? 'Change Password' : 'Ganti Kata Sandi',
    'subheading' => $lang === 'en' ? 'Keep your bedly. account secure with a strong password.' : 'Jaga keamanan akun bedly. milikmu dengan kata sandi yang kuat.',
    'old_pass'   => $lang === 'en' ? 'Current Password' : 'Kata Sandi Lama',
    'new_pass'   => $lang === 'en' ? 'New Password' : 'Kata Sandi Baru',
    'new_ph'     => $lang === 'en' ? 'Min. 6 chars, 1 uppercase, 1 number' : 'Min. 6 karakter, 1 huruf besar, 1 angka',
    'save_btn'   => $lang === 'en' ? 'Save New Password' : 'Simpan Kata Sandi',
    'back_home'  => $lang === 'en' ? 'Back to Home' : 'Kembali ke Beranda',
    'err_old'    => $lang === 'en' ? 'Current password is incorrect.' : 'Kata sandi lama tidak sesuai.',
    'err_short'  => $lang === 'en' ? 'New password must be at least 6 characters and include 1 uppercase letter and 1 number.' : 'Kata sandi baru minimal 6 karakter dan wajib mengandung huruf besar serta angka.',
    'msg_ok'     => $lang === 'en' ? 'Password updated successfully.' : 'Kata sandi berhasil diperbarui.',
];

$msg   = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid  = (int)$_SESSION['user_id'];
    $lama = $_POST['sandi_lama'] ?? '';
    $baru = $_POST['sandi_baru'] ?? '';

    $stmt = mysqli_prepare($koneksi, "SELECT password FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$user || !password_verify($lama, $user['password'])) {
        $error = $t['err_old'];
    } elseif (!bedly_validate_password($baru)) {
        $error = $t['err_short'];
    } else {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $upd  = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'si', $hash, $uid);
        mysqli_stmt_execute($upd);
        $msg = $t['msg_ok'];
    }
}

$page_title = $t['page_title'];
include 'navbar.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-5">
            <div class="bg-white border rounded-4 p-4 shadow-sm">
                <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
                <p class="small text-muted mb-4"><?= $t['subheading'] ?></p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($msg !== ''): ?>
                    <div class="alert alert-success py-2 small">
                        <i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($msg) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="ganti.php">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= $t['old_pass'] ?></label>
                        <input type="password" name="sandi_lama" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold"><?= $t['new_pass'] ?></label>
                        <input type="password" name="sandi_baru" class="form-control"
                               placeholder="<?= htmlspecialchars($t['new_ph']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-navy w-100 py-2 rounded-3 mb-3">
                        <?= $t['save_btn'] ?>
                    </button>
                </form>

                <div class="text-center small">
                    <a href="index.php" class="text-muted text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i><?= $t['back_home'] ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>