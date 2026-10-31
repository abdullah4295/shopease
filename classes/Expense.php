<?php
/**
 * Expense - Operational Expenditure Data Access Object
 * Handles business operating expense tracking, category aggregates, and filtering.
 */

class Expense {
    public const CATEGORIES = ['Rent', 'Electricity', 'Salary', 'Transport', 'Supplies', 'Other'];

    public static function getPaginated(int $page = 1, int $perPage = 10, array $filters = []): array {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(e.title LIKE ? OR e.note LIKE ?)";
            $searchTerm = '%' . trim($filters['search']) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($filters['category']) && in_array($filters['category'], self::CATEGORIES, true)) {
            $where[] = "e.category = ?";
            $params[] = $filters['category'];
        }

        if (!empty($filters['start_date'])) {
            $where[] = "e.expense_date >= ?";
            $params[] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = "e.expense_date <= ?";
            $params[] = $filters['end_date'];
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) as total, COALESCE(SUM(amount), 0.00) as sum_amount FROM `expenses` e WHERE {$whereSql}";
        $stats = Database::fetch($countSql, $params);
        $total = (int)($stats['total'] ?? 0);
        $sumAmount = (float)($stats['sum_amount'] ?? 0.00);

        $sql = "SELECT e.*, u.name as creator_name 
                FROM `expenses` e 
                LEFT JOIN `users` u ON u.id = e.created_by 
                WHERE {$whereSql} 
                ORDER BY e.expense_date DESC, e.id DESC 
                LIMIT {$perPage} OFFSET {$offset}";

        $items = Database::fetchAll($sql, $params);

        return [
            'items'       => $items,
            'total'       => $total,
            'totalAmount' => $sumAmount,
            'totalPages'  => (int)ceil($total / $perPage),
            'currentPage' => $page,
            'perPage'     => $perPage
        ];
    }

    public static function getById(int $id): ?array {
        return Database::fetch("SELECT * FROM `expenses` WHERE `id` = ?", [$id]);
    }

    public static function create(string $date, string $category, string $title, float $amount, ?string $note, int $createdBy): array {
        $title = trim($title);
        if ($title === '' || strlen($title) > 150) {
            return ['success' => false, 'message' => 'Expense title must be between 1 and 150 characters.'];
        }

        if (!self::isValidAmount($amount)) {
            return ['success' => false, 'message' => 'Expense amount must be greater than zero and within the supported limit.'];
        }

        $date = $date ?: date('Y-m-d');
        if (!self::isValidDate($date) || $createdBy < 1) {
            return ['success' => false, 'message' => 'Expense date or creator is invalid.'];
        }
        if ($date > date('Y-m-d')) {
            return ['success' => false, 'message' => 'Expense date cannot be in the future.'];
        }

        // F.1 — Block expense creation on a closed register day
        if (self::isDayClosed($date)) {
            return ['success' => false, 'message' => "Cannot log expense for {$date}: the register is already closed for that day."];
        }

        if (!in_array($category, self::CATEGORIES, true)) {
            $category = 'Other';
        }

        Database::query(
            "INSERT INTO `expenses` (`expense_date`, `category`, `title`, `amount`, `note`, `created_by`, `created_at`) 
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$date, $category, $title, $amount, $note, $createdBy]
        );

        return ['success' => true, 'message' => 'Expense logged successfully.', 'id' => Database::lastInsertId()];
    }

    public static function update(int $id, string $date, string $category, string $title, float $amount, ?string $note): array {
        $title = trim($title);
        if ($title === '' || strlen($title) > 150) {
            return ['success' => false, 'message' => 'Expense title must be between 1 and 150 characters.'];
        }

        if (!self::isValidAmount($amount)) {
            return ['success' => false, 'message' => 'Expense amount must be greater than zero and within the supported limit.'];
        }

        if ($id < 1 || !self::isValidDate($date)) {
            return ['success' => false, 'message' => 'Expense date or record is invalid.'];
        }
        if ($date > date('Y-m-d')) {
            return ['success' => false, 'message' => 'Expense date cannot be in the future.'];
        }

        // F.1 — Block updates on a closed register day (check both old and new date)
        $existing = self::getById($id);
        if ($existing && self::isDayClosed($existing['expense_date'])) {
            return ['success' => false, 'message' => "Cannot edit expense: the register for {$existing['expense_date']} is already closed."];
        }
        if (self::isDayClosed($date)) {
            return ['success' => false, 'message' => "Cannot move expense to {$date}: the register is already closed for that day."];
        }

        if (!in_array($category, self::CATEGORIES, true)) {
            $category = 'Other';
        }

        Database::query(
            "UPDATE `expenses` SET `expense_date` = ?, `category` = ?, `title` = ?, `amount` = ?, `note` = ? WHERE `id` = ?",
            [$date, $category, $title, $amount, $note, $id]
        );

        return ['success' => true, 'message' => 'Expense record updated successfully.'];
    }

    public static function delete(int $id): array {
        // F.1 — Block deletion on a closed register day
        $existing = self::getById($id);
        if ($existing && self::isDayClosed($existing['expense_date'])) {
            return ['success' => false, 'message' => "Cannot delete expense: the register for {$existing['expense_date']} is already closed."];
        }
        Database::query("DELETE FROM `expenses` WHERE `id` = ?", [$id]);
        return ['success' => true, 'message' => 'Expense record deleted.'];
    }

    public static function getCategoryTotals(?string $startDate = null, ?string $endDate = null): array {
        $where = ["1=1"];
        $params = [];
        if ($startDate) { $where[] = "expense_date >= ?"; $params[] = $startDate; }
        if ($endDate) { $where[] = "expense_date <= ?"; $params[] = $endDate; }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT category, COALESCE(SUM(amount), 0.00) as total 
                FROM `expenses` 
                WHERE {$whereSql} 
                GROUP BY category 
                ORDER BY total DESC";
        return Database::fetchAll($sql, $params);
    }

    private static function isValidAmount(float $amount): bool {
        return is_finite($amount) && $amount > 0 && $amount <= 99999999.99;
    }

    private static function isValidDate(string $date): bool {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * F.1 — Check whether the daily register has been officially closed for a date.
     * Uses register_locks table if available, falls back to daily_closings.
     */
    private static function isDayClosed(string $date): bool {
        // Primary check: register_locks (atomic lock table used by DailyClosing::closeDay)
        $lock = Database::fetch(
            "SELECT `is_closed` FROM `register_locks` WHERE `lock_date` = ? AND `is_closed` = 1 LIMIT 1",
            [$date]
        );
        if ($lock) {
            return true;
        }
        // Fallback: daily_closings snapshot row
        $closing = Database::fetch(
            "SELECT `id` FROM `daily_closings` WHERE `closing_date` = ? LIMIT 1",
            [$date]
        );
        return (bool)$closing;
    }
}
