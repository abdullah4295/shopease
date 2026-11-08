<?php
/**
 * ShopEase Statement Coverage (via phpdbg) & Mutation Testing Runner
 */

$root = realpath(__DIR__ . '/..');

echo "====================================================================\n";
echo "      SHOPEASE STATEMENT COVERAGE & MUTATION TESTING RUNNER         \n";
echo "====================================================================\n\n";

// --- PART 1: STATEMENT COVERAGE (via phpdbg oplog if running under phpdbg) ---
if (function_exists('phpdbg_start_oplog')) {
    echo "--- STATEMENT COVERAGE (Measured via PHPDBG Oplog) ---\n";
    phpdbg_start_oplog();
    require __DIR__ . '/comprehensive_qa_suite.php';
    $oplog = phpdbg_end_oplog();

    $targetFiles = [
        realpath($root . '/classes/Cart.php'),
        realpath($root . '/classes/Csrf.php'),
        realpath($root . '/classes/Report.php'),
        realpath($root . '/classes/Branch.php'),
        realpath($root . '/config/config.php'),
    ];

    $execMap = phpdbg_get_executable(['files' => array_filter($targetFiles)]);
    $totalExec = 0;
    $totalHit = 0;

    foreach ($targetFiles as $tf) {
        if (!$tf) continue;
        $execLines = isset($execMap[$tf]) ? array_keys($execMap[$tf]) : [];
        $hitLines = isset($oplog[$tf]) ? array_keys($oplog[$tf]) : [];
        $hitValid = array_intersect($execLines, $hitLines);
        $cntExec = count($execLines);
        $cntHit = count($hitValid);
        $totalExec += $cntExec;
        $totalHit += $cntHit;
        $pct = $cntExec > 0 ? round(($cntHit / $cntExec) * 100, 1) : 0.0;
        echo sprintf("  %-22s : %3d / %3d executable statements (%5.1f%%)\n", basename($tf), $cntHit, $cntExec, $pct);
    }
    $overallPct = $totalExec > 0 ? round(($totalHit / $totalExec) * 100, 1) : 0.0;
    echo "  ------------------------------------------------------------------\n";
    echo sprintf("  OVERALL CORE STATEMENT COVERAGE: %d / %d (%5.1f%%)\n\n", $totalHit, $totalExec, $overallPct);
}

// --- PART 2: MUTATION TESTING ON Cart.php ---
echo "--- MUTATION TESTING (Automated Fault Injection on Cart.php) ---\n";
$cartSrc = file_get_contents($root . '/classes/Cart.php');
$mutants = [
    ['name' => 'M1: Qty floor max(1,...) -> max(0,...)',          'find' => 'max(1, (int)',                    'replace' => 'max(0, (int)'],
    ['name' => 'M2: Invalid ID guard <= 0 -> < 0',               'find' => '$productId <= 0',                 'replace' => '$productId < 0'],
    ['name' => 'M3: Active check !== 1 -> === 1',                'find' => "(int)\$product['is_active'] !== 1", 'replace' => "(int)\$product['is_active'] === 1"],
    ['name' => 'M4: Line subtotal * -> +',                       'find' => '$unitPrice * $qty',               'replace' => '$unitPrice + $qty'],
    ['name' => 'M5: Subtotal accumulator += -> -=',              'find' => '$subtotal += $lineSubtotal;',     'replace' => '$subtotal -= $lineSubtotal;'],
    ['name' => 'M6: Discount cap min(...) -> max(...)',          'find' => 'min(max(0.00, $discount), $subtotal)', 'replace' => 'max(max(0.00, $discount), $subtotal)'],
    ['name' => 'M7: Total calc ($subtotal - $discount) -> +',    'find' => '$subtotal - $discountAmount',     'replace' => '$subtotal + $discountAmount'],
    ['name' => 'M8: Item count += -> -=',                        'find' => '$itemCount += $qty;',             'replace' => '$itemCount -= $qty;'],
];

$killed = 0;
$survived = 0;
$phpBin = 'C:\\xampp\\php\\php.exe';
$tmpMutantFile = sys_get_temp_dir() . '/shopease_mutant_cart.php';
$tmpRunnerFile = sys_get_temp_dir() . '/shopease_mutant_runner.php';

foreach ($mutants as $idx => $m) {
    $mutated = str_replace($m['find'], $m['replace'], $cartSrc);
    if ($mutated === $cartSrc) {
        echo "  [SKIP] {$m['name']} (pattern not matched)\n";
        continue;
    }
    // Rename class to CartMutant so it doesn't collide if needed, or load before autoloader
    file_put_contents($tmpMutantFile, $mutated);

    $runnerCode = <<<PHP
<?php
require_once '{$tmpMutantFile}';
require_once '{$root}/config/config.php';
\$pdo = Database::getInstance();
\$row = \$pdo->query("SELECT id, selling_price FROM products WHERE is_active = 1 LIMIT 1")->fetch();
\$pid = (int)\$row['id'];
\$price = (float)\$row['selling_price'];

// Minimal kill-suite covering EP, BVA, DU, Unit
\$r1 = Cart::calculate([['product_id' => \$pid, 'quantity' => 2]], 10.00);
if (\$r1['item_count'] !== 2) exit(1);
if (\$r1['subtotal'] !== round(\$price * 2, 2)) exit(1);
if (\$r1['total_amount'] !== round((\$price * 2) - 10.00, 2)) exit(1);

\$r2 = Cart::calculate([['product_id' => 0, 'quantity' => 1]], 0.0);
if (\$r2['item_count'] !== 0) exit(1);

\$r3 = Cart::calculate([['product_id' => \$pid, 'quantity' => 0]], \$price + 100.0);
if (\$r3['item_count'] !== 1) exit(1);
if (\$r3['discount_amount'] !== round(\$price, 2)) exit(1);
exit(0);
PHP;
    file_put_contents($tmpRunnerFile, $runnerCode);
    exec("\"$phpBin\" \"$tmpRunnerFile\"", $out, $code);
    if ($code !== 0) {
        $killed++;
        echo "  [KILLED]   {$m['name']}\n";
    } else {
        $survived++;
        echo "  [SURVIVED] {$m['name']}\n";
    }
}
@unlink($tmpMutantFile);
@unlink($tmpRunnerFile);

$totalMutants = $killed + $survived;
$mutationScore = $totalMutants > 0 ? round(($killed / $totalMutants) * 100, 1) : 0.0;
echo "  ------------------------------------------------------------------\n";
echo "  MUTATION SCORE: $killed / $totalMutants Killed ($mutationScore%)\n";
echo "====================================================================\n";
