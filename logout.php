<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$saved_lang = $_SESSION['lang'] ?? 'id';

session_unset();
session_destroy();

header('Location: index.php?lang=' . urlencode($saved_lang));
exit;