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

$t = [
    'page_title'     => $lang === 'en' ? 'Email Verification – bedly.' : 'Verifikasi Email – bedly.',
    'heading'        => $lang === 'en' ? 'Email Verification' : 'Verifikasi Email Akun',
    'ok_title'       => $lang === 'en' ? 'Email Verified Successfully!' : 'Email Berhasil Diverifikasi!',
    'ok_desc'        => $lang === 'en' ? 'Your account is now active. You can log in and book hotels.' : 'Akunmu sudah aktif. Silakan masuk untuk mulai memesan hotel.',
    'login_btn'      => $lang === 'en' ? 'Log in Now' : 'Masuk Sekarang',
    'err_invalid'    => $lang === 'en' ? 'Verification code is invalid or has expired. Please check or request a new code below.' : 'Kode verifikasi salah atau sudah kedaluwarsa. Silakan periksa kembali atau kirim ulang kode baru.',
    'pending_desc'   => $lang === 'en' ? 'Enter the 6-digit verification code sent to:' : 'Masukkan kode verifikasi 6 digit yang dikirim ke email:',
    'smtp_sent'      => $lang === 'en' ? 'Verification code email has been sent. Please check your inbox or spam folder.' : 'Email berisi kode verifikasi 6 digit telah dikirim. Silakan cek kotak masuk atau folder spam.',
    'code_label'     => $lang === 'en' ? '6-Digit Verification Code' : 'Kode Verifikasi (6 Digit)',
    'verify_btn'     => $lang === 'en' ? 'Verify Account' : 'Verifikasi Akun',
    'local_sim_note' => $lang === 'en'
        ? 'Localhost / SMTP Preview (SMTP unavailable): Use this verification code:'
        : 'Simulasi Kotak Masuk (jika SMTP tidak tersedia): Gunakan kode verifikasi berikut:',
    'resend_lbl'     => $lang === 'en' ? 'Didn\'t receive the code? Resend verification code:' : 'Belum menerima kode? Kirim ulang kode verifikasi:',
    'resend_btn'     => $lang === 'en' ? 'Resend Code' : 'Kirim Ulang Kode',
    'already_ok'     => $lang === 'en' ? 'This email is already verified. Please log in.' : 'Email ini sudah terverifikasi. Silakan langsung masuk.',
    'not_found'      => $lang === 'en' ? 'Email address not found.' : 'Alamat email tidak ditemukan.',
];

$status       = '';
$message      = '';
$preview_code = $_SESSION['pending_verify_code'] ?? '';
$email_hint   = trim($_GET['email'] ?? ($_SESSION['pending_verify_email'] ?? ''));
$sent_mode    = $_SESSION['pending_verify_mode'] ?? '';

// 1. Proses input kode verifikasi 6 digit (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $v_email = trim($_POST['verify_email'] ?? '');
    $v_code  = trim($_POST['verify_code'] ?? '');
    $email_hint = $v_email;

    if ($v_email === '' || $v_code === '') {
        $status  = 'error';
        $message = $t['err_invalid'];
    } else {
        $st = mysqli_prepare(
            $koneksi,
            "SELECT id, nama, email FROM users WHERE email = ? AND verify_token = ? AND (verify_expires IS NULL OR verify_expires >= NOW()) LIMIT 1"
        );
        mysqli_stmt_bind_param($st, 'ss', $v_email, $v_code);
        mysqli_stmt_execute($st);
        $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if ($u) {
            $uid = (int)$u['id'];
            $upd = mysqli_prepare($koneksi, "UPDATE users SET is_verified = 1, verify_token = NULL, verify_expires = NULL WHERE id = ?");
            mysqli_stmt_bind_param($upd, 'i', $uid);
            mysqli_stmt_execute($upd);

            unset($_SESSION['pending_verify_code'], $_SESSION['pending_verify_url'], $_SESSION['pending_verify_email'], $_SESSION['pending_verify_mode']);
            $status  = 'verified';
            $message = $t['ok_desc'];
        } else {
            $status  = 'error';
            $message = $t['err_invalid'];
        }
    }
}

