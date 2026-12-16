<?php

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

    return ['sent' => false, 'mode' => 'smtp_failed', 'error' => 'Konfigurasi SMTP belum diisi.'];
}

function bedly_render_email_layout(array $opts): string {
    $lang       = ($opts['lang'] ?? 'id') === 'en' ? 'en' : 'id';
    $title      = (string)($opts['title'] ?? '');
    $introHtml  = (string)($opts['intro_html'] ?? '');
    $boxHtml    = (string)($opts['box_html'] ?? '');
    $extraHtml  = (string)($opts['extra_html'] ?? '');
    $noteHtml   = (string)($opts['note_html'] ?? '');
    $preheader  = (string)($opts['preheader'] ?? $title);

    $baseUrl = rtrim(bedly_base_url(), '/');
    if (str_ends_with($baseUrl, '/admin')) {
        $baseUrl = substr($baseUrl, 0, -6);
    }

    $tagline = $lang === 'en'
        ? 'bedly., an effortless hotel booking &amp; price comparison platform.'
        : 'bedly., platform pemesanan &amp; perbandingan harga hotel tepercaya.';

    $copyright = $lang === 'en'
        ? '&copy; ' . date('Y') . ' bedly. All rights reserved.'
        : '&copy; ' . date('Y') . ' bedly. Hak cipta dilindungi.';

    $navLinks = $lang === 'en'
        ? [
            ['label' => 'Find Hotels', 'url' => $baseUrl . '/index.php'],
            ['label' => 'My Bookings', 'url' => $baseUrl . '/pesanan.php'],
            ['label' => 'Partner',     'url' => $baseUrl . '/mitra.php'],
            ['label' => 'Help',        'url' => $baseUrl . '/bantuan.php'],
        ]
        : [
            ['label' => 'Cari Hotel',   'url' => $baseUrl . '/index.php'],
            ['label' => 'Pesanan Saya', 'url' => $baseUrl . '/pesanan.php'],
            ['label' => 'Jadi Mitra',   'url' => $baseUrl . '/mitra.php'],
            ['label' => 'Bantuan',      'url' => $baseUrl . '/bantuan.php'],
        ];

    $navHtmlParts = [];
    foreach ($navLinks as $item) {
        $navHtmlParts[] = '<a href="' . htmlspecialchars($item['url']) . '" style="color:#71717A;text-decoration:none;font-weight:500;">' . $item['label'] . '</a>';
    }
    $navHtml = implode('<span style="color:#D4D4D8;padding:0 10px;">&bull;</span>', $navHtmlParts);

    $fontStack = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif";

    return '<!DOCTYPE html>
<html lang="' . $lang . '">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>' . htmlspecialchars($title) . '</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;font-family:' . $fontStack . ';color:#18181B;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">' . htmlspecialchars($preheader) . '</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F4F5F7;width:100%;border-collapse:collapse;">
        <tr>
            <td align="center" style="padding:36px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;width:100%;background-color:#FFFFFF;border:1px solid #EAECEF;border-radius:14px;border-collapse:separate;">
                    <tr>
                        <td style="padding:44px 40px 36px 40px;text-align:center;">
                            <!-- Brand Header -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
                                <tr>
                                    <td valign="middle" style="padding-right:9px;">
                                        <div style="width:28px;height:28px;line-height:28px;border-radius:7px;background-color:#182442;color:#FFFFFF;font-size:16px;font-weight:800;text-align:center;font-family:' . $fontStack . ';">b<span style="color:#E85545;">.</span></div>
                                    </td>
                                    <td valign="middle">
                                        <span style="font-size:21px;font-weight:800;color:#18181B;letter-spacing:-0.4px;font-family:' . $fontStack . ';">bedly<span style="color:#E85545;">.</span></span>
                                    </td>
                                </tr>
                            </table>

                            <!-- Heading -->
                            <h1 style="margin:26px 0 12px 0;font-size:21px;font-weight:700;line-height:1.35;color:#18181B;letter-spacing:-0.2px;font-family:' . $fontStack . ';">
                                ' . htmlspecialchars($title) . '
                            </h1>

                            <!-- Intro -->
                            <p style="margin:0 0 24px 0;font-size:14px;line-height:1.65;color:#3F3F46;font-family:' . $fontStack . ';">
                                ' . $introHtml . '
                            </p>

                            <!-- Primary Highlight Box -->
                            <div style="background-color:#EDEDEF;border-radius:8px;padding:24px 20px;margin:0 0 22px 0;text-align:center;">
                                ' . $boxHtml . '
                            </div>

                            ' . $extraHtml . '

                            <!-- Secondary Note -->
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#71717A;font-family:' . $fontStack . ';">
                                ' . $noteHtml . '
                            </p>

                            <!-- Divider -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:28px 0 22px 0;">
                                <tr>
                                    <td style="padding:0 16px;">
                                        <div style="height:1px;line-height:1px;background-color:#EEEEEE;font-size:1px;">&nbsp;</div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Footer -->
                            <p style="margin:0 0 14px 0;font-size:13px;line-height:1.5;color:#71717A;font-family:' . $fontStack . ';">
                                ' . $tagline . '
                            </p>
                            <div style="margin:0 0 14px 0;font-size:12px;line-height:1.5;font-family:' . $fontStack . ';">
                                ' . $navHtml . '
                            </div>
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#9CA3AF;font-family:' . $fontStack . ';">
                                ' . $copyright . '
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

function bedly_send_verification_email(string $to_email, string $to_name, string $verify_code, string $verify_url = '', string $lang = 'id'): array {
    $isEn    = ($lang === 'en');
    $subject = ($isEn ? 'Verify your bedly. sign-up: ' : 'Kode Verifikasi Pendaftaran bedly.: ') . $verify_code;
    $pageUrl = $verify_url !== '' ? $verify_url : (bedly_base_url() . '/verify.php?email=' . urlencode($to_email));

    $title = $isEn ? 'Verify your bedly. sign-up' : 'Verifikasi pendaftaran bedly. Anda';

    $introHtml = $isEn
        ? 'We have received a sign-up attempt for <strong>' . htmlspecialchars($to_email) . '</strong> with the following code. Please enter it in the browser window where you started signing up for bedly.'
        : 'Kami menerima pendaftaran akun untuk <strong>' . htmlspecialchars($to_email) . '</strong> dengan kode verifikasi berikut. Silakan masukkan kode ini pada halaman verifikasi bedly. Anda.';

    $boxHtml = '<div style="font-size:32px;font-weight:700;letter-spacing:3px;color:#18181B;line-height:1.2;">' . htmlspecialchars($verify_code) . '</div>';

    $noteHtml = $isEn
        ? 'If you did not attempt to sign up but received this email, please disregard it. The code will remain active for 24 hours.<br><span style="display:inline-block;margin-top:8px;"><a href="' . htmlspecialchars($pageUrl) . '" style="color:#182442;font-weight:600;text-decoration:underline;">Open verification page</a></span>'
        : 'Jika Anda tidak merasa mendaftar di bedly., silakan abaikan email ini. Kode ini akan tetap aktif selama 24 jam.<br><span style="display:inline-block;margin-top:8px;"><a href="' . htmlspecialchars($pageUrl) . '" style="color:#182442;font-weight:600;text-decoration:underline;">Buka halaman verifikasi</a></span>';

    $htmlBody = bedly_render_email_layout([
        'lang'       => $lang,
        'title'      => $title,
        'preheader'  => ($isEn ? 'Your verification code is ' : 'Kode verifikasi Anda adalah ') . $verify_code,
        'intro_html' => $introHtml,
        'box_html'   => $boxHtml,
        'note_html'  => $noteHtml,
    ]);

    return bedly_send_email($to_email, $to_name, $subject, $htmlBody);
}

function bedly_send_reset_otp_email(string $to_email, string $to_name, string $otp_code, string $lang = 'id'): array {
    $isEn    = ($lang === 'en');
    $subject = ($isEn ? 'Password Reset OTP Code: ' : 'Kode OTP Reset Kata Sandi bedly.: ') . $otp_code;

    $title = $isEn ? 'Reset your bedly. password' : 'Reset kata sandi bedly. Anda';

    $introHtml = $isEn
        ? 'We have received a password reset request for <strong>' . htmlspecialchars($to_email) . '</strong> with the following code. Please enter it in the browser window where you requested the reset.'
        : 'Kami menerima permintaan reset kata sandi untuk <strong>' . htmlspecialchars($to_email) . '</strong> dengan kode berikut. Silakan masukkan kode ini pada halaman reset kata sandi bedly. Anda.';

    $boxHtml = '<div style="font-size:32px;font-weight:700;letter-spacing:3px;color:#18181B;line-height:1.2;">' . htmlspecialchars($otp_code) . '</div>';

    $noteHtml = $isEn
        ? 'If you did not request a password reset but received this email, please disregard it. The code will remain active for 15 minutes.'
        : 'Jika Anda tidak meminta reset kata sandi namun menerima email ini, silakan abaikan. Kode ini akan tetap aktif selama 15 menit.';

    $htmlBody = bedly_render_email_layout([
        'lang'       => $lang,
        'title'      => $title,
        'preheader'  => ($isEn ? 'Your password reset code is ' : 'Kode OTP reset kata sandi Anda adalah ') . $otp_code,
        'intro_html' => $introHtml,
        'box_html'   => $boxHtml,
        'note_html'  => $noteHtml,
    ]);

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

    $isEn    = ($lang === 'en');
    $toEmail = trim($override_email !== '' ? $override_email : ($b['user_email'] ?? ''));
    $toName  = trim($b['nama_tamu'] ?: ($b['user_name'] ?? 'Tamu Bedly'));
    $subject = ($isEn ? 'E-Voucher Booking Confirmed: ' : 'E-Voucher Pesanan Hotel: ') . $b['kode_booking'];

    $pesananUrl = bedly_base_url() . '/pesanan.php?booked=' . urlencode($b['kode_booking']);
    $totalText  = 'Rp ' . number_format((int)$b['total_harga'], 0, ',', '.');
    $lblRoom    = $isEn ? 'Room Type' : 'Tipe Kamar';
    $lblRooms   = $isEn ? ((int)$b['jumlah_kamar'] > 1 ? 'Rooms' : 'Room') : 'Kamar';
    $lblPay     = $isEn ? 'Payment Method' : 'Metode Pembayaran';
    $lblRef     = $isEn ? 'Payment Ref' : 'Ref. Pembayaran';
    $lblTotal   = $isEn ? 'Total Paid' : 'Total Dibayar';

    $refHtml = !empty($b['payment_ref'])
        ? '<tr><td style="padding:6px 0;color:#71717A;">' . $lblRef . '</td><td style="padding:6px 0;font-weight:600;color:#18181B;text-align:right;">' . htmlspecialchars($b['payment_ref']) . '</td></tr>'
        : '';

    $title = $isEn ? 'Your hotel booking is confirmed' : 'E-Voucher pesanan hotel Anda';

    $introHtml = $isEn
        ? 'Hi <strong>' . htmlspecialchars($toName) . '</strong>, your hotel reservation has been confirmed. Please keep the following booking code and E-Voucher summary for check-in.'
        : 'Halo <strong>' . htmlspecialchars($toName) . '</strong>, pesanan hotel Anda telah terkonfirmasi. Simpan kode booking dan rincian E-Voucher berikut untuk keperluan check-in.';

    $boxHtml = '<div style="font-size:11px;font-weight:600;letter-spacing:1.2px;color:#71717A;text-transform:uppercase;margin-bottom:6px;">'
        . ($isEn ? 'Booking Code' : 'Kode Booking') . '</div>'
        . '<div style="font-size:26px;font-weight:700;letter-spacing:2px;color:#18181B;line-height:1.2;">' . htmlspecialchars($b['kode_booking']) . '</div>';

    $extraHtml = '
        <div style="background-color:#FFFFFF;border:1px solid #EAECEF;border-radius:8px;padding:18px 20px;margin:0 0 22px 0;text-align:left;">
            <div style="font-size:15px;font-weight:700;color:#18181B;margin-bottom:4px;">' . htmlspecialchars($b['nama_hotel']) . '</div>
            <div style="font-size:13px;color:#71717A;margin-bottom:14px;">' . htmlspecialchars($b['alamat'] . ', ' . $b['kota']) . '</div>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;font-size:13px;border-collapse:collapse;">
                <tr><td style="padding:6px 0;color:#71717A;">' . $lblRoom . '</td><td style="padding:6px 0;font-weight:600;color:#18181B;text-align:right;">' . htmlspecialchars($b['tipe_kamar']) . ' (' . (int)$b['jumlah_kamar'] . ' ' . $lblRooms . ')</td></tr>
                <tr><td style="padding:6px 0;color:#71717A;">Check-in</td><td style="padding:6px 0;font-weight:600;color:#18181B;text-align:right;">' . date('d M Y', strtotime($b['checkin'])) . '</td></tr>
                <tr><td style="padding:6px 0;color:#71717A;">Check-out</td><td style="padding:6px 0;font-weight:600;color:#18181B;text-align:right;">' . date('d M Y', strtotime($b['checkout'])) . '</td></tr>
                <tr><td style="padding:6px 0;color:#71717A;">' . $lblPay . '</td><td style="padding:6px 0;font-weight:600;color:#18181B;text-align:right;">' . htmlspecialchars($b['metode_pembayaran']) . '</td></tr>
                ' . $refHtml . '
                <tr>
                    <td style="padding:12px 0 0 0;border-top:1px solid #EEEEEE;font-weight:700;color:#18181B;">' . $lblTotal . '</td>
                    <td style="padding:12px 0 0 0;border-top:1px solid #EEEEEE;font-weight:700;font-size:15px;color:#182442;text-align:right;">' . $totalText . '</td>
                </tr>
            </table>
        </div>
        <div style="margin:0 0 20px 0;text-align:center;">
            <a href="' . htmlspecialchars($pesananUrl) . '" style="background-color:#182442;color:#FFFFFF;padding:11px 22px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;display:inline-block;">'
                . ($isEn ? 'View E-Voucher &amp; QR Code' : 'Lihat E-Voucher &amp; QR Code') . '
            </a>
        </div>';

    $noteHtml = $isEn
        ? 'Please present this booking code along with a valid ID during check-in at the hotel reception.'
        : 'Tunjukkan kode booking ini beserta kartu identitas saat check-in di resepsionis hotel.';

    $htmlBody = bedly_render_email_layout([
        'lang'       => $lang,
        'title'      => $title,
        'preheader'  => ($isEn ? 'Booking confirmed: ' : 'Pesanan terkonfirmasi: ') . $b['kode_booking'],
        'intro_html' => $introHtml,
        'box_html'   => $boxHtml,
        'extra_html' => $extraHtml,
        'note_html'  => $noteHtml,
    ]);

    return bedly_send_email($toEmail, $toName, $subject, $htmlBody);
}
