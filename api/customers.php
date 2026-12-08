<?php
/**
 * API: Customer Lookup - ShopEase POS
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized.');
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$phone = trim($_GET['phone'] ?? '');
$q = trim($_GET['q'] ?? '');

if ($phone !== '') {
    $cust = Customer::findByPhone($phone);
    jsonResponse(true, $cust ? 'Customer found.' : 'New customer.', ['customer' => $cust]);
}

if ($q !== '') {
    $list = Customer::getAll($q, false);
    jsonResponse(true, 'Customers loaded.', ['customers' => array_slice($list, 0, 10)]);
}

jsonResponse(true, 'OK', ['customers' => []]);
