<?php
/**
 * ShopEase - Configuration & Environment Setup
 * Central configuration file for database, session, security, paths, and currency.
 */

// 1. Prevent direct execution in browser if accessed out of context
defined('SHOPEASE_INIT') || define('SHOPEASE_INIT', true);

// 2. Base Path Constant
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/assets/uploads');

// 3. Load .env defaults without overriding values provided by the process
$envPath = ROOT_PATH . '/.env';
if (file_exists($envPath)) {
    $envLines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($envLines)) {
        foreach ($envLines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (str_contains($trimmed, '=')) {
                [$k, $v] = explode('=', $trimmed, 2);
                $k = trim($k);
                $v = trim($v, " \t\n\r\0\x0B\"'");
                if ($k === '' || getenv($k) !== false || array_key_exists($k, $_ENV) || array_key_exists($k, $_SERVER)) {
                    continue;
                }
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
}

// 4. Environment & Error Reporting
$appEnv = getenv('APP_ENV') ?: 'production';
define('APP_ENV', $appEnv);
date_default_timezone_set('Asia/Dhaka');

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    $logDir = ROOT_PATH . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }
    ini_set('error_log', $logDir . '/error.log');
    error_reporting(0);
}

// 5. Database Configuration from Environment
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'shopease';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbCharset = getenv('DB_CHARSET') ?: 'utf8mb4';

// Production Root Password Safeguard:
// In production mode, using default 'root' account with empty password is strictly forbidden
if (APP_ENV === 'production') {
    $allowVal = trim((string)(getenv('ALLOW_LOCAL_PROD_ROOT') ?: ($_ENV['ALLOW_LOCAL_PROD_ROOT'] ?? '')));
    $allowLocalProdRoot = ($allowVal === 'true' || $allowVal === '1');
    if ($dbUser === 'root' && ($dbPass === '' || $dbPass === null) && !$allowLocalProdRoot) {
        http_response_code(500);
        error_log("ShopEase Security Error: In production mode, using database 'root' user with a blank password is prohibited.");
        die("Security Configuration Error: Database root user with an empty password cannot be used in production mode. Please configure secure credentials in your .env file or environment.");
    }
}

define('DB_HOST', $dbHost);
define('DB_PORT', $dbPort);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);
define('DB_CHARSET', $dbCharset);

// Optional TLS/SSL CA certificate path (required for TiDB Cloud Serverless)
$dbSslCa = getenv('DB_SSL_CA') !== false ? trim((string)getenv('DB_SSL_CA')) : '';
if ($dbSslCa === '' && str_contains($dbHost, 'tidbcloud.com')) {
    foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt'] as $candidateCa) {
        if (file_exists($candidateCa)) {
            $dbSslCa = $candidateCa;
            break;
        }
    }
}
define('DB_SSL_CA', $dbSslCa);

// 6. Application Identity
define('APP_NAME', getenv('APP_NAME') ?: 'ShopEase');
define('APP_VERSION', '3.0.0');
define('APP_TAGLINE', getenv('APP_TAGLINE') ?: '3D Shop Inventory & Sales Management');

/**
 * Check whether an address is explicitly trusted, including IPv4/IPv6 CIDRs.
 * Prefix length zero is rejected to avoid accidentally trusting every address.
 */
function isTrustedProxyAddress(string $remoteIp, string $configuredProxies): bool {
    $remotePacked = @inet_pton($remoteIp);
    if ($remotePacked === false) {
        return false;
    }

    foreach (explode(',', $configuredProxies) as $entry) {
        $entry = trim($entry);
        if ($entry === '') {
            continue;
        }

        if (strpos($entry, '/') === false) {
            $entryPacked = @inet_pton($entry);
            if ($entryPacked !== false && $entryPacked === $remotePacked) {
                return true;
            }
            continue;
        }

        [$network, $prefixText] = explode('/', $entry, 2);
        $networkPacked = @inet_pton($network);
        if ($networkPacked === false || strlen($networkPacked) !== strlen($remotePacked)
            || $prefixText === '' || !ctype_digit($prefixText)) {
            continue;
        }

        $prefix = (int)$prefixText;
        $maxPrefix = strlen($networkPacked) * 8;
        if ($prefix < 1 || $prefix > $maxPrefix) {
            continue;
        }

        $matches = true;
        for ($byte = 0; $byte < strlen($networkPacked); $byte++) {
            $bits = min(8, $prefix - ($byte * 8));
            if ($bits <= 0) {
                break;
            }

            $mask = (0xFF << (8 - $bits)) & 0xFF;
            if ((ord($remotePacked[$byte]) & $mask) !== (ord($networkPacked[$byte]) & $mask)) {
                $matches = false;
                break;
            }
        }

        if ($matches) {
            return true;
        }
    }

    return false;
}

// 7. Base Path & URL Auto-Detection
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (isset($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false);

// Support trusted reverse proxies (e.g., Nginx, Traefik, AWS ALB) for SSL termination
$trustedProxies = getenv('TRUSTED_PROXIES') ?: getenv('TRUSTED_PROXY');
if ($trustedProxies !== false && $trustedProxies !== '') {
    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if (isTrustedProxyAddress($remoteIp, $trustedProxies)) {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            $isHttps = true;
        }
    }
}

$configuredBaseUrl = getenv('BASE_URL');
if (!empty($configuredBaseUrl)) {
    $baseUrl = rtrim($configuredBaseUrl, '/');
} else {
    $protocol = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $baseUrl = rtrim($protocol . $host . $scriptDir, '/');
    if (substr($baseUrl, -6) === '/pages' || substr($baseUrl, -4) === '/api') {
        $baseUrl = dirname($baseUrl);
    }
}
define('BASE_URL', $baseUrl);

