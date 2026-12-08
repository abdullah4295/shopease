<?php
/**
 * Product - Product Catalog & 3D Inventory Data Access Object
 * Handles product CRUD, search, category filtering, stock rules, and soft deletion.
 */

class Product {
    /**
     * Retrieve paginated products with filtering
     */
    public static function getPaginated(int $page = 1, int $perPage = 12, array $filters = []): array {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where = ["p.is_active = 1"];
        $params = [];

        // Newly registered public accounts start with 0 products until Admin adds products
        $currentUser = Auth::user();
        if ($currentUser) {
            $userEmail = strtolower((string)($currentUser['email'] ?? ''));
            $isDemoOrTest = str_ends_with($userEmail, '@shopease.local') || str_ends_with($userEmail, '@test.local');
            if (!$isDemoOrTest && !empty($currentUser['created_at'])) {
                $where[] = "p.created_at >= ?";
                $params[] = $currentUser['created_at'];
            }
        }

        // Search by keyword (name or SKU)
        if (!empty($filters['search'])) {
            $where[] = "(p.name LIKE ? OR p.sku_code LIKE ?)";
            $searchTerm = '%' . trim($filters['search']) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        // Filter by category
        if (!empty($filters['category_id'])) {
            $where[] = "p.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        // Filter by stock level
        if (!empty($filters['stock_status'])) {
            if ($filters['stock_status'] === 'low') {
                $where[] = "p.stock_quantity <= p.low_stock_level AND p.stock_quantity > 0";
            } elseif ($filters['stock_status'] === 'out') {
                $where[] = "p.stock_quantity <= 0";
            }
        }

        $whereSql = implode(' AND ', $where);

        // Get total matching count
        $countSql = "SELECT COUNT(*) as total FROM `products` p WHERE {$whereSql}";
        $countStmt = Database::query($countSql, $params);
        $total = (int)$countStmt->fetch()['total'];

        // Get paginated items with joined names
        $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                FROM `products` p 
                LEFT JOIN `categories` c ON c.id = p.category_id 
                LEFT JOIN `suppliers` s ON s.id = p.supplier_id 
                WHERE {$whereSql} 
                ORDER BY p.id DESC 
                LIMIT {$perPage} OFFSET {$offset}";

        $items = Database::fetchAll($sql, $params);

        return [
            'items'       => $items,
            'total'       => $total,
            'totalPages'  => (int)ceil($total / $perPage),
            'currentPage' => $page,
            'perPage'     => $perPage
        ];
    }

    public static function getById(int $id): ?array {
        $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                FROM `products` p 
                LEFT JOIN `categories` c ON c.id = p.category_id 
                LEFT JOIN `suppliers` s ON s.id = p.supplier_id 
                WHERE p.id = ?";
        return Database::fetch($sql, [$id]);
    }

    public static function create(array $data): array {
        $validation = self::validate($data);
        if (!$validation['success']) {
            return $validation;
        }

        $sql = "INSERT INTO `products` 
                (`category_id`, `supplier_id`, `name`, `sku_code`, `cost_price`, `selling_price`, 
                 `stock_quantity`, `low_stock_level`, `expiry_date`, `image`, `model_3d_path`, 
                 `model_3d_usdz_path`, `is_active`, `created_at`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";

        Database::query($sql, [
            (int)$data['category_id'],
            !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
            trim($data['name']),
            trim($data['sku_code']),
            (float)($data['cost_price'] ?? 0.00),
            (float)($data['selling_price'] ?? 0.00),
            (int)($data['stock_quantity'] ?? 0),
            (int)($data['low_stock_level'] ?? 5),
            !empty($data['expiry_date']) ? $data['expiry_date'] : null,
            $data['image'] ?? null,
            $data['model_3d_path'] ?? null,
            $data['model_3d_usdz_path'] ?? null
        ]);

        $newId = (int)Database::lastInsertId();
        AuditLog::log('PRODUCT_CREATE', 'product', $newId, "Created product {$data['name']} ({$data['sku_code']})");

        return [
            'success' => true,
            'message' => 'Product added to inventory successfully.',
            'id'      => $newId
        ];
    }

    public static function update(int $id, array $data): array {
        $validation = self::validate($data, $id);
        if (!$validation['success']) {
            return $validation;
        }

        $fields = [
            "`category_id` = ?",
            "`supplier_id` = ?",
            "`name` = ?",
            "`sku_code` = ?",
            "`cost_price` = ?",
            "`selling_price` = ?",
            "`stock_quantity` = ?",
            "`low_stock_level` = ?",
            "`expiry_date` = ?"
        ];

        $params = [
            (int)$data['category_id'],
            !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
            trim($data['name']),
            trim($data['sku_code']),
            (float)($data['cost_price'] ?? 0.00),
            (float)($data['selling_price'] ?? 0.00),
            (int)($data['stock_quantity'] ?? 0),
            (int)($data['low_stock_level'] ?? 5),
            !empty($data['expiry_date']) ? $data['expiry_date'] : null
        ];

        if (!empty($data['image'])) {
            $fields[] = "`image` = ?";
            $params[] = $data['image'];
        }

        if (array_key_exists('model_3d_path', $data) && $data['model_3d_path'] !== null) {
            $fields[] = "`model_3d_path` = ?";
            $params[] = $data['model_3d_path'];
        }

        if (array_key_exists('model_3d_usdz_path', $data) && $data['model_3d_usdz_path'] !== null) {
            $fields[] = "`model_3d_usdz_path` = ?";
            $params[] = $data['model_3d_usdz_path'];
        }

        $params[] = $id;
        $sql = "UPDATE `products` SET " . implode(', ', $fields) . " WHERE `id` = ?";
        Database::query($sql, $params);
        AuditLog::log('PRODUCT_UPDATE', 'product', $id, "Updated product {$data['name']} ({$data['sku_code']})");

        return ['success' => true, 'message' => 'Product updated successfully.'];
    }

    /**
     * Soft delete: products with prior sales are flagged is_active=0, never erased
     */
    public static function delete(int $id): array {
        $existing = self::getById($id);
        $label = $existing ? "{$existing['name']} ({$existing['sku_code']})" : "ID {$id}";
        $salesCount = Database::fetch(
            "SELECT COUNT(*) as cnt FROM `sale_items` WHERE `product_id` = ?",
            [$id]
        );

        if (!empty($salesCount['cnt']) && (int)$salesCount['cnt'] > 0) {
            // Soft delete
            Database::query("UPDATE `products` SET `is_active` = 0 WHERE `id` = ?", [$id]);
            AuditLog::log('PRODUCT_ARCHIVE', 'product', $id, "Archived product {$label}");
            return [
                'success' => true,
                'message' => 'Product has existing sales history; archived safely (soft deleted).'
            ];
        }

        // Hard delete if completely unused
        Database::query("DELETE FROM `products` WHERE `id` = ?", [$id]);
        AuditLog::log('PRODUCT_DELETE', 'product', $id, "Deleted product {$label}");
        return ['success' => true, 'message' => 'Product permanently removed.'];
    }

    /**
     * Get products expiring within the next N days (or already expired)
     */
    public static function getExpiringSoon(int $days = 15): array {
        $days = max(1, min(365, $days));
        return Database::fetchAll(
            "SELECT p.id, p.name, p.sku_code, p.stock_quantity, p.expiry_date,
                    DATEDIFF(p.expiry_date, CURDATE()) as days_left
             FROM `products` p
             WHERE p.is_active = 1
               AND p.expiry_date IS NOT NULL
               AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL {$days} DAY)
             ORDER BY p.expiry_date ASC"
        );
    }

    private static function validate(array $data, ?int $ignoreId = null): array {
        $name = trim($data['name'] ?? '');
        if (strlen($name) < 2 || strlen($name) > 190) {
            return ['success' => false, 'message' => 'Product title must be between 2 and 190 characters.'];
        }

        $sku = trim($data['sku_code'] ?? '');
        if (empty($sku) || strlen($sku) > 50) {
            return ['success' => false, 'message' => 'Unique SKU code is required (maximum 50 characters).'];
        }

        // Check category existence
        $categoryId = (int)($data['category_id'] ?? 0);
        if ($categoryId <= 0) {
            return ['success' => false, 'message' => 'Please select a valid product category.'];
        }
        $catExists = Database::fetch("SELECT `id` FROM `categories` WHERE `id` = ? LIMIT 1", [$categoryId]);
        if (!$catExists) {
            return ['success' => false, 'message' => 'The selected category does not exist in the database.'];
        }

        // Check supplier existence (optional)
        if (!empty($data['supplier_id'])) {
            $supplierId = (int)$data['supplier_id'];
            $suppExists = Database::fetch("SELECT `id` FROM `suppliers` WHERE `id` = ? LIMIT 1", [$supplierId]);
            if (!$suppExists) {
                return ['success' => false, 'message' => 'The selected supplier does not exist in the database.'];
            }
        }

        // Check SKU uniqueness
        $sql = "SELECT `id` FROM `products` WHERE `sku_code` = ?";
        $params = [$sku];
        if ($ignoreId) {
            $sql .= " AND `id` != ?";
            $params[] = $ignoreId;
        }

        if (Database::fetch($sql, $params)) {
            return ['success' => false, 'message' => 'SKU code is already registered to another item.'];
        }

        // Validate cost price
        if (isset($data['cost_price']) && $data['cost_price'] !== '') {
            if (!is_numeric($data['cost_price'])) {
                return ['success' => false, 'message' => 'Cost price must be a valid number between 0 and 9,999,999.99.'];
            }
            $cp = (float)$data['cost_price'];
            if (!is_finite($cp) || $cp < 0 || $cp > 9999999.99) {
                return ['success' => false, 'message' => 'Cost price must be a valid number between 0 and 9,999,999.99.'];
            }
        }

        // Validate selling price
        if (!isset($data['selling_price']) || $data['selling_price'] === '' || !is_numeric($data['selling_price'])) {
            return ['success' => false, 'message' => 'Selling price must be between 0 and 9,999,999.99.'];
        }
        $sp = (float)$data['selling_price'];
        if (!is_finite($sp) || $sp < 0 || $sp > 9999999.99) {
            return ['success' => false, 'message' => 'Selling price must be between 0 and 9,999,999.99.'];
        }

        // Validate stock quantity: whole non-negative integer within INT range
        if (isset($data['stock_quantity']) && $data['stock_quantity'] !== '') {
            if (!is_numeric($data['stock_quantity'])) {
                return ['success' => false, 'message' => 'Stock quantity must be a whole number between 0 and 2,147,483,647.'];
            }
            $sqFloat = (float)$data['stock_quantity'];
            if (!is_finite($sqFloat) || floor($sqFloat) !== $sqFloat || $sqFloat < 0 || $sqFloat > 2147483647) {
                return ['success' => false, 'message' => 'Stock quantity must be a whole number between 0 and 2,147,483,647.'];
            }
        }

        // Validate low stock threshold: whole non-negative integer within INT range
        if (isset($data['low_stock_level']) && $data['low_stock_level'] !== '') {
            if (!is_numeric($data['low_stock_level'])) {
                return ['success' => false, 'message' => 'Low stock threshold must be a whole number between 0 and 2,147,483,647.'];
            }
            $lsFloat = (float)$data['low_stock_level'];
            if (!is_finite($lsFloat) || floor($lsFloat) !== $lsFloat || $lsFloat < 0 || $lsFloat > 2147483647) {
                return ['success' => false, 'message' => 'Low stock threshold must be a whole number between 0 and 2,147,483,647.'];
            }
        }

        // Validate expiry date format
        if (!empty($data['expiry_date'])) {
            $d = DateTime::createFromFormat('Y-m-d', $data['expiry_date']);
            if (!$d || $d->format('Y-m-d') !== $data['expiry_date']) {
                return ['success' => false, 'message' => 'Invalid expiry date format. Expected YYYY-MM-DD.'];
            }
        }

        return ['success' => true];
    }

    /**
     * Format paginated/fetched product records for JSON API / initial POS hydration
     * with internal cost/stock-threshold redaction for non-admin accounts.
     */
    public static function formatApiList(array $rows, bool $isAdmin): array {
        return array_map(static function ($p) use ($isAdmin) {
            $modelPath = (!empty($p['model_3d_path']) && file_exists(ROOT_PATH . '/' . $p['model_3d_path'])) ? $p['model_3d_path'] : null;
            $usdzPath = (!empty($p['model_3d_usdz_path']) && file_exists(ROOT_PATH . '/' . $p['model_3d_usdz_path'])) ? $p['model_3d_usdz_path'] : null;

            $item = [
                'id'                 => (int)$p['id'],
                'name'               => $p['name'],
                'sku_code'           => $p['sku_code'],
                'category_name'      => $p['category_name'],
                'selling_price'      => (float)$p['selling_price'],
                'stock_quantity'     => (int)$p['stock_quantity'],
                'image'              => $p['image'],
                'model_3d_path'      => $modelPath,
                'model_3d_usdz_path' => $usdzPath
            ];

            if ($isAdmin) {
                $item['cost_price'] = (float)$p['cost_price'];
                $item['low_stock_level'] = (int)$p['low_stock_level'];
                $item['is_low_stock'] = (int)$p['stock_quantity'] <= (int)$p['low_stock_level'];
                $item['expiry_date'] = $p['expiry_date'];
            }

            return $item;
        }, $rows);
    }
}
