<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// Debug script: test login flow manually
require_once __DIR__ . '/../config/config.php';

echo "Session ID: " . session_id() . "\n";
echo "CSRF in session: " . ($_SESSION['shopease_csrf_token'] ?? 'NONE') . "\n";

// Simulate what login.php does
$testToken = Csrf::getToken();
echo "Generated token: $testToken\n";
echo "Session CSRF now: " . ($_SESSION['shopease_csrf_token'] ?? 'NONE') . "\n";

// Simulate Auth::check() with DB
echo "Auth::check(): " . (Auth::check() ? 'true' : 'false') . "\n";
echo "Session CSRF after check: " . ($_SESSION['shopease_csrf_token'] ?? 'NONE') . "\n";

// Simulate validateRequest with token
$_POST['csrf_token'] = $testToken;
echo "validateRequest: " . (Csrf::validateRequest() ? 'TRUE' : 'FALSE') . "\n";