// 2. Dukungan kompatibilitas jika ada klik tautan lama (?token=...)
$token = trim($_GET['token'] ?? '');
if ($status === '' && $token !== '') {
    $st = mysqli_prepare(
        $koneksi,
        "SELECT id, nama, email FROM users WHERE verify_token = ? AND (verify_expires IS NULL OR verify_expires >= NOW()) LIMIT 1"
    );
    mysqli_stmt_bind_param($st, 's', $token);
    mysqli_stmt_execute($st);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if ($u) {
        $uid = (int)$u['id'];
        $upd = mysqli_prepare($koneksi, "UPDATE users SET is_verified = 1, verify_token = NULL, verify_expires = NULL WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'i', $uid);
        mysqli_stmt_execute($upd);

        unset($_SESSION['pending_verify_code'], $_SESSION['pending_verify_url'], $_SESSION['pending_verify_email'], $_SESSION['pending_verify_mode']);
        $status  = 'verified';
        $message = $t['ok_desc'];
    } else {
        $status  = 'error';
        $message = $t['err_invalid'];
    }
}

// 3. Proses kirim ulang kode verifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_email'])) {
    $resend_email = trim($_POST['resend_email']);
    $email_hint   = $resend_email;

    $st = mysqli_prepare($koneksi, "SELECT id, nama, is_verified FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($st, 's', $resend_email);
    mysqli_stmt_execute($st);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if (!$u) {
        $status  = 'error';
        $message = $t['not_found'];
    } elseif ((int)$u['is_verified'] === 1) {
        $status  = 'verified';
        $message = $t['already_ok'];
    } else {
        $new_code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $uid      = (int)$u['id'];
        $upd      = mysqli_prepare($koneksi, "UPDATE users SET verify_token = ?, verify_expires = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'si', $new_code, $uid);
        mysqli_stmt_execute($upd);

        $verify_url = bedly_base_url() . '/verify.php?email=' . urlencode($resend_email);
        $mail_res   = bedly_send_verification_email($resend_email, $u['nama'], $new_code, $verify_url, $lang);

        $_SESSION['pending_verify_email'] = $resend_email;
        $_SESSION['pending_verify_code']  = $new_code;
        $_SESSION['pending_verify_mode']  = $mail_res['mode'];

        $preview_code = $new_code;
        $sent_mode    = $mail_res['mode'];
        $status       = 'pending';
    }
}

if ($status === '' && $email_hint !== '') {
    $status = 'pending';
}

$page_title = $t['page_title'];
include 'navbar.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6">
            <div class="bg-white border rounded-4 p-4 shadow-sm">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:42px;height:42px;background:#F3F4F6;color:var(--bedly-navy);">
                        <i class="bi bi-shield-lock fs-5"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-0" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
                </div>

                <?php if ($status === 'verified'): ?>
                    <div class="alert alert-success small rounded-3">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <strong><?= $t['ok_title'] ?></strong> <?= htmlspecialchars($message) ?>
                    </div>
                    <a href="login.php" class="btn btn-coral w-100 py-2 rounded-3">
                        <?= $t['login_btn'] ?>
                    </a>

                <?php else: ?>
                    <?php if ($status === 'error'): ?>
                        <div class="alert alert-danger small rounded-3">
                            <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($message) ?>
                        </div>
                    <?php elseif ($status === 'pending'): ?>
                        <p class="small text-muted mb-1"><?= $t['pending_desc'] ?></p>
                        <div class="fw-bold mb-3" style="color: var(--bedly-navy);"><?= htmlspecialchars($email_hint) ?></div>

                        <?php if ($sent_mode === 'smtp'): ?>
                            <div class="alert alert-success small rounded-3">
                                <i class="bi bi-send-check me-1"></i><?= $t['smtp_sent'] ?>
                            </div>
                        <?php elseif ($preview_code !== ''): ?>
                            <div class="bg-light border rounded-3 p-3 mb-3 small">
                                <div class="text-muted mb-1"><i class="bi bi-inbox me-1"></i><?= $t['local_sim_note'] ?></div>
                                <div class="fs-4 fw-bold font-monospace text-dark" style="letter-spacing: 6px;"><?= htmlspecialchars($preview_code) ?></div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Form Input Kode Verifikasi 6 Digit -->
                    <form method="POST" action="verify.php" class="mb-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="verify_email" class="form-control" required
                                   value="<?= htmlspecialchars($email_hint) ?>" placeholder="nama@email.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= $t['code_label'] ?></label>
                            <input type="text" name="verify_code" class="form-control form-control-lg text-center fw-bold font-monospace"
                                   maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code"
                                   placeholder="000000" style="letter-spacing: 8px;" required>
                        </div>
                        <button type="submit" class="btn btn-coral w-100 py-2 rounded-3 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i><?= $t['verify_btn'] ?>
                        </button>
                    </form>

                    <hr class="my-3">
                    <form method="POST" action="verify.php">
                        <label class="form-label small fw-semibold"><?= $t['resend_lbl'] ?></label>
                        <div class="input-group">
                            <input type="email" name="resend_email" class="form-control" required
                                   value="<?= htmlspecialchars($email_hint) ?>" placeholder="nama@email.com">
                            <button class="btn btn-navy" type="submit"><?= $t['resend_btn'] ?></button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
