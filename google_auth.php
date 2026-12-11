<?php
require_once 'koneksi.php';
require_once 'google_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ensure_bedly_features_schema($koneksi);

$lang = $_SESSION['lang'] ?? 'id';

function bedly_oauth_login_user(mysqli $koneksi, string $email, string $nama): void {
    $st = mysqli_prepare($koneksi, "SELECT id, nama, role FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($st, 's', $email);
    mysqli_stmt_execute($st);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if ($user) {
        $uid = (int)$user['id'];
        $upd = mysqli_prepare($koneksi, "UPDATE users SET is_verified = 1 WHERE id = ? AND is_verified = 0");
        mysqli_stmt_bind_param($upd, 'i', $uid);
        mysqli_stmt_execute($upd);

        $_SESSION['user_id']   = $uid;
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_role'] = $user['role'];
    } else {
        $randPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $role     = 'user';
        $verified = 1;
        $ins = mysqli_prepare(
            $koneksi,
            "INSERT INTO users (nama, email, password, role, is_verified) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($ins, 'ssssi', $nama, $email, $randPass, $role, $verified);
        mysqli_stmt_execute($ins);

        $_SESSION['user_id']   = mysqli_insert_id($koneksi);
        $_SESSION['user_nama'] = $nama;
        $_SESSION['user_role'] = 'user';
    }
}

$error = '';

// 1. Callback dari Google OAuth 2.0 (?code=...&state=...)
if (isset($_GET['code']) && bedly_google_enabled()) {
    $state = $_GET['state'] ?? '';
    if (!hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) {
        $error = 'State OAuth tidak valid.';
    } else {
        unset($_SESSION['google_oauth_state']);
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $_GET['code'],
                'client_id'     => BEDLY_GOOGLE_CLIENT_ID,
                'client_secret' => BEDLY_GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => bedly_google_redirect_uri(),
                'grant_type'    => 'authorization_code',
            ]),
            CURLOPT_TIMEOUT        => 15,
        ]);
        $tokenResp = curl_exec($ch);
        curl_close($ch);

        $tokenData = json_decode((string)$tokenResp, true);
        if (!empty($tokenData['access_token'])) {
            $ch2 = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
                CURLOPT_TIMEOUT        => 15,
            ]);
            $profileResp = curl_exec($ch2);
            curl_close($ch2);

            $profile = json_decode((string)$profileResp, true);
            if (!empty($profile['email'])) {
                bedly_oauth_login_user($koneksi, $profile['email'], $profile['name'] ?? explode('@', $profile['email'])[0]);
                header('Location: index.php');
                exit;
            }
        }
        $error = 'Gagal mengambil profil akun Google.';
    }
}

// 2. Jika Google Client ID & Secret terisi, langsung redirect ke layar consent Google
if (bedly_google_enabled() && !isset($_GET['code']) && $error === '') {
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id'     => BEDLY_GOOGLE_CLIENT_ID,
        'redirect_uri'  => bedly_google_redirect_uri(),
        'response_type' => 'code',
        'scope'         => 'email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
    ]);
    header('Location: ' . $authUrl);
    exit;
}

// 3. Mode Demo / Sandbox Lokal (jika Client ID Google Cloud belum diisi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sandbox_google_email'])) {
    if (!bedly_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tidak valid.';
    } else {
        $gEmail = trim($_POST['sandbox_google_email']);
        $gName  = trim($_POST['sandbox_google_name'] ?? '');
        if (!filter_var($gEmail, FILTER_VALIDATE_EMAIL) || $gName === '') {
            $error = 'Masukkan nama dan email Google yang valid.';
        } else {
            bedly_oauth_login_user($koneksi, $gEmail, $gName);
            header('Location: index.php');
            exit;
        }
    }
}

$page_title = 'Google OAuth – bedly.';
include 'navbar.php';
?>

<main class="container my-5" style="max-width: 520px;">
    <div class="bg-white border rounded-4 p-4 p-md-5 shadow-sm">
        <div class="d-flex align-items-center gap-3 mb-3">
            <svg width="28" height="28" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a24.0 24.0 0 0 0 0 21.56l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
            <div>
                <h1 class="h5 fw-bold mb-0" style="color: var(--bedly-navy);">Google OAuth 2.0</h1>
                <div class="small text-muted">Masuk cepat dengan akun Google</div>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="alert alert-light border small text-muted mb-4">
            <strong>Status Konfigurasi:</strong> Client ID Google Cloud belum diisi di <code>google_config.php</code> (Redirect URI: <code><?= htmlspecialchars(bedly_google_redirect_uri()) ?></code>). Anda dapat mengisi Client ID/Secret untuk OAuth live, atau gunakan simulasi akun Google di bawah ini untuk demo lokal.
        </div>

        <form method="POST" action="google_auth.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bedly_csrf_token()) ?>">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Nama Akun Google</label>
                <input type="text" name="sandbox_google_name" class="form-control" value="Muhammad Fakhri" required>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Email Google</label>
                <input type="email" name="sandbox_google_email" class="form-control" value="fakhriabdullah743@gmail.com" required>
            </div>
            <button type="submit" class="btn btn-navy w-100 py-2 rounded-3 fw-semibold mb-3">
                Lanjutkan sebagai Akun Google
            </button>
        </form>

        <div class="text-center small">
            <a href="login.php" class="text-muted text-decoration-none">Kembali ke halaman masuk</a>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
