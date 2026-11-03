<?php
/**
 * Cart - Point of Sale Cart Model & Calculation Engine
 * Manages item lines, quantity boundaries, discount capping, and subtotal calculations.
 */

class Cart {
    /**
     * Re-verify and compute cart totals from database prices
     */
    public static function calculate(array $items, float $discount = 0.00): array {
        $subtotal = 0.00;
        $totalCost = 0.00;
        $itemCount = 0;
        $verifiedItems = [];

        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = max(1, (int)($item['quantity'] ?? 1));

            if ($productId <= 0) continue;

            $product = Product::getById($productId);
            if (!$product || (int)$product['is_active'] !== 1) {
                continue;
            }

            $unitPrice = (float)$product['selling_price'];
            $costPrice = (float)$product['cost_price'];
            $lineSubtotal = round($unitPrice * $qty, 2);

            $subtotal += $lineSubtotal;
            $totalCost += round($costPrice * $qty, 2);
            $itemCount += $qty;

            $verifiedItems[] = [
                'product_id'     => $productId,
                'name'           => $product['name'],
                'sku_code'       => $product['sku_code'],
                'unit_price'     => $unitPrice,
                'cost_price'     => $costPrice,
                'quantity'       => $qty,
                'subtotal'       => $lineSubtotal,
                'stock_quantity' => (int)$product['stock_quantity'],
                'image'          => $product['image'],
                'model_3d_path'  => $product['model_3d_path']
            ];
        }

        // Rule: Discount is capped at server-side subtotal, never exceeds it
        $discountAmount = min(max(0.00, $discount), $subtotal);
        $totalAmount = max(0.00, $subtotal - $discountAmount);

        return [
            'items'           => $verifiedItems,
            'item_count'      => $itemCount,
            'subtotal'        => round($subtotal, 2),
            'discount_amount' => round($discountAmount, 2),
            'total_amount'    => round($totalAmount, 2),
            'total_cost'      => round($totalCost, 2)
        ];
    }
}
