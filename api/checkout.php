<?php
/**
 * API: Checkout Endpoint - ShopEase
 * Atomic sales transaction checkout with JSON input, idempotency key, and response.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized. Please sign in.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed.', null, 405);
}

// Verify CSRF Token
Csrf::verify(true);

try {
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);

    if (!$payload) {
        $payload = $_POST;
    }

    $items = $payload['items'] ?? [];
    if (!is_array($items) || empty($items)) {
        jsonResponse(false, 'Cart cannot be empty. Please select at least one item.', null, 400);
    }

    $discount = 0.00;
    if (isset($payload['discount']) && $payload['discount'] !== '') {
        if (!is_numeric($payload['discount'])) {
            jsonResponse(false, 'Discount must be a valid numeric amount.', null, 400);
        }
        $discountVal = (float)$payload['discount'];
        if (!is_finite($discountVal) || $discountVal < 0 || $discountVal > 99999999.99) {
            jsonResponse(false, 'Discount must be a non-negative finite number within supported limits.', null, 400);
        }
        $discount = $discountVal;
    }
    $paymentType = (string)($payload['payment_type'] ?? 'Cash');
    $customerName = !empty($payload['customer_name']) ? (string)$payload['customer_name'] : null;
    $customerPhone = !empty($payload['customer_phone']) ? (string)$payload['customer_phone'] : null;
    $idempotencyKey = $payload['idempotency_key'] ?? $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;

    $cashierId = Auth::id();
    $options = [
        'tax_rate'      => isset($payload['tax_rate']) && is_numeric($payload['tax_rate']) ? (float)$payload['tax_rate'] : 0.0,
        'paid_amount'   => isset($payload['paid_amount']) && $payload['paid_amount'] !== '' ? (float)$payload['paid_amount'] : null,
        'payment_split' => isset($payload['payment_split']) && is_array($payload['payment_split']) ? $payload['payment_split'] : null,
        'redeem_points' => isset($payload['redeem_points']) ? (int)$payload['redeem_points'] : 0,
        'branch_id'     => isset($payload['branch_id']) ? (int)$payload['branch_id'] : Branch::getCurrentBranchId(),
    ];

    $result = Sale::checkout($cashierId, $items, $discount, $paymentType, $customerName, $customerPhone, $idempotencyKey, $options);

    if ($result['success']) {
        if (empty($result['is_idempotent'])) {
            AuditLog::log('CHECKOUT_SALE', 'sale', (int)$result['sale_id'], "Invoice {$result['invoice_no']} total " . formatCurrency((float)$result['total']) . " ({$paymentType})");
        }
        jsonResponse(true, $result['message'], [
            'sale_id'       => $result['sale_id'],
            'invoice_no'    => $result['invoice_no'],
            'total'         => $result['total'],
            'is_idempotent' => $result['is_idempotent'] ?? false,
            'invoice_url'   => url('pages/invoice.php?id=' . $result['sale_id'])
        ]);
    } else {
        jsonResponse(false, $result['message'], null, !empty($result['conflict']) ? 409 : 400);
    }
} catch (Throwable $e) {
    error_log("Checkout API failure: " . $e->getMessage());
    $msg = (defined('APP_ENV') && APP_ENV === 'development') 
        ? $e->getMessage() 
        : 'An error occurred while processing checkout. Please try again.';
    jsonResponse(false, $msg, null, 500);
}
