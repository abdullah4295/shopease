<?php
/**
 * PurchaseOrder - Supplier Purchase Orders, Stock-In & Supplier Due Payments
 */
class PurchaseOrder {
    public static function getAll(string $status = ''): array {
        $where = '1=1';
        $params = [];
        if (in_array($status, ['Pending', 'Received', 'Cancelled'], true)) {
            $where = 'po.status = ?';
            $params[] = $status;
        }
        return Database::fetchAll(
            "SELECT po.*, s.name as supplier_name, b.name as branch_name, u.name as created_by_name
             FROM `purchase_orders` po
             LEFT JOIN `suppliers` s ON s.id = po.supplier_id
             LEFT JOIN `branches` b ON b.id = po.branch_id
             LEFT JOIN `users` u ON u.id = po.created_by
             WHERE {$where}
             ORDER BY po.id DESC",
            $params
        );
    }

    public static function getItems(int $poId): array {
        return Database::fetchAll(
            "SELECT poi.*, p.sku_code
             FROM `purchase_order_items` poi
             LEFT JOIN `products` p ON p.id = poi.product_id
             WHERE poi.purchase_order_id = ?
             ORDER BY poi.id ASC",
            [$poId]
        );
    }

    public static function create(int $supplierId, array $items, float $paidAmount = 0.0, string $note = '', int $branchId = 1): array {
        if ($supplierId <= 0 || empty($items)) {
            return ['success' => false, 'message' => 'Supplier and at least one product item are required.'];
        }

        $cleanItems = [];
        $totalAmount = 0.0;
        foreach ($items as $item) {
            $pid = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 0);
            $unitCost = round((float)($item['unit_cost'] ?? 0), 2);
            if ($pid <= 0 || $qty <= 0 || $unitCost < 0) {
                continue;
            }
            $product = Product::getById($pid);
            if (!$product) {
                continue;
            }
            $sub = round($qty * $unitCost, 2);
            $totalAmount += $sub;
            $cleanItems[] = [
                'product_id'   => $pid,
                'product_name' => $product['name'],
                'quantity'     => $qty,
                'unit_cost'    => $unitCost,
                'subtotal'     => $sub
            ];
        }

        if (empty($cleanItems)) {
            return ['success' => false, 'message' => 'No valid purchase items provided.'];
        }

        $totalAmount = round($totalAmount, 2);
        $paidAmount = max(0.0, min($totalAmount, round($paidAmount, 2)));
        $dueAmount = round($totalAmount - $paidAmount, 2);
        $userId = Auth::id() ?? 1;
        $poNumber = 'PO-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $poId = Database::transaction(function () use ($poNumber, $supplierId, $branchId, $totalAmount, $paidAmount, $dueAmount, $note, $userId, $cleanItems) {
            Database::query(
                "INSERT INTO `purchase_orders` (`po_number`, `supplier_id`, `branch_id`, `status`, `total_amount`, `paid_amount`, `due_amount`, `note`, `created_by`)
                 VALUES (?, ?, ?, 'Pending', ?, ?, ?, ?, ?)",
                [$poNumber, $supplierId, $branchId, $totalAmount, $paidAmount, $dueAmount, trim($note) ?: null, $userId]
            );
            $id = (int)Database::lastInsertId();

            foreach ($cleanItems as $ci) {
                Database::query(
                    "INSERT INTO `purchase_order_items` (`purchase_order_id`, `product_id`, `product_name`, `quantity`, `unit_cost`, `subtotal`)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$id, $ci['product_id'], $ci['product_name'], $ci['quantity'], $ci['unit_cost'], $ci['subtotal']]
                );
            }

            if ($paidAmount > 0) {
                Database::query(
                    "INSERT INTO `supplier_payments` (`purchase_order_id`, `supplier_id`, `amount`, `payment_method`, `note`, `paid_by`)
                     VALUES (?, ?, ?, 'Cash', 'Initial payment on PO creation', ?)",
                    [$id, $supplierId, $paidAmount, $userId]
                );
            }

            return $id;
        });

        AuditLog::log('PO_CREATE', 'purchase_order', $poId, "Created {$poNumber} (Total: " . formatCurrency($totalAmount) . ")");
        return ['success' => true, 'message' => "Purchase Order {$poNumber} created.", 'id' => $poId];
    }

    public static function receive(int $poId): array {
        try {
            $poNumber = Database::transaction(function () use ($poId) {
                $po = Database::fetch("SELECT * FROM `purchase_orders` WHERE `id` = ? LIMIT 1 FOR UPDATE", [$poId]);
                if (!$po) {
                    throw new RuntimeException('Purchase order not found.');
                }
                if ($po['status'] !== 'Pending') {
                    throw new RuntimeException('Only Pending purchase orders can be received.');
                }

                $items = Database::fetchAll("SELECT * FROM `purchase_order_items` WHERE `purchase_order_id` = ?", [$poId]);
                foreach ($items as $item) {
                    Database::execute(
                        "UPDATE `products` SET `stock_quantity` = `stock_quantity` + ?, `cost_price` = ? WHERE `id` = ?",
                        [(int)$item['quantity'], (float)$item['unit_cost'], (int)$item['product_id']]
                    );
                }

                Database::execute(
                    "UPDATE `purchase_orders` SET `status` = 'Received', `received_at` = NOW() WHERE `id` = ?",
                    [$poId]
                );
                return $po['po_number'];
            });
        } catch (RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        AuditLog::log('PO_RECEIVE', 'purchase_order', $poId, "Received stock for {$poNumber}");
        return ['success' => true, 'message' => "Stock received for {$poNumber}! Inventory updated automatically."];
    }

    public static function recordPayment(int $poId, float $amount, string $method = 'Cash', string $note = ''): array {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Payment amount must be greater than zero.'];
        }
        if (!in_array($method, ['Cash', 'Card', 'bKash', 'Bank'], true)) {
            $method = 'Cash';
        }
        $userId = Auth::id() ?? 1;

        try {
            $remaining = Database::transaction(function () use ($poId, $amount, $method, $note, $userId) {
                $po = Database::fetch("SELECT * FROM `purchase_orders` WHERE `id` = ? LIMIT 1 FOR UPDATE", [$poId]);
                if (!$po) {
                    throw new RuntimeException('Purchase order not found.');
                }
                $due = (float)$po['due_amount'];
                if ($amount > $due + 0.001) {
                    throw new RuntimeException('Payment exceeds PO due balance (' . formatCurrency($due) . ').');
                }
                $newDue = max(0.0, round($due - $amount, 2));
                $newPaid = round((float)$po['paid_amount'] + $amount, 2);

                Database::execute(
                    "UPDATE `purchase_orders` SET `paid_amount` = ?, `due_amount` = ? WHERE `id` = ?",
                    [$newPaid, $newDue, $poId]
                );
                Database::query(
                    "INSERT INTO `supplier_payments` (`purchase_order_id`, `supplier_id`, `amount`, `payment_method`, `note`, `paid_by`)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$poId, (int)$po['supplier_id'], $amount, $method, trim($note) ?: null, $userId]
                );
                return $newDue;
            });
        } catch (RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        AuditLog::log('PO_PAYMENT', 'purchase_order', $poId, "Paid supplier " . formatCurrency($amount) . " via {$method}");
        return ['success' => true, 'message' => 'Supplier payment recorded! Remaining due: ' . formatCurrency((float)$remaining)];
    }
}
