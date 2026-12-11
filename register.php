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

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

ensure_bedly_features_schema($koneksi);

$t = [
    'page_title'  => $lang === 'en' ? 'Sign up – bedly.' : 'Daftar Akun – bedly.',
    'heading'     => $lang === 'en' ? 'Create a New Account' : 'Buat Akun Baru',
    'subheading'  => $lang === 'en' ? 'Sign up for free and verify your email to start booking.' : 'Daftar gratis dan verifikasi emailmu untuk mulai memesan.',
    'name_lbl'    => $lang === 'en' ? 'Full Name' : 'Nama Lengkap',
    'name_ph'     => $lang === 'en' ? 'Enter your full name' : 'Masukkan nama lengkap',
    'email_lbl'   => $lang === 'en' ? 'Email Address' : 'Alamat Email',
    'email_ph'    => $lang === 'en' ? 'name@email.com' : 'nama@email.com',
    'pass_lbl'    => $lang === 'en' ? 'Password' : 'Kata Sandi',
    'pass_ph'     => $lang === 'en' ? 'Min. 6 chars, 1 uppercase, 1 number' : 'Min. 6 karakter, 1 huruf besar, 1 angka',
    'submit_btn'  => $lang === 'en' ? 'Sign up' : 'Daftar Sekarang',
    'has_account' => $lang === 'en' ? 'Already have an account?' : 'Sudah punya akun?',
    'login_lnk'   => $lang === 'en' ? 'Log in' : 'Masuk',
    'err_fields'  => $lang === 'en' ? 'Please fill in your name and a valid email address.' : 'Nama lengkap dan alamat email valid wajib diisi.',
    'err_pass'    => $lang === 'en' ? 'Password must be at least 6 characters and include at least 1 uppercase letter and 1 number.' : 'Kata sandi minimal 6 karakter dan wajib mengandung huruf besar serta angka.',
    'err_exists'  => $lang === 'en' ? 'This email is already registered. Please log in.' : 'Email sudah terdaftar. Silakan langsung masuk.',
    'err_failed'  => $lang === 'en' ? 'Registration failed. Please try again.' : 'Gagal mendaftar. Silakan coba lagi.',
];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = $t['err_fields'];
    } elseif (!bedly_validate_password($password)) {
        $error = $t['err_pass'];
    } else {
        $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, 's', $email);
        mysqli_stmt_execute($cek);

        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = $t['err_exists'];
        } else {
            $hash         = password_hash($password, PASSWORD_DEFAULT);
            $verify_code  = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $is_verified  = 0;

            $ins = mysqli_prepare(
                $koneksi,
                "INSERT INTO users (nama, email, password, is_verified, verify_token, verify_expires) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))"
            );
            mysqli_stmt_bind_param($ins, 'sssis', $nama, $email, $hash, $is_verified, $verify_code);

            if (mysqli_stmt_execute($ins)) {
                $verify_url = bedly_base_url() . '/verify.php?email=' . urlencode($email);
                $mail_res   = bedly_send_verification_email($email, $nama, $verify_code, $verify_url, $lang);

                $_SESSION['pending_verify_email'] = $email;
                $_SESSION['pending_verify_code']  = $verify_code;
                $_SESSION['pending_verify_mode']  = $mail_res['mode'];

                header('Location: verify.php?email=' . urlencode($email));
                exit;
            } else {
                $error = $t['err_failed'];
            }
        }
    }
}

$page_title =$t['page_title'];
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

                <form method="POST" action="register.php">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= $t['name_lbl'] ?></label>
                        <input type="text" name="nama" class="form-control"
                               placeholder="<?= htmlspecialchars($t['name_ph']) ?>"
                               value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= $t['email_lbl'] ?></label>
                        <input type="email" name="email" class="form-control"
                               placeholder="<?= htmlspecialchars($t['email_ph']) ?>"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold"><?= $t['pass_lbl'] ?></label>
                        <input type="password" name="password" class="form-control"
                               placeholder="<?= htmlspecialchars($t['pass_ph']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-coral w-100 py-2 rounded-3 mb-2">
                        <?= $t['submit_btn'] ?>
                    </button>
                </form>

                <a href="google_auth.php" class="btn btn-outline-dark w-100 py-2 rounded-3 mb-3 d-inline-flex align-items-center justify-content-center gap-2 small fw-semibold">
                    <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a24.0 24.0 0 0 0 0 21.56l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    <span><?= $lang === 'en' ? 'Sign up with Google' : 'Daftar dengan Google' ?></span>
                </a>

                <div class="text-center small text-muted">
                    <?= $t['has_account'] ?>
                    <a href="login.php" class="fw-bold text-decoration-none" style="color: var(--bedly-navy);">
                        <?= $t['login_lnk'] ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>