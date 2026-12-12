<?php
// Konfigurasi SMTP (isi untuk mengirim email verifikasi & E-Voucher asli lewat Gmail/SMTP)
// Contoh Gmail: host='smtp.gmail.com', port=587, user='emailkamu@gmail.com', pass='app_password_16_digit'
define('BEDLY_SMTP_HOST', 'smtp.gmail.com');
define('BEDLY_SMTP_PORT', 587);
define('BEDLY_SMTP_USER', getenv('BEDLY_SMTP_USER') ?: 'fakhriabdullah743@gmail.com');
define('BEDLY_SMTP_PASS', getenv('BEDLY_SMTP_PASS') ?: 'yjpmjsbliewxpkuw');
define('BEDLY_MAIL_FROM', 'no-reply@bedly.id');
define('BEDLY_MAIL_NAME', 'bedly.');
define('BEDLY_MAIL_WEBHOOK_URL', getenv('BEDLY_MAIL_WEBHOOK_URL') ?: 'https://script.google.com/macros/s/AKfycbwCtzAykNM_1tp9Aw5LjSboq_272PiO0EyPFDAi0qwmEVJPaBO3nvIP6JUMKc_TCULPzA/exec');

function bedly_base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $scheme . '://' . $host . $dir;
}

function bedly_smtp_read($fp): string {
    $data = '';
    while ($line = fgets($fp, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function bedly_smtp_cmd($fp, string $cmd, string $expectCode): bool {
    fwrite($fp, $cmd . "\r\n");
    $resp = bedly_smtp_read($fp);
    return str_starts_with($resp, $expectCode);
}

function bedly_send_email(string $to_email, string $to_name, string $subject, string $htmlBody): array {
    if ($to_email === '' || !filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'mode' => 'invalid_email', 'error' => 'Email tujuan tidak valid.'];
    }

    // 1. Prioritas utama: kirim lewat HTTPS Webhook (Google Apps Script port 443, anti-blokir port SMTP)
    if (BEDLY_MAIL_WEBHOOK_URL !== '' && function_exists('curl_init')) {
        $ch = curl_init(BEDLY_MAIL_WEBHOOK_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'to'      => $to_email,
                'name'    => $to_name,
                'subject' => $subject,
                'html'    => $htmlBody,
            ]),
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 400 && $resp !== false) {
            $json = json_decode($resp, true);
            if (!is_array($json) || !empty($json['ok'])) {
                return ['sent' => true, 'mode' => 'smtp'];
            }
        }
        $errMsg = 'Webhook email gagal (HTTP ' . $httpCode . '): ' . ($curlErr ?: substr((string)$resp, 0, 150));
        @file_put_contents(__DIR__ . '/mail_error.log', '[' . date('Y-m-d H:i:s') . '] ' . $errMsg . PHP_EOL, FILE_APPEND);
        return ['sent' => false, 'mode' => 'smtp_failed', 'error' => $errMsg];
    }

    // 2. Jika kredensial SMTP diisi, kirim via SMTP TLS/SSL
    if (BEDLY_SMTP_USER !== '' && BEDLY_SMTP_PASS !== '') {
        $smtpIp = gethostbyname(BEDLY_SMTP_HOST);
        $ctx = stream_context_create([
            'ssl' => [
                'peer_name'         => BEDLY_SMTP_HOST,
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errMsg = '';
        $isDirectSsl = ((int)BEDLY_SMTP_PORT === 465);
        $scheme = $isDirectSsl ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client(
            $scheme . $smtpIp . ':' . (int)BEDLY_SMTP_PORT,
            $errno,
            $errstr,
            6,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if (!$fp && !$isDirectSsl) {
            // Fallback ke SSL port 465 jika port 587 terblokir
            $fp = @stream_socket_client(
                'ssl://' . $smtpIp . ':465',
                $errno,
                $errstr,
                6,
                STREAM_CLIENT_CONNECT,
                $ctx
            );
            $isDirectSsl = (bool)$fp;
        }

        if ($fp) {
            stream_set_timeout($fp, 6);
            $greet = bedly_smtp_read($fp);
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';
            bedly_smtp_cmd($fp, 'EHLO ' . $ehloHost, '250');

            $tlsOk = $isDirectSsl;
            if (!$isDirectSsl) {
                if (bedly_smtp_cmd($fp, 'STARTTLS', '220')) {
                    $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                    if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                        $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                    }
                    $tlsOk = (bool)@stream_socket_enable_crypto($fp, true, $cryptoMethod);
                    if ($tlsOk) {
                        bedly_smtp_cmd($fp, 'EHLO ' . $ehloHost, '250');
                    } else {
                        $errMsg = 'STARTTLS crypto handshake gagal (cek ekstensi php_openssl di WAMP).';
                    }
                } else {
                    $errMsg = 'Server SMTP menolak perintah STARTTLS.';
                }
            }

            if ($tlsOk) {
                if (bedly_smtp_cmd($fp, 'AUTH LOGIN', '334')
                    && bedly_smtp_cmd($fp, base64_encode(BEDLY_SMTP_USER), '334')
                    && bedly_smtp_cmd($fp, base64_encode(BEDLY_SMTP_PASS), '235')
                ) {
                    $from = BEDLY_SMTP_USER;
                    $fromDomain = substr(strrchr($from, '@') ?: '@bedly.my.id', 1);
                    bedly_smtp_cmd($fp, "MAIL FROM:<{$from}>", '250');
                    bedly_smtp_cmd($fp, "RCPT TO:<{$to_email}>", '250');
                    if (bedly_smtp_cmd($fp, 'DATA', '354')) {
                        $msgId    = '<' . bin2hex(random_bytes(8)) . '@' . $fromDomain . '>';
                        $headers  = "Date: " . date('r') . "\r\n";
                        $headers .= "Message-ID: {$msgId}\r\n";
                        $headers .= "From: " . BEDLY_MAIL_NAME . " <{$from}>\r\n";
                        $headers .= "To: " . ($to_name !== '' ? "{$to_name} <{$to_email}>" : "<{$to_email}>") . "\r\n";
                        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
                        $headers .= "MIME-Version: 1.0\r\n";
                        $headers .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
                        $normBody = str_replace(["\r\n", "\r", "\n"], "\r\n", $htmlBody);
                        fwrite($fp, $headers . $normBody . "\r\n.\r\n");
                        $dataResp = bedly_smtp_read($fp);
                        $ok = str_starts_with($dataResp, '250');
                        fwrite($fp, "QUIT\r\n");
                        fclose($fp);
                        if ($ok) {
                            return ['sent' => true, 'mode' => 'smtp'];
                        }
                        $errMsg = 'SMTP DATA ditolak: ' . trim($dataResp);
                    } else {
                        $errMsg = 'SMTP DATA command gagal.';
                    }
                } else {
                    $errMsg = 'Autentikasi Gmail SMTP gagal (cek email/App Password).';
                }
            }
            @fclose($fp);
        } else {
            $errMsg = "Gagal konek ke SMTP ({$errno}: {$errstr}).";
        }

        @file_put_contents(__DIR__ . '/mail_error.log', '[' . date('Y-m-d H:i:s') . '] ' . $errMsg . PHP_EOL, FILE_APPEND);
        return ['sent' => false, 'mode' => 'smtp_failed', 'error' => $errMsg];
    }

    // Fallback simulasi lokal (untuk WAMP localhost tanpa server SMTP)
    return ['sent' => false, 'mode' => 'local_preview'];
}

function bedly_send_verification_email(string $to_email, string $to_name, string $verify_code, string $verify_url = '', string $lang = 'id'): array {
    $subject = ($lang === 'en' ? 'Account Verification Code: ' : 'Kode Verifikasi Akun bedly.: ') . $verify_code;
    $pageUrl = $verify_url !== '' ? $verify_url : (bedly_base_url() . '/verify.php?email=' . urlencode($to_email));
    $validUntil = date('d M Y, H:i', strtotime('+24 hours'));

    $htmlBody = '
        <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #DFE3E8;border-radius:14px;background:#ffffff;">
            <div style="border-bottom:2px dashed #E5E7EB;padding-bottom:14px;margin-bottom:16px;">
                <h2 style="color:#182442;margin:0;">bedly<span style="color:#E85545;">.</span> <span style="font-size:13px;color:#6B7280;font-weight:normal;">Keamanan Akun</span></h2>
            </div>
            <p style="color:#1F2937;margin-top:0;">Halo <strong>' . htmlspecialchars($to_name) . '</strong>, masukkan kode verifikasi berikut untuk mengaktifkan akun <strong>bedly.</strong> kamu:</p>
            <div style="background:#FFF8F7;border:1px solid #FADBD8;border-radius:10px;padding:18px;margin:16px 0;text-align:center;">
                <span style="display:inline-block;background:#FEE2E2;color:#E85545;font-size:11px;font-weight:bold;padding:4px 10px;border-radius:999px;letter-spacing:0.5px;margin-bottom:10px;">KODE VERIFIKASI EMAIL</span>
                <div style="font-size:32px;font-weight:bold;color:#182442;letter-spacing:8px;font-family:monospace;margin:6px 0;">' . htmlspecialchars($verify_code) . '</div>
                <div style="font-size:12px;color:#6B7280;">Jangan bagikan kode ini kepada siapa pun.</div>
            </div>
            <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:14px;margin:14px 0;">
                <table style="width:100%;font-size:13px;border-collapse:collapse;">
                    <tr><td style="padding:5px 0;color:#6B7280;">Nama Pengguna</td><td style="padding:5px 0;font-weight:bold;text-align:right;color:#182442;">' . htmlspecialchars($to_name) . '</td></tr>
                    <tr><td style="padding:5px 0;color:#6B7280;">Email Terdaftar</td><td style="padding:5px 0;font-weight:bold;text-align:right;color:#182442;">' . htmlspecialchars($to_email) . '</td></tr>
                    <tr><td style="padding:5px 0;color:#6B7280;">Status</td><td style="padding:5px 0;font-weight:bold;text-align:right;color:#E85545;">Menunggu Verifikasi</td></tr>
                    <tr><td style="padding:5px 0;color:#6B7280;">Berlaku Hingga</td><td style="padding:5px 0;font-weight:bold;text-align:right;color:#182442;">' . $validUntil . '</td></tr>
                </table>
            </div>
            <p style="margin:20px 0 8px;">
                <a href="' . htmlspecialchars($pageUrl) . '" style="background:#E85545;color:#fff;padding:11px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
                    Buka Halaman Verifikasi
                </a>
            </p>
            <p style="color:#6B7280;font-size:12px;margin-bottom:0;">Jika kamu tidak merasa mendaftar di bedly., abaikan email ini.</p>
        </div>';

    return bedly_send_email($to_email, $to_name, $subject, $htmlBody);
}

function bedly_send_reset_otp_email(string $to_email, string $to_name, string $otp_code, string $lang = 'id'): array {
    $subject = ($lang === 'en' ? 'Password Reset OTP Code: ' : 'Kode OTP Reset Kata Sandi bedly.: ') . $otp_code;
    $validUntil = date('d M Y, H:i', strtotime('+15 minutes'));

    $htmlBody = '
        <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #DFE3E8;border-radius:14px;background:#ffffff;">
            <div style="border-bottom:2px dashed #E5E7EB;padding-bottom:14px;margin-bottom:16px;">
                <h2 style="color:#182442;margin:0;">bedly<span style="color:#E85545;">.</span> <span style="font-size:13px;color:#6B7280;font-weight:normal;">Reset Kata Sandi</span></h2>
            </div>
            <p style="color:#1F2937;margin-top:0;">Halo <strong>' . htmlspecialchars($to_name) . '</strong>, kami menerima permintaan reset kata sandi untuk akun <strong>bedly.</strong> kamu.</p>
            <div style="background:#F8FAFC;border:1px solid #CBD5E1;border-radius:10px;padding:18px;margin:16px 0;text-align:center;">
                <span style="display:inline-block;background:#E2E8F0;color:#182442;font-size:11px;font-weight:bold;padding:4px 10px;border-radius:999px;letter-spacing:0.5px;margin-bottom:10px;">KODE OTP RESET SANDI</span>
                <div style="font-size:32px;font-weight:bold;color:#182442;letter-spacing:8px;font-family:monospace;margin:6px 0;">' . htmlspecialchars($otp_code) . '</div>
                <div style="font-size:12px;color:#6B7280;">Berlaku hingga ' . $validUntil . ' (15 menit). Jangan bagikan kepada siapa pun.</div>
            </div>
            <p style="color:#6B7280;font-size:12px;margin-bottom:0;">Jika kamu tidak meminta reset kata sandi, abaikan email ini. Akun kamu tetap aman.</p>
        </div>';

    return bedly_send_email($to_email, $to_name, $subject, $htmlBody);
}

function bedly_send_evoucher_email(mysqli $koneksi, string $kode_booking, string $override_email = '', string $lang = 'id'): array {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT b.*, h.nama_hotel, h.kota, h.alamat, u.email AS user_email, u.nama AS user_name
         FROM bookings b
         JOIN hotels h ON b.hotel_id = h.id
         JOIN users u ON b.user_id = u.id
         WHERE b.kode_booking = ? LIMIT 1"
    );
    if (!$stmt) {
        return ['sent' => false, 'mode' => 'query_error'];
    }
    mysqli_stmt_bind_param($stmt, 's', $kode_booking);
    mysqli_stmt_execute($stmt);
    $b = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$b) {
        return ['sent' => false, 'mode' => 'not_found'];
    }

    $toEmail = trim($override_email !== '' ? $override_email : ($b['user_email'] ?? ''));
    $toName  = trim($b['nama_tamu'] ?: ($b['user_name'] ?? 'Tamu Bedly'));
    $subject = ($lang === 'en' ? 'E-Voucher Booking Confirmed: ' : 'E-Voucher Pesanan Hotel: ') . $b['kode_booking'];

    $pesananUrl = bedly_base_url() . '/pesanan.php?booked=' . urlencode($b['kode_booking']);
    $totalText  = 'Rp ' . number_format((int)$b['total_harga'], 0, ',', '.');
    $refHtml    = !empty($b['payment_ref'])
        ? '<tr><td style="padding:6px 0;color:#6B7280;">Ref. Pembayaran</td><td style="padding:6px 0;font-weight:bold;text-align:right;">' . htmlspecialchars($b['payment_ref']) . '</td></tr>'
        : '';

    $htmlBody = '
        <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #DFE3E8;border-radius:14px;background:#ffffff;">
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px dashed #E5E7EB;padding-bottom:14px;margin-bottom:16px;">
                <h2 style="color:#182442;margin:0;">bedly<span style="color:#E85545;">.</span> <span style="font-size:13px;color:#6B7280;font-weight:normal;">Official E-Voucher</span></h2>
            </div>
            <p style="color:#1F2937;margin-top:0;">Halo <strong>' . htmlspecialchars($toName) . '</strong>, pesanan hotel kamu sudah <strong>Terkonfirmasi</strong>!</p>
            <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:16px;margin:16px 0;">
                <div style="font-size:12px;color:#6B7280;">KODE BOOKING</div>
                <div style="font-size:20px;font-weight:bold;color:#182442;letter-spacing:1px;margin-bottom:10px;">' . htmlspecialchars($b['kode_booking']) . '</div>
                <div style="font-size:16px;font-weight:bold;color:#182442;">' . htmlspecialchars($b['nama_hotel']) . '</div>
                <div style="font-size:13px;color:#4B5563;margin-bottom:12px;">' . htmlspecialchars($b['alamat'] . ', ' . $b['kota']) . '</div>
                <table style="width:100%;font-size:13px;border-collapse:collapse;">
                    <tr><td style="padding:6px 0;color:#6B7280;">Tipe Kamar</td><td style="padding:6px 0;font-weight:bold;text-align:right;">' . htmlspecialchars($b['tipe_kamar']) . ' (' . (int)$b['jumlah_kamar'] . ' Kamar)</td></tr>
                    <tr><td style="padding:6px 0;color:#6B7280;">Check-in</td><td style="padding:6px 0;font-weight:bold;text-align:right;">' . date('d M Y', strtotime($b['checkin'])) . '</td></tr>
                    <tr><td style="padding:6px 0;color:#6B7280;">Check-out</td><td style="padding:6px 0;font-weight:bold;text-align:right;">' . date('d M Y', strtotime($b['checkout'])) . '</td></tr>
                    <tr><td style="padding:6px 0;color:#6B7280;">Metode Pembayaran</td><td style="padding:6px 0;font-weight:bold;text-align:right;">' . htmlspecialchars($b['metode_pembayaran']) . '</td></tr>
                    ' . $refHtml . '
                    <tr style="border-top:1px solid #E5E7EB;"><td style="padding:10px 0 0;font-weight:bold;color:#182442;">Total Dibayar</td><td style="padding:10px 0 0;font-weight:bold;font-size:16px;color:#198754;text-align:right;">' . $totalText . '</td></tr>
                </table>
            </div>
            <p style="margin:20px 0 8px;">
                <a href="' . htmlspecialchars($pesananUrl) . '" style="background:#182442;color:#fff;padding:11px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
                    Lihat E-Voucher &amp; QR Code
                </a>
            </p>
            <p style="color:#6B7280;font-size:12px;margin-bottom:0;">Tunjukkan kode booking ini saat check-in di resepsionis hotel.</p>
        </div>';

    return bedly_send_email($toEmail, $toName, $subject, $htmlBody);
}
