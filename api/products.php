<?php
/**
 * API: Products Endpoint - ShopEase
 * Provides JSON product catalog for 3D POS grid, search, and detail modal.
 * Output format: { "success": true, "message": "", "data": [...] }
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

// Require authentication to access the product API
if (!Auth::check()) {
    jsonAuthenticationFailure('Unauthorized. Please sign in to access the product catalog.');
}

try {
    $isAdmin = Auth::isAdmin();
    if (Auth::isDbCheckFailed()) {
        jsonAuthenticationFailure('Unauthorized. Please sign in to access the product catalog.');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    // 1. Single Product by ID
    if (!empty($_GET['id'])) {
        $product = Product::getById((int)$_GET['id']);
        if (!$product || (int)$product['is_active'] !== 1) {
            jsonResponse(false, 'Product not found or inactive.', null, 404);
        }

        $modelPath = (!empty($product['model_3d_path']) && file_exists(ROOT_PATH . '/' . $product['model_3d_path'])) ? $product['model_3d_path'] : null;
        $usdzPath = (!empty($product['model_3d_usdz_path']) && file_exists(ROOT_PATH . '/' . $product['model_3d_usdz_path'])) ? $product['model_3d_usdz_path'] : null;

        $payload = [
            'id'                 => (int)$product['id'],
            'name'               => $product['name'],
            'sku_code'           => $product['sku_code'],
            'category_id'        => (int)$product['category_id'],
            'category_name'      => $product['category_name'],
            'selling_price'      => (float)$product['selling_price'],
            'stock_quantity'     => (int)$product['stock_quantity'],
            'image'              => $product['image'],
            'model_3d_path'      => $modelPath,
            'model_3d_usdz_path' => $usdzPath
        ];

        // Disclose internal financial and inventory thresholds only to administrators
        if ($isAdmin) {
            $payload['cost_price'] = (float)$product['cost_price'];
            $payload['low_stock_level'] = (int)$product['low_stock_level'];
            $payload['expiry_date'] = $product['expiry_date'];
        }

        jsonResponse(true, 'Product details retrieved.', $payload);
    }

    // 2. Paginated / Filtered Catalog
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 20;

    $filters = [
        'search'       => $_GET['search'] ?? null,
        'category_id'  => !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null,
        'stock_status' => $_GET['stock_status'] ?? null
    ];

    $result = Product::getPaginated($page, $limit, $filters);

    // Format item attributes with internal data redaction for non-admins
    $formattedItems = Product::formatApiList($result['items'], $isAdmin);

    jsonResponse(true, 'Products retrieved successfully.', [
        'items'       => $formattedItems,
        'total'       => $result['total'],
        'totalPages'  => $result['totalPages'],
        'currentPage' => $result['currentPage'],
        'perPage'     => $result['perPage']
    ]);

} catch (Throwable $e) {
    error_log("API products failure: " . $e->getMessage());
    $safeMsg = (defined('APP_ENV') && APP_ENV === 'development') 
        ? 'Failed to fetch products: ' . $e->getMessage() 
        : 'An error occurred while retrieving products.';
    jsonResponse(false, $safeMsg, null, 500);
}
