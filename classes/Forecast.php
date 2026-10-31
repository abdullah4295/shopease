<?php
/**
 * Forecast - AI Sales Velocity & Stockout Prediction Engine
 */
class Forecast {
    public static function getProductForecasts(): array {
        $sql = "SELECT p.id, p.name, p.sku_code, p.stock_quantity, p.selling_price, p.cost_price, c.name as category_name,
                       COALESCE(SUM(CASE WHEN s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN si.quantity ELSE 0 END), 0) as sold_30d,
                       COALESCE(SUM(CASE WHEN s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN si.quantity ELSE 0 END), 0) as sold_7d
                FROM `products` p
                LEFT JOIN `categories` c ON c.id = p.category_id
                LEFT JOIN `sale_items` si ON si.product_id = p.id
                LEFT JOIN `sales` s ON s.id = si.sale_id
                WHERE p.is_active = 1
                GROUP BY p.id, p.name, p.sku_code, p.stock_quantity, p.selling_price, p.cost_price, c.name
                ORDER BY sold_30d DESC, p.stock_quantity ASC";

        $rows = Database::fetchAll($sql);
        $forecasts = [];

        $totalPredicted7dRev = 0.0;
        $totalPredicted30dRev = 0.0;
        $criticalCount = 0;
        $reorderCount = 0;

        foreach ($rows as $r) {
            $sold30 = (int)$r['sold_30d'];
            $sold7 = (int)$r['sold_7d'];
            $stock = (int)$r['stock_quantity'];
            $price = (float)$r['selling_price'];

            $rate30 = $sold30 / 30.0;
            $rate7 = $sold7 / 7.0;
            // Weighted AI demand velocity (emphasizing recent 7-day momentum)
            $dailyVelocity = round(($rate7 * 0.6) + ($rate30 * 0.4), 2);

            $pred7Units = (int)round($dailyVelocity * 7);
            $pred30Units = (int)round($dailyVelocity * 30);
            $pred7Rev = round($pred7Units * $price, 2);
            $pred30Rev = round($pred30Units * $price, 2);

            $totalPredicted7dRev += $pred7Rev;
            $totalPredicted30dRev += $pred30Rev;

            if ($dailyVelocity > 0) {
                $daysLeft = (int)floor($stock / $dailyVelocity);
            } else {
                $daysLeft = ($stock <= 0) ? 0 : 999;
            }

            // 14-day safety buffer target
            $recommendedReorder = max(0, (int)ceil($dailyVelocity * 14) - $stock);

            if ($stock <= 0 || ($dailyVelocity > 0 && $daysLeft <= 3)) {
                $urgency = 'Critical';
                $criticalCount++;
            } elseif ($dailyVelocity > 0 && $daysLeft <= 7) {
                $urgency = 'Reorder Soon';
                $reorderCount++;
            } elseif ($dailyVelocity > 0 && $daysLeft <= 14) {
                $urgency = 'Watch';
            } else {
                $urgency = 'Healthy';
            }

            $forecasts[] = [
                'id'                  => (int)$r['id'],
                'name'                => $r['name'],
                'sku_code'            => $r['sku_code'],
                'category_name'       => $r['category_name'] ?? 'General',
                'stock_quantity'      => $stock,
                'sold_7d'             => $sold7,
                'sold_30d'            => $sold30,
                'daily_velocity'      => $dailyVelocity,
                'pred_7d_units'       => $pred7Units,
                'pred_30d_units'      => $pred30Units,
                'pred_30d_revenue'    => $pred30Rev,
                'days_until_stockout' => $daysLeft,
                'recommended_reorder' => $recommendedReorder,
                'urgency'             => $urgency
            ];
        }

        return [
            'items'            => $forecasts,
            'pred_7d_revenue'  => round($totalPredicted7dRev, 2),
            'pred_30d_revenue' => round($totalPredicted30dRev, 2),
            'critical_count'   => $criticalCount,
            'reorder_count'    => $reorderCount
        ];
    }
}
