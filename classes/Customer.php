<?php
/**
 * Customer - Customer CRM, Loyalty Points & Due/Credit Balance Management
 */
class Customer {
    public static function getAll(string $search = '', bool $onlyWithDue = false): array {
        $where = ['1=1'];
        $params = [];
        if (trim($search) !== '') {
            $where[] = '(`name` LIKE ? OR `phone` LIKE ? OR `email` LIKE ?)';
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if ($onlyWithDue) {
            $where[] = '`due_balance` > 0';
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT * FROM `customers` WHERE {$whereSql} ORDER BY `due_balance` DESC, `id` DESC",
            $params
        );
    }

    public static function getById(int $id): ?array {
        return Database::fetch("SELECT * FROM `customers` WHERE `id` = ? LIMIT 1", [$id]);
    }

    public static function findByPhone(string $phone): ?array {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }
        return Database::fetch("SELECT * FROM `customers` WHERE `phone` = ? LIMIT 1", [$phone]);
    }

    public static function create(string $name, string $phone = '', string $email = ''): array {
        $name = trim($name);
        $phone = trim($phone);
        $email = trim($email);
        if ($name === '') {
            return ['success' => false, 'message' => 'Customer name is required.'];
        }
        if ($phone !== '') {
            $existing = self::findByPhone($phone);
            if ($existing) {
                return ['success' => false, 'message' => 'A customer with this phone number already exists.'];
            }
        }
        Database::query(
            "INSERT INTO `customers` (`name`, `phone`, `email`, `loyalty_points`, `due_balance`, `total_spent`)
             VALUES (?, ?, ?, 0, 0.00, 0.00)",
            [$name, $phone !== '' ? $phone : null, $email !== '' ? $email : null]
        );
        $id = (int)Database::lastInsertId();
        AuditLog::log('CUSTOMER_CREATE', 'customer', $id, "Created customer {$name}");
        return ['success' => true, 'message' => 'Customer added successfully.', 'id' => $id];
    }

    public static function findOrCreateForSale(?string $name, ?string $phone): ?int {
        $name = trim((string)$name);
        $phone = trim((string)$phone);
        if ($phone === '' && $name === '') {
            return null;
        }
        if ($phone !== '') {
            $existing = self::findByPhone($phone);
            if ($existing) {
                return (int)$existing['id'];
            }
        }
        if ($name === '') {
            $name = 'Customer (' . $phone . ')';
        }
        Database::query(
            "INSERT INTO `customers` (`name`, `phone`, `loyalty_points`, `due_balance`, `total_spent`)
             VALUES (?, ?, 0, 0.00, 0.00)",
            [$name, $phone !== '' ? $phone : null]
        );
        return (int)Database::lastInsertId();
    }

    public static function recordDuePayment(int $customerId, float $amount, string $method = 'Cash', string $note = '', ?int $saleId = null): array {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Payment amount must be greater than zero.'];
        }
        if (!in_array($method, ['Cash', 'Card', 'bKash'], true)) {
            $method = 'Cash';
        }
        $userId = Auth::id() ?? 1;

        try {
            $res = Database::transaction(function () use ($customerId, $amount, $method, $note, $saleId, $userId) {
                $cust = Database::fetch("SELECT * FROM `customers` WHERE `id` = ? LIMIT 1 FOR UPDATE", [$customerId]);
                if (!$cust) {
                    throw new RuntimeException('Customer not found.');
                }
                $due = (float)$cust['due_balance'];
                if ($amount > $due + 0.001) {
                    throw new RuntimeException('Payment exceeds current due balance (' . formatCurrency($due) . ').');
                }
                $newDue = max(0.00, round($due - $amount, 2));

                Database::execute(
                    "UPDATE `customers` SET `due_balance` = ? WHERE `id` = ?",
                    [$newDue, $customerId]
                );

                Database::query(
                    "INSERT INTO `customer_due_payments` (`customer_id`, `sale_id`, `amount`, `payment_method`, `note`, `received_by`)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$customerId, $saleId, $amount, $method, trim($note) ?: null, $userId]
                );

                if ($saleId) {
                    Database::execute(
                        "UPDATE `sales` SET `paid_amount` = `paid_amount` + ?, `due_amount` = GREATEST(0, `due_amount` - ?) WHERE `id` = ?",
                        [$amount, $amount, $saleId]
                    );
                }

                return $newDue;
            });
        } catch (RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        AuditLog::log('DUE_PAYMENT', 'customer', $customerId, "Collected due payment of " . formatCurrency($amount) . " via {$method}");
        return [
            'success' => true,
            'message' => 'Due payment recorded! Remaining due: ' . formatCurrency((float)$res),
            'remaining_due' => $res
        ];
    }

    public static function getDuePayments(int $customerId): array {
        return Database::fetchAll(
            "SELECT p.*, u.name as received_by_name
             FROM `customer_due_payments` p
             LEFT JOIN `users` u ON u.id = p.received_by
             WHERE p.customer_id = ?
             ORDER BY p.id DESC",
            [$customerId]
        );
    }

    public static function getSalesHistory(int $customerId): array {
        return Database::fetchAll(
            "SELECT id, invoice_no, total_amount, paid_amount, due_amount, points_earned, points_redeemed, payment_type, created_at
             FROM `sales`
             WHERE `customer_id` = ?
             ORDER BY `id` DESC LIMIT 50",
            [$customerId]
        );
    }
}
