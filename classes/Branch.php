<?php
/**
 * Branch - Multi-Branch / Multi-Store Management
 */
class Branch {
    public static function getAll(): array {
        try {
            return Database::fetchAll("SELECT * FROM `branches` ORDER BY `id` ASC");
        } catch (Throwable $e) {
            return [['id' => 1, 'name' => 'Main Store', 'code' => 'MAIN', 'is_active' => 1]];
        }
    }

    public static function getActive(): array {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $cached = $_SESSION['shopease_active_branches_cache'] ?? null;
            if (is_array($cached) && !empty($cached['rows']) && (time() - (int)($cached['ts'] ?? 0)) < 120) {
                return $cached['rows'];
            }
        }
        try {
            $rows = Database::fetchAll("SELECT * FROM `branches` WHERE `is_active` = 1 ORDER BY `id` ASC");
            $result = !empty($rows) ? $rows : [['id' => 1, 'name' => 'Main Store', 'code' => 'MAIN', 'is_active' => 1]];
            if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['shopease_active_branches_cache'] = ['ts' => time(), 'rows' => $result];
            }
            return $result;
        } catch (Throwable $e) {
            return [['id' => 1, 'name' => 'Main Store', 'code' => 'MAIN', 'is_active' => 1]];
        }
    }

    public static function getCurrentBranchId(): int {
        if (!empty($_SESSION['shopease_branch_id'])) {
            return max(1, (int)$_SESSION['shopease_branch_id']);
        }
        return 1;
    }

    public static function setCurrentBranchId(int $branchId): void {
        $_SESSION['shopease_branch_id'] = max(1, $branchId);
    }

    public static function getById(int $id): ?array {
        return Database::fetch("SELECT * FROM `branches` WHERE `id` = ? LIMIT 1", [$id]);
    }

    public static function create(string $name, string $code, string $address = '', string $phone = ''): array {
        $name = trim($name);
        $code = strtoupper(trim($code));
        if ($name === '' || $code === '') {
            return ['success' => false, 'message' => 'Branch name and code are required.'];
        }
        $exists = Database::fetch("SELECT `id` FROM `branches` WHERE `code` = ? LIMIT 1", [$code]);
        if ($exists) {
            return ['success' => false, 'message' => 'A branch with this code already exists.'];
        }
        Database::query(
            "INSERT INTO `branches` (`name`, `code`, `address`, `phone`, `is_active`) VALUES (?, ?, ?, ?, 1)",
            [$name, $code, trim($address) ?: null, trim($phone) ?: null]
        );
        $id = (int)Database::lastInsertId();
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shopease_active_branches_cache']);
        }
        AuditLog::log('BRANCH_CREATE', 'branch', $id, "Created branch {$name} ({$code})");
        return ['success' => true, 'message' => 'Branch created successfully.', 'id' => $id];
    }

    public static function toggleActive(int $id): array {
        if ($id === 1) {
            return ['success' => false, 'message' => 'Main Store branch cannot be deactivated.'];
        }
        $branch = self::getById($id);
        if (!$branch) {
            return ['success' => false, 'message' => 'Branch not found.'];
        }
        $newState = ((int)$branch['is_active'] === 1) ? 0 : 1;
        Database::query("UPDATE `branches` SET `is_active` = ? WHERE `id` = ?", [$newState, $id]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shopease_active_branches_cache']);
        }
        AuditLog::log('BRANCH_TOGGLE', 'branch', $id, "Set branch {$branch['name']} active={$newState}");
        return ['success' => true, 'message' => 'Branch status updated.'];
    }
}
