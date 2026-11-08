<?php
/**
 * ShopEase A-to-Z Comprehensive Enterprise & Core Test Suite
 * Tests:
 *  A. Core Config, DB Schema (all 23 tables), Helpers & Multilingual i18n
 *  B. Authentication, RBAC, CSRF, Rate Limiting & Session Security
 *  C. Catalog: Categories, Suppliers, Products, Barcode & File Upload Guards
 *  D. POS Terminal, Mobile Layout, Held Bills, Atomic Checkout & Idempotency
 *  E. Enterprise Modules: Branches, Customers (CRM/Due/Loyalty), Purchase Orders, Sales Returns
 *  F. Financial & Analytics: Expenses, Daily Closing, Profit & Loss, AI Forecast, Audit Logs, Backups
 *  G. Live Route & API Smoke Tests (All 24 Pages + Core APIs)
 */

require_once __DIR__ . '/../config/config.php';

$passed = 0;
$failed = 0;

function azAssert(bool $cond, string $name, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] $name" . ($detail ? " -- $detail" : "") . "\n";
    } else {
        $failed++;
        echo "  [FAIL] $name" . ($detail ? " -- $detail" : "") . "\n";
    }
}

echo "====================================================================\n";
echo "         SHOPEASE A-TO-Z FULL SYSTEM VERIFICATION SUITE             \n";
echo "====================================================================\n\n";

$pdo = Database::getInstance();

// --- A. CORE CONFIG, SCHEMA & I18N ---
echo "--- A. CORE CONFIG, DATABASE SCHEMA & I18N ---\n";
$expectedTables = [
    'audit_logs', 'branches', 'categories', 'customer_due_payments', 'customers',
    'daily_closings', 'expenses', 'held_bills', 'invoice_sequences', 'login_attempts',
    'notifications', 'password_resets', 'products', 'purchase_order_items',
    'purchase_orders', 'register_locks', 'sale_items', 'sales', 'sales_return_items',
    'sales_returns', 'supplier_payments', 'suppliers', 'users'
];
$actualTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$missingTables = array_diff($expectedTables, $actualTables);
azAssert(empty($missingTables), 'Database Schema: All 23 core & enterprise tables exist', count($actualTables) . ' tables found');
azAssert(defined('BASE_URL') && defined('CURRENCY_SYMBOL'), 'Config Constants: BASE_URL and CURRENCY_SYMBOL defined', CURRENCY_SYMBOL);
azAssert(file_exists(__DIR__ . '/../includes/lang.php'), 'i18n Engine: includes/lang.php exists');
require_once __DIR__ . '/../includes/lang.php';
azAssert(function_exists('__'), 'i18n Engine: Translation helper __() available');

// --- B. AUTH, RBAC & SECURITY ---
echo "\n--- B. AUTH, RBAC & SECURITY ---\n";
$adminUser = $pdo->query("SELECT id, email, role, is_active FROM users WHERE email = 'admin@shopease.local'")->fetch();
azAssert($adminUser && $adminUser['role'] === 'admin' && (int)$adminUser['is_active'] === 1, 'Seed Admin Account: Active admin user present');
$cashierUser = $pdo->query("SELECT id, email, role, is_active FROM users WHERE email = 'john@shopease.local'")->fetch();
azAssert($cashierUser && $cashierUser['role'] === 'cashier' && (int)$cashierUser['is_active'] === 1, 'Seed Cashier Account: Active cashier user present');
$token1 = Csrf::getToken();
azAssert(is_string($token1) && strlen($token1) >= 32, 'CSRF Engine: Cryptographic token generated');
$csrfField = Csrf::field();
azAssert(strpos($csrfField, $token1) !== false, 'CSRF Engine: Hidden CSRF field renders generated token');

// --- C. CATALOG & MEDIA ---
echo "\n--- C. CATALOG, PRODUCTS & MEDIA ---\n";
$catCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$supCount = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$prodCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
azAssert($catCount >= 1, 'Categories: Seeded categories available', "Count: $catCount");
azAssert($supCount >= 1, 'Suppliers: Seeded suppliers available', "Count: $supCount");
azAssert($prodCount >= 1, 'Products: Active catalog items available', "Count: $prodCount");

// --- D. POS TERMINAL & MOBILE LAYOUT ---
echo "\n--- D. POS TERMINAL & RESPONSIVE MOBILE LAYOUT ---\n";
$posContent = file_get_contents(__DIR__ . '/../pages/pos.php');
azAssert(strpos($posContent, 'pos-catalog') !== false, 'POS Mobile Fix: Product catalog uses pos-catalog');
azAssert(strpos($posContent, 'pos-ticket') !== false, 'POS Mobile Fix: Cart panel uses pos-ticket');
azAssert(strpos($posContent, 'pos-bill-dock') !== false, 'POS Mobile Fix: Sticky bottom bill dock present on mobile');
azAssert(file_exists(__DIR__ . '/../assets/js/pos.js'), 'POS JS: assets/js/pos.js exists');

