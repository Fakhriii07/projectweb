<?php
// Konfigurasi Google OAuth 2.0 (isi Client ID & Client Secret dari Google Cloud Console)
require_once __DIR__ . '/mail_helper.php';

if (!defined('BEDLY_GOOGLE_CLIENT_ID')) {
    define('BEDLY_GOOGLE_CLIENT_ID', getenv('BEDLY_GOOGLE_CLIENT_ID') ?: '');
}
if (!defined('BEDLY_GOOGLE_CLIENT_SECRET')) {
    define('BEDLY_GOOGLE_CLIENT_SECRET', getenv('BEDLY_GOOGLE_CLIENT_SECRET') ?: '');
}

function bedly_google_enabled(): bool {
    return BEDLY_GOOGLE_CLIENT_ID !== '' && BEDLY_GOOGLE_CLIENT_SECRET !== '';
}

function bedly_google_redirect_uri(): string {
    return bedly_base_url() . '/google_auth.php';
}
