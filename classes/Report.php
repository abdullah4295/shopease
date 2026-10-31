<?php
/**
 * Report - Analytics, Financial Aggregations & CSV Export Engine
 * Computes dashboard KPIs, Net Profit (Sales - COGS - Expenses), chart datasets, and reports.
 */

class Report {
    /**
     * Get 4 Primary Executive KPIs for Dashboard
     */
    public static function getDashboardKpis(): array {
        $firstDayOfMonth = date('Y-m-01 00:00:00');
        $endOfToday = date('Y-m-d 23:59:59');

        // Sales, discounts & COGS this month (bounded up to today)
        $salesStat = Database::fetch(
            "SELECT COUNT(id) as invoices_count, 
                    COALESCE(SUM(subtotal), 0.00) as gross_sales, 
                    COALESCE(SUM(discount_amount), 0.00) as total_discounts,
                    COALESCE(SUM(total_amount), 0.00) as net_sales, 
                    COALESCE(SUM(total_cost), 0.00) as cogs 
             FROM `sales` 
             WHERE `created_at` >= ? AND `created_at` <= ?",
            [$firstDayOfMonth, $endOfToday]
        );

        $grossSales = (float)($salesStat['gross_sales'] ?? 0.00);
        $totalDiscounts = (float)($salesStat['total_discounts'] ?? 0.00);
        $netSales = (float)($salesStat['net_sales'] ?? 0.00);
        $cogs = (float)($salesStat['cogs'] ?? 0.00);
        $invoicesCount = (int)($salesStat['invoices_count'] ?? 0);

        // Expenses this month (bounded up to today to prevent future-dated expenses from polluting totals)
        $expStat = Database::fetch(
            "SELECT COALESCE(SUM(amount), 0.00) as total_expenses 
             FROM `expenses` 
             WHERE `expense_date` >= ? AND `expense_date` <= ?",
            [date('Y-m-01'), date('Y-m-d')]
        );
        $expensesTotal = (float)($expStat['total_expenses'] ?? 0.00);

        // Net Profit = Net Sales (after discount) - COGS - Expenses
        $grossProfit = $netSales - $cogs;
        $netProfit = $grossProfit - $expensesTotal;

        return [
            'gross_sales'     => $grossSales,
            'total_discounts' => $totalDiscounts,
            'net_sales'       => $netSales,
            'cogs'            => $cogs,
            'gross_profit'    => $grossProfit,
            'total_expenses'  => $expensesTotal,
            'net_profit'      => $netProfit,
            'invoices_count'  => $invoicesCount
        ];
    }

    /**
     * Get monthly performance data for Chart.js bar chart (Last 6 months)
     */
    public static function getMonthlyChartData(): array {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = date('Y-m', strtotime("-{$i} month"));
            $label = date('M Y', strtotime("-{$i} month"));
            $months[$date] = [
                'label'      => $label,
                'sales'      => 0.00,
                'expenses'   => 0.00,
                'net_profit' => 0.00
            ];
        }

        $startDate = date('Y-m-01', strtotime("-5 month"));

