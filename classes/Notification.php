<?php
/**
 * Notification - Real-Time System Notification Manager
 * Handles alerts for low inventory, product expiries, and store events.
 */

class Notification {
    public static function getUnread(int $limit = 10): array {
        return Database::fetchAll(
            "SELECT * FROM `notifications` WHERE `is_read` = 0 ORDER BY `created_at` DESC LIMIT {$limit}"
        );
    }

    public static function getUnreadCount(): int {
        $res = Database::fetch("SELECT COUNT(*) as cnt FROM `notifications` WHERE `is_read` = 0");
        return (int)($res['cnt'] ?? 0);
    }

    public static function markAsRead(int $id): bool {
        Database::query("UPDATE `notifications` SET `is_read` = 1 WHERE `id` = ?", [$id]);
        return true;
    }

    public static function markAllAsRead(): bool {
        Database::query("UPDATE `notifications` SET `is_read` = 1");
        return true;
    }

    public static function create(string $type, string $message): int {
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        $cleanType = in_array(strtolower(trim($type)), $allowedTypes, true) ? strtolower(trim($type)) : 'info';
        Database::query(
            "INSERT INTO `notifications` (`type`, `message`, `is_read`, `created_at`) VALUES (?, ?, 0, NOW())",
            [$cleanType, $message]
        );
        return (int)Database::lastInsertId();
    }
}
