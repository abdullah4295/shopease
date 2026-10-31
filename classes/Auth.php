<?php
/**
 * Auth - Authentication, Authorization & Session Management
 * Handles login, registration, role verification, and brute-force protection.
 */

class Auth {
    private const SESSION_USER_KEY = 'shopease_auth_user';
    private const MAX_ATTEMPTS = 5;
    private const MAX_IP_ATTEMPTS = 25;
    private const LOCKOUT_MINUTES = 15;
    private const DUMMY_PASSWORD_HASH = '$2y$12$wdoCjU.Vmg4hAcznZqWML.qy8cOQC0CBkz2aVsZeWFbGHYJsmpXC.';
    private static bool $dbCheckFailed = false;

    /**
     * Authenticate user with email and password
     */
    public static function login(string $email, string $password): array {
        $email = strtolower(trim(filter_var($email, FILTER_SANITIZE_EMAIL)));

        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Please enter both email and password.'];
        }

        // Enforce bcrypt maximum input limit (72 bytes)
        if (strlen($password) > 72) {
            return ['success' => false, 'message' => 'Invalid email or password credentials.'];
        }

        // Check rate limiting / brute force
        if (self::isRateLimited($email)) {
            return [
                'success' => false,
                'message' => 'Too many failed login attempts. Please try again after 15 minutes.'
            ];
        }

        // Find user by email
        $user = Database::fetch("SELECT * FROM `users` WHERE `email` = ? LIMIT 1", [$email]);
        $passwordMatches = password_verify($password, $user['password'] ?? self::DUMMY_PASSWORD_HASH);

        if (!$user || (int)$user['is_active'] !== 1 || !$passwordMatches) {
            self::recordAttempt($email);
            return ['success' => false, 'message' => 'Invalid email or password credentials.'];
        }

        // Login successful: clear attempts and regenerate session
        self::clearAttempts($email);
        session_regenerate_id(true);

        // Sanitize user data for session storage
        unset($user['password']);
        $_SESSION[self::SESSION_USER_KEY] = $user;
        Csrf::regenerate();