        // Monthly sales & COGS
        $salesRows = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') as m, 
                    COALESCE(SUM(total_amount), 0.00) as sales_sum, 
                    COALESCE(SUM(total_cost), 0.00) as cogs_sum 
             FROM `sales` 
             WHERE created_at >= ? 
             GROUP BY m",
            [$startDate . ' 00:00:00']
        );

        foreach ($salesRows as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['sales'] = (float)$r['sales_sum'];
                $months[$r['m']]['net_profit'] += ((float)$r['sales_sum'] - (float)$r['cogs_sum']);
            }
        }

        // Monthly expenses
        $expRows = Database::fetchAll(
            "SELECT DATE_FORMAT(expense_date, '%Y-%m') as m, 
                    COALESCE(SUM(amount), 0.00) as exp_sum 
             FROM `expenses` 
             WHERE expense_date >= ? 
             GROUP BY m",
            [$startDate]
        );

        foreach ($expRows as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['expenses'] = (float)$r['exp_sum'];
                $months[$r['m']]['net_profit'] -= (float)$r['exp_sum'];
            }
        }

        return array_values($months);
    }

    /**
     * Get Top 5 Best Selling Products
     */
    public static function getTopProducts(int $limit = 5): array {
        $sql = "SELECT si.product_id, si.product_name, p.image, p.model_3d_path, 
                       SUM(si.quantity) as total_qty, 
                       SUM(si.subtotal) as total_revenue 
                FROM `sale_items` si 
                LEFT JOIN `products` p ON p.id = si.product_id 
                GROUP BY si.product_id, si.product_name, p.image, p.model_3d_path 
                ORDER BY total_qty DESC 
                LIMIT {$limit}";
        return Database::fetchAll($sql);
    }

    /**
     * Paginated Sales History for Admin/Cashier
     */
    public static function getSalesHistory(int $page = 1, int $perPage = 15, array $filters = []): array {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        // Cashiers can strictly query only their own transactions
        // F.5 — Fail-closed: if not admin and Auth::id() is null, return empty results
        if (!Auth::isAdmin()) {
            $cashierId = Auth::id();
            if ($cashierId === null || $cashierId < 1) {
                return ['items' => [], 'total' => 0, 'totalPages' => 0, 'currentPage' => $page, 'perPage' => $perPage];
            }
            $filters['cashier_id'] = $cashierId;
        }

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(s.invoice_no LIKE ? OR s.customer_name LIKE ? OR s.customer_phone LIKE ?)";
            $term = '%' . trim($filters['search']) . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }

        if (!empty($filters['cashier_id'])) {
            $where[] = "s.cashier_id = ?";
            $params[] = (int)$filters['cashier_id'];
        }

        if (!empty($filters['payment_type'])) {
            $where[] = "s.payment_type = ?";
            $params[] = $filters['payment_type'];
        }

        if (!empty($filters['start_date'])) {
            $where[] = "s.created_at >= ?";
            $params[] = $filters['start_date'] . ' 00:00:00';
        }

        if (!empty($filters['end_date'])) {
            $where[] = "s.created_at <= ?";
            $params[] = $filters['end_date'] . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);

        $countRow = Database::fetch("SELECT COUNT(*) as total, COALESCE(SUM(total_amount), 0.00) as sum_total FROM `sales` s WHERE {$whereSql}", $params);
        $total = (int)($countRow['total'] ?? 0);
        $sumTotal = (float)($countRow['sum_total'] ?? 0.00);

        $sql = "SELECT s.*, u.name as cashier_name, 
                       (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) as item_lines 
                FROM `sales` s 
                LEFT JOIN `users` u ON u.id = s.cashier_id 
                WHERE {$whereSql} 
                ORDER BY s.created_at DESC 
                LIMIT {$perPage} OFFSET {$offset}";

        $items = Database::fetchAll($sql, $params);

        return [
            'items'       => $items,
            'total'       => $total,
            'sumTotal'    => $sumTotal,
            'totalPages'  => (int)ceil($total / $perPage),
            'currentPage' => $page,
            'perPage'     => $perPage
        ];
    }

    /**
     * Export matching sales to CSV
     */
    public static function exportSalesCsv(array $filters = []): void {
        // Cashiers can strictly export only their own transactions
        // F.5 — Fail-closed: if not admin and Auth::id() is null, output empty CSV and exit
        if (!Auth::isAdmin()) {
            $cashierId = Auth::id();
            if ($cashierId === null || $cashierId < 1) {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=shopease_sales_' . date('Ymd_His') . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Invoice No', 'Date', 'Cashier', 'Customer Name', 'Phone', 'Payment Type', 'Subtotal', 'Discount', 'Total Amount']);
                fclose($out);
                exit;
            }
            $filters['cashier_id'] = $cashierId;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=shopease_sales_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Invoice No', 'Date', 'Cashier', 'Customer Name', 'Phone', 'Payment Type', 'Subtotal', 'Discount', 'Total Amount']);

        $res = self::getSalesHistory(1, 10000, $filters);
        foreach ($res['items'] as $row) {
            fputcsv($out, [
                self::csvSanitize($row['invoice_no']),
                $row['created_at'],
                self::csvSanitize($row['cashier_name']),
                self::csvSanitize($row['customer_name']),
                self::csvSanitize($row['customer_phone']),
                self::csvSanitize($row['payment_type']),
                $row['subtotal'],
                $row['discount_amount'],
                $row['total_amount']
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * F.3 — Sanitize a string cell against CSV formula injection.
     * Prefixes cells starting with =, +, -, @, TAB, or CR with a single quote
     * so spreadsheet applications treat them as plain text.
     */
    private static function csvSanitize(?string $value): string {
        if ($value === null || $value === '') {
            return '';
        }
        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Profit & Loss Summary for a Date Range (with optional Branch filter)
     */
    public static function getProfitAndLoss(string $startDate, string $endDate, ?int $branchId = null): array {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $branchSql = '';
        $params = [$startDt, $endDt];
        if ($branchId !== null && $branchId > 0) {
            $branchSql = ' AND `branch_id` = ?';
            $params[] = $branchId;
        }

        $salesRow = Database::fetch(
            "SELECT COUNT(*) as invoices_count,
                    COALESCE(SUM(subtotal), 0.00) as gross_sales,
                    COALESCE(SUM(discount_amount + loyalty_discount), 0.00) as discounts,
                    COALESCE(SUM(tax_amount), 0.00) as tax_collected,
                    COALESCE(SUM(total_amount), 0.00) as net_sales,
                    COALESCE(SUM(total_cost), 0.00) as cogs,
                    COALESCE(SUM(paid_amount), 0.00) as cash_collected,
                    COALESCE(SUM(due_amount), 0.00) as credit_due
             FROM `sales`
             WHERE `created_at` BETWEEN ? AND ? {$branchSql}",
            $params
        );

        $returnsRow = Database::fetch(
            "SELECT COUNT(*) as returns_count, COALESCE(SUM(refund_amount), 0.00) as refunds_total
             FROM `sales_returns`
             WHERE `created_at` BETWEEN ? AND ?",
            [$startDt, $endDt]
        );

        $expRow = Database::fetch(
            "SELECT COALESCE(SUM(amount), 0.00) as expenses_total
             FROM `expenses`
             WHERE `expense_date` BETWEEN ? AND ?",
            [$startDate, $endDate]
        );

        $expByCat = Database::fetchAll(
            "SELECT category, COALESCE(SUM(amount), 0.00) as total
             FROM `expenses`
             WHERE `expense_date` BETWEEN ? AND ?
             GROUP BY category ORDER BY total DESC",
            [$startDate, $endDate]
        );

        $netSales = (float)($salesRow['net_sales'] ?? 0.00);
        $refunds = (float)($returnsRow['refunds_total'] ?? 0.00);
        $cogs = (float)($salesRow['cogs'] ?? 0.00);
        $expenses = (float)($expRow['expenses_total'] ?? 0.00);
        $taxCollected = (float)($salesRow['tax_collected'] ?? 0.00);
        $grossProfit = round(($netSales - $taxCollected - $refunds) - $cogs, 2);
        $netProfit = round($grossProfit - $expenses, 2);

        return [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'invoices_count'  => (int)($salesRow['invoices_count'] ?? 0),
            'gross_sales'     => (float)($salesRow['gross_sales'] ?? 0.00),
            'discounts'       => (float)($salesRow['discounts'] ?? 0.00),
            'tax_collected'   => $taxCollected,
            'net_sales'       => $netSales,
            'returns_count'   => (int)($returnsRow['returns_count'] ?? 0),
            'refunds_total'   => $refunds,
            'cogs'            => $cogs,
            'gross_profit'    => $grossProfit,
            'expenses_total'  => $expenses,
            'expenses_by_cat' => $expByCat,
            'net_profit'      => $netProfit,
            'cash_collected'  => (float)($salesRow['cash_collected'] ?? 0.00),
            'credit_due'      => (float)($salesRow['credit_due'] ?? 0.00),
        ];
    }

    public static function exportProfitAndLossCsv(array $pnl): void {
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="shopease_pnl_' . $pnl['start_date'] . '_to_' . $pnl['end_date'] . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ShopEase Profit & Loss Statement', $pnl['start_date'] . ' to ' . $pnl['end_date']]);
        fputcsv($out, []);
        fputcsv($out, ['Metric', 'Amount']);
        fputcsv($out, ['Invoices Count', $pnl['invoices_count']]);
        fputcsv($out, ['Gross Sales', number_format($pnl['gross_sales'], 2, '.', '')]);
        fputcsv($out, ['Discounts & Loyalty Redeemed', number_format($pnl['discounts'], 2, '.', '')]);
        fputcsv($out, ['VAT / Tax Collected', number_format($pnl['tax_collected'], 2, '.', '')]);
        fputcsv($out, ['Net Sales (incl. Tax)', number_format($pnl['net_sales'], 2, '.', '')]);
        fputcsv($out, ['Sales Returns / Refunds', number_format($pnl['refunds_total'], 2, '.', '')]);
        fputcsv($out, ['Cost of Goods Sold (COGS)', number_format($pnl['cogs'], 2, '.', '')]);
        fputcsv($out, ['Gross Profit', number_format($pnl['gross_profit'], 2, '.', '')]);
        fputcsv($out, ['Operating Expenses', number_format($pnl['expenses_total'], 2, '.', '')]);
        fputcsv($out, ['Net Profit / Loss', number_format($pnl['net_profit'], 2, '.', '')]);
        fputcsv($out, ['Cash Collected', number_format($pnl['cash_collected'], 2, '.', '')]);
        fputcsv($out, ['Credit / Due Outstanding', number_format($pnl['credit_due'], 2, '.', '')]);
        fclose($out);
        exit;
    }
}