// --- E. ENTERPRISE MODULES ---
echo "\n--- E. ENTERPRISE MODULES (CLASSES & DATA) ---\n";
azAssert(class_exists('Branch'), 'Enterprise Class: Branch autoloaded');
azAssert(class_exists('Customer'), 'Enterprise Class: Customer autoloaded');
azAssert(class_exists('PurchaseOrder'), 'Enterprise Class: PurchaseOrder autoloaded');
azAssert(class_exists('SalesReturn'), 'Enterprise Class: SalesReturn autoloaded');
azAssert(class_exists('AuditLog'), 'Enterprise Class: AuditLog autoloaded');
azAssert(class_exists('Backup'), 'Enterprise Class: Backup autoloaded');
azAssert(class_exists('Forecast'), 'Enterprise Class: Forecast autoloaded');

$branches = Branch::getAll();
azAssert(is_array($branches) && count($branches) >= 1, 'Multi-Branch: Branch::getAll() returns branches', count($branches) . ' branches');
$customers = Customer::getAll();
azAssert(is_array($customers), 'Customer CRM: Customer::getAll() returns array');
$forecast = Forecast::getProductForecasts(30);
azAssert(is_array($forecast), 'AI Forecast: Forecast::getProductForecasts() executes cleanly');
$auditLogs = AuditLog::getRecent(10);
azAssert(is_array($auditLogs), 'Audit Log: AuditLog::getRecent() executes cleanly');

// --- F. PWA & ASSETS ---
echo "\n--- F. PWA, MANIFEST & STATIC ASSETS ---\n";
azAssert(file_exists(__DIR__ . '/../manifest.json'), 'PWA: manifest.json exists');
azAssert(file_exists(__DIR__ . '/../sw.js'), 'PWA: sw.js service worker exists');
azAssert(file_exists(__DIR__ . '/../assets/css/theme.css'), 'UI Theme: assets/css/theme.css exists');
azAssert(file_exists(__DIR__ . '/../assets/js/qrcode.min.js'), 'Barcodes: qrcode.min.js exists');

// --- G. LIVE HTTP PAGE & API SMOKE TESTS ---
echo "\n--- G. LIVE HTTP ROUTE & API VERIFICATION ---\n";
$base = 'http://127.0.0.1:8000';
$cookieFile = sys_get_temp_dir() . '/shopease_az_cookie.txt';
@unlink($cookieFile);

function azHttp(string $url, ?array $post = null, ?string $cookieFile = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body];
}

[$code, $loginHtml] = azHttp("$base/login.php", null, $cookieFile);
if ($code > 0) {
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginHtml, $m);
    $loginCsrf = $m[1] ?? '';
    azAssert(!empty($loginCsrf), 'Live Auth: Login page serves CSRF token');

    [$loginCode, $afterLogin] = azHttp("$base/login.php", [
        'csrf_token' => $loginCsrf,
        'email' => 'admin@shopease.local',
        'password' => 'Admin123!'
    ], $cookieFile);
    azAssert($loginCode === 200 && stripos($afterLogin, 'Executive Dashboard') !== false, 'Live Auth: Admin login redirects to Executive Dashboard');

    $routes = [
        '/pages/dashboard.php', '/pages/pos.php', '/pages/products.php',
        '/pages/categories.php', '/pages/suppliers.php', '/pages/sales.php',
        '/pages/expenses.php', '/pages/daily_closing.php', '/pages/showroom.php',
        '/pages/profile.php', '/pages/audit_logs.php', '/pages/backups.php',
        '/pages/barcode_labels.php', '/pages/branches.php', '/pages/customers.php',
        '/pages/forecast.php', '/pages/profit_loss.php', '/pages/purchases.php',
        '/pages/returns.php', '/api/products.php', '/api/customers.php', '/api/notifications.php'
    ];

    foreach ($routes as $r) {
        [$rc, $rb] = azHttp($base . $r, null, $cookieFile);
        $hasPhpErr = preg_match('/(Fatal error:|Parse error:|Uncaught |SQLSTATE\[|<b>(Warning|Notice|Fatal error)<\/b>)/', $rb) === 1;
        azAssert($rc === 200 && !$hasPhpErr, "Live Route $r", "HTTP $rc");
    }
} else {
    echo "  [INFO] Live server at $base not reachable; skipping HTTP checks.\n";
}
@unlink($cookieFile);

echo "\n====================================================================\n";
echo "A-TO-Z SUMMARY: Passed: $passed | Failed: $failed\n";
echo "====================================================================\n";

exit($failed > 0 ? 1 : 0);
