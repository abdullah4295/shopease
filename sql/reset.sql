-- ============================================================================
-- ShopEase: Full Database Reset (DESTRUCTIVE - DEVELOPMENT / LAB ONLY)
-- ============================================================================
-- WARNING: THIS SCRIPT WILL PERMANENTLY DROP ALL SHOPEASE TABLES AND DATA!
-- DO NOT RUN IN PRODUCTION OR AGAINST A LIVE CUSTOMER DATABASE!
-- ALWAYS BACK UP YOUR DATABASE PRIOR TO RUNNING THIS SCRIPT:
-- mysqldump -u [user] -p shopease > backup_$(date +%Y%m%d_%H%M%S).sql
-- ============================================================================

USE `shopease`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `daily_closings`;
DROP TABLE IF EXISTS `expenses`;
DROP TABLE IF EXISTS `held_bills`;
DROP TABLE IF EXISTS `sale_items`;
DROP TABLE IF EXISTS `sales`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `invoice_sequences`;

SET FOREIGN_KEY_CHECKS = 1;

-- To recreate schema and demo data after reset, execute:
-- SOURCE sql/schema.sql;
-- SOURCE sql/seed.sql;
