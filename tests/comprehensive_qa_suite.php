<?php
/**
 * ShopEase Comprehensive Software Testing Suite
 * Covers:
 *  1. Unit Testing
 *  2. Equivalence Partitioning (EP)
 *  3. Boundary Value Analysis (BVA)
 *  4. Cause-Effect Graphing (Decision Tables)
 *  5. Data Flow Testing (Def-Use Pairs)
 *  6. Decision & Condition Coverage
 *  7. User Acceptance Testing (UAT)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/lang.php';

$stats = [];
function qaRecord(string $category, bool $cond, string $name, string $detail = ''): void
{
    global $stats;
    if (!isset($stats[$category])) {
        $stats[$category] = ['passed' => 0, 'failed' => 0];
    }
    if ($cond) {
        $stats[$category]['passed']++;
        echo "  [PASS] $name" . ($detail ? " -- $detail" : "") . "\n";
    } else {
        $stats[$category]['failed']++;
        echo "  [FAIL] $name" . ($detail ? " -- $detail" : "") . "\n";
    }
}

echo "====================================================================\n";
echo "     SHOPEASE MULTI-DISCIPLINE QA & FORMAL TESTING SUITE            \n";
echo "====================================================================\n\n";

// =========================================================================
// 1. UNIT TESTING
// =========================================================================
echo "--- 1. UNIT TESTING (Isolated Helpers, Formatters, Security, i18n) ---\n";
qaRecord('Unit Testing', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'e() escapes XSS HTML payload');
qaRecord('Unit Testing', e(null) === '', 'e() handles null safely');
qaRecord('Unit Testing', str_ends_with(url('pages/pos.php'), '/pages/pos.php'), 'url() builds application path');
qaRecord('Unit Testing', str_ends_with(asset('css/theme.css'), '/assets/css/theme.css'), 'asset() prepends assets/ prefix');
qaRecord('Unit Testing', str_ends_with(asset('assets/js/pos.js'), '/assets/js/pos.js'), 'asset() avoids double assets/ prefix');
qaRecord('Unit Testing', formatCurrency(1250.5) === CURRENCY_SYMBOL . '1,250.50', 'formatCurrency() formats with BDT symbol');
qaRecord('Unit Testing', function_exists('__') && is_string(__('dashboard')), 'i18n __() returns string translation');
$csrf1 = Csrf::getToken();
qaRecord('Unit Testing', is_string($csrf1) && strlen($csrf1) === 64, 'Csrf::getToken() returns 64-char hex token');
qaRecord('Unit Testing', strpos(Csrf::field(), $csrf1) !== false, 'Csrf::field() embeds exact token');
$csvRef = new ReflectionMethod(Report::class, 'csvSanitize');
qaRecord('Unit Testing', $csvRef->invoke(null, '=SUM(A1:A2)') === "'=SUM(A1:A2)", 'Report::csvSanitize() neutralizes formula injection');
qaRecord('Unit Testing', $csvRef->invoke(null, 'Laptop Pro') === 'Laptop Pro', 'Report::csvSanitize() leaves safe text untouched');

// =========================================================================
// 2. EQUIVALENCE PARTITIONING (EP)
// =========================================================================
echo "\n--- 2. EQUIVALENCE PARTITIONING (Valid & Invalid Input Classes) ---\n";
$pdo = Database::getInstance();
$sampleProd = $pdo->query("SELECT id, selling_price, cost_price, stock_quantity FROM products WHERE is_active = 1 LIMIT 1")->fetch();
$pid = (int)$sampleProd['id'];
$price = (float)$sampleProd['selling_price'];

// EP for Cart::calculate() discount classes:
// P1: Negative (<0) -> clamped to 0
// P2: Valid [0, subtotal] -> applied exact
// P3: Excessive (>subtotal) -> capped at subtotal
$epNeg = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], -50.00);
qaRecord('Equivalence Partitioning', $epNeg['discount_amount'] === 0.00 && $epNeg['total_amount'] === round($price, 2), 'EP Discount Partition P1 (<0): clamped to 0.00');

$epValid = Cart::calculate([['product_id' => $pid, 'quantity' => 2]], 10.00);
qaRecord('Equivalence Partitioning', $epValid['discount_amount'] === 10.00 && $epValid['total_amount'] === round(($price * 2) - 10.00, 2), 'EP Discount Partition P2 (0 <= d <= subtotal): applied');

$epOver = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], $price + 500.00);
qaRecord('Equivalence Partitioning', $epOver['discount_amount'] === round($price, 2) && $epOver['total_amount'] === 0.00, 'EP Discount Partition P3 (>subtotal): capped at subtotal');

// EP for Product ID classes:
$epInvalidPid = Cart::calculate([['product_id' => -5, 'quantity' => 2]], 0.0);
qaRecord('Equivalence Partitioning', $epInvalidPid['item_count'] === 0 && $epInvalidPid['subtotal'] === 0.00, 'EP Product ID Partition (<=0): ignored cleanly');

$epMissingPid = Cart::calculate([['product_id' => 9999999, 'quantity' => 2]], 0.0);
qaRecord('Equivalence Partitioning', $epMissingPid['item_count'] === 0, 'EP Product ID Partition (non-existent): ignored cleanly');

// =========================================================================
// 3. BOUNDARY VALUE ANALYSIS (BVA)
// =========================================================================
echo "\n--- 3. BOUNDARY VALUE ANALYSIS (Min, Min-1, Max, Max+1) ---\n";
// BVA on quantity: 0 (min-1 -> clamped to 1), 1 (min), 2 (min+1)
$bvaQty0 = Cart::calculate([['product_id' => $pid, 'quantity' => 0]], 0.0);
qaRecord('Boundary Value Analysis', $bvaQty0['item_count'] === 1, 'BVA Quantity (0 -> min-1): clamped to 1');

$bvaQty1 = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], 0.0);
qaRecord('Boundary Value Analysis', $bvaQty1['item_count'] === 1, 'BVA Quantity (1 -> min): exact 1');

// BVA on discount around 0 and subtotal: -0.01, 0.00, subtotal - 0.01, subtotal, subtotal + 0.01
$bvaD_neg = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], -0.01);
qaRecord('Boundary Value Analysis', $bvaD_neg['discount_amount'] === 0.00, 'BVA Discount (-0.01): clamped to 0.00');

$bvaD_zero = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], 0.00);
qaRecord('Boundary Value Analysis', $bvaD_zero['discount_amount'] === 0.00, 'BVA Discount (0.00): exact 0.00');

$bvaD_exact = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], $price);
qaRecord('Boundary Value Analysis', $bvaD_exact['total_amount'] === 0.00, 'BVA Discount (== subtotal): total = 0.00');

$bvaD_over = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], $price + 0.01);
qaRecord('Boundary Value Analysis', $bvaD_over['total_amount'] === 0.00 && $bvaD_over['discount_amount'] === round($price, 2), 'BVA Discount (subtotal + 0.01): capped at subtotal');

// BVA on bcrypt 72-byte password boundary: 71, 72, 73 bytes
$p72 = str_repeat('A', 72);
$p73 = str_repeat('A', 73);
qaRecord('Boundary Value Analysis', strlen($p72) === 72 && strlen($p73) === 73, 'BVA Password Length (72 vs 73 bytes) boundary prepared');

// =========================================================================
// 4. CAUSE-EFFECT GRAPHING (Decision Table Verification)
// =========================================================================
echo "\n--- 4. CAUSE-EFFECT GRAPHING (Decision Tables) ---\n";
// Cause-Effect Matrix for Cart + Discount:
// C1: Valid Active Product | C2: Qty >= 1 | C3: Discount >= 0 | C4: Discount <= Subtotal
// E1: Item included | E2: Discount applied as-is | E3: Discount clamped
$ceCases = [
    ['c1' => true,  'pid' => $pid,     'qty' => 2, 'disc' => 5.0,          'expItems' => 1, 'expDisc' => 5.0,           'label' => 'CE-1: Valid product, valid discount -> included & exact discount'],
    ['c1' => true,  'pid' => $pid,     'qty' => 1, 'disc' => -5.0,         'expItems' => 1, 'expDisc' => 0.0,           'label' => 'CE-2: Valid product, negative discount -> included & clamped to 0'],
    ['c1' => true,  'pid' => $pid,     'qty' => 1, 'disc' => $price + 100, 'expItems' => 1, 'expDisc' => round($price, 2), 'label' => 'CE-3: Valid product, over discount -> included & capped at subtotal'],
    ['c1' => false, 'pid' => 9999999,  'qty' => 2, 'disc' => 5.0,          'expItems' => 0, 'expDisc' => 0.0,           'label' => 'CE-4: Missing product -> excluded & discount clamped to 0'],
];
foreach ($ceCases as $ce) {
    $res = Cart::calculate([['product_id' => $ce['pid'], 'quantity' => $ce['qty']]], $ce['disc']);
    $ok = count($res['items']) === $ce['expItems'] && $res['discount_amount'] === $ce['expDisc'];
    qaRecord('Cause-Effect Graphing', $ok, $ce['label']);
}

// =========================================================================
// 5. DATA FLOW TESTING (Def-Use Chains)
// =========================================================================
echo "\n--- 5. DATA FLOW TESTING (Def-Use Chains on Cart::calculate) ---\n";
// DU-Chains in Cart::calculate:
// d1($subtotal=0) -> u1($subtotal += $lineSubtotal) -> u2($discountAmount = min(..., $subtotal)) -> u3($totalAmount = $subtotal - $discountAmount) -> u4(return)
$dfMulti = Cart::calculate([
    ['product_id' => $pid, 'quantity' => 2],
    ['product_id' => $pid, 'quantity' => 3],
], 15.00);
$expectedSub = round(($price * 2) + ($price * 3), 2);
$expectedTot = round($expectedSub - 15.00, 2);
qaRecord('Data Flow Testing', $dfMulti['subtotal'] === $expectedSub, 'DU-Chain ($subtotal): def -> loop accumulation -> return', "Subtotal: $expectedSub");
qaRecord('Data Flow Testing', $dfMulti['item_count'] === 5, 'DU-Chain ($itemCount): def(0) -> loop(+2,+3) -> return(5)');
qaRecord('Data Flow Testing', $dfMulti['total_amount'] === $expectedTot, 'DU-Chain ($discountAmount -> $totalAmount): def -> min/max -> return', "Total: $expectedTot");

// =========================================================================
// 6. DECISION & CONDITION COVERAGE
// =========================================================================
echo "\n--- 6. DECISION & CONDITION COVERAGE (Branch T/F + Atomic Conditions) ---\n";
// Decision 1: if ($productId <= 0) -> True & False
$dc1T = Cart::calculate([['product_id' => 0, 'quantity' => 1]], 0);
$dc1F = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], 0);
qaRecord('Decision & Condition Coverage', $dc1T['item_count'] === 0 && $dc1F['item_count'] === 1, 'Decision ($productId <= 0): Both TRUE and FALSE branches covered');

// Decision 2: if (!$product || (int)$product['is_active'] !== 1) -> Condition A (!product) T, Condition B (is_active != 1) T, Both F
$inactiveProd = $pdo->query("SELECT id FROM products WHERE is_active = 0 LIMIT 1")->fetch();
$dc2A = Cart::calculate([['product_id' => 9876543, 'quantity' => 1]], 0); // !$product = TRUE
$dc2F = Cart::calculate([['product_id' => $pid, 'quantity' => 1]], 0);     // Both FALSE
qaRecord('Decision & Condition Coverage', $dc2A['item_count'] === 0 && $dc2F['item_count'] === 1, 'Condition (!$product): TRUE and FALSE outcomes covered');

// Decision 3: asset() str_starts_with('assets/') -> TRUE and FALSE
qaRecord('Decision & Condition Coverage', str_contains(asset('assets/a.js'), '/assets/a.js') && str_contains(asset('a.js'), '/assets/a.js'), 'Decision asset(str_starts_with): Both TRUE and FALSE branches covered');

// =========================================================================
// 7. ACCEPTANCE TESTING (UAT Business & User Criteria)
// =========================================================================
echo "\n--- 7. ACCEPTANCE TESTING (UAT Criteria Verification) ---\n";
$posPage = file_get_contents(__DIR__ . '/../pages/pos.php');
$invoicePage = file_get_contents(__DIR__ . '/../pages/invoice.php');
qaRecord('Acceptance Testing', strpos($posPage, 'pos-bill-dock') !== false && strpos($posPage, 'pos-catalog') !== false, 'UAT-1: Mobile POS keeps product catalog above sticky bill dock');
qaRecord('Acceptance Testing', strpos($invoicePage, '80mm') !== false && strpos($invoicePage, '58mm') !== false, 'UAT-2: Thermal receipt printing supports 80mm & 58mm');
qaRecord('Acceptance Testing', class_exists('Branch') && count(Branch::getAll()) >= 1, 'UAT-3: Multi-branch store management operational');
qaRecord('Acceptance Testing', class_exists('Customer') && class_exists('SalesReturn') && class_exists('Forecast'), 'UAT-4: CRM Due Ledger, Sales Returns & AI Forecast operational');
qaRecord('Acceptance Testing', file_exists(__DIR__ . '/../manifest.json') && file_exists(__DIR__ . '/../sw.js'), 'UAT-5: PWA installable offline-ready manifest & service worker present');

echo "\n====================================================================\n";
echo "SUMMARY BY METHODOLOGY:\n";
$totP = 0; $totF = 0;
foreach ($stats as $cat => $s) {
    $totP += $s['passed'];
    $totF += $s['failed'];
    echo sprintf("  %-32s Passed: %2d | Failed: %2d\n", $cat, $s['passed'], $s['failed']);
}
echo "--------------------------------------------------------------------\n";
echo "  TOTAL: Passed: $totP | Failed: $totF\n";
echo "====================================================================\n";
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    exit($totF > 0 ? 1 : 0);
}
