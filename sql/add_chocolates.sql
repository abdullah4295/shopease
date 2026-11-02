USE shopease;

INSERT INTO `categories` (`name`, `description`, `icon_3d_path`) 
VALUES ('Chocolates & Sweets', 'Premium imported chocolates, dark cocoa bars, and artisan sweets.', NULL)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

SET @cat_id = (SELECT id FROM `categories` WHERE `name` = 'Chocolates & Sweets' LIMIT 1);
SET @supp_id = (SELECT id FROM `suppliers` LIMIT 1);

INSERT INTO `products` 
(`category_id`, `supplier_id`, `name`, `sku_code`, `cost_price`, `selling_price`, `stock_quantity`, `low_stock_level`, `image`, `is_active`, `created_at`)
VALUES
(@cat_id, @supp_id, 'Cadbury Dairy Milk Silk Roasted Almond', 'CHOC-CAD-001', 2.20, 3.50, 45, 10, 'assets/uploads/products/chocolate_silk.png', 1, NOW()),
(@cat_id, @supp_id, 'Ferrero Rocher Hazelnut Pralines 16pc', 'CHOC-FER-002', 8.50, 12.00, 24, 5, 'assets/uploads/products/ferrero_rocher.png', 1, NOW()),
(@cat_id, @supp_id, 'KitKat 4-Finger Dark Chocolate', 'CHOC-KIT-003', 1.10, 1.80, 65, 15, 'assets/uploads/products/kitkat_dark.png', 1, NOW()),
(@cat_id, @supp_id, 'Lindt Excellence 85% Cocoa Dark Bar', 'CHOC-LND-004', 3.00, 4.50, 32, 8, 'assets/uploads/products/lindt_dark.png', 1, NOW()),
(@cat_id, @supp_id, 'Snickers Peanut & Caramel Energy Bar', 'CHOC-SNK-005', 1.20, 2.00, 50, 10, 'assets/uploads/products/snickers_bar.png', 1, NOW()),
(@cat_id, @supp_id, 'Toblerone Swiss Milk Chocolate with Honey & Almond', 'CHOC-TOB-006', 2.50, 3.80, 38, 10, 'assets/uploads/products/toblerone_milk.png', 1, NOW())
ON DUPLICATE KEY UPDATE 
  `name` = VALUES(`name`),
  `selling_price` = VALUES(`selling_price`),
  `stock_quantity` = VALUES(`stock_quantity`);
