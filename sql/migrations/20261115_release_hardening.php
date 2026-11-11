<?php
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this migration from the PHP CLI.\n");
    exit(1);
}

require_once dirname(__DIR__, 2) . '/config/config.php';

function migrationTableExists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function migrationColumnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

function migrationIndexes(PDO $pdo, string $table): array {
    $rows = $pdo->query('SHOW INDEX FROM `' . str_replace('`', '``', $table) . '`')->fetchAll();
    $indexes = [];
    foreach ($rows as $row) {
        $name = (string)$row['Key_name'];
        $indexes[$name]['unique'] = (int)$row['Non_unique'] === 0;
        $indexes[$name]['columns'][(int)$row['Seq_in_index']] = (string)$row['Column_name'];
    }
    foreach ($indexes as &$index) {
        ksort($index['columns']);
        $index['columns'] = array_values($index['columns']);
    }
    unset($index);
    return $indexes;
}

try {
    $pdo = Database::getInstance();
    foreach (['sales', 'daily_closings'] as $requiredTable) {
        if (!migrationTableExists($pdo, $requiredTable)) {
            throw new RuntimeException("Required table `{$requiredTable}` does not exist in the configured database.");
        }
    }

    if (!migrationColumnExists($pdo, 'sales', 'idempotency_key')) {
        $pdo->exec('ALTER TABLE `sales` ADD COLUMN `idempotency_key` VARCHAR(64) NULL');
    }
    if (!migrationColumnExists($pdo, 'sales', 'request_hash')) {
        $pdo->exec('ALTER TABLE `sales` ADD COLUMN `request_hash` CHAR(64) NULL');
    }

    $addedNetSales = false;
    if (!migrationColumnExists($pdo, 'daily_closings', 'net_sales')) {
        $pdo->exec('ALTER TABLE `daily_closings` ADD COLUMN `net_sales` DECIMAL(10,2) NOT NULL DEFAULT 0.00');
        $addedNetSales = true;
    }
    if ($addedNetSales) {
        if (!migrationColumnExists($pdo, 'daily_closings', 'gross_sales')
            || !migrationColumnExists($pdo, 'daily_closings', 'discounts')) {
            throw new RuntimeException('Cannot backfill net_sales because gross_sales or discounts is missing.');
        }
        $pdo->exec('UPDATE `daily_closings` SET `net_sales` = GREATEST(`gross_sales` - `discounts`, 0)');
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `invoice_sequences` (
            `year` INT UNSIGNED PRIMARY KEY,
            `current_number` INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `register_locks` (
            `lock_date` DATE NOT NULL PRIMARY KEY,
            `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
            `locked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'INSERT INTO `register_locks` (`lock_date`, `is_closed`, `locked_at`)
         SELECT `closing_date`, 1, `closed_at` FROM `daily_closings`
         WHERE 1 = 1
         ON DUPLICATE KEY UPDATE `is_closed` = 1'
    );

    $duplicate = $pdo->query(
        'SELECT 1 FROM `sales`
         WHERE `idempotency_key` IS NOT NULL
         GROUP BY `cashier_id`, `idempotency_key`
         HAVING COUNT(*) > 1
         LIMIT 1'
    )->fetchColumn();
    if ($duplicate) {
        throw new RuntimeException('Duplicate cashier/idempotency-key pairs exist. Resolve them before applying the unique index.');
    }

    $indexes = migrationIndexes($pdo, 'sales');
    $hasCashierKeyIndex = false;
    foreach ($indexes as $index) {
        if ($index['unique'] && $index['columns'] === ['cashier_id', 'idempotency_key']) {
            $hasCashierKeyIndex = true;
            break;
        }
    }
    if (!$hasCashierKeyIndex) {
        if (isset($indexes['uq_sales_cashier_idempotency'])) {
            throw new RuntimeException('Index name `uq_sales_cashier_idempotency` is already used by an incompatible index.');
        }
        $pdo->exec('ALTER TABLE `sales` ADD UNIQUE KEY `uq_sales_cashier_idempotency` (`cashier_id`, `idempotency_key`)');
        $indexes = migrationIndexes($pdo, 'sales');
    }

    foreach ($indexes as $name => $index) {
        if ($index['unique'] && $index['columns'] === ['idempotency_key']) {
            $quotedName = '`' . str_replace('`', '``', $name) . '`';
            $pdo->exec('ALTER TABLE `sales` DROP INDEX ' . $quotedName);
        }
    }

    echo "Release-hardening migration completed for database `" . DB_NAME . "`.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
