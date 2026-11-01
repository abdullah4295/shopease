<?php
/**
 * SalesReturn - Sales Returns, Stock Restoration & Refund Engine
 */
class SalesReturn {
    public static function getAll(): array {
        return Database::fetchAll(
            "SELECT sr.*, u.name as processed_by_name, s.customer_name, s.customer_phone
             FROM `sales_returns` sr
             LEFT JOIN `users` u ON u.id = sr.processed_by
             LEFT JOIN `sales` s ON s.id = sr.sale_id
             ORDER BY sr.id DESC LIMIT 100"
        );
    }

    public static function getBySaleId(int $saleId): array {
        return Database::fetchAll(
            "SELECT sr.*, u.name as processed_by_name
             FROM `sales_returns` sr
             LEFT JOIN `users` u ON u.id = sr.processed_by
             WHERE sr.sale_id = ?
             ORDER BY sr.id DESC",
            [$saleId]
        );
    }

    public static function getReturnedQuantitiesBySale(int $saleId): array {
        $rows = Database::fetchAll(
            "SELECT sri.product_id, SUM(sri.quantity) as returned_qty
             FROM `sales_return_items` sri
             JOIN `sales_returns` sr ON sr.id = sri.return_id
             WHERE sr.sale_id = ?
             GROUP BY sri.product_id",
            [$saleId]
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['product_id']] = (int)$r['returned_qty'];
        }
        return $map;
    }

    public static function processReturn(int $saleId, array $items, string $refundMethod = 'Cash', string $reason = ''): array {
        if ($saleId <= 0 || empty($items)) {
            return ['success' => false, 'message' => 'Sale ID and return items are required.'];
        }
        if (!in_array($refundMethod, ['Cash', 'Card', 'bKash', 'CreditAdjust'], true)) {
            $refundMethod = 'Cash';
        }
        $userId = Auth::id() ?? 1;

        try {
            $res = Database::transaction(function () use ($saleId, $items, $refundMethod, $reason, $userId) {
                $sale = Database::fetch("SELECT * FROM `sales` WHERE `id` = ? LIMIT 1 FOR UPDATE", [$saleId]);
                if (!$sale) {
                    throw new RuntimeException('Original invoice not found.');
                }

                $soldItems = Database::fetchAll("SELECT * FROM `sale_items` WHERE `sale_id` = ?", [$saleId]);
                $soldByPid = [];
                foreach ($soldItems as $si) {
                    $soldByPid[(int)$si['product_id']] = $si;
                }

                $alreadyReturned = self::getReturnedQuantitiesBySale($saleId);
                $returnLines = [];
                $refundTotal = 0.0;

                foreach ($items as $pid => $qty) {
                    $pid = (int)$pid;
                    $qty = (int)$qty;
                    if ($qty <= 0) {
                        continue;
                    }
                    if (!isset($soldByPid[$pid])) {
                        throw new RuntimeException('Product ID ' . $pid . ' was not part of this invoice.');
                    }
                    $maxReturnable = (int)$soldByPid[$pid]['quantity'] - ($alreadyReturned[$pid] ?? 0);
                    if ($qty > $maxReturnable) {
                        throw new RuntimeException("Cannot return {$qty} of {$soldByPid[$pid]['product_name']}; only {$maxReturnable} remaining.");
                    }
                    $unitPrice = (float)$soldByPid[$pid]['unit_price'];
                    $sub = round($qty * $unitPrice, 2);
                    $refundTotal += $sub;
                    $returnLines[] = [
                        'product_id'   => $pid,
                        'product_name' => $soldByPid[$pid]['product_name'],
                        'quantity'     => $qty,
                        'unit_price'   => $unitPrice,
                        'subtotal'     => $sub
                    ];
                }

                if (empty($returnLines)) {
                    throw new RuntimeException('Please select at least 1 item quantity to return.');
                }

                $refundTotal = round($refundTotal, 2);
                $returnNo = 'RET-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

                Database::query(
                    "INSERT INTO `sales_returns` (`return_no`, `sale_id`, `invoice_no`, `refund_amount`, `refund_method`, `reason`, `processed_by`)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$returnNo, $saleId, $sale['invoice_no'], $refundTotal, $refundMethod, trim($reason) ?: null, $userId]
                );
                $returnId = (int)Database::lastInsertId();

                foreach ($returnLines as $rl) {
                    Database::query(
                        "INSERT INTO `sales_return_items` (`return_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `refund_subtotal`)
                         VALUES (?, ?, ?, ?, ?, ?)",
                        [$returnId, $rl['product_id'], $rl['product_name'], $rl['quantity'], $rl['unit_price'], $rl['subtotal']]
                    );
                    Database::execute(
                        "UPDATE `products` SET `stock_quantity` = `stock_quantity` + ? WHERE `id` = ?",
                        [$rl['quantity'], $rl['product_id']]
                    );
                }

                if ($refundMethod === 'CreditAdjust' && !empty($sale['customer_id'])) {
                    Database::execute(
                        "UPDATE `customers` SET `due_balance` = GREATEST(0, `due_balance` - ?) WHERE `id` = ?",
                        [$refundTotal, (int)$sale['customer_id']]
                    );
                }

                return ['return_no' => $returnNo, 'refund_amount' => $refundTotal, 'return_id' => $returnId];
            });
        } catch (RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        AuditLog::log('SALES_RETURN', 'sales_return', $res['return_id'], "Processed {$res['return_no']} refund " . formatCurrency($res['refund_amount']));
        return [
            'success'       => true,
            'message'       => "Return {$res['return_no']} processed! Stock restored and refund " . formatCurrency($res['refund_amount']) . " issued.",
            'return_no'     => $res['return_no'],
            'refund_amount' => $res['refund_amount']
        ];
    }
}
