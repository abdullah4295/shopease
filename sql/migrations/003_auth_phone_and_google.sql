-- ============================================================================
-- ShopEase Migration 003: Phone Number & Google Sign-In Support on `users`
-- Compatible with MySQL 8+ and TiDB Cloud (add column before unique index)
-- ============================================================================

ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(30) NULL AFTER `email`;
ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(191) NULL AFTER `phone`;
ALTER TABLE `users` ADD UNIQUE INDEX `uniq_users_phone` (`phone`);
ALTER TABLE `users` ADD UNIQUE INDEX `uniq_users_google_id` (`google_id`);
