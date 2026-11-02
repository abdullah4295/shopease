<?php
/**
 * ShopEase - Development Router for PHP Built-in Web Server
 * Usage: php -S 127.0.0.1:8000 -t . router.php
 * Blocks direct web access to sensitive files and directories during local dev preview.
 */
$uriPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Block sensitive files and internal directories
if (preg_match('/(\.(log|env|sql|ini|sh|md|jsonl|bak|example|dbml)$|\.(^|\/)env|\/(classes|config|includes|scratch|sql|storage|tests)(\/|$))/i', $uriPath)) {
    http_response_code(404);
    die('404 Not Found');
}

// Return false so PHP built-in server handles static assets and standard PHP files natively
return false;
