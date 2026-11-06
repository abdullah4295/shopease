<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$result = User::createPasswordReset((string)($_POST['email'] ?? ''));
jsonResponse($result['success'], $result['message']);
