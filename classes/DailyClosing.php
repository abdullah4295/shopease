<?php
/**
 * DailyClosing - End-of-Day Reconciliation & Register Balancing
 * Aggregates daily cash drawer, sales, payment types, COGS, expenses, and closes the register.
 */

class DailyClosing {
    /**
     * Compute comprehensive closing metrics for a given date
     */
    public static function getMetricsForDate(string $date): array {
        $start = $date . ' 00:00:00';
        $end = $date . ' 23:59:59';

        // 1. Sales, discounts, COGS, invoices
        $salesStat = Database::fetch(
            "SELECT COUNT(id) as invoices_count, 
                    COALESCE(SUM(subtotal), 0.00) as gross_subtotal, 
                    COALESCE(SUM(discount_amount), 0.00) as total_discounts, 
                    COALESCE(SUM(total_amount), 0.00) as net_sales, 
                    COALESCE(SUM(total_cost), 0.00) as total_cogs 
             FROM `sales` 
             WHERE created_at BETWEEN ? AND ?",
            [$start, $end]
        );

        $invoicesCount = (int)($salesStat['invoices_count'] ?? 0);
        $grossSales = (float)($salesStat['gross_subtotal'] ?? 0.00);
        $discounts = (float)($salesStat['total_discounts'] ?? 0.00);
        $netSales = (float)($salesStat['net_sales'] ?? 0.00);
        $cogs = (float)($salesStat['total_cogs'] ?? 0.00);
        $grossProfit = $netSales - $cogs;

        // 2. Daily Expenses
        $expStat = Database::fetch(
            "SELECT COALESCE(SUM(amount), 0.00) as total_expenses 
             FROM `expenses` 
             WHERE expense_date = ?",
            [$date]
        );
        $expensesTotal = (float)($expStat['total_expenses'] ?? 0.00);
        $netProfit = $grossProfit - $expensesTotal;

        // 3. Payment Method Breakdown (Cash, Card, bKash)
        $paymentRows = Database::fetchAll(
            "SELECT payment_type, COALESCE(SUM(total_amount), 0.00) as sum_amount, COUNT(id) as count 
             FROM `sales` 
             WHERE created_at BETWEEN ? AND ? 
             GROUP BY payment_type",
            [$start, $end]
        );

        $payments = ['Cash' => 0.00, 'Card' => 0.00, 'bKash' => 0.00];
        foreach ($paymentRows as $pr) {
            $payments[$pr['payment_type']] = (float)$pr['sum_amount'];
        }

        $expectedCash = $payments['Cash'];

        // 4. Sales per Cashier
        $cashierRows = Database::fetchAll(
            "SELECT u.name, COUNT(s.id) as orders, COALESCE(SUM(s.total_amount), 0.00) as revenue 
             FROM `sales` s 
             LEFT JOIN `users` u ON u.id = s.cashier_id 
             WHERE s.created_at BETWEEN ? AND ? 
             GROUP BY s.cashier_id, u.name",
            [$start, $end]
        );

        // 5. Existing Closing Snapshot Check
        $existing = Database::fetch("SELECT * FROM `daily_closings` WHERE `closing_date` = ?", [$date]);

        return [
            'date'            => $date,
            'invoices_count'  => $invoicesCount,
            'gross_sales'     => $grossSales,
            'discounts'       => $discounts,
            'net_sales'       => $netSales,
            'cogs'            => $cogs,
            'gross_profit'    => $grossProfit,
            'expenses_total'  => $expensesTotal,
            'net_profit'      => $netProfit,
            'expected_cash'   => $expectedCash,
            'payments'        => $payments,
            'cashiers'        => $cashierRows,
            'is_closed'       => (bool)$existing,
            'closing_record'  => $existing
        ];
    }

    /**
     * Snapshot and lock the daily closing in daily_closings table using an atomic transaction
     */
    public static function closeDay(string $date, float $countedCash, ?string $note, int $closedBy): array {
        // Validate date
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            return ['success' => false, 'message' => 'Invalid closing date format. Expected YYYY-MM-DD.'];
        }

        if ($date > date('Y-m-d')) {
            return ['success' => false, 'message' => 'Closing date cannot be in the future.'];
        }

