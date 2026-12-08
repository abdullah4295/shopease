<?php
/**
 * Google Sign-In Entry Endpoint - ShopEase
 * Matches Orbit's direct server-side OAuth2 entry flow with graceful local modal fallback.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

$role = in_array($_GET['role'] ?? 'admin', ['admin', 'cashier'], true)
    ? (string)$_GET['role']
    : 'admin';

if (GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '') {
    redirect('google_auth.php?action=redirect&role=' . urlencode($role));
}

redirect('login.php?google_modal=1');
