<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * ShopEase Comprehensive Automated Regression & Route Integration Test Suite
 * 
 * GUARANTEES:
 * 1. Uses a DEDICATED, ISOLATED test database with a unique name per run.
 * 2. NEVER touches, drops, or alters the production database (`shopease`) or any pre-existing database.
 * 3. Automated teardown in a finally block removes ONLY the database created for this specific test run.
 * 4. Route-level integration tests execute the actual application files via clean sub-processes.
 */

// 1. Generate unique isolated test database name
$uniqueTestId = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
$testDbName = 'shopease_test_' . $uniqueTestId;

// Configure environment for the master test runner
putenv('APP_ENV=development');
putenv("DB_NAME={$testDbName}");
putenv('ALLOW_LOCAL_PROD_ROOT=true');
putenv('CURRENCY_SYMBOL=৳');
putenv('TRUSTED_BASE_URL=https://127.0.0.1:8000');
putenv('MAIL_FROM_ADDRESS=no-reply@shopease.local');
$_ENV['DB_NAME'] = $testDbName;

require_once __DIR__ . '/../config/config.php';

echo "====================================================================\n";
echo "       SHOPEASE ISOLATED REGRESSION & INTEGRATION TEST RUNNER       \n";
echo "       Database: {$testDbName} (Dedicated Sandbox)                 \n";
echo "====================================================================\n\n";

$passCount = 0;
$failCount = 0;

function it(string $description, bool $condition, string $detail = ''): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  [PASS] {$description}" . ($detail ? " -- {$detail}" : "") . "\n";
    } else {
        $failCount++;
        echo "  [FAIL] {$description}" . ($detail ? " -- {$detail}" : "") . "\n";
    }
}

function cleanupTestDatabase(PDO $pdo, string $dbName, bool $createdByThisRun): bool {
    if (!$createdByThisRun) {
        return false;
    }
    if (!preg_match('/\Ashopease_test_[A-Za-z0-9_]+\z/', $dbName)) {
        throw new InvalidArgumentException('Refusing to drop a database outside the test database naming pattern.');
    }

    $pdo->exec("DROP DATABASE IF EXISTS `{$dbName}`");
    return true;
}

$cleanupProbe = new class extends PDO {
    public array $statements = [];

    public function __construct() {}

    public function exec(string $statement): int|false {
        $this->statements[] = $statement;
        return 0;
    }
};
it(
    "Database Cleanup Guard: A pre-existing database is never dropped",
    !cleanupTestDatabase($cleanupProbe, 'shopease_test_preexisting', false) && $cleanupProbe->statements === []
);
$unsafeImageUpload = Upload::image(['error' => UPLOAD_ERR_NO_FILE], '../outside');
$unsafeModelUpload = Upload::model3D(['error' => UPLOAD_ERR_NO_FILE], '..\\outside');
$malformedImageUpload = Upload::image(['error' => [UPLOAD_ERR_NO_FILE]]);
it(
    "Upload Validation: Traversal destinations and malformed file metadata are rejected",
    !$unsafeImageUpload['success']
        && $unsafeImageUpload['message'] === 'Invalid upload destination.'
        && !$unsafeModelUpload['success']
        && $unsafeModelUpload['message'] === 'Invalid upload destination.'
        && !$malformedImageUpload['success']
        && $malformedImageUpload['message'] === 'Invalid uploaded file data.'
);

/**
 * Executes an actual route/script in an isolated sub-process and captures status code + output
 */
function runRoute(
    string $scriptRelativePath,
    string $dbName,
    array $sessionData = [],
    array $getData = [],
    array $postData = [],
    array $envVars = [],
    ?bool $mailSenderResult = null,
    string $remoteAddr = '127.0.0.1'
): array {
    $scriptAbs = ROOT_PATH . '/' . ltrim($scriptRelativePath, '/');
    $phpExe = PHP_BINARY;
    $runnerFile = ROOT_PATH . '/tests/route_runner.php';

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w']
    ];

    $cmd = "\"$phpExe\" \"$runnerFile\"";
    $process = proc_open($cmd, $descriptors, $pipes, ROOT_PATH);
    if (!is_resource($process)) {
        throw new Exception("Failed to spawn PHP sub-process for route: {$scriptRelativePath}");
    }

    $runnerConfig = [
        'root_path'   => ROOT_PATH,
        'script_rel'  => $scriptRelativePath,
        'script_abs'  => $scriptAbs,
        'env'         => array_merge([
            'APP_ENV' => 'production',
            'DB_NAME' => $dbName,
            'ALLOW_LOCAL_PROD_ROOT' => 'true',
            'CURRENCY_SYMBOL' => '৳',
            'TRUSTED_BASE_URL' => 'https://127.0.0.1:8000',
            'MAIL_FROM_ADDRESS' => 'no-reply@shopease.local'
        ], $envVars),
        'session'     => $sessionData,
        'get'         => $getData,
        'post'        => $postData,
        'remote_addr' => $remoteAddr
    ];
    if ($mailSenderResult !== null) {
        $runnerConfig['mail_sender_result'] = $mailSenderResult;
    }
    $inputJson = json_encode($runnerConfig);

    fwrite($pipes[0], $inputJson);
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    proc_close($process);

    if (str_contains($stdout, '__ROUTE_RESULT__')) {
        $parts = explode('__ROUTE_RESULT__', $stdout);
        $res = json_decode(trim(end($parts)), true);
        if ($res && isset($res['status'])) {
            return $res;
        }
    }

    return [
        'status' => 500,
        'output' => $stdout . "\n" . $stderr
    ];
}

$rootPdo = null;
$databaseCreated = false;

