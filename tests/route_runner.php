<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// route_runner.php for integration tests
$rawConfig = file_get_contents('php://stdin');
$cfg = json_decode($rawConfig, true);
if (!is_array($cfg)
    || empty($cfg['root_path'])
    || empty($cfg['script_abs'])
    || empty($cfg['script_rel'])
    || !is_array($cfg['env'] ?? null)
    || !isset($cfg['env']['DB_NAME'])) {
    fwrite(STDERR, "Invalid route runner configuration.\n");
    exit(64);
}

foreach ($cfg['env'] as $k => $v) {
    putenv("{$k}={$v}");
    $_ENV[$k] = $v;
    $_SERVER[$k] = $v;
}

$_GET = $cfg['get'] ?? [];
$_POST = $cfg['post'] ?? [];
$_REQUEST = array_merge($_GET, $_POST);
$_SERVER['REQUEST_METHOD'] = !empty($cfg['post']) ? 'POST' : 'GET';
$_SERVER['REMOTE_ADDR'] = $cfg['remote_addr'] ?? '127.0.0.1';
$_SERVER['HTTP_HOST'] = '127.0.0.1:8000';
$_SERVER['REQUEST_URI'] = '/' . ltrim($cfg['script_rel'], '/');
if (!empty($cfg['get'])) {
    $_SERVER['REQUEST_URI'] .= '?' . http_build_query($cfg['get']);
}

require_once $cfg['root_path'] . '/config/config.php';

if (DB_NAME !== $cfg['env']['DB_NAME']) {
    fwrite(STDERR, "Route runner refused to execute outside its configured test database.\n");
    exit(70);
}

if (array_key_exists('mail_sender_result', $cfg)) {
    User::$mailSender = static function(string $to, string $subject, string $body, string $headers) use ($cfg): bool {
        return (bool)$cfg['mail_sender_result'];
    };
}

if (!empty($cfg['session'])) {
    foreach ($cfg['session'] as $sk => $sv) {
        $_SESSION[$sk] = $sv;
    }
}

ob_start();
register_shutdown_function(function() {
    $status = http_response_code() ?: 200;
    $out = ob_get_clean();
    echo "\n__ROUTE_RESULT__" . json_encode([
        'status' => $status,
        'output' => $out,
        'database' => DB_NAME
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

include $cfg['script_abs'];
