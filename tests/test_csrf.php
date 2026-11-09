<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/config.php';

$token = Csrf::getToken();
echo "Generated: $token\n";
echo "Session key: " . ($_SESSION['shopease_csrf_token'] ?? 'EMPTY') . "\n";
echo "Validate same: " . (Csrf::validate($token) ? 'TRUE' : 'FALSE') . "\n";

$_POST['csrf_token'] = $token;
echo "validateRequest: " . (Csrf::validateRequest() ? 'TRUE' : 'FALSE') . "\n";
