<?php
/**
 * Backup - Secure Encrypted Database Backup, Restore & Cloud Sync
 */
class Backup {
    private static function getBackupDir(): string {
        $dir = ROOT_PATH . '/storage/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $htaccess = $dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Order allow,deny\nDeny from all\n");
        }
        return $dir;
    }

    public static function listBackups(): array {
        $dir = self::getBackupDir();
        $files = glob($dir . '/*.{sql,enc}', GLOB_BRACE) ?: [];
        $list = [];
        foreach ($files as $f) {
            $name = basename($f);
            $list[] = [
                'filename'  => $name,
                'size'      => filesize($f),
                'encrypted' => str_ends_with($name, '.enc'),
                'created_at'=> date('Y-m-d H:i:s', filemtime($f))
            ];
        }
        usort($list, static fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return $list;
    }

    public static function generateSqlDump(): string {
        $pdo = Database::getInstance();
        $out = "-- ShopEase Secure Database Snapshot\n";
        $out .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            if (!empty($createRow[1])) {
                $out .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $out .= $createRow[1] . ";\n\n";
            }

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $cols = array_map(static fn($c) => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($row as $val) {
                        $vals[] = ($val === null) ? 'NULL' : $pdo->quote((string)$val);
                    }
                    $out .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $out .= "\n";
            }
        }

        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $out;
    }

    public static function createBackup(bool $encrypt = true, string $passphrase = ''): array {
        if ($encrypt && !function_exists('openssl_encrypt')) {
            return ['success' => false, 'message' => 'OpenSSL extension is required for AES-256 encryption.'];
        }
        if ($encrypt && strlen($passphrase) < 6) {
            return ['success' => false, 'message' => 'Please enter an encryption passphrase of at least 6 characters.'];
        }

        $sql = self::generateSqlDump();
        $dir = self::getBackupDir();
        $stamp = date('Ymd_His');

        if ($encrypt) {
            $key = hash('sha256', $passphrase, true);
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($sql, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            $hmac = hash_hmac('sha256', $iv . $cipher, $key, true);
            $payload = "SEBK1" . $iv . $hmac . $cipher;
            $filename = "shopease_backup_{$stamp}.sql.enc";
            file_put_contents($dir . '/' . $filename, $payload);
        } else {
            $filename = "shopease_backup_{$stamp}.sql";
            file_put_contents($dir . '/' . $filename, $sql);
        }

        AuditLog::log('BACKUP_CREATE', 'backup', null, "Created backup {$filename} (encrypted=" . ($encrypt ? 'yes' : 'no') . ")");
        return [
            'success'  => true,
            'message'  => ($encrypt ? 'Encrypted AES-256 backup' : 'SQL backup') . " created: {$filename}",
            'filename' => $filename
        ];
    }

    public static function getSafePath(string $filename): ?string {
        $base = basename($filename);
        if (!preg_match('/^[A-Za-z0-9_.-]+\.(sql|enc)$/', $base)) {
            return null;
        }
        $path = self::getBackupDir() . '/' . $base;
        return file_exists($path) ? $path : null;
    }

    public static function deleteBackup(string $filename): array {
        $path = self::getSafePath($filename);
        if (!$path) {
            return ['success' => false, 'message' => 'Backup file not found.'];
        }
        unlink($path);
        AuditLog::log('BACKUP_DELETE', 'backup', null, "Deleted backup " . basename($path));
        return ['success' => true, 'message' => 'Backup deleted.'];
    }

    public static function restoreBackup(string $filename, string $passphrase = ''): array {
        $path = self::getSafePath($filename);
        if (!$path) {
            return ['success' => false, 'message' => 'Backup file not found.'];
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return ['success' => false, 'message' => 'Unable to read backup file.'];
        }

        if (str_ends_with($path, '.enc')) {
            if (strlen($raw) < 5 + 16 + 32 || substr($raw, 0, 5) !== 'SEBK1') {
                return ['success' => false, 'message' => 'Invalid encrypted backup format.'];
            }
            $iv = substr($raw, 5, 16);
            $hmac = substr($raw, 21, 32);
            $cipher = substr($raw, 53);
            $key = hash('sha256', $passphrase, true);
            $calcHmac = hash_hmac('sha256', $iv . $cipher, $key, true);
            if (!hash_equals($hmac, $calcHmac)) {
                return ['success' => false, 'message' => 'Incorrect passphrase or tampered backup file.'];
            }
            $sql = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            if ($sql === false) {
                return ['success' => false, 'message' => 'Decryption failed.'];
            }
        } else {
            $sql = $raw;
        }

        try {
            $pdo = Database::getInstance();
            $pdo->exec($sql);
            AuditLog::log('BACKUP_RESTORE', 'backup', null, "Restored database from " . basename($path));
            return ['success' => true, 'message' => 'Database restored successfully from ' . basename($path)];
        } catch (Throwable $e) {
            error_log('Backup restore error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Restore failed: ' . $e->getMessage()];
        }
    }

    public static function getCloudConfig(): array {
        $cfgFile = ROOT_PATH . '/storage/backups/cloud_sync.json';
        if (!file_exists($cfgFile)) {
            return ['provider' => 'Google Drive', 'webhook_url' => '', 'last_sync' => null];
        }
        $data = json_decode((string)file_get_contents($cfgFile), true);
        return is_array($data) ? $data : ['provider' => 'Google Drive', 'webhook_url' => '', 'last_sync' => null];
    }

    public static function saveCloudConfig(string $provider, string $webhookUrl): array {
        $dir = self::getBackupDir();
        $cfg = [
            'provider'    => trim($provider) ?: 'Google Drive',
            'webhook_url' => trim($webhookUrl),
            'last_sync'   => self::getCloudConfig()['last_sync'] ?? null
        ];
        file_put_contents($dir . '/cloud_sync.json', json_encode($cfg, JSON_PRETTY_PRINT));
        AuditLog::log('CLOUD_SYNC_CONFIG', 'backup', null, "Updated cloud backup provider: {$cfg['provider']}");
        return ['success' => true, 'message' => 'Cloud backup configuration saved.'];
    }
}