        // Validate counted cash
        if (!is_finite($countedCash) || $countedCash < 0 || $countedCash > 99999999.99) {
            return ['success' => false, 'message' => 'Counted cash must be a non-negative finite number between 0 and 99,999,999.99.'];
        }

        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            // 1. Acquire atomic exclusive lock on register_locks row FOR UPDATE
            $lockInit = $pdo->prepare("INSERT INTO `register_locks` (`lock_date`, `is_closed`) VALUES (?, 0) ON DUPLICATE KEY UPDATE `lock_date` = `lock_date`");
            $lockInit->execute([$date]);

            $lockStmt = $pdo->prepare("SELECT `is_closed` FROM `register_locks` WHERE `lock_date` = ? FOR UPDATE");
            $lockStmt->execute([$date]);
            $lockRow = $lockStmt->fetch();

            if ($lockRow && (int)$lockRow['is_closed'] === 1) {
                $pdo->rollBack();
                return ['success' => false, 'message' => "The register for {$date} has already been officially closed."];
            }

            // 2. Lock and check for existing closing for the requested date within transaction
            $checkStmt = $pdo->prepare("SELECT `id` FROM `daily_closings` WHERE `closing_date` = ? FOR UPDATE");
            $checkStmt->execute([$date]);
            if ($checkStmt->fetch()) {
                $pdo->rollBack();
                return ['success' => false, 'message' => "The register for {$date} has already been officially closed."];
            }

            // 3. Compute metrics while holding exclusive lock (blocks new checkouts for this date)
            $metrics = self::getMetricsForDate($date);
            $expectedCash = $metrics['expected_cash'];
            $diff = round($countedCash - $expectedCash, 2);

            // 4. Correct field mapping: gross_sales, discounts, net_sales, cogs, expenses_total, net_profit
            $stmt = $pdo->prepare(
                "INSERT INTO `daily_closings` 
                 (`closing_date`, `invoices_count`, `gross_sales`, `discounts`, `net_sales`, `cogs`, 
                  `expenses_total`, `net_profit`, `expected_cash`, `counted_cash`, `cash_difference`, 
                  `note`, `closed_by`, `closed_at`) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $date,
                $metrics['invoices_count'],
                $metrics['gross_sales'],
                $metrics['discounts'],
                $metrics['net_sales'],
                $metrics['cogs'],
                $metrics['expenses_total'],
                $metrics['net_profit'],
                $expectedCash,
                $countedCash,
                $diff,
                $note ?: null,
                $closedBy
            ]);
            $closingId = (int)$pdo->lastInsertId();

            // 5. Update register_locks to permanently mark date as closed
            $upLock = $pdo->prepare("UPDATE `register_locks` SET `is_closed` = 1, `locked_at` = NOW() WHERE `lock_date` = ?");
            $upLock->execute([$date]);

            $pdo->commit();

            return [
                'success'    => true,
                'message'    => "Day successfully closed. Cash difference: " . formatCurrency($diff),
                'id'         => $closingId,
                'difference' => $diff
            ];

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return ['success' => false, 'message' => "The register for {$date} has already been officially closed."];
            }
            error_log("DailyClosing error: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine());
            $msg = (defined('APP_ENV') && APP_ENV === 'development')
                ? 'Failed to close register: ' . $e->getMessage()
                : 'Failed to close register due to a server error. Please try again or contact an administrator.';
            return [
                'success' => false,
                'message' => $msg
            ];
        }
    }

    /**
     * Retrieve paginated history of past closings
     */
    public static function getHistory(int $page = 1, int $perPage = 10): array {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $countRow = Database::fetch("SELECT COUNT(*) as total FROM `daily_closings`");
        $total = (int)($countRow['total'] ?? 0);

        $sql = "SELECT d.*, u.name as closed_by_name 
                FROM `daily_closings` d 
                LEFT JOIN `users` u ON u.id = d.closed_by 
                ORDER BY d.closing_date DESC 
                LIMIT {$perPage} OFFSET {$offset}";

        $items = Database::fetchAll($sql);

        return [
            'items'       => $items,
            'total'       => $total,
            'totalPages'  => (int)ceil($total / $perPage),
            'currentPage' => $page
        ];
    }
}
