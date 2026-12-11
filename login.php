<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] =$_GET['lang'];
}
$lang =$_SESSION['lang'] ?? 'id';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$t = [
    'page_title'   => $lang === 'en' ? 'Log in – bedly.' : 'Masuk – bedly.',
    'heading'      => $lang === 'en' ? 'Log in to bedly.' : 'Masuk ke Akun bedly.',
    'subheading'   => $lang === 'en' ? 'Save favorite hotels and manage your bookings easily.' : 'Simpan hotel favorit dan kelola pesananmu dengan mudah.',
    'email_lbl'    => $lang === 'en' ? 'Email Address' : 'Alamat Email',
    'email_ph'     => $lang === 'en' ? 'name@email.com' : 'nama@email.com',
    'pass_lbl'     => $lang === 'en' ? 'Password' : 'Kata Sandi',
    'pass_ph'      => $lang === 'en' ? 'Enter your password' : 'Masukkan kata sandi',
    'submit_btn'   => $lang === 'en' ? 'Log in' : 'Masuk',
    'no_account'   => $lang === 'en' ? "Don't have an account?" : 'Belum punya akun?',
    'register_lnk' => $lang === 'en' ? 'Sign up free' : 'Daftar gratis',
    'err_empty'    => $lang === 'en' ? 'Please enter your email and password.' : 'Email dan kata sandi wajib diisi.',
    'err_invalid'  => $lang === 'en' ? 'Incorrect email or password.' : 'Email atau kata sandi salah.',
    'err_unverified' => $lang === 'en' ? 'Your email has not been verified yet.' : 'Email kamu belum diverifikasi.',
    'verify_link'    => $lang === 'en' ? 'Verify email now' : 'Verifikasi email sekarang',
];

$error            = '';
$unverified_email = '';
$redirect         = $_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php';
if (stripos($redirect, 'http') === 0 || strpos($redirect, '//') === 0) {$redirect = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_bedly_features_schema($koneksi);
    $email    = trim($_POST['email'] ?? '');
    $password =$_POST['password'] ?? '';

    if ($email === '' ||$password === '') {
        $error =$t['err_empty'];
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama, password, role, is_verified FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's',$email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && password_verify($password,$user['password'])) {
            if ((int)($user['is_verified'] ?? 1) !== 1) {
                $error            = $t['err_unverified'];
                $unverified_email = $email;
            } else {
                $_SESSION['user_id']   = (int)$user['id'];
                $_SESSION['user_nama'] =$user['nama'];
                $_SESSION['user_role'] =$user['role'] ?? 'user';

                // Sinkronkan favorit tamu ke database saat berhasil login
                if (!empty($_SESSION['guest_favorites']) && is_array($_SESSION['guest_favorites'])) {
                    $ins = mysqli_prepare($koneksi, "INSERT IGNORE INTO favorites (user_id, hotel_id) VALUES (?, ?)");
                    foreach ($_SESSION['guest_favorites'] as$fid) {
                        $fid_int = (int)$fid;
                        if ($fid_int > 0) {
                            mysqli_stmt_bind_param($ins, 'ii', $_SESSION['user_id'],$fid_int);
                            mysqli_stmt_execute($ins);
                        }
                    }
                    unset($_SESSION['guest_favorites']);
                }

                if (($_SESSION['user_role'] ?? 'user') === 'admin' && $redirect === 'index.php') {
                    header('Location: admin/index.php');
                    exit;
                }

                header('Location: ' . $redirect);
                exit;
            }
        } else {
            $error =$t['err_invalid'];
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

                <?php if (isset($_GET['reset'])): ?>
                    <div class="alert alert-success py-2 small">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <?= $lang === 'en' ? 'Password updated! Please sign in with your new password.' : 'Kata sandi berhasil diperbarui! Silakan masuk dengan sandi baru.' ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
                        <?php if ($unverified_email !== ''): ?>
                            <div class="mt-1">
                                <a href="verify.php?email=<?= urlencode($unverified_email) ?>" class="fw-bold text-danger">
                                    <?= $t['verify_link'] ?> &rarr;
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= $t['email_lbl'] ?></label>
                        <input type="email" name="email" class="form-control"
                               placeholder="<?= htmlspecialchars($t['email_ph']) ?>"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0"><?= $t['pass_lbl'] ?></label>
                            <a href="forgot_password.php" class="small text-decoration-none fw-semibold" style="color: var(--bedly-coral);">
                                <?= $lang === 'en' ? 'Forgot password?' : 'Lupa kata sandi?' ?>
                            </a>
                        </div>
                        <input type="password" name="password" class="form-control"
                               placeholder="<?= htmlspecialchars($t['pass_ph']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-coral w-100 py-2 rounded-3 mb-2">
                        <?= $t['submit_btn'] ?>
                    </button>
                </form>

                <a href="google_auth.php" class="btn btn-outline-dark w-100 py-2 rounded-3 mb-3 d-inline-flex align-items-center justify-content-center gap-2 small fw-semibold">
                    <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a24.0 24.0 0 0 0 0 21.56l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    <span><?= $lang === 'en' ? 'Continue with Google' : 'Masuk dengan Google' ?></span>
                </a>

                <div class="text-center small text-muted">
                    <?= $t['no_account'] ?>
                    <a href="register.php" class="fw-bold text-decoration-none" style="color: var(--bedly-navy);">
                        <?= $t['register_lnk'] ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>