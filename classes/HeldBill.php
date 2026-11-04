<?php
/**
 * HeldBill - Temporary Bill Holding & Suspension Manager
 * Stores suspended POS cart sessions in JSON format without reserving inventory.
 */

class HeldBill {
    /**
     * Save a cart session to held_bills
     */
    public static function hold(int $cashierId, array $cartItems, float $discount = 0.00, ?string $label = null, ?string $customerName = null): array {
        if (empty($cartItems)) {
            return ['success' => false, 'message' => 'Cannot hold an empty cart.'];
        }

        $calc = Cart::calculate($cartItems, $discount);
        if (empty($calc['items'])) {
            return ['success' => false, 'message' => 'No valid products in cart to hold.'];
        }

        $cartPayload = json_encode([
            'items'         => $calc['items'],
            'discount'      => $calc['discount_amount'],
            'customer_name' => $customerName
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $label = trim($label ?: ('Order #' . date('His')));
        $customerName = trim($customerName ?: 'Walk-in Customer');

        Database::query(
            "INSERT INTO `held_bills` (`cashier_id`, `label`, `customer_name`, `cart_json`, `item_count`, `total_amount`, `created_at`) 
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$cashierId, $label, $customerName, $cartPayload, $calc['item_count'], $calc['total_amount']]
        );

        return [
            'success' => true,
            'message' => "Bill suspended as '{$label}'.",
            'id'      => Database::lastInsertId()
        ];
    }

    /**
     * Retrieve held bills (cashier sees own, admin sees all)
     */
    public static function getList(int $cashierId, bool $isAdmin = false): array {
        $sql = "SELECT h.*, u.name as cashier_name 
                FROM `held_bills` h 
                LEFT JOIN `users` u ON u.id = h.cashier_id ";

        $params = [];
        if (!$isAdmin) {
            $sql .= " WHERE h.cashier_id = ? ";
            $params[] = $cashierId;
        }

        $sql .= " ORDER BY h.created_at DESC";
        $bills = Database::fetchAll($sql, $params);

        // Append 'is_old' flag if older than 24 hours
        return array_map(function ($bill) {
            $bill['is_old'] = (strtotime($bill['created_at']) < (time() - 86400));
            return $bill;
        }, $bills);
    }

    /**
     * Resume a held bill: re-verifies prices and stock, adjusts if changed, deletes held record
     */
    public static function resume(int $id, int $cashierId, bool $isAdmin = false): array {
        return Database::transaction(function() use ($id, $cashierId, $isAdmin) {
            $sql = "SELECT * FROM `held_bills` WHERE `id` = ?";
            $params = [$id];
            if (!$isAdmin) {
                $sql .= " AND `cashier_id` = ?";
                $params[] = $cashierId;
            }
            $sql .= " FOR UPDATE";

            $bill = Database::fetch($sql, $params);
            if (!$bill) {
                return ['success' => false, 'message' => 'Held bill not found or access denied.'];
            }

            $payload = json_decode($bill['cart_json'], true);
            if (!is_array($payload) || !isset($payload['items']) || !is_array($payload['items'])) {
                return ['success' => false, 'message' => 'Held bill data is invalid and could not be resumed.'];
            }
            $discount = (float)($payload['discount'] ?? 0.00);

            $adjustedItems = [];
            $warnings = [];
            foreach ($payload['items'] as $item) {
                if (!is_array($item) || !isset($item['product_id'], $item['quantity'])) {
                    $warnings[] = 'An invalid cart item was removed.';
                    continue;
                }

                $productId = filter_var($item['product_id'], FILTER_VALIDATE_INT);
                $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
                if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                    $warnings[] = 'An invalid cart item was removed.';
                    continue;
                }

                $product = Product::getById($productId);
                if (!$product || (int)$product['is_active'] !== 1) {
                    $itemName = is_string($item['name'] ?? null) ? $item['name'] : 'Unknown item';
                    $warnings[] = "Item '{$itemName}' is no longer active in catalog and was removed.";
                    continue;
                }

                $currentStock = (int)$product['stock_quantity'];
                if ($currentStock <= 0) {
                    $warnings[] = "Item '{$product['name']}' is currently out of stock and was removed.";
                    continue;
                }

                if ($quantity > $currentStock) {
                    $warnings[] = "Quantity for '{$product['name']}' adjusted from {$quantity} to {$currentStock} due to current stock.";
                    $quantity = $currentStock;
                }

                $adjustedItems[] = [
                    'product_id' => (int)$product['id'],
                    'quantity'   => $quantity
                ];
            }

            $freshCalc = Cart::calculate($adjustedItems, $discount);
            $deleteSql = "DELETE FROM `held_bills` WHERE `id` = ?";
            $deleteParams = [$id];
            if (!$isAdmin) {
                $deleteSql .= " AND `cashier_id` = ?";
                $deleteParams[] = $cashierId;
            }
            if (Database::execute($deleteSql, $deleteParams) !== 1) {
                throw new RuntimeException('Held bill could not be consumed.');
            }

            return [
                'success'       => true,
                'message'       => 'Held bill loaded into cart.',
                'warnings'      => $warnings,
                'cart'          => $freshCalc,
                'customer_name' => $payload['customer_name'] ?? $bill['customer_name']
            ];
        });
    }

    /**
     * Delete a held bill
     */
    public static function delete(int $id, int $cashierId, bool $isAdmin = false): array {
        $sql = "SELECT `id` FROM `held_bills` WHERE `id` = ?";
        $params = [$id];
        if (!$isAdmin) {
            $sql .= " AND `cashier_id` = ?";
            $params[] = $cashierId;
        }

        $bill = Database::fetch($sql, $params);
        if (!$bill) {
            return ['success' => false, 'message' => 'Held bill not found.'];
        }

        Database::query("DELETE FROM `held_bills` WHERE `id` = ?", [$id]);
        return ['success' => true, 'message' => 'Held bill removed.'];
    }
}