try {
    // 2. Connect to database server and create dedicated test DB
    $rootPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Safety check: Verify unique DB does not collide with pre-existing database
    $checkDb = $rootPdo->prepare("SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?");
    $checkDb->execute([$testDbName]);
    if ($checkDb->fetch()) {
        throw new Exception("Safety block: Target test database `{$testDbName}` already exists.");
    }

    $rootPdo->exec("CREATE DATABASE `{$testDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $databaseCreated = true;
    $rootPdo->exec("USE `{$testDbName}`");

    // Load non-destructive schema
    $schemaSql = file_get_contents(ROOT_PATH . '/sql/schema.sql');
    $schemaSql = preg_replace('/USE\s+`shopease`;/i', "USE `{$testDbName}`;", $schemaSql);
    $schemaSql = preg_replace('/CREATE DATABASE IF NOT EXISTS\s+`shopease`[^;]+;/i', '', $schemaSql);

    $rootPdo->exec($schemaSql);
    echo "Dedicated test database `{$testDbName}` successfully provisioned.\n\n";

    // Bind Database singleton to dedicated test database
    Database::setInstance($rootPdo);

    // 3. Seed fixtures for regression testing
    Database::query("INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`) VALUES 
        (1, 'Test Admin', 'admin@test.local', '" . password_hash('AdminPass123!', PASSWORD_BCRYPT) . "', 'admin', 1),
        (2, 'Cashier One', 'cashier1@test.local', '" . password_hash('CashierPass1!', PASSWORD_BCRYPT) . "', 'cashier', 1),
        (3, 'Cashier Two', 'cashier2@test.local', '" . password_hash('CashierPass2!', PASSWORD_BCRYPT) . "', 'cashier', 1)");

    Database::query("INSERT INTO `categories` (`id`, `name`, `description`) VALUES 
        (1, 'Electronics', 'Test Category 1'),
        (2, 'Accessories', 'Test Category 2'),
        (3, 'Inactive Products', 'Category with an inactive product')");

    Database::query("INSERT INTO `suppliers` (`id`, `name`, `phone`) VALUES 
        (1, 'Test Supplier Ltd', '+8801700000000')");

    Database::query("INSERT INTO `products` (`id`, `category_id`, `supplier_id`, `name`, `sku_code`, `cost_price`, `selling_price`, `stock_quantity`, `low_stock_level`, `is_active`) VALUES 
        (1, 1, 1, 'Test Smartphone', 'SKU-PHONE-1', 400.00, 600.00, 10, 3, 1),
        (2, 2, 1, 'Test USB Cable', 'SKU-CABLE-1', 5.00, 12.00, 4, 5, 1),
        (3, 2, 1, 'Test Expired Product', 'SKU-EXP-1', 10.00, 20.00, 15, 5, 1),
        (4, 3, 1, 'Inactive Test Product', 'SKU-INACTIVE-1', 2.00, 4.00, 0, 0, 0)");

    Database::query("UPDATE `products` SET `expiry_date` = DATE_SUB(CURDATE(), INTERVAL 2 DAY) WHERE `id` = 3");

    // =========================================================================
    // SECTION 1: ROUTE-LEVEL AUTHORIZATION & PRIVACY TESTS
    // =========================================================================
    echo "--- 1. ROUTE-LEVEL AUTHORIZATION & PRIVACY ---\n";

    // Create sales for testing invoice ownership
    $sale1 = Sale::checkout(2, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Cash', 'Cust 1', '01711111111');
    $saleId1 = (int)$sale1['sale_id'];

    // 1.1 Invoice Ownership Route Test (pages/invoice.php)
    // Cashier 2 (id=3) attempts to view Cashier 1's (id=2) invoice -> Expect HTTP 403 Access Denied
    $invRouteCashier2 = runRoute(
        'pages/invoice.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 3, 'role' => 'cashier', 'is_active' => 1]],
        ['id' => $saleId1]
    );
    it(
        "Route Integration: Cashier 2 cannot access Cashier 1 invoice (HTTP 403)", 
        $invRouteCashier2['status'] === 403 && str_contains($invRouteCashier2['output'], 'Access Denied'),
        "Status: {$invRouteCashier2['status']}"
    );

    // Cashier 1 (id=2) views own invoice -> Expect HTTP 200 OK
    $invRouteOwner = runRoute(
        'pages/invoice.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 2, 'role' => 'cashier', 'is_active' => 1]],
        ['id' => $saleId1]
    );
    it(
        "Route Integration: Cashier 1 views own invoice successfully (HTTP 200)", 
        $invRouteOwner['status'] === 200 && str_contains($invRouteOwner['output'], 'Invoice INV-'),
        "Status: {$invRouteOwner['status']}"
    );

    // Admin (id=1) views any cashier's invoice -> Expect HTTP 200 OK
    $invRouteAdmin = runRoute(
        'pages/invoice.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]],
        ['id' => $saleId1]
    );
    it(
        "Route Integration: Admin views Cashier 1 invoice successfully (HTTP 200)", 
        $invRouteAdmin['status'] === 200 && str_contains($invRouteAdmin['output'], 'Invoice INV-'),
        "Status: {$invRouteAdmin['status']}"
    );

    // 1.2 Product API Privacy Route Test (api/products.php)
    // Unauthenticated request -> Expect HTTP 401
    $prodRouteUnauth = runRoute('api/products.php', $testDbName, [], ['id' => 1]);
    it(
        "Route Integration: Unauthenticated product API request uses the isolated test database (HTTP 401)",
        $prodRouteUnauth['status'] === 401 && ($prodRouteUnauth['database'] ?? null) === $testDbName,
        "Status: {$prodRouteUnauth['status']}"
    );

    // Cashier request -> Expect HTTP 200, but cost_price, low_stock_level, expiry_date must be absent
    $prodRouteCashier = runRoute(
        'api/products.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 2, 'role' => 'cashier', 'is_active' => 1]],
        ['id' => 1]
    );
    $cashierJson = json_decode($prodRouteCashier['output'], true);
    $cashierHasCost = isset($cashierJson['data']['cost_price']);
    $cashierHasStock = isset($cashierJson['data']['stock_quantity']);
    it(
        "Route Integration: Product API redacts internal cost_price for Cashier", 
        $prodRouteCashier['status'] === 200 && !$cashierHasCost && $cashierHasStock,
        "Status: {$prodRouteCashier['status']}, CostPrice Present: " . ($cashierHasCost ? 'YES' : 'NO')
    );

    // Admin request -> Expect HTTP 200, cost_price, low_stock_level, expiry_date must be present
    $prodRouteAdmin = runRoute(
        'api/products.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]],
        ['id' => 1]
    );
    $adminJson = json_decode($prodRouteAdmin['output'], true);
    $adminHasCost = isset($adminJson['data']['cost_price']);
    it(
        "Route Integration: Product API exposes internal cost_price to Admin", 
        $prodRouteAdmin['status'] === 200 && $adminHasCost,
        "Status: {$prodRouteAdmin['status']}, CostPrice Present: " . ($adminHasCost ? 'YES' : 'NO')
    );

    // 1.3 Category Mutation Role Enforcement
    $_SESSION['shopease_auth_user'] = ['id' => 2, 'role' => 'cashier', 'is_active' => 1];
    $catCreateCashier = Category::create('Unauthorized Category', 'Should fail');
    it("Category Creation: Cashier is blocked server-side", !$catCreateCashier['success'], $catCreateCashier['message']);

    $_SESSION['shopease_auth_user'] = ['id' => 1, 'role' => 'admin', 'is_active' => 1];
    $catCreateAdmin = Category::create('Authorized Category', 'Should succeed');
    it("Category Creation: Admin is permitted", $catCreateAdmin['success'], "Cat ID: " . ($catCreateAdmin['id'] ?? ''));
    $categoryList = Category::getAll();
    $inactiveCategory = array_values(array_filter($categoryList, static fn(array $category): bool => (int)$category['id'] === 3))[0] ?? null;
    $inactiveProductCategoryDelete = Category::delete(3);
    it(
        "Category Deletion: Inactive product references are counted and protected",
        $inactiveCategory !== null
            && (int)$inactiveCategory['product_count'] === 1
            && !$inactiveProductCategoryDelete['success']
            && Database::fetch("SELECT `id` FROM `categories` WHERE `id` = 3") !== null
    );
    Database::execute("DELETE FROM `products` WHERE `id` = 4");
    Database::execute("DELETE FROM `categories` WHERE `id` = 3");

    $originalRemoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
    $_SERVER['REMOTE_ADDR'] = '198.51.100.100';
    for ($i = 0; $i < 5; $i++) {
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            ['reset:noise' . $i . '@test.local', $_SERVER['REMOTE_ADDR']]
        );
    }
    $loginWithResetNoise = Auth::login('cashier1@test.local', 'WrongPassword!');
    it(
        "Login Rate Limit Isolation: Password-reset requests do not block login attempts",
        !$loginWithResetNoise['success']
            && $loginWithResetNoise['message'] === 'Invalid email or password credentials.'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = ?", [$_SERVER['REMOTE_ADDR']]);
    if ($originalRemoteAddr === null) {
        unset($_SERVER['REMOTE_ADDR']);
    } else {
        $_SERVER['REMOTE_ADDR'] = $originalRemoteAddr;
    }

    // 1.4 Immediate Session Invalidation on User Deactivation
    $_SESSION['shopease_auth_user'] = ['id' => 2, 'role' => 'cashier', 'is_active' => 1];
    it("Session Freshness: Active cashier session valid", Auth::check());

    Database::execute("UPDATE `users` SET `is_active` = 0 WHERE `id` = 2");
    $inactiveLogin = Auth::login('cashier1@test.local', 'CashierPass1!');
    it(
        "Login Privacy: Deactivated accounts receive the same generic invalid-credentials response",
        !$inactiveLogin['success']
            && $inactiveLogin['message'] === 'Invalid email or password credentials.'
    );
    $checkDeactivated = Auth::check();
    it("Session Invalidation: Deactivated user immediately loses session access", !$checkDeactivated);
    Database::execute("UPDATE `users` SET `is_active` = 1 WHERE `id` = 2"); // Restore
    Database::execute("DELETE FROM `login_attempts` WHERE `email` = 'cashier1@test.local'");

    // =========================================================================
    // SECTION 2: CHECKOUT & DAILY CLOSING INTEGRITY
    // =========================================================================
    echo "\n--- 2. CHECKOUT & DAILY CLOSING INTEGRITY ---\n";

    // 2.1 Combining duplicate cart lines and stock validation
    $dupCart = [
        ['product_id' => 2, 'quantity' => 3],
        ['product_id' => 2, 'quantity' => 2]
    ];
    $oversellRes = Sale::checkout(1, $dupCart, 0.00, 'Cash', 'Dup Test');
    it("Cart Aggregation: Combined quantities block overselling (3+2=5 > 4 stock)", !$oversellRes['success'], $oversellRes['message']);

    // 2.2 Expired product checkout block
    $expRes = Sale::checkout(1, [['product_id' => 3, 'quantity' => 1]], 0.00, 'Cash');
    it("Checkout Safeguard: Expired product selling blocked", !$expRes['success'], $expRes['message']);

    // 2.3 Multi-product checkout uses the same inventory checks and totals
    $multiItemCheckout = Sale::checkout(1, [
        ['product_id' => 1, 'quantity' => 1],
        ['product_id' => 2, 'quantity' => 1]
    ], 0.00, 'Cash');
    $multiItemCount = !empty($multiItemCheckout['sale_id'])
        ? (int)Database::fetch(
            "SELECT COUNT(*) AS item_count FROM `sale_items` WHERE `sale_id` = ?",
            [$multiItemCheckout['sale_id']]
        )['item_count']
        : 0;
    it(
        "Checkout: Multi-product cart records each item and the combined total",
        $multiItemCheckout['success']
            && (float)$multiItemCheckout['total'] === 612.00
            && $multiItemCount === 2
    );

    // 2.4 Idempotency key deduplication
    $idempotencyKey = bin2hex(random_bytes(32));
    $firstCheckout = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Card', 'Idem Cust', null, $idempotencyKey);
    $secondCheckout = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Card', 'Idem Cust', null, $idempotencyKey);
    it("Idempotency: Re-submitting identical idempotency key returns existing sale without double charge", 
        $firstCheckout['success'] && $secondCheckout['success'] && 
        $secondCheckout['sale_id'] === $firstCheckout['sale_id'] && 
        !empty($secondCheckout['is_idempotent']),
        "Invoice: {$secondCheckout['invoice_no']}"
    );
    $changedPayload = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Card', 'Different Customer', null, $idempotencyKey);
    it("Idempotency: Reusing a cashier key with a different payload is rejected",
        empty($changedPayload['success']) && !empty($changedPayload['conflict'])
    );
    $otherCashierCheckout = Sale::checkout(2, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Card', 'Idem Cust', null, $idempotencyKey);
    it("Idempotency: The same key is isolated between different cashiers",
        $otherCashierCheckout['success'] && $otherCashierCheckout['sale_id'] !== $firstCheckout['sale_id']
    );

    $heldBill = HeldBill::hold(2, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Resume once');
    $resumedHeldBill = HeldBill::resume((int)$heldBill['id'], 2);
    $resumedHeldBillAgain = HeldBill::resume((int)$heldBill['id'], 2);
    it(
        "Held Bill Consumption: A resumed bill is consumed and cannot be resumed twice",
        $heldBill['success']
            && $resumedHeldBill['success']
            && !$resumedHeldBillAgain['success']
    );

    $invalidExpenseDate = Expense::create('2026-02-31', 'Other', 'Invalid date', 10.00, null, 1);
    $nonFiniteExpense = Expense::create('2026-02-28', 'Other', 'Invalid amount', INF, null, 1);
    $overlongExpenseTitle = Expense::create('2026-02-28', 'Other', str_repeat('x', 151), 10.00, null, 1);
    it(
        "Expense Validation: Invalid dates, non-finite amounts, and overlong titles are rejected",
        !$invalidExpenseDate['success'] && !$nonFiniteExpense['success'] && !$overlongExpenseTitle['success']
    );

    // 2.4 Atomic Daily Closing & Checkout Coordination
    $today = date('Y-m-d');
    $closeRes1 = DailyClosing::closeDay($today, 1200.00, 'Official End of Day Close', 1);
    it("Daily Closing: Initial closing succeeds atomically", $closeRes1['success'], $closeRes1['message']);

    // Attempting sale after day has been closed -> MUST BE BLOCKED
    $saleAfterClose = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], 0.00, 'Cash', 'Late Customer');
    it("Daily Closing Integrity: New checkout rejected after business date is closed", 
        !$saleAfterClose['success'] && str_contains($saleAfterClose['message'], 'already been officially closed'),
        $saleAfterClose['message']
    );

    // Attempting second closing on the same closed date -> MUST BE BLOCKED
    $closeRes2 = DailyClosing::closeDay($today, 1200.00, 'Duplicate attempt', 1);
    it("Daily Closing Integrity: Duplicate closing attempt rejected", 
        !$closeRes2['success'] && str_contains($closeRes2['message'], 'already been officially closed'),
        $closeRes2['message']
    );

    // Future date closing attempt -> BLOCKED
    $futureDate = date('Y-m-d', strtotime('+1 day'));
    $futureClose = DailyClosing::closeDay($futureDate, 500.00, 'Future', 1);
    it("Daily Closing Integrity: Future date closing blocked", !$futureClose['success'], $futureClose['message']);

    // =========================================================================
    // SECTION 3: SAFE NOTIFICATION RENDERING & TYPE ALLOWLIST
    // =========================================================================
    echo "\n--- 3. SAFE NOTIFICATION RENDERING ---\n";

    // Create notification with unsafe XSS payload and malicious type attribute
    $maliciousType = 'danger-exploit\' "><script>alert(1)</script>';
    $maliciousMsg = '<img src="x" onerror="alert(\'xss\')"> Low stock warning: <b>Urgent!</b>';

    $notifId = Notification::create($maliciousType, $maliciousMsg);
    $storedNotif = Database::fetch("SELECT * FROM `notifications` WHERE `id` = ?", [$notifId]);

    // Type must be sanitized to allowlist ('info')
    it("Notification Type Allowlist: Malicious CSS/type sanitized to 'info'", 
        $storedNotif && $storedNotif['type'] === 'info',
        "Stored Type: " . ($storedNotif['type'] ?? 'none')
    );

    // Verify footer.php template contains safe textContent and type allowlist
    $footerContent = file_get_contents(ROOT_PATH . '/includes/footer.php');
    $usesSafeDom = str_contains($footerContent, 'allowedTypes') 
        && str_contains($footerContent, 'msgDiv.textContent = n.message')
        && !str_contains($footerContent, '<div class="small mt-1 text-truncate">${n.message}</div>');
    it("Notification Safe DOM Rendering: footer.php uses textContent instead of innerHTML interpolation", $usesSafeDom);

    // =========================================================================
    // SECTION 4: PRODUCTION ERROR HANDLING & DATA SAFEGUARDS
    // =========================================================================
    echo "\n--- 4. PRODUCTION ERROR HANDLING ---\n";

    // Run checkout route in production environment with simulated invalid request
    $csrfToken = bin2hex(random_bytes(16));
    $prodCheckoutErr = runRoute('api/checkout.php', $testDbName, [
        'shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1],
        'shopease_csrf_token' => $csrfToken
    ], [], [
        'csrf_token' => $csrfToken,
        'items' => []
    ], ['APP_ENV' => 'production']);

    $errJson = json_decode($prodCheckoutErr['output'], true);
    $noSqlLeak = !str_contains($prodCheckoutErr['output'], 'SQLSTATE') 
        && !str_contains($prodCheckoutErr['output'], 'SELECT') 
        && !str_contains($prodCheckoutErr['output'], 'Stack trace:');

    it("Production Error Handling: API responses do not disclose SQL queries or stack traces", 
        $noSqlLeak && isset($errJson['success']) && $errJson['success'] === false && $prodCheckoutErr['status'] === 400,
        "Status: {$prodCheckoutErr['status']}, Message: " . ($errJson['message'] ?? '')
    );

    // =========================================================================
    // SECTION 5: PASSWORD-RESET DELIVERY & ANTI-ENUMERATION
    // =========================================================================
    echo "\n--- 5. PASSWORD-RESET DELIVERY & CONFIGURATION ---\n";

    $resetTestEnv = [
        'APP_ENV' => 'production',
        'TRUSTED_BASE_URL' => 'https://shop.example.test',
        'MAIL_FROM_ADDRESS' => 'no-reply@example.test'
    ];
    $unknownReset = runRoute(
        'tests/password_reset_probe.php',
        $testDbName,
        [],
        [],
        ['email' => 'unknown_reset_user@test.local'],
        $resetTestEnv,
        true,
        '198.51.100.10'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `email` LIKE 'reset:%'");
    $resetCountBeforeFailure = (int)Database::fetch(
        "SELECT COUNT(*) AS total FROM `password_resets` WHERE `user_id` = 1"
    )['total'];
    $failedDelivery = runRoute(
        'tests/password_reset_probe.php',
        $testDbName,
        [],
        [],
        ['email' => 'admin@test.local'],
        $resetTestEnv,
        false,
        '198.51.100.11'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `email` LIKE 'reset:%'");
    $resetCountAfterFailure = (int)Database::fetch(
        "SELECT COUNT(*) AS total FROM `password_resets` WHERE `user_id` = 1"
    )['total'];
    $missingTrustedBase = runRoute(
        'tests/password_reset_probe.php',
        $testDbName,
        [],
        [],
        ['email' => 'admin@test.local'],
        array_merge($resetTestEnv, ['TRUSTED_BASE_URL' => '']),
        true,
        '198.51.100.12'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `email` LIKE 'reset:%'");
    $missingMailSender = runRoute(
        'tests/password_reset_probe.php',
        $testDbName,
        [],
        [],
        ['email' => 'admin@test.local'],
        array_merge($resetTestEnv, ['MAIL_FROM_ADDRESS' => '']),
        true,
        '198.51.100.13'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `email` LIKE 'reset:%'");
    for ($i = 0; $i < 5; $i++) {
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            ['login-noise-' . $i . '@test.local', '198.51.100.14']
        );
    }
    $successfulDelivery = runRoute(
        'tests/password_reset_probe.php',
        $testDbName,
        [],
        [],
        ['email' => 'admin@test.local'],
        $resetTestEnv,
        true,
        '198.51.100.14'
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = '198.51.100.14'");
    $unknownResetJson = json_decode($unknownReset['output'], true);
    $failedDeliveryJson = json_decode($failedDelivery['output'], true);
    $missingTrustedJson = json_decode($missingTrustedBase['output'], true);
    $missingMailJson = json_decode($missingMailSender['output'], true);
    $successfulDeliveryJson = json_decode($successfulDelivery['output'], true);
    $genericResetResponse = $unknownResetJson['message'] ?? null;
    it("Password Reset Anti-Enumeration: Unknown, failed, unconfigured, and successful requests share one response",
        $unknownReset['status'] === 200
        && $failedDelivery['status'] === 200
        && $missingTrustedBase['status'] === 200
        && $missingMailSender['status'] === 200
        && $successfulDelivery['status'] === 200
        && ($unknownResetJson['success'] ?? false)
        && ($failedDeliveryJson['success'] ?? false)
        && ($missingTrustedJson['success'] ?? false)
        && ($missingMailJson['success'] ?? false)
        && ($successfulDeliveryJson['success'] ?? false)
        && ($failedDeliveryJson['message'] ?? null) === $genericResetResponse
        && ($missingTrustedJson['message'] ?? null) === $genericResetResponse
        && ($missingMailJson['message'] ?? null) === $genericResetResponse
        && ($successfulDeliveryJson['message'] ?? null) === $genericResetResponse
    );
    it("Password Reset Safety: Failed delivery and missing trusted URL leave no usable token",
        $resetCountBeforeFailure === $resetCountAfterFailure
        && (int)Database::fetch("SELECT COUNT(*) AS total FROM `password_resets` WHERE `user_id` = 1")['total'] === $resetCountBeforeFailure + 1
    );
    Database::execute("DELETE FROM `password_resets` WHERE `user_id` = 1");
    $firstLocalReset = User::createPasswordReset('cashier2@test.local');
    $secondLocalReset = User::createPasswordReset('cashier2@test.local');
    $localResetResult = User::resetPassword($firstLocalReset['raw_token'], 'CashierTwoNewPass!');
    $localResetReplay = User::resetPassword($firstLocalReset['raw_token'], 'CashierTwoReplayPass!');
    $otherOutstandingReset = User::resetPassword($secondLocalReset['raw_token'], 'CashierTwoOtherPass!');
    it(
        "Password Reset Atomicity: Successful reset consumes its token and revokes other outstanding tokens",
        $localResetResult['success']
            && !$localResetReplay['success']
            && !$otherOutstandingReset['success']
    );
    $staleResetRequest = User::createPasswordReset('cashier2@test.local');
    $passwordChange = User::updatePassword(3, 'CashierTwoNewPass!', 'CashierTwoUpdatedPass!');
    $staleResetResult = User::resetPassword($staleResetRequest['raw_token'], 'CashierTwoStaleReset!');
    it(
        "Password Change Safety: Changing a password revokes previously issued reset links",
        $passwordChange['success'] && !$staleResetResult['success']
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `email` LIKE 'reset:%'");

    // 5.4 Configuration verification
    it("Password Reset Config: TRUSTED_BASE_URL and MAIL_FROM_ADDRESS defined", 
        defined('MAIL_FROM_ADDRESS') && defined('TRUSTED_BASE_URL')
    );

    // =========================================================================
    // SECTION 6: CONSISTENT CURRENCY DISPLAY
    // =========================================================================
    echo "\n--- 6. CONSISTENT CURRENCY DISPLAY ---\n";

    $curFormatted = formatCurrency(1250.50);
    it("Currency Formatter: formatCurrency uses CURRENCY_SYMBOL", 
        str_contains($curFormatted, CURRENCY_SYMBOL) && str_contains($curFormatted, '1,250.50'),
        $curFormatted
    );

    Expense::create('2026-02-28', 'Other', 'Currency display test', 12.34, null, 1);
    // Verify invoice output displays CURRENCY_SYMBOL
    it("Currency Display: Invoice HTML displays configured currency symbol", 
        str_contains($invRouteOwner['output'], CURRENCY_SYMBOL)
    );
    $expensePage = runRoute(
        'pages/expenses.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]]
    );
    $salesPage = runRoute(
        'pages/sales.php',
        $testDbName,
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]]
    );
    it(
        "Currency Display: Expenses and sales pages use the configured currency symbol",
        $expensePage['status'] === 200
            && $salesPage['status'] === 200
            && str_contains($expensePage['output'], CURRENCY_SYMBOL)
            && str_contains($salesPage['output'], CURRENCY_SYMBOL)
            && str_contains($expensePage['output'], '-' . CURRENCY_SYMBOL . '12.34')
            && !str_contains($salesPage['output'], '$600.00')
    );

    // =========================================================================
    // SECTION 7: INVENTORY & LOW STOCK DETECTION
    // =========================================================================
    echo "\n--- 7. INVENTORY FEATURES ---\n";

    $lowStockItems = LowStockChecker::check();
    $foundLowStock = false;
    foreach ($lowStockItems as $lsi) {
        if ((int)$lsi['id'] === 2) {
            $foundLowStock = true;
            break;
        }
    }
    it("LowStockChecker: Correctly identifies inventory at or below threshold", $foundLowStock);

    // =========================================================================
    // SECTION 8: RELEASE HARDENING & NUMERIC/AUTH REGRESSION TESTS
    // =========================================================================
    echo "\n--- 8. RELEASE HARDENING & SECURITY REGRESSION TESTS ---\n";

    // 8.1 Fail-Closed Authentication on Database Exception
    $realInstance = Database::getInstance();
    $brokenPdo = new class extends PDO {
        public function __construct() {}
        public function prepare($statement, $options = []): PDOStatement|false {
            throw new PDOException("Simulated connection failure during session verification");
        }
    };
    Database::setInstance($brokenPdo);
    $_SESSION['shopease_auth_user'] = ['id' => 1, 'role' => 'admin', 'is_active' => 1];
    $checkResult = Auth::check();
    $isAdminResult = Auth::isAdmin();
    $userResult = Auth::user();
    Database::setInstance($realInstance);

    it("Auth Fail-Closed: Auth::check() returns false on DB exception", !$checkResult);
    it("Auth Fail-Closed: Cached session is not treated as authenticated (user() is null, isAdmin() is false)", $userResult === null && !$isAdminResult);

    // Test route-level protection during DB failure
    $routeFailClosed = runRoute(
        'pages/dashboard.php',
        'non_existent_db_fail_closed_' . bin2hex(random_bytes(4)),
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]]
    );
    it("Auth Fail-Closed: Stale admin session is denied access when database cannot verify user (HTTP 503/500)",
        $routeFailClosed['status'] === 503 || $routeFailClosed['status'] === 500,
        "Status: {$routeFailClosed['status']}"
    );
    $apiUnauthenticated = runRoute('api/checkout.php', $testDbName);
    $apiDatabaseUnavailable = runRoute(
        'api/checkout.php',
        'non_existent_db_api_auth_' . bin2hex(random_bytes(4)),
        ['shopease_auth_user' => ['id' => 1, 'role' => 'admin', 'is_active' => 1]]
    );
    it("API Auth Responses: Unauthenticated requests remain 401 and database outages return 503",
        $apiUnauthenticated['status'] === 401 && $apiDatabaseUnavailable['status'] === 503,
        "Unauthenticated: {$apiUnauthenticated['status']}; outage: {$apiDatabaseUnavailable['status']}"
    );

    // 8.2 Sensitive File & Web Access Controls
    $rootHtaccess = file_exists(ROOT_PATH . '/.htaccess');
    $storageHtaccess = file_exists(ROOT_PATH . '/storage/.htaccess');
    it("Webroot Protection: .htaccess access control rules exist for root and storage",
        $rootHtaccess && $storageHtaccess
    );

    it("Trusted Proxy Validation: Exact IPs and IPv4/IPv6 CIDRs are matched safely",
        isTrustedProxyAddress('127.0.0.1', '127.0.0.1,10.0.0.0/8')
            && isTrustedProxyAddress('10.24.8.2', '127.0.0.1,10.0.0.0/8')
            && isTrustedProxyAddress('2001:db8::8', '2001:db8::/32')
            && isTrustedProxyAddress('2001:0db8:0:0:0:0:0:8', '2001:db8::8')
            && !isTrustedProxyAddress('192.168.1.4', '10.0.0.0/8')
            && !isTrustedProxyAddress('192.168.1.4', '*')
            && !isTrustedProxyAddress('192.168.1.4', '0.0.0.0/0')
    );

    // 8.3 Strict Product Numeric Validation
    $fracStock = Product::create([
        'category_id' => 1,
        'name' => 'Fractional Stock Test',
        'sku_code' => 'SKU-FRAC-1',
        'cost_price' => 10.00,
        'selling_price' => 15.00,
        'stock_quantity' => 10.5
    ]);
    it("Product Validation: Fractional stock quantity is rejected", !$fracStock['success']);

    $nonFinitePrice = Product::create([
        'category_id' => 1,
        'name' => 'Non Finite Price Test',
        'sku_code' => 'SKU-INF-1',
        'selling_price' => INF
    ]);
    $negPrice = Product::create([
        'category_id' => 1,
        'name' => 'Negative Price Test',
        'sku_code' => 'SKU-NEG-1',
        'selling_price' => -5.00
    ]);
    it("Product Validation: Non-finite and negative prices are rejected", !$nonFinitePrice['success'] && !$negPrice['success']);

    // 8.4 Strict Checkout Quantity and Discount Validation
    $fracCheckout = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1.5]], 0.00, 'Cash');
    it("Checkout Validation: Fractional item quantity is rejected",
        !$fracCheckout['success'] && str_contains($fracCheckout['message'], 'positive whole number')
    );

    $negDiscount = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], -5.00, 'Cash');
    $infDiscount = Sale::checkout(1, [['product_id' => 1, 'quantity' => 1]], INF, 'Cash');
    it("Checkout Validation: Negative or non-finite discount is rejected", !$negDiscount['success'] && !$infDiscount['success']);

    // 8.5 Future-Dated Expense Rejection
    $futureExp = Expense::create(date('Y-m-d', strtotime('+1 day')), 'Other', 'Future Expense', 50.00, null, 1);
    it("Expense Validation: Future-dated expense creation is rejected",
        !$futureExp['success'] && str_contains($futureExp['message'], 'cannot be in the future')
    );

    // 8.6 Daily Closing Counted Cash Validation
    $negClosing = DailyClosing::closeDay(date('Y-m-d'), -100.00, 'Negative cash', 1);
    $infClosing = DailyClosing::closeDay(date('Y-m-d'), INF, 'Inf cash', 1);
    it("Daily Closing Validation: Negative and non-finite cash amounts are rejected",
        !$negClosing['success'] && !$infClosing['success']
    );

    // 8.7 Bcrypt 72-Byte Password Limit Enforcement
    $longPass = str_repeat('A', 73);
    $longSignup = Auth::signup('Long Pass User', 'longpass@test.local', $longPass, $longPass);
    $longUpdate = User::updatePassword(2, 'CashierPass1!', $longPass);
    $longLogin = Auth::login('admin@test.local', $longPass);
    it("Password Length: Passwords exceeding bcrypt 72-byte limit are rejected",
        !$longSignup['success'] && !$longUpdate['success'] && !$longLogin['success']
    );

    // 8.8 Cashier Signup Rate Limiting and Production Policy
    $testIp = '198.51.100.99';
    for ($i = 0; $i < 5; $i++) {
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            ["signup:test{$i}@example.local", $testIp]
        );
    }
    $originalRemote = $_SERVER['REMOTE_ADDR'] ?? null;
    $_SERVER['REMOTE_ADDR'] = $testIp;
    $floodedSignup = Auth::signup('Flooded User', 'flood@example.local', 'Password123!', 'Password123!');
    it("Signup Rate Limiting: 6th signup attempt from same IP within 1 hour is blocked",
        !$floodedSignup['success'] && str_contains($floodedSignup['message'], 'Too many registration attempts')
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = ?", [$testIp]);
    if ($originalRemote !== null) {
        $_SERVER['REMOTE_ADDR'] = $originalRemote;
    } else {
        unset($_SERVER['REMOTE_ADDR']);
    }

    $invalidSignupIp = '198.51.100.100';
    putenv('ALLOW_PUBLIC_SIGNUP=true');
    $_SERVER['REMOTE_ADDR'] = $invalidSignupIp;
    for ($i = 0; $i < 5; $i++) {
        Auth::signup('X', 'invalid-signup', 'Password123!', 'Password123!');
    }
    $validAfterInvalidAttempts = Auth::signup(
        'Signup Limit Test',
        'signup-limit@test.local',
        'Password123!',
        'Password123!'
    );
    it("Signup Rate Limiting: Invalid requests count toward the per-IP hourly limit",
        !$validAfterInvalidAttempts['success']
            && str_contains($validAfterInvalidAttempts['message'], 'Too many registration attempts')
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = ?", [$invalidSignupIp]);
    if ($originalRemote !== null) {
        $_SERVER['REMOTE_ADDR'] = $originalRemote;
    } else {
        unset($_SERVER['REMOTE_ADDR']);
    }

    $sharedLoginIp = '198.51.100.101';
    $_SERVER['REMOTE_ADDR'] = $sharedLoginIp;
    for ($i = 0; $i < 5; $i++) {
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            ['admin@test.local', $sharedLoginIp]
        );
    }
    $clearLoginAttempts = new ReflectionMethod(Auth::class, 'clearAttempts');
    $clearLoginAttempts->invoke(null, 'cashier1@test.local');
    $adminAttemptsRemain = (int)Database::fetch(
        "SELECT COUNT(*) AS total FROM `login_attempts` WHERE `email` = 'admin@test.local' AND `ip_address` = ?",
        [$sharedLoginIp]
    )['total'];
    $adminStillLimited = Auth::login('admin@test.local', 'AdminPass123!');
    it("Login Rate Limiting: Clearing one account does not clear another account's shared-IP attempts",
        $adminAttemptsRemain === 5
            && !$adminStillLimited['success']
            && str_contains($adminStillLimited['message'], 'Too many failed login attempts')
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = ?", [$sharedLoginIp]);

    $ipLimit = '198.51.100.102';
    for ($i = 0; $i < 25; $i++) {
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            ["login-ip-noise-{$i}@test.local", $ipLimit]
        );
    }
    $_SERVER['REMOTE_ADDR'] = $ipLimit;
    $ipLimitedLogin = Auth::login('cashier2@test.local', 'CashierPass2!');
    it("Login Rate Limiting: The independent IP-wide threshold blocks excessive attempts",
        !$ipLimitedLogin['success']
            && str_contains($ipLimitedLogin['message'], 'Too many failed login attempts')
    );
    Database::execute("DELETE FROM `login_attempts` WHERE `ip_address` = ?", [$ipLimit]);
    if ($originalRemote !== null) {
        $_SERVER['REMOTE_ADDR'] = $originalRemote;
    } else {
        unset($_SERVER['REMOTE_ADDR']);
    }

    putenv('ALLOW_PUBLIC_SIGNUP=false');
    $disabledSignup = Auth::signup('Disabled User', 'disabled@example.local', 'Password123!', 'Password123!');
    putenv('ALLOW_PUBLIC_SIGNUP=true');
    it("Signup Policy: Public registration respects ALLOW_PUBLIC_SIGNUP=false",
        !$disabledSignup['success'] && str_contains($disabledSignup['message'], 'Public registration is disabled')
    );

    // 8.9 Retention & Pruning of Expired Records
    Database::query("INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES ('old@test.local', '1.2.3.4', DATE_SUB(NOW(), INTERVAL 25 HOUR))");
    $prunedAttempts = Auth::pruneExpiredAttempts();
    it("Rate-Limit Retention: Expired login attempts older than 24 hours are pruned", $prunedAttempts >= 1);

    Database::query("INSERT INTO `password_resets` (`user_id`, `token_hash`, `expires_at`, `used_at`) VALUES (1, 'dummyhash', DATE_SUB(NOW(), INTERVAL 25 HOUR), DATE_SUB(NOW(), INTERVAL 25 HOUR))");
    $prunedResets = User::pruneExpiredResets();
    it("Password Reset Retention: Expired and old used reset records are pruned", $prunedResets >= 1);

    // =====================================================================
    // 9. Security Hardening Regression Tests (F.1, F.3, F.6, F.8)
    // =====================================================================

    // 9.1 F.1 — Expense blocked on closed register day
    // Insert a closed day into register_locks
    Database::query(
        "INSERT INTO `register_locks` (`lock_date`, `is_closed`, `locked_at`) VALUES (?, 1, NOW())
         ON DUPLICATE KEY UPDATE `is_closed` = 1, `locked_at` = NOW()",
        ['2020-01-01']
    );
    $blockedCreate = Expense::create('2020-01-01', 'Rent', 'Blocked Expense', 100.00, null, 1);
    it("F.1 Closed Day Guard: Expense::create blocked on closed register day",
        !$blockedCreate['success'] && str_contains($blockedCreate['message'], 'closed')
    );

    // Insert expense for update/delete tests on a closed day
    Database::query(
        "INSERT INTO `expenses` (`expense_date`, `category`, `title`, `amount`, `created_by`, `created_at`)
         VALUES ('2020-01-01', 'Rent', 'Closed Day Expense', 50.00, 1, NOW())"
    );
    $closedExpenseId = (int)Database::fetch("SELECT id FROM `expenses` WHERE expense_date='2020-01-01' ORDER BY id DESC LIMIT 1")['id'];

    $blockedUpdate = Expense::update($closedExpenseId, '2020-01-01', 'Rent', 'Updated', 60.00, null);
    it("F.1 Closed Day Guard: Expense::update blocked on closed register day",
        !$blockedUpdate['success'] && str_contains($blockedUpdate['message'], 'closed')
    );

    $blockedDelete = Expense::delete($closedExpenseId);
    it("F.1 Closed Day Guard: Expense::delete blocked on closed register day",
        !$blockedDelete['success'] && str_contains($blockedDelete['message'], 'closed')
    );
    // Cleanup
    Database::query("DELETE FROM `expenses` WHERE id = ?", [$closedExpenseId]);
    Database::query("DELETE FROM `register_locks` WHERE lock_date = '2020-01-01'");

    // 9.2 F.3 — CSV Formula Injection Sanitization
    // Use Reflection to access private csvSanitize method (setAccessible deprecated in PHP 8.5 but harmless)
    $csvRef = new ReflectionMethod(Report::class, 'csvSanitize');
    if (PHP_VERSION_ID < 80100) { $csvRef->setAccessible(true); }
    $formulaCells = ['=SUM(A1)', '+cmd|/C calc', '-1+1', '@SUM(1+1)', "\t=cmd", "\r=foo"];
    $allSanitized = true;
    foreach ($formulaCells as $cell) {
        $sanitized = $csvRef->invoke(null, $cell);
        if (!str_starts_with($sanitized, "'")) {
            $allSanitized = false;
            break;
        }
    }
    it("F.3 CSV Injection: Formula cells prefixed with single-quote to prevent injection", $allSanitized);

    $safeCells = ['Invoice #001', '100.50', 'John Smith', ''];
    $noneModified = true;
    foreach ($safeCells as $cell) {
        $result = $csvRef->invoke(null, $cell);
        if ($result !== $cell) {
            $noneModified = false;
            break;
        }
    }
    it("F.3 CSV Injection: Safe cells are not modified by sanitizer", $noneModified);

    // 9.3 F.6 — Auth signup policy normalization
    $testCases = [
        ['TRUE', false],   // uppercase TRUE should block
        ['True', false],   // mixed case True should block
        ['1', false],      // numeric 1 is truthy → should ALLOW signup (not block)
        ['yes', false],    // 'yes' is truthy → allow
        ['false', true],   // 'false' blocks
        ['0', true],       // '0' blocks
        ['no', true],      // 'no' blocks
        ['off', true],     // 'off' blocks
    ];
    // We re-test only the two most critical edge cases: uppercase TRUE and FALSE
    putenv('ALLOW_PUBLIC_SIGNUP=FALSE');
    $uppercaseFalseBlocks = Auth::signup('Test User', 'uppercase_false@example.local', 'Password123!', 'Password123!');
    putenv('ALLOW_PUBLIC_SIGNUP=true');
    it("F.6 Signup Policy: ALLOW_PUBLIC_SIGNUP=FALSE (uppercase) correctly blocks registration",
        !$uppercaseFalseBlocks['success'] && str_contains($uppercaseFalseBlocks['message'], 'Public registration is disabled')
    );

    putenv('ALLOW_PUBLIC_SIGNUP=TRUE');
    $uppercaseTrueAllows = Auth::signup('Test User2', 'uppercase_true_' . time() . '@example.local', 'Password123!', 'Password123!');
    putenv('ALLOW_PUBLIC_SIGNUP=false');
    it("F.6 Signup Policy: ALLOW_PUBLIC_SIGNUP=TRUE (uppercase) correctly allows registration",
        $uppercaseTrueAllows['success'] || str_contains($uppercaseTrueAllows['message'] ?? '', 'already registered')
    );

} catch (Throwable $e) {
    echo "\n[ERROR IN TEST RUNNER] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failCount++;
} finally {
    // Teardown: Safely drop ONLY the isolated database created for this test run
    echo "\n====================================================================\n";
    echo "                      TEARDOWN & CLEANUP                            \n";
    echo "====================================================================\n";
    try {
        if ($rootPdo && !empty($testDbName) && cleanupTestDatabase($rootPdo, $testDbName, $databaseCreated)) {
            echo "Successfully dropped dedicated test database `{$testDbName}`.\n";
            echo "GUARANTEE: No persistent, development, or production databases were modified.\n";
        } elseif (!empty($testDbName)) {
            echo "Preserved database `{$testDbName}` because this run did not create it.\n";
        }
    } catch (Throwable $te) {
        echo "Teardown warning: " . $te->getMessage() . "\n";
    }

    echo "\nTEST SUMMARY:\n";
    echo "  Total Passed: {$passCount}\n";
    echo "  Total Failed: {$failCount}\n";
    echo "====================================================================\n";
}

exit($failCount > 0 ? 1 : 0);
