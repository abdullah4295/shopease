<?php
/**
 * AuditLog - Staff Activity & Audit Trail
 */
class AuditLog {
    public static function log(string $action, string $entityType, ?int $entityId = null, ?string $details = null): void {
        try {
            $user = class_exists('Auth') ? Auth::user() : null;
            $userId = $user['id'] ?? null;
            $userName = $user['name'] ?? 'System';
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

            Database::query(
                "INSERT INTO `audit_logs` (`user_id`, `user_name`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                [$userId, $userName, $action, $entityType, $entityId, $details, $ip]
            );
        } catch (Throwable $e) {
            error_log('ShopEase AuditLog error: ' . $e->getMessage());
        }
    }

    public static function getRecent(int $limit = 100, string $actionFilter = ''): array {
        $where = '1=1';
        $params = [];
        if ($actionFilter !== '') {
            $where = 'action LIKE ?';
            $params[] = '%' . $actionFilter . '%';
        }
        $limit = max(1, min(500, $limit));
        return Database::fetchAll(
            "SELECT * FROM `audit_logs` WHERE {$where} ORDER BY `id` DESC LIMIT {$limit}",
            $params
        );
    }
}