        return [
            'success' => true,
            'message' => 'Login successful.',
            'user'    => $user
        ];
    }

    /**
     * Register a new user (Alias to signup)
     */
    public static function register(string $name, string $email, string $password, string $confirmPassword): array {
        return self::signup($name, $email, $password, $confirmPassword);
    }

    /**
     * Register a new cashier account
     */
    public static function signup(string $name, string $email, string $password, string $confirmPassword, string $role = 'cashier'): array {
        $name = trim($name);
        $email = strtolower(trim(filter_var($email, FILTER_SANITIZE_EMAIL)));

        // Production public signup policy check
        $allowPublicSignup = getenv('ALLOW_PUBLIC_SIGNUP');
        $hostOnly = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $isLocalHost = in_array($hostOnly, ['127.0.0.1', 'localhost', '::1'], true)
            || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        if ($allowPublicSignup === false || $allowPublicSignup === '') {
            $allowPublicSignup = (defined('APP_ENV') && APP_ENV === 'production' && !$isLocalHost) ? 'false' : 'true';
        }
        // F.6 — Normalize truthy/falsy variants (TRUE, True, 1, yes, on → true; else false)
        $signupAllowed = filter_var(trim((string)$allowPublicSignup), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($signupAllowed === false || $signupAllowed === null) {
            return ['success' => false, 'message' => 'Public registration is disabled in production. Please contact an administrator.'];
        }

        // Only allow 'admin' role on local host during development; production always enforces 'cashier'
        $assignedRole = ($isLocalHost && $role === 'admin') ? 'admin' : 'cashier';

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $lockName = 'shopease_signup_' . substr(hash('sha256', $ip), 0, 48);
        $lock = Database::fetch("SELECT GET_LOCK(?, 5) AS `acquired`", [$lockName]);
        if (!$lock || (int)($lock['acquired'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Registration is busy. Please try again shortly.'];
        }

        try {
            return self::signupUnderIpLock($name, $email, $password, $confirmPassword, $ip, $assignedRole);
        } finally {
            Database::fetch("SELECT RELEASE_LOCK(?) AS `released`", [$lockName]);
        }
    }

    private static function signupUnderIpLock(string $name, string $email, string $password, string $confirmPassword, string $ip, string $assignedRole = 'cashier'): array {
        // Count and record all signup requests, including invalid and duplicate submissions.
        $timeWindow = date('Y-m-d H:i:s', strtotime('-1 hour'));
        $recentSignups = Database::fetch(
            "SELECT COUNT(*) as cnt FROM `login_attempts` WHERE `ip_address` = ? AND `email` LIKE 'signup:%' AND `attempted_at` > ?",
            [$ip, $timeWindow]
        );
        if ($recentSignups && (int)$recentSignups['cnt'] >= 5) {
            return ['success' => false, 'message' => 'Too many registration attempts from this IP. Please try again later.'];
        }

        self::pruneExpiredAttempts();
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES ('signup:request', ?, NOW())",
            [$ip]
        );

        if (empty($name) || strlen($name) < 2) {
            return ['success' => false, 'message' => 'Full name must be at least 2 characters.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please provide a valid email address.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters long.'];
        }

        if (strlen($password) > 72) {
            return ['success' => false, 'message' => 'Password must not exceed 72 characters (bcrypt limit).'];
        }

        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Passwords do not match.'];
        }

        // Check if email already exists
        $existing = Database::fetch("SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1", [$email]);
        if ($existing) {
            return ['success' => false, 'message' => 'An account with this email address already exists.'];
        }

        // Hash password with bcrypt
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert new user with assigned role
        Database::query(
            "INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`, `theme`, `created_at`) 
             VALUES (?, ?, ?, ?, 1, 'light', NOW())",
            [$name, $email, $passwordHash, $assignedRole]
        );

        $newUserId = (int)Database::lastInsertId();
        self::clearAttempts($email);

        // Automatically log in newly registered user
        $newUser = Database::fetch("SELECT `id`, `name`, `email`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ?", [$newUserId]);
        
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::SESSION_USER_KEY] = $newUser;
        Csrf::regenerate();

        return [
            'success' => true,
            'message' => 'Registration successful! Welcome to ShopEase.',
            'user'    => $newUser
        ];
    }

    /**
     * Check if user is currently logged in and still active in database
     */
    public static function check(): bool {
        self::$dbCheckFailed = false;
        if (empty($_SESSION[self::SESSION_USER_KEY]['id'])) {
            return false;
        }

        // Re-verify against database so role changes and deactivations take effect immediately
        $userId = (int)$_SESSION[self::SESSION_USER_KEY]['id'];
        try {
            $fresh = Database::fetch("SELECT `id`, `name`, `email`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ? LIMIT 1", [$userId]);
        } catch (Throwable $e) {
            // DB unavailable: fail closed. Do not treat cached session as authenticated.
            self::$dbCheckFailed = true;
            error_log('ShopEase Auth: Database error during session check for user ' . $userId . ': ' . $e->getMessage());
            return false;
        }

        if (!$fresh || (int)$fresh['is_active'] !== 1) {
            self::logout();
            return false;
        }

        // Keep session data fresh with latest role and profile info
        $_SESSION[self::SESSION_USER_KEY] = array_merge($_SESSION[self::SESSION_USER_KEY], $fresh);
        return true;
    }

    /**
     * Check if the last Auth::check() failed due to a database exception
     */
    public static function isDbCheckFailed(): bool {
        return self::$dbCheckFailed;
    }

    /**
     * Retrieve the currently logged in user record
     */
    public static function user(): ?array {
        if (!self::check()) {
            return null;
        }
        return $_SESSION[self::SESSION_USER_KEY] ?? null;
    }

    /**
     * Get current user ID
     */
    public static function id(): ?int {
        $u = self::user();
        return isset($u['id']) ? (int)$u['id'] : null;
    }

    /**
     * Get current user role
     */
    public static function role(): ?string {
        $u = self::user();
        return $u['role'] ?? null;
    }

    /**
     * Check if logged in user is admin
     */
    public static function isAdmin(): bool {
        return self::role() === 'admin';
    }

    /**
     * Check if logged in user is cashier
     */
    public static function isCashier(): bool {
        return self::role() === 'cashier';
    }

    /**
     * Enforce login requirement on pages
     */
    public static function requireLogin(): void {
        $hasSessionUser = !empty($_SESSION[self::SESSION_USER_KEY]['id']);
        if (!self::check()) {
            if ($hasSessionUser && self::$dbCheckFailed) {
                // Safe 503 service unavailable response without exposing DB exception details
                http_response_code(503);
                header('Retry-After: 30');
                die('Service temporarily unavailable. Please try again shortly.');
            }
            redirect('login.php');
        }
    }

    /**
     * Enforce role-based access control
     */
    public static function requireRole($allowedRoles): void {
        self::requireLogin();
        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            die('Access Denied: You do not have permission to view this resource.');
        }
    }

    /**
     * Log user out and destroy session
     */
    public static function logout(): void {
        $_SESSION = [];
        if (ini_get("session.use_cookies") && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Record a failed login attempt for rate limiting
     */
    private static function recordAttempt(string $email): void {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        // Auto-prune expired attempts older than 24 hours to prevent table growth
        self::pruneExpiredAttempts();
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            [$email, $ip]
        );
    }

    /**
     * Prune expired login and signup attempt records older than 24 hours
     */
    public static function pruneExpiredAttempts(): int {
        try {
            $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));
            $stmt = Database::query("DELETE FROM `login_attempts` WHERE `attempted_at` < ?", [$cutoff]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log("ShopEase Auth: Failed to prune expired login attempts: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Check if the account/IP is currently rate-limited
     */
    private static function isRateLimited(string $email): bool {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $timeWindow = date('Y-m-d H:i:s', strtotime('-' . self::LOCKOUT_MINUTES . ' minutes'));

        $accountAttempts = Database::fetch(
            "SELECT COUNT(*) as `attempts` FROM `login_attempts`
             WHERE `email` = ? AND `attempted_at` > ?",
            [$email, $timeWindow]
        );
        $ipAttempts = Database::fetch(
            "SELECT COUNT(*) as `attempts` FROM `login_attempts`
             WHERE `ip_address` = ?
               AND `email` NOT LIKE 'reset:%'
               AND `email` NOT LIKE 'signup:%'
               AND `attempted_at` > ?",
            [$ip, $timeWindow]
        );

        return ($accountAttempts && (int)$accountAttempts['attempts'] >= self::MAX_ATTEMPTS)
            || ($ipAttempts && (int)$ipAttempts['attempts'] >= self::MAX_IP_ATTEMPTS);
    }

    /**
     * Clear recorded failed login attempts upon successful login
     */
    private static function clearAttempts(string $email): void {
        Database::query(
            "DELETE FROM `login_attempts`
             WHERE `email` = ?
               AND `email` NOT LIKE 'reset:%'
               AND `email` NOT LIKE 'signup:%'",
            [$email]
        );
    }
}