// Sensitive links use an explicitly configured origin in production.
$trustedBaseUrl = getenv('TRUSTED_BASE_URL');
if ($trustedBaseUrl === false || trim($trustedBaseUrl) === '') {
    $trustedBaseUrl = APP_ENV === 'production' ? null : BASE_URL;
}
define('TRUSTED_BASE_URL', $trustedBaseUrl ? rtrim($trustedBaseUrl, '/') : null);

$mailFromAddress = getenv('MAIL_FROM_ADDRESS');
if ($mailFromAddress === false || trim($mailFromAddress) === '') {
    $mailFromAddress = APP_ENV === 'production' ? '' : 'no-reply@shopease.local';
}
define('MAIL_FROM_ADDRESS', trim($mailFromAddress));

// 8. Currency Display Configuration (Bangladesh BDT Default)
$rawCurrencySym = trim((string)(getenv('CURRENCY_SYMBOL') ?: ''), " \t\n\r\0\x0B\"'");
if ($rawCurrencySym === '' || preg_match('/\d|[\x00-\x1F\x7F]/', $rawCurrencySym) || strlen($rawCurrencySym) > 12) {
    $rawCurrencySym = '৳';
}
define('CURRENCY_SYMBOL', $rawCurrencySym);
define('CURRENCY_CODE', getenv('CURRENCY_CODE') ?: 'BDT');

// 8b. Google Sign-In / OAuth2 Configuration
define('GOOGLE_CLIENT_ID', trim((string)(getenv('GOOGLE_CLIENT_ID') ?: '')));
define('GOOGLE_CLIENT_SECRET', trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: '')));

// 8c. Email (SMTP / HTTP API) & SMS OTP Delivery Configuration
define('SMTP_HOST', trim((string)(getenv('SMTP_HOST') ?: '')));
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 465));
define('SMTP_USER', trim((string)(getenv('SMTP_USER') ?: '')));
define('SMTP_PASS', (string)(getenv('SMTP_PASS') !== false ? getenv('SMTP_PASS') : ''));
define('BREVO_API_KEY', trim((string)(getenv('BREVO_API_KEY') ?: '')));
define('RESEND_API_KEY', trim((string)(getenv('RESEND_API_KEY') ?: '')));
define('MAIL_WEBHOOK_URL', trim((string)(getenv('MAIL_WEBHOOK_URL') ?: '')));
define('SMS_API_URL', trim((string)(getenv('SMS_API_URL') ?: '')));
define('SMS_API_KEY', trim((string)(getenv('SMS_API_KEY') ?: '')));
define('SMS_SENDER_ID', trim((string)(getenv('SMS_SENDER_ID') ?: '')));

/**
 * Centralized Currency Formatter
 */
function formatCurrency(float|int|string|null $amount): string {
    $val = (float)($amount ?? 0);
    return CURRENCY_SYMBOL . number_format($val, 2);
}

// 9. Hardened Session Settings
if (session_status() === PHP_SESSION_NONE) {
    // Use a writable project-local session path (C:\xampp\tmp may be permission-restricted)
    $sessionSavePath = ROOT_PATH . '/storage/sessions';
    if (!is_dir($sessionSavePath)) {
        @mkdir($sessionSavePath, 0750, true);
    }
    session_save_path($sessionSavePath);

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $cookieParams = [
        'lifetime' => 86400, // 24 hours
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    session_set_cookie_params($cookieParams);
    session_start();

    // Enable transparent gzip compression for HTML/JSON HTTP responses
    if (PHP_SAPI !== 'cli' && !headers_sent() && extension_loaded('zlib')) {
        @ini_set('zlib.output_compression', '1');
        @ini_set('zlib.output_compression_level', '5');
    }

    // Prevent browsers from caching pages that embed CSRF tokens & apply security headers
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 0');
    }
}

// 10. Auto-load Classes from /classes directory
spl_autoload_register(function ($class) {
    $file = ROOT_PATH . '/classes/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// 11. Global Helper Functions

/**
 * Escape HTML output for XSS protection
 */
function e(?string $string): string {
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate a relative application URL
 */
function url(string $path = ''): string {
    $cleanPath = ltrim($path, '/');
    return BASE_URL . ($cleanPath ? '/' . $cleanPath : '');
}

/**
 * Generate asset URL
 */
function asset(string $path = ''): string {
    $cleanPath = ltrim($path, '/');
    $assetPath = str_starts_with($cleanPath, 'assets/')
        ? $cleanPath
        : 'assets/' . $cleanPath;

    $assetUrl = url($assetPath);
    $versionedAssetPath = substr($assetPath, strlen('assets/'));
    if (preg_match('/\A(?:css|js)\/[A-Za-z0-9._-]+\.(?:css|js|mjs)\z/i', $versionedAssetPath)) {
        $assetFile = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $assetPath);
        if (is_file($assetFile)) {
            $modifiedAt = filemtime($assetFile);
            if ($modifiedAt !== false) {
                $assetUrl .= '?v=' . $modifiedAt;
            }
        }
    }

    return $assetUrl;
}

/**
 * Safe redirect helper
 */
function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

/**
 * Standard JSON Response helper
 */
function jsonResponse(bool $success, string $message = '', $data = null, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once ROOT_PATH . '/includes/lang.php';
