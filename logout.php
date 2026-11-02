<?php
/**
 * Logout - ShopEase
 * Destroys user session and redirects to login.
 * F.8 — Requires POST with valid CSRF token to prevent logout via GET/CSRF.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect GET requests to login (do not process logout)
    redirect('login.php');
}

Csrf::verify(false) || (function () {
    http_response_code(403);
    redirect('login.php');
})();

Auth::logout();
redirect('login.php');
