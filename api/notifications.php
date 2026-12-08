<?php
/**
 * API: Notifications Endpoint - ShopEase
 * Polled every 60s by frontend client to sync unread status badge.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized.');
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::verify(true);
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_read' && !empty($_POST['id'])) {
            Notification::markAsRead((int)$_POST['id']);
            jsonResponse(true, 'Notification dismissed.');
        } elseif ($action === 'mark_all') {
            Notification::markAllAsRead();
            jsonResponse(true, 'All notifications cleared.');
        }
    }

    // Default GET: Polling payload
    $count = Notification::getUnreadCount();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $items = Notification::getUnread(10);

    jsonResponse(true, 'Notifications synced.', [
        'unread_count'  => $count,
        'notifications' => $items
    ]);
} catch (Throwable $e) {
    error_log("Notifications API failure: " . $e->getMessage());
    $msg = (defined('APP_ENV') && APP_ENV === 'development') ? $e->getMessage() : 'An error occurred while syncing notifications.';
    jsonResponse(false, $msg, null, 500);
}
