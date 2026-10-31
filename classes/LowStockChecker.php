<?php
/**
 * LowStockChecker - Inventory Depletion Warning Engine
 * Identifies active products whose inventory has fallen to or below critical stock thresholds.
 */

class LowStockChecker {
    /**
     * Check inventory for items that have fallen below their threshold level
     *
     * @param int|null $customThreshold Optional manual override threshold
     * @return array List of products requiring urgent restocking
     */
    public static function check(?int $customThreshold = null): array {
        if ($customThreshold !== null) {
            $threshold = max(0, $customThreshold);
            $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                    FROM `products` p 
                    LEFT JOIN `categories` c ON c.id = p.category_id 
                    LEFT JOIN `suppliers` s ON s.id = p.supplier_id 
                    WHERE p.is_active = 1 AND p.stock_quantity <= ? 
                    ORDER BY p.stock_quantity ASC, p.name ASC";
            return Database::fetchAll($sql, [$threshold]);
        }

        $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                FROM `products` p 
                LEFT JOIN `categories` c ON c.id = p.category_id 
                LEFT JOIN `suppliers` s ON s.id = p.supplier_id 
                WHERE p.is_active = 1 AND p.stock_quantity <= p.low_stock_level 
                ORDER BY p.stock_quantity ASC, p.name ASC";
        return Database::fetchAll($sql);
    }
}
