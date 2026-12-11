<?php
// Konfigurasi Payment Gateway Bedly (Midtrans Snap Sandbox opsional + BedlyPay Sandbox lokal)

if (!defined('BEDLY_PAYMENT_SECRET')) {
    define('BEDLY_PAYMENT_SECRET', getenv('BEDLY_PAYMENT_SECRET') ?: 'bedly-pay-sandbox-secret-2026');
}

if (!defined('BEDLY_MIDTRANS_SERVER_KEY')) {
    define('BEDLY_MIDTRANS_SERVER_KEY', getenv('BEDLY_MIDTRANS_SERVER_KEY') ?: '');
}

if (!defined('BEDLY_MIDTRANS_CLIENT_KEY')) {
    define('BEDLY_MIDTRANS_CLIENT_KEY', getenv('BEDLY_MIDTRANS_CLIENT_KEY') ?: '');
}

if (!defined('BEDLY_MIDTRANS_IS_PRODUCTION')) {
    define('BEDLY_MIDTRANS_IS_PRODUCTION', false);
}

function bedly_midtrans_enabled(): bool {
    return BEDLY_MIDTRANS_SERVER_KEY !== '' && BEDLY_MIDTRANS_CLIENT_KEY !== '';
}

function bedly_payment_signature(string $kodeBooking, int $amount, string $action): string {
    $payload = $kodeBooking . '|' . $amount . '|' . $action;
    return hash_hmac('sha256', $payload, BEDLY_PAYMENT_SECRET);
}

function bedly_verify_payment_signature(string $kodeBooking, int $amount, string $action, string $signature): bool {
    $expected = bedly_payment_signature($kodeBooking, $amount, $action);
    return hash_equals($expected, $signature);
}

function bedly_midtrans_create_snap_token(array $booking, array $user): ?array {
    if (!bedly_midtrans_enabled() || !function_exists('curl_init')) {
        return null;
    }
    $endpoint = BEDLY_MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    $payload = [
        'transaction_details' => [
            'order_id'     => $booking['kode_booking'],
            'gross_amount' => (int)$booking['total_harga'],
        ],
        'customer_details' => [
            'first_name' => $booking['nama_tamu'] ?? ($user['nama'] ?? 'Tamu Bedly'),
            'email'      => $user['email'] ?? 'guest@bedly.id',
            'phone'      => $booking['no_hp'] ?? '',
        ],
        'item_details' => [[
            'id'       => 'HOTEL-' . (int)$booking['hotel_id'],
            'price'    => (int)$booking['total_harga'],
            'quantity' => 1,
            'name'     => substr(($booking['nama_hotel'] ?? 'Hotel') . ' - ' . ($booking['tipe_kamar'] ?? 'Room'), 0, 50),
        ]],
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode(BEDLY_MIDTRANS_SERVER_KEY . ':'),
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 12,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300 && $response) {
        $data = json_decode($response, true);
        if (!empty($data['token'])) {
            return $data;
        }
    }
    return null;
}
