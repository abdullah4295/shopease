<?php
/**
 * Sale - Sales Transaction & Invoice Engine
 * Executes atomic checkouts with PDO row locking (SELECT ... FOR UPDATE),
 * re-verifies inventory, blocks overselling, resolves race conditions in invoice generation,
 * combines duplicate cart lines, supports idempotency keys, and freezes historical prices in sale_items.
 */

class Sale {
    /**
     * Process checkout transaction
     */
    public static function checkout(
        int $cashierId,
        array $items,
        float $discount = 0.00,
        string $paymentType = 'Cash',
        ?string $customerName = null,
        ?string $customerPhone = null,
        ?string $idempotencyKey = null,
        array $options = []
    ): array {
        if (empty($items)) {
            return ['success' => false, 'message' => 'Cannot checkout with an empty cart.'];
        }

        // Validate payment type
        $validPaymentTypes = ['Cash', 'Card', 'bKash', 'Split', 'Credit'];
        if (!in_array($paymentType, $validPaymentTypes, true)) {
            return ['success' => false, 'message' => 'Invalid payment method selected. Must be Cash, Card, bKash, Split, or Credit.'];
        }

        // Validate discount
        if (!is_numeric($discount) || !is_finite((float)$discount) || (float)$discount < 0 || (float)$discount > 99999999.99) {
            return ['success' => false, 'message' => 'Discount amount must be a finite, non-negative value within supported limits.'];
        }
        $discount = round((float)$discount, 2);

        // Validate and sanitize customer input
        $customerName = trim($customerName ?? '');
        if (strlen($customerName) > 100) {
            return ['success' => false, 'message' => 'Customer name exceeds maximum 100 characters.'];
        }
        $customerPhone = trim($customerPhone ?? '');
        if (strlen($customerPhone) > 50) {
            return ['success' => false, 'message' => 'Customer phone exceeds maximum 50 characters.'];
        }

        $idempotencyKey = $idempotencyKey ? trim($idempotencyKey) : null;
        if ($idempotencyKey !== null && !preg_match('/\A[A-Za-z0-9._:-]{1,64}\z/', $idempotencyKey)) {
            return ['success' => false, 'message' => 'Invalid checkout idempotency key.'];
        }

        // Aggregate cart items before hashing so equivalent line ordering has the same request hash.
        $aggregated = [];
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['product_id']) || !isset($item['quantity'])) {
                return ['success' => false, 'message' => 'Invalid cart item: Product ID and positive quantity required.'];
            }

            $rawPid = $item['product_id'];
            if (!is_numeric($rawPid) || (float)$rawPid <= 0 || floor((float)$rawPid) !== (float)$rawPid) {
                return ['success' => false, 'message' => 'Invalid cart item: Product ID and positive quantity required.'];
            }
            $pid = (int)$rawPid;

            $rawQty = $item['quantity'];
            if (!is_numeric($rawQty)) {
                return ['success' => false, 'message' => 'Invalid cart item: Product ID and positive quantity required.'];
            }
            $floatQty = (float)$rawQty;
            if (!is_finite($floatQty) || floor($floatQty) !== $floatQty || $floatQty <= 0) {
                return ['success' => false, 'message' => 'Invalid cart item: Quantity must be a positive whole number.'];
            }
            if ($floatQty > 10000) {
                return ['success' => false, 'message' => 'Item quantity exceeds allowable limit of 10,000 units.'];
            }
            $qty = (int)$floatQty;

            if (!isset($aggregated[$pid])) {
                $aggregated[$pid] = 0;
            }
            $aggregated[$pid] += $qty;
            if ($aggregated[$pid] > 10000) {
                return ['success' => false, 'message' => 'Combined item quantity exceeds allowable limit of 10,000 units.'];
            }
        }

        ksort($aggregated, SORT_NUMERIC);
        $customerName = $customerName !== '' ? $customerName : null;
        $customerPhone = $customerPhone !== '' ? $customerPhone : null;
        $requestHash = null;
        if ($idempotencyKey !== null) {
            $requestFingerprint = json_encode([
                'items' => array_map(
                    static fn(int $productId, int $quantity): array => [
                        'product_id' => $productId,
                        'quantity' => $quantity
                    ],
                    array_keys($aggregated),
                    array_values($aggregated)
                ),
                'discount' => number_format($discount, 2, '.', ''),
                'payment_type' => $paymentType,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($requestFingerprint === false) {
                return ['success' => false, 'message' => 'Unable to validate checkout request.'];
            }
            $requestHash = hash('sha256', $requestFingerprint);
        }

        $pdo = Database::getInstance();
        $idempotencyLockName = null;
        if ($idempotencyKey !== null) {
            // Serialize same-cashier retries before stock checks, including when the first response is delayed.
            $idempotencyLockName = 's' . substr(hash('sha256', $cashierId . ':' . $idempotencyKey), 0, 63);
            $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
            $lockStmt->execute([$idempotencyLockName]);
            if ((int)$lockStmt->fetchColumn() !== 1) {
                return [
                    'success' => false,
                    'message' => 'This checkout is still being processed. Please retry with the same key.'
                ];
            }
        }

        try {
            if ($idempotencyKey !== null) {
                $existing = self::findIdempotentSale($cashierId, $idempotencyKey, $requestHash);
                if ($existing !== null) {
                    return $existing;
                }
            }

            // Begin atomic database transaction
            $pdo->beginTransaction();

            $today = date('Y-m-d');

            // 2.1 Atomic Daily Closing Check & Row Locking
            // Coordinate with DailyClosing: lock today's register state row FOR UPDATE
            $lockInit = $pdo->prepare("INSERT INTO `register_locks` (`lock_date`, `is_closed`) VALUES (?, 0) ON DUPLICATE KEY UPDATE `lock_date` = `lock_date`");
            $lockInit->execute([$today]);

            $lockStmt = $pdo->prepare("SELECT `is_closed` FROM `register_locks` WHERE `lock_date` = ? FOR UPDATE");
            $lockStmt->execute([$today]);
            $lockRow = $lockStmt->fetch();

            if ($lockRow && (int)$lockRow['is_closed'] === 1) {
                throw new Exception("Cannot record sale: The register for {$today} has already been officially closed.");
            }

            // Secondary check against daily_closings table
            $closedCheck = $pdo->prepare("SELECT `id` FROM `daily_closings` WHERE `closing_date` = ?");
            $closedCheck->execute([$today]);
            if ($closedCheck->fetch()) {
                throw new Exception("Cannot record sale: The register for {$today} has already been officially closed.");
            }

            $subtotal = 0.00;
            $totalCost = 0.00;
            $processedItems = [];

            // 3. Lock distinct product rows in ascending ID order and verify combined quantities.
            $lockedProducts = [];
            foreach (array_chunk(array_keys($aggregated), 500) as $productIdChunk) {
                $placeholders = implode(', ', array_fill(0, count($productIdChunk), '?'));
                $stmt = $pdo->prepare(
                    "SELECT `id`, `name`, `is_active`, `expiry_date`, `stock_quantity`, `selling_price`, `cost_price`
                     FROM `products`
                     WHERE `id` IN ({$placeholders})
                     ORDER BY `id`
                     FOR UPDATE"
                );
                $stmt->execute($productIdChunk);
                foreach ($stmt->fetchAll() as $product) {
                    $lockedProducts[(int)$product['id']] = $product;
                }
            }

            foreach ($aggregated as $productId => $reqQty) {
                $product = $lockedProducts[$productId] ?? null;

                if (!$product || (int)$product['is_active'] !== 1) {
                    throw new Exception("Product ID {$productId} is no longer available.");
                }

                // Expiry Check
                if (!empty($product['expiry_date']) && $product['expiry_date'] < $today) {
                    throw new Exception("Cannot sell '{$product['name']}': product expired on {$product['expiry_date']}.");
                }

                // Overselling block against combined quantity
                $availableStock = (int)$product['stock_quantity'];
                if ($reqQty > $availableStock) {
                    throw new Exception("Overselling blocked for '{$product['name']}': requested total {$reqQty}, but only {$availableStock} left in stock.");
                }

                $unitPrice = (float)$product['selling_price'];
                $costPrice = (float)$product['cost_price'];
                $lineSubtotal = round($unitPrice * $reqQty, 2);

                $subtotal += $lineSubtotal;
                $totalCost += round($costPrice * $reqQty, 2);

                $processedItems[] = [
                    'product_id'   => $productId,
                    'product_name' => $product['name'],
                    'quantity'     => $reqQty,
                    'unit_price'   => $unitPrice,
                    'cost_price'   => $costPrice,
                    'subtotal'     => $lineSubtotal,
                    'new_stock'    => $availableStock - $reqQty
                ];
            }

            // 4. Server-side discount capping, loyalty, VAT/tax & payment split calculation
            $discountAmount = min(max(0.00, $discount), $subtotal);
            $afterDiscount = max(0.00, round($subtotal - $discountAmount, 2));

            $branchId = max(1, (int)($options['branch_id'] ?? (class_exists('Branch') ? Branch::getCurrentBranchId() : 1)));
            $customerId = !empty($options['customer_id']) ? (int)$options['customer_id'] : null;
            if (!$customerId && ($customerName !== null || $customerPhone !== null)) {
                $customerId = Customer::findOrCreateForSale($customerName, $customerPhone);
            }

            $pointsRedeemed = 0;
            $loyaltyDiscount = 0.00;
            $reqRedeem = max(0, (int)($options['redeem_points'] ?? 0));
            if ($reqRedeem > 0 && $customerId) {
                $custRow = $pdo->prepare("SELECT `loyalty_points` FROM `customers` WHERE `id` = ? LIMIT 1 FOR UPDATE");
                $custRow->execute([$customerId]);
                $custData = $custRow->fetch();
                $availPts = (int)($custData['loyalty_points'] ?? 0);
                $pointsRedeemed = min($reqRedeem, $availPts, (int)floor($afterDiscount));
                $loyaltyDiscount = round((float)$pointsRedeemed, 2);
            }

            $taxableAmount = max(0.00, round($afterDiscount - $loyaltyDiscount, 2));
            $taxRate = max(0.00, min(50.00, round((float)($options['tax_rate'] ?? 0.00), 2)));
            $taxAmount = round($taxableAmount * ($taxRate / 100.0), 2);
            $totalAmount = round($taxableAmount + $taxAmount, 2);

            $paymentSplitJson = null;
            if (!empty($options['payment_split']) && is_array($options['payment_split'])) {
                $paymentSplitJson = json_encode($options['payment_split']);
            }

            if (array_key_exists('paid_amount', $options) && $options['paid_amount'] !== null && $options['paid_amount'] !== '') {
                $paidAmount = max(0.00, min($totalAmount, round((float)$options['paid_amount'], 2)));
            } else {
                $paidAmount = ($paymentType === 'Credit') ? 0.00 : $totalAmount;
            }
            $dueAmount = max(0.00, round($totalAmount - $paidAmount, 2));
            if ($dueAmount > 0 && !$customerId) {
                throw new Exception('Customer name or phone is required for credit / partial due sales.');
            }

            $pointsEarned = ($customerId && $paidAmount >= 100) ? (int)floor($paidAmount / 100) : 0;

            // 5. Atomic, race-free sequential invoice number generation
            $year = (int)date('Y');
            $seqStmt = $pdo->prepare("SELECT `current_number` FROM `invoice_sequences` WHERE `year` = ? FOR UPDATE");
            $seqStmt->execute([$year]);
            $seqRow = $seqStmt->fetch();

            if (!$seqRow) {
                // Determine starting sequence from existing invoices
                $maxStmt = $pdo->prepare("SELECT `invoice_no` FROM `sales` WHERE `invoice_no` LIKE ? ORDER BY `id` DESC LIMIT 1 FOR UPDATE");
                $maxStmt->execute(["INV-{$year}-%"]);
                $maxInv = $maxStmt->fetch();
                $startNum = 0;
                if ($maxInv && preg_match('/INV-\d{4}-(\d+)/', $maxInv['invoice_no'], $matches)) {
                    $startNum = (int)$matches[1];
                }
                $nextSeq = $startNum + 1;
                $initStmt = $pdo->prepare("INSERT INTO `invoice_sequences` (`year`, `current_number`) VALUES (?, ?)");
                $initStmt->execute([$year, $nextSeq]);
            } else {
                $nextSeq = (int)$seqRow['current_number'] + 1;
                $upStmt = $pdo->prepare("UPDATE `invoice_sequences` SET `current_number` = ? WHERE `year` = ?");
                $upStmt->execute([$nextSeq, $year]);
            }

            $invoiceNo = sprintf("INV-%d-%04d", $year, $nextSeq);

            // 6. Insert sales master record with cashier-scoped idempotency data.
            $saleStmt = $pdo->prepare(
                "INSERT INTO `sales` 
                 (`invoice_no`, `cashier_id`, `branch_id`, `customer_id`, `customer_name`, `customer_phone`, `subtotal`, 
                  `discount_amount`, `loyalty_discount`, `tax_rate`, `tax_amount`, `total_amount`, `total_cost`, 
                  `paid_amount`, `due_amount`, `points_earned`, `points_redeemed`, `payment_type`, `payment_split_json`, 
                  `idempotency_key`, `request_hash`, `created_at`) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $saleStmt->execute([
                $invoiceNo,
                $cashierId,
                $branchId,
                $customerId,
                $customerName ?: 'Walk-in Customer',
                $customerPhone ?: null,
                $subtotal,
                $discountAmount,
                $loyaltyDiscount,
                $taxRate,
                $taxAmount,
                $totalAmount,
                $totalCost,
                $paidAmount,
                $dueAmount,
                $pointsEarned,
                $pointsRedeemed,
                $paymentType,
                $paymentSplitJson,
                $idempotencyKey,
                $requestHash
            ]);
            $saleId = (int)$pdo->lastInsertId();

            if ($customerId) {
                $custUp = $pdo->prepare(
                    "UPDATE `customers`
                     SET `loyalty_points` = GREATEST(0, `loyalty_points` - ? + ?),
                         `due_balance` = `due_balance` + ?,
                         `total_spent` = `total_spent` + ?
                     WHERE `id` = ?"
                );
                $custUp->execute([$pointsRedeemed, $pointsEarned, $dueAmount, $paidAmount, $customerId]);
            }

            // 7. Insert sale_items & deduct inventory stock
            $itemStmt = $pdo->prepare(
                "INSERT INTO `sale_items` 
                 (`sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `cost_price`, `subtotal`) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stockStmt = $pdo->prepare("UPDATE `products` SET `stock_quantity` = ? WHERE `id` = ?");

            foreach ($processedItems as $pItem) {
                $itemStmt->execute([
                    $saleId,
                    $pItem['product_id'],
                    $pItem['product_name'],
                    $pItem['quantity'],
                    $pItem['unit_price'],
                    $pItem['cost_price'],
                    $pItem['subtotal']
                ]);

                $stockStmt->execute([
                    $pItem['new_stock'],
                    $pItem['product_id']
                ]);
            }

            // Commit transaction
            $pdo->commit();

            return [
                'success'    => true,
                'message'    => 'Sale completed successfully.',
                'sale_id'    => $saleId,
                'invoice_no' => $invoiceNo,
                'total'      => $totalAmount
            ];

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException) {
                if ($idempotencyKey !== null && (int)($e->errorInfo[1] ?? 0) === 1062) {
                    $existing = self::findIdempotentSale($cashierId, $idempotencyKey, $requestHash);
                    if ($existing !== null) {
                        return $existing;
                    }
                }
                error_log("Checkout PDOException: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine());
                $msg = (defined('APP_ENV') && APP_ENV === 'development')
                    ? 'Database error: ' . $e->getMessage()
                    : 'A database error occurred while processing checkout. Please try again.';
                return [
                    'success' => false,
                    'message' => $msg
                ];
            }
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        } finally {
            if ($idempotencyLockName !== null) {
                $releaseStmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $releaseStmt->execute([$idempotencyLockName]);
                if ((int)$releaseStmt->fetchColumn() !== 1) {
                    error_log("Checkout idempotency lock release returned an unexpected result.");
                }
            }
        }
    }

    private static function findIdempotentSale(int $cashierId, string $key, string $requestHash): ?array {
        $sale = Database::fetch(
            "SELECT `id`, `invoice_no`, `total_amount`, `request_hash`
             FROM `sales`
             WHERE `cashier_id` = ? AND `idempotency_key` = ?
             LIMIT 1",
            [$cashierId, $key]
        );
        if (!$sale) {
            return null;
        }

        if (empty($sale['request_hash']) || !hash_equals((string)$sale['request_hash'], $requestHash)) {
            return [
                'success' => false,
                'conflict' => true,
                'message' => 'This checkout key was already used for a different request.'
            ];
        }

        return [
            'success'       => true,
            'message'       => 'Checkout completed (idempotent request).',
            'sale_id'       => (int)$sale['id'],
            'invoice_no'    => $sale['invoice_no'],
            'total'         => (float)$sale['total_amount'],
            'is_idempotent' => true
        ];
    }

    /**
     * Get sale with details and line items for invoice rendering
     */
    public static function getById(int $id): ?array {
        $sale = Database::fetch(
            "SELECT s.*, u.name as cashier_name 
             FROM `sales` s 
             LEFT JOIN `users` u ON u.id = s.cashier_id 
             WHERE s.id = ?",
            [$id]
        );

        if (!$sale) return null;

        $sale['items'] = Database::fetchAll(
            "SELECT si.*, p.sku_code 
             FROM `sale_items` si 
             LEFT JOIN `products` p ON p.id = si.product_id 
             WHERE si.sale_id = ?",
            [$id]
        );

        return $sale;
    }
}
