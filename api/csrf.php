<?php
/**
 * CSRF Token Refresh Endpoint
 * Returns a fresh CSRF token for the current session.
 * Used by fetchWithCsrf() to auto-recover after a token mismatch.
 */
require_once __DIR__ . '/../config/config.php';

Auth::requireLogin();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo json_encode([
    'success' => true,
    'csrf_token' => Csrf::getToken(),
]);
