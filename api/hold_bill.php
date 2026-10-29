<?php
/**
 * API: Held Bills Management Endpoint - ShopEase
 * Handles holding, listing, resuming, and clearing suspended POS cart bills.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized access.');
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true) ?: $_REQUEST;

$action = $payload['action'] ?? $_GET['action'] ?? '';
$cashierId = Auth::id();
$isAdmin = Auth::isAdmin();
if (Auth::isDbCheckFailed()) {
    jsonAuthenticationFailure('Unauthorized access.');
}

try {
    if ($action === 'hold') {
        Csrf::verify(true);
        $items = $payload['items'] ?? [];
        $discount = (float)($payload['discount'] ?? 0.00);
        $label = !empty($payload['label']) ? trim($payload['label']) : null;
        $customer = !empty($payload['customer_name']) ? trim($payload['customer_name']) : null;

        $res = HeldBill::hold($cashierId, $items, $discount, $label, $customer);
        jsonResponse($res['success'], $res['message'], $res);

    } elseif ($action === 'list') {
        $bills = HeldBill::getList($cashierId, $isAdmin);
        jsonResponse(true, 'Held bills retrieved.', $bills);

    } elseif ($action === 'resume') {
        Csrf::verify(true);
        $id = (int)($payload['id'] ?? 0);
        $res = HeldBill::resume($id, $cashierId, $isAdmin);
        jsonResponse($res['success'], $res['message'], $res);

    } elseif ($action === 'delete') {
        Csrf::verify(true);
        $id = (int)($payload['id'] ?? 0);
        $res = HeldBill::delete($id, $cashierId, $isAdmin);
        jsonResponse($res['success'], $res['message'], $res);

    } else {
        jsonResponse(false, 'Invalid action parameter.', null, 400);
    }
} catch (Throwable $e) {
    error_log("HeldBill operation failed: " . $e->getMessage());
    $safeMsg = (defined('APP_ENV') && APP_ENV === 'development')
        ? 'Operation failed: ' . $e->getMessage()
        : 'An internal error occurred while processing the held bill.';
    jsonResponse(false, $safeMsg, null, 500);
}
