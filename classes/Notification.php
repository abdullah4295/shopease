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
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $cached = $_SESSION['shopease_notif_unread_cache'] ?? null;
            if (is_array($cached) && (time() - (int)($cached['ts'] ?? 0)) < 15) {
                return (int)($cached['count'] ?? 0);
            }
        }
        $res = Database::fetch("SELECT COUNT(*) as cnt FROM `notifications` WHERE `is_read` = 0");
        $cnt = (int)($res['cnt'] ?? 0);
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['shopease_notif_unread_cache'] = ['ts' => time(), 'count' => $cnt];
        }
        return $cnt;
    }

    public static function markAsRead(int $id): bool {
        Database::query("UPDATE `notifications` SET `is_read` = 1 WHERE `id` = ?", [$id]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shopease_notif_unread_cache']);
        }
        return true;
    }

    public static function markAllAsRead(): bool {
        Database::query("UPDATE `notifications` SET `is_read` = 1");
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['shopease_notif_unread_cache'] = ['ts' => time(), 'count' => 0];
        }
        return true;
    }

    public static function create(string $type, string $message): int {
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        $cleanType = in_array(strtolower(trim($type)), $allowedTypes, true) ? strtolower(trim($type)) : 'info';
        Database::query(
            "INSERT INTO `notifications` (`type`, `message`, `is_read`, `created_at`) VALUES (?, ?, 0, NOW())",
            [$cleanType, $message]
        );
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shopease_notif_unread_cache']);
        }
        return (int)Database::lastInsertId();
    }
}
