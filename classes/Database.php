<?php
/**
 * Database - Singleton PDO Connection Manager
 * Ensures a single shared PDO instance with hardened settings.
 */

class Database {
    private static ?PDO $instance = null;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Prevent object cloning
     */
    private function __clone() {}

    /**
     * Prevent object unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton Database instance");
    }

    /**
     * Get the active PDO instance
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // True native prepared statements
            ];

            if (defined('DB_SSL_CA') && DB_SSL_CA !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
                if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                }
            }

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::$instance->exec("SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci");
                $tzOffset = (new DateTime('now', new DateTimeZone(date_default_timezone_get())))->format('P');
                self::$instance->exec("SET time_zone = '{$tzOffset}'");
            } catch (PDOException $e) {
                // Do not expose database passwords or details in error message
                http_response_code(503);
                header('Retry-After: 30');
                error_log("Database Connection Error: " . $e->getMessage());
                if (defined('APP_ENV') && APP_ENV === 'development') {
                    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
                } else {
                    die("Service temporarily unavailable. Please try again shortly.");
                }
            }
        }

        return self::$instance;
    }

    /**
     * Set or reset the active PDO instance (Used for test isolation)
     */
    public static function setInstance(?PDO $pdo): void {
        self::$instance = $pdo;
    }

    /**
     * Shortcut to prepare and execute a parameterized query
     */
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Shortcut to fetch a single row
     */
    public static function fetch(string $sql, array $params = []): ?array {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Shortcut to fetch all matching rows
     */
    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Prepare and execute an INSERT/UPDATE/DELETE query and return affected row count
     */
    public static function execute(string $sql, array $params = []): int {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Execute a callable inside a managed database transaction
     */
    public static function transaction(callable $callback) {
        $pdo = self::getInstance();
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        try {
            $pdo->beginTransaction();
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Shortcut to get last inserted ID
     */
    public static function lastInsertId(): string {
        return self::getInstance()->lastInsertId();
    }
}
