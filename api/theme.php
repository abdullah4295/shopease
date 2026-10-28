<?php
/**
 * Theme API - ShopEase
 * Asynchronously persists light/dark theme preference for the authenticated user.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed', null, 405);
}

if (!Csrf::validateRequest()) {
    jsonResponse(false, 'Invalid CSRF token', null, 403);
}

try {
    $theme = trim($_POST['theme'] ?? 'light');
    $theme = ($theme === 'dark') ? 'dark' : 'light';

    User::updateTheme(Auth::id(), $theme);

    jsonResponse(true, 'Theme updated successfully', ['theme' => $theme]);
} catch (Throwable $e) {
    error_log("Theme update failure: " . $e->getMessage());
    $msg = (defined('APP_ENV') && APP_ENV === 'development') ? $e->getMessage() : 'An error occurred while updating theme.';
    jsonResponse(false, $msg, null, 500);
}
