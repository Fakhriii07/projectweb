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
];

$error    = '';$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php';
if (strpos($redirect, 'http') === 0 || strpos($redirect, '//') === 0) {$redirect = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password =$_POST['password'] ?? '';

    if ($email === '' ||$password === '') {
        $error =$t['err_empty'];
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's',$email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && password_verify($password,$user['password'])) {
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

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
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
                        <label class="form-label small fw-semibold"><?= $t['pass_lbl'] ?></label>
                        <input type="password" name="password" class="form-control"
                               placeholder="<?= htmlspecialchars($t['pass_ph']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-coral w-100 py-2 rounded-3 mb-3">
                        <?= $t['submit_btn'] ?>
                    </button>
                </form>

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