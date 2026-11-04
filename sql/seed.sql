-- ============================================================================
-- ShopEase: Comprehensive Demo Seed Data
-- Safe, Non-Destructive: Uses INSERT IGNORE so existing records are preserved.
-- ============================================================================

USE `shopease`;

-- ----------------------------------------------------------------------------
-- 1. USERS SEED
-- Demo Passwords:
-- Admin: admin@shopease.local / Admin123!
-- Cashier 1: john@shopease.local / Cashier123!
-- Cashier 2: sarah@shopease.local / Cashier123!
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`, `profile_photo`, `theme`) VALUES
(1, 'Shop Admin', 'admin@shopease.local', '$2y$12$zhG8q0Uxgjx.OgUshe5TxuLmbyAhfmVE10VTFPvyZaJpKhGD1WGm.', 'admin', 1, NULL, 'light'),
(2, 'John Doe', 'john@shopease.local', '$2y$12$E7ZypkPc72ZsITj0IUi9FebTCIoYOLDDdjXOl2LK2j448UsLedSBu', 'cashier', 1, NULL, 'light'),
(3, 'Sarah Jenkins', 'sarah@shopease.local', '$2y$12$E7ZypkPc72ZsITj0IUi9FebTCIoYOLDDdjXOl2LK2j448UsLedSBu', 'cashier', 1, NULL, 'light');

-- ----------------------------------------------------------------------------
-- 2. CATEGORIES SEED (6 Realistic Departments)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `categories` (`id`, `name`, `description`, `icon_3d_path`) VALUES
(1, 'Audio Gear', 'Premium wireless headphones, studio earbuds, and portable Bluetooth speakers.', 'assets/models/categories/audio.glb'),
(2, 'Smart Wearables', 'Modern fitness smartwatches, fitness trackers, and health bands.', 'assets/models/categories/watch.glb'),
(3, 'Gaming Tech', 'Mechanical RGB keyboards, precision mice, and surround gaming headsets.', 'assets/models/categories/gaming.glb'),
(4, 'Desk & Workspace', 'Minimalist ergonomic desk lamps, phone stands, and wireless chargers.', 'assets/models/categories/desk.glb'),
(5, 'Smart Home', 'Connected ambient lighting, voice speakers, and environmental sensors.', 'assets/models/categories/smart_home.glb'),
(6, 'Power & Cables', 'High-speed GaN chargers, durable braided cables, and magnetic power banks.', 'assets/models/categories/power.glb');

-- ----------------------------------------------------------------------------
-- 3. SUPPLIERS SEED (3 Authentic Suppliers)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `suppliers` (`id`, `name`, `phone`, `address`) VALUES
(1, 'Apex Tech Imports Ltd', '+880 1711-234567', 'Plot 42, Motijheel C/A, Dhaka 1000'),
(2, 'SonicWave Distribution', '+880 1819-876543', 'Level 4, Gulshan Trade Centre, Dhaka 1212'),
(3, 'Silicon Hub Wholesale', '+880 1912-345678', 'GEC Circle, Nasirabad, Chattogram 4000');

-- ----------------------------------------------------------------------------
-- 4. PRODUCTS SEED (25 Realistic Inventory Items)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `products` (`id`, `category_id`, `supplier_id`, `name`, `sku_code`, `cost_price`, `selling_price`, `stock_quantity`, `low_stock_level`, `expiry_date`, `image`, `model_3d_path`, `model_3d_usdz_path`, `is_active`) VALUES
(1, 1, 2, 'AeroSound Pro Noise-Cancelling Headphones', 'SKU-AUD-001', 95.00, 149.00, 18, 5, NULL, 'assets/uploads/products/headphone.jpg', NULL, NULL, 1),
(2, 1, 2, 'SonicPulse Studio Wireless Earbuds', 'SKU-AUD-002', 45.00, 79.00, 24, 5, NULL, 'assets/uploads/products/earbuds.jpg', NULL, NULL, 1),
(3, 1, 2, 'BoomBox Mini Rugged Bluetooth Speaker', 'SKU-AUD-003', 30.00, 55.00, 3, 5, NULL, 'assets/uploads/products/speaker.jpg', NULL, NULL, 1),
(4, 1, 2, 'VocalPro USB Podcast Condenser Mic', 'SKU-AUD-004', 60.00, 99.00, 12, 5, NULL, 'assets/uploads/products/mic.jpg', NULL, NULL, 1),
(5, 2, 1, 'PulseTrack Active Smartwatch 44mm', 'SKU-WEA-001', 80.00, 129.00, 15, 5, NULL, 'assets/uploads/products/watch.jpg', NULL, NULL, 1),
(6, 2, 1, 'VibeFit Slim Health & Fitness Band', 'SKU-WEA-002', 25.00, 42.00, 2, 5, NULL, 'assets/uploads/products/fitband.jpg', NULL, NULL, 1),
(7, 2, 1, 'Apex Ultra Titanium GPS Sports Watch', 'SKU-WEA-003', 190.00, 279.00, 8, 4, NULL, 'assets/uploads/products/sportswatch.jpg', NULL, NULL, 1),
(8, 2, 1, 'BreathSense Smart Air Quality Ring', 'SKU-WEA-004', 110.00, 169.00, 6, 3, NULL, 'assets/uploads/products/smartring.jpg', NULL, NULL, 1),
(9, 3, 3, 'Vortex RGB Hot-Swap Mechanical Keyboard', 'SKU-GAM-001', 58.00, 95.00, 20, 5, NULL, 'assets/uploads/products/keyboard.jpg', NULL, NULL, 1),
(10, 3, 3, 'Phantom 8K DPI Ultralight Wireless Mouse', 'SKU-GAM-002', 32.00, 59.00, 14, 5, NULL, 'assets/uploads/products/mouse.jpg', NULL, NULL, 1),
(11, 3, 3, 'HyperSpatial 7.1 Surround Gaming Headset', 'SKU-GAM-003', 48.00, 85.00, 4, 5, NULL, 'assets/uploads/products/headset.jpg', NULL, NULL, 1),
(12, 3, 3, 'Precision Control XXL Desk Mat (Stealth)', 'SKU-GAM-004', 12.00, 24.00, 35, 10, NULL, 'assets/uploads/products/deskmat.jpg', NULL, NULL, 1),
(13, 4, 1, 'AuraBeam Minimalist LED Monitor Light Bar', 'SKU-DSK-001', 35.00, 62.00, 16, 5, NULL, 'assets/uploads/products/lightbar.jpg', NULL, NULL, 1),
(14, 4, 1, 'Orbit MagSafe 3-in-1 Aluminum Stand', 'SKU-DSK-002', 38.00, 68.00, 11, 4, NULL, 'assets/uploads/products/magstand.jpg', NULL, NULL, 1),
(15, 4, 1, 'ErgoLift Heavy-Duty Gas Spring Laptop Arm', 'SKU-DSK-003', 42.00, 75.00, 9, 3, NULL, 'assets/uploads/products/laptoparm.jpg', NULL, NULL, 1),
(16, 4, 1, 'ThermoDesk Smart Heated Coffee Mug & Pad', 'SKU-DSK-004', 28.00, 49.00, 7, 4, NULL, 'assets/uploads/products/mug.jpg', NULL, NULL, 1),
(17, 5, 2, 'Lumina Flow RGB Ambient Smart Light Tube', 'SKU-HOM-001', 29.00, 52.00, 19, 5, NULL, 'assets/uploads/products/lighttube.jpg', NULL, NULL, 1),
(18, 5, 2, 'AuraMini Smart Assistant Speaker', 'SKU-HOM-002', 34.00, 59.00, 13, 5, NULL, 'assets/uploads/products/smartspeaker.jpg', NULL, NULL, 1),
(19, 5, 2, 'HydroPure Smart Air Humidifier & Diffuser', 'SKU-HOM-003', 24.00, 44.00, 2, 5, NULL, 'assets/uploads/products/diffuser.jpg', NULL, NULL, 1),
(20, 5, 2, 'PureMist Essential Oil Cleaning Refill Pack', 'SKU-HOM-004', 8.00, 16.00, 22, 5, '2026-12-15', 'assets/uploads/products/oilrefill.jpg', NULL, NULL, 1),
(21, 6, 3, 'VoltX 65W Dual GaN Fast Wall Charger', 'SKU-POW-001', 18.00, 32.00, 40, 8, NULL, 'assets/uploads/products/charger.jpg', NULL, NULL, 1),
(22, 6, 3, 'MagPower 10,000mAh Magnetic Power Bank', 'SKU-POW-002', 26.00, 48.00, 17, 5, NULL, 'assets/uploads/products/powerbank.jpg', NULL, NULL, 1),
(23, 6, 3, 'ArmorLink Braided USB-C 240W Cable (2m)', 'SKU-POW-003', 7.50, 15.00, 50, 10, NULL, 'assets/uploads/products/cable.jpg', NULL, NULL, 1),
(24, 6, 3, 'SwiftCharge Solar Emergency 20Ah Battery', 'SKU-POW-004', 36.00, 65.00, 5, 5, NULL, 'assets/uploads/products/solarbattery.jpg', NULL, NULL, 1),
(25, 6, 3, 'ScreenCare Pro Optical Cleaning Fluid (100ml)', 'SKU-POW-005', 4.00, 9.50, 25, 5, '2026-11-28', 'assets/uploads/products/cleaner.jpg', NULL, NULL, 1);

-- ----------------------------------------------------------------------------
-- 5. INITIAL NOTIFICATIONS
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `notifications` (`id`, `type`, `message`, `is_read`, `created_at`) VALUES
(1, 'warning', 'Low stock alert: BoomBox Mini (3 left), VibeFit Slim (2 left)', 0, NOW()),
(2, 'info', 'System initialized with demo seed catalog', 0, NOW()),
(3, 'danger', 'Expiry notice: ScreenCare Pro fluid expires on 2026-11-28', 0, NOW());

-- ----------------------------------------------------------------------------
-- 6. INVOICE SEQUENCES SEED
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `invoice_sequences` (`year`, `current_number`) VALUES (YEAR(CURDATE()), 40);
