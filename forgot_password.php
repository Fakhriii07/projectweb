<?php
require_once 'koneksi.php';
require_once 'mail_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

ensure_bedly_features_schema($koneksi);

$step       = $_SESSION['reset_step'] ?? 'request';
$email_hint = $_SESSION['reset_email'] ?? '';
$sent_mode  = $_SESSION['reset_mode'] ?? '';
$error      = '';
$success    = '';

if (isset($_GET['restart'])) {
    unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_mode']);
    header('Location: forgot_password.php');
    exit;
}

// Tahap 1: Minta OTP Reset Password via Email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_otp'])) {
    if (!bedly_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $email_hint = $email;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = $lang === 'en' ? 'Please enter a valid email address.' : 'Masukkan alamat email yang valid.';
        } else {
            $st = mysqli_prepare($koneksi, "SELECT id, nama, email FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($st, 's', $email);
            mysqli_stmt_execute($st);
            $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

            if (!$u) {
                $error = $lang === 'en' ? 'Email address is not registered.' : 'Alamat email tidak terdaftar.';
            } else {
                $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $uid = (int)$u['id'];

                $upd = mysqli_prepare($koneksi, "UPDATE users SET verify_token = ?, verify_expires = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?");
                mysqli_stmt_bind_param($upd, 'si', $otp, $uid);
                mysqli_stmt_execute($upd);

                $mail_res = bedly_send_reset_otp_email($email, $u['nama'], $otp, $lang);

                $_SESSION['reset_step']  = 'verify';
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_mode']  = $mail_res['mode'];
                $step      = 'verify';
                $sent_mode = $mail_res['mode'];
            }
        }
    }
}

// Tahap 2: Verifikasi OTP 6 Digit & Simpan Kata Sandi Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    if (!bedly_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $otp      = trim($_POST['otp_code'] ?? '');
        $new_pass = $_POST['new_password'] ?? '';
        $email_hint = $email;
        $step       = 'verify';

        if (!bedly_validate_password($new_pass)) {
            $error = $lang === 'en'
                ? 'New password must be at least 6 characters with an uppercase letter and a number.'
                : 'Kata sandi baru minimal 6 karakter, wajib ada huruf besar dan angka.';
        } else {
            $st = mysqli_prepare(
                $koneksi,
                "SELECT id FROM users WHERE email = ? AND verify_token = ? AND (verify_expires IS NULL OR verify_expires >= NOW()) LIMIT 1"
            );
            mysqli_stmt_bind_param($st, 'ss', $email, $otp);
            mysqli_stmt_execute($st);
            $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

            if (!$u) {
                $error = $lang === 'en' ? 'Invalid or expired OTP code.' : 'Kode OTP salah atau sudah kedaluwarsa.';
            } else {
                $uid  = (int)$u['id'];
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd  = mysqli_prepare($koneksi, "UPDATE users SET password = ?, is_verified = 1, verify_token = NULL, verify_expires = NULL WHERE id = ?");
                mysqli_stmt_bind_param($upd, 'si', $hash, $uid);
                mysqli_stmt_execute($upd);

                unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_mode']);
                header('Location: login.php?reset=1');
                exit;
            }
        }
    }
}

$csrf_token = bedly_csrf_token();
$page_title = ($lang === 'en' ? 'Reset Password via OTP' : 'Reset Kata Sandi via Email OTP') . ' – bedly.';
include 'navbar.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-5">
            <div class="bg-white border rounded-4 p-4 shadow-sm">
                <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
                    <?= $lang === 'en' ? 'Reset Password' : 'Reset Kata Sandi' ?>
                </h1>
                <p class="small text-muted mb-4">
                    <?= $lang === 'en' ? 'We will send a 6-digit OTP code to your registered email.' : 'Kami akan mengirimkan kode OTP 6 digit ke email terdaftar kamu.' ?>
                </p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($step === 'request'): ?>
                    <form method="POST" action="forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($email_hint) ?>" placeholder="nama@email.com">
                        </div>
                        <button type="submit" name="request_otp" value="1" class="btn btn-coral w-100 py-2 rounded-3 mb-3 fw-semibold">
                            <i class="bi bi-envelope-paper me-1"></i><?= $lang === 'en' ? 'Send OTP Code' : 'Kirim Kode OTP' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <?php if ($sent_mode === 'smtp'): ?>
                        <div class="alert alert-success py-2 small">
                            <i class="bi bi-send-check me-1"></i>
                            <?= $lang === 'en' ? 'OTP code sent to' : 'Kode OTP telah dikirim ke' ?> <strong><?= htmlspecialchars($email_hint) ?></strong>.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email_hint) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= $lang === 'en' ? '6-Digit OTP Code' : 'Kode OTP (6 Digit)' ?></label>
                            <input type="text" name="otp_code" class="form-control form-control-lg text-center fw-bold font-monospace"
                                   maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="000000" style="letter-spacing: 8px;" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold"><?= $lang === 'en' ? 'New Password' : 'Kata Sandi Baru' ?></label>
                            <input type="password" name="new_password" class="form-control"
                                   placeholder="Min. 6 karakter, huruf besar &amp; angka" required>
                        </div>
                        <button type="submit" name="confirm_reset" value="1" class="btn btn-coral w-100 py-2 rounded-3 mb-3 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i><?= $lang === 'en' ? 'Save New Password' : 'Simpan Kata Sandi Baru' ?>
                        </button>
                    </form>
                    <div class="text-center small">
                        <a href="forgot_password.php?restart=1" class="text-muted text-decoration-none">
                            <?= $lang === 'en' ? 'Request a new OTP / change email' : 'Kirim ulang OTP / ganti email' ?>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="text-center small text-muted mt-3 pt-3 border-top">
                    <a href="login.php" class="fw-bold text-decoration-none" style="color: var(--bedly-navy);">
                        <i class="bi bi-arrow-left me-1"></i><?= $lang === 'en' ? 'Back to Login' : 'Kembali ke Halaman Masuk' ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
