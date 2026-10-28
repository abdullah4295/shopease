<?php
/**
 * API: Daily Closing Snapshot Endpoint - ShopEase
 * Admin-only register reconciliation and snapshot submission.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::isAdmin()) {
    jsonAuthenticationFailure('Access denied. Admin authorization required.', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed.', null, 405);
}

Csrf::verify(true);

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true) ?: $_POST;

$date = !empty($payload['date']) ? $payload['date'] : date('Y-m-d');

$rawCounted = $payload['counted_cash'] ?? null;
if (!isset($payload['counted_cash']) || !is_numeric($rawCounted)) {
    jsonResponse(false, 'Counted cash must be a valid numeric amount.', null, 400);
}
$countedVal = (float)$rawCounted;
if (!is_finite($countedVal) || $countedVal < 0 || $countedVal > 99999999.99) {
    jsonResponse(false, 'Counted cash must be a non-negative finite number between 0 and 99,999,999.99.', null, 400);
}
$countedCash = $countedVal;

$note = !empty($payload['note']) ? trim($payload['note']) : null;
$closedBy = Auth::id();

try {
    $result = DailyClosing::closeDay($date, $countedCash, $note, $closedBy);

    if ($result['success']) {
        jsonResponse(true, $result['message'], $result);
    } else {
        jsonResponse(false, $result['message'], null, 400);
    }
} catch (Throwable $e) {
    error_log("API daily_closing failure: " . $e->getMessage());
    $safeMsg = (defined('APP_ENV') && APP_ENV === 'development') 
        ? $e->getMessage() 
        : 'An error occurred while closing the register. Please try again.';
    jsonResponse(false, $safeMsg, null, 500);
}
