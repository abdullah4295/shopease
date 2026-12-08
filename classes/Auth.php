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
    private static bool $authSchemaChecked = false;
    private static ?array $verifiedUserCache = null;
    private static ?int $verifiedUserIdCache = null;
    private static ?int $verifiedDbObjectId = null;

    public static function clearRequestCache(): void {
        self::$verifiedUserCache = null;
        self::$verifiedUserIdCache = null;
        self::$verifiedDbObjectId = null;
    }

    /**
     * Normalize a phone number string or return null if invalid.
     */
    public static function normalizePhone(string $raw): ?string {
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($raw));
        if ($cleaned !== null && preg_match('/^\+?[0-9]{7,15}$/', $cleaned)) {
            return $cleaned;
        }
        return null;
    }

    /**
     * Check whether public signup / Google account creation is enabled.
     */
    private static function isPublicSignupEnabled(): bool {
        $allowPublicSignup = getenv('ALLOW_PUBLIC_SIGNUP');
        if ($allowPublicSignup === false || $allowPublicSignup === '') {
            $allowPublicSignup = 'true';
        }
        $signupAllowed = filter_var(trim((string)$allowPublicSignup), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $signupAllowed === true;
    }

    /**
     * Safely ensure `phone` and `google_id` columns exist on `users` (MySQL & TiDB safe).
     */
    private static function ensureUserAuthColumns(): void {
        if (self::$authSchemaChecked) {
            return;
        }
        self::$authSchemaChecked = true;
        try {
            $cols = Database::getInstance()->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('phone', $cols, true)) {
                Database::getInstance()->exec("ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(30) NULL AFTER `email`");
            }
            if (!in_array('google_id', $cols, true)) {
                Database::getInstance()->exec("ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(191) NULL AFTER `phone`");
            }
            $indexes = Database::getInstance()->query("SHOW INDEX FROM `users`")->fetchAll(PDO::FETCH_ASSOC);
            $indexedCols = array_column($indexes, 'Column_name');
            if (!in_array('phone', $indexedCols, true)) {
                Database::getInstance()->exec("ALTER TABLE `users` ADD UNIQUE INDEX `uniq_users_phone` (`phone`)");
            }
            if (!in_array('google_id', $indexedCols, true)) {
                Database::getInstance()->exec("ALTER TABLE `users` ADD UNIQUE INDEX `uniq_users_google_id` (`google_id`)");
            }
        } catch (Throwable $e) {
            error_log('ShopEase Auth schema check note: ' . $e->getMessage());
        }
    }

    /**
     * Authenticate user with email or phone number and password
     */
    public static function login(string $identifier, string $password): array {
        self::ensureUserAuthColumns();

        $raw = trim($identifier);
        $isPhone = false;
        if (str_contains($raw, '@')) {
            $lookupKey = strtolower(trim((string)filter_var($raw, FILTER_SANITIZE_EMAIL)));
        } else {
            $normPhone = self::normalizePhone($raw);
            if ($normPhone !== null) {
                $lookupKey = $normPhone;
                $isPhone = true;
            } else {
                $lookupKey = strtolower(trim((string)filter_var($raw, FILTER_SANITIZE_EMAIL)));
            }
        }

        if (empty($lookupKey) || empty($password)) {
            return ['success' => false, 'message' => 'Please enter both email/phone and password.'];
        }

        // Enforce bcrypt maximum input limit (72 bytes)
        if (strlen($password) > 72) {
            return ['success' => false, 'message' => 'Invalid email or password credentials.'];
        }

        // Check rate limiting / brute force
        if (self::isRateLimited($lookupKey)) {
            return [
                'success' => false,
                'message' => 'Too many failed login attempts. Please try again after 15 minutes.'
            ];
        }

        // Find user by email or phone
        if ($isPhone) {
            $user = Database::fetch("SELECT * FROM `users` WHERE `phone` = ? OR `email` = ? LIMIT 1", [$lookupKey, $lookupKey]);
        } else {
            $user = Database::fetch("SELECT * FROM `users` WHERE `email` = ? LIMIT 1", [$lookupKey]);
        }
        $passwordMatches = password_verify($password, $user['password'] ?? self::DUMMY_PASSWORD_HASH);

        if (!$user || (int)$user['is_active'] !== 1 || !$passwordMatches) {
            self::recordAttempt($lookupKey);
            return ['success' => false, 'message' => 'Invalid email or password credentials.'];
        }

        // Login successful: clear attempts and regenerate session
        self::clearAttempts($lookupKey);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        // Sanitize user data for session storage
        unset($user['password']);
        $_SESSION[self::SESSION_USER_KEY] = $user;
        self::clearRequestCache();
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
    public static function register(string $name, string $emailOrPhone, string $password, string $confirmPassword): array {
        return self::signup($name, $emailOrPhone, $password, $confirmPassword);
    }

    /**
     * Register a new account with email address or phone number
     */
    public static function signup(string $name, string $emailOrPhone, string $password, string $confirmPassword, string $role = 'cashier'): array {
        self::ensureUserAuthColumns();

        $name = trim($name);
        $rawIdentifier = trim($emailOrPhone);

        if (!self::isPublicSignupEnabled()) {
            return ['success' => false, 'message' => 'Public registration is disabled in production. Please contact an administrator.'];
        }

        $assignedRole = in_array($role, ['admin', 'cashier'], true) ? $role : 'cashier';

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $lockName = 'shopease_signup_' . substr(hash('sha256', $ip), 0, 48);
        $lockAcquired = false;
        $lockSupported = true;
        try {
            $lock = Database::fetch("SELECT GET_LOCK(?, 5) AS `acquired`", [$lockName]);
            $lockAcquired = ($lock && (int)($lock['acquired'] ?? 0) === 1);
        } catch (Throwable $e) {
            // Managed cloud DBs (e.g., TiDB) may not implement GET_LOCK; continue safely with DB unique constraints
            $lockSupported = false;
        }

        if ($lockSupported && !$lockAcquired) {
            return ['success' => false, 'message' => 'Registration is busy. Please try again shortly.'];
        }

        try {
            return self::signupUnderIpLock($name, $rawIdentifier, $password, $confirmPassword, $ip, $assignedRole);
        } finally {
            if ($lockAcquired) {
                try {
                    Database::fetch("SELECT RELEASE_LOCK(?) AS `released`", [$lockName]);
                } catch (Throwable $e) {
                    // Ignore lock release warning
                }
            }
        }
    }

    private static function signupUnderIpLock(string $name, string $rawIdentifier, string $password, string $confirmPassword, string $ip, string $assignedRole = 'cashier'): array {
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

        // Determine if identifier is email or phone number
        $emailToStore = null;
        $phoneToStore = null;
        if (str_contains($rawIdentifier, '@')) {
            $sanitizedEmail = strtolower(trim((string)filter_var($rawIdentifier, FILTER_SANITIZE_EMAIL)));
            if (!filter_var($sanitizedEmail, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Please provide a valid email address or phone number.'];
            }
            $emailToStore = $sanitizedEmail;
        } else {
            $normPhone = self::normalizePhone($rawIdentifier);
            if ($normPhone === null) {
                return ['success' => false, 'message' => 'Please provide a valid email address or phone number.'];
            }
            $phoneToStore = $normPhone;
            $emailToStore = $normPhone; // Stores phone cleanly in non-null email display column too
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

        // Check if email or phone already exists
        if ($phoneToStore !== null) {
            $existing = Database::fetch(
                "SELECT `id` FROM `users` WHERE `email` = ? OR `phone` = ? LIMIT 1",
                [$emailToStore, $phoneToStore]
            );
            if ($existing) {
                return ['success' => false, 'message' => 'An account with this phone number already exists.'];
            }
        } else {
            $existing = Database::fetch("SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1", [$emailToStore]);
            if ($existing) {
                return ['success' => false, 'message' => 'An account with this email address already exists.'];
            }
        }

        // Hash password with bcrypt
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert new user with assigned role
        Database::query(
            "INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `is_active`, `theme`, `created_at`) 
             VALUES (?, ?, ?, ?, ?, 1, 'light', NOW())",
            [$name, $emailToStore, $phoneToStore, $passwordHash, $assignedRole]
        );

        $newUserId = (int)Database::lastInsertId();
        self::clearAttempts($emailToStore);

        // Automatically log in newly registered user
        $newUser = Database::fetch("SELECT `id`, `name`, `email`, `phone`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ?", [$newUserId]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::SESSION_USER_KEY] = $newUser;
        self::clearRequestCache();
        Csrf::regenerate();

        return [
            'success' => true,
            'message' => 'Registration successful! Welcome to ShopEase.',
            'user'    => $newUser
        ];
    }

    /**
     * Sign in or create an account via verified Google identity
     */
    public static function loginWithGoogle(string $googleId, string $email, string $name, ?string $picture = null, string $defaultRole = 'admin'): array {
        self::ensureUserAuthColumns();

        $googleId = trim($googleId);
        $email = strtolower(trim((string)filter_var($email, FILTER_SANITIZE_EMAIL)));
        $name = trim($name);

        if ($googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Google account did not return a verified email address.'];
        }

        $user = Database::fetch(
            "SELECT * FROM `users` WHERE `google_id` = ? OR `email` = ? LIMIT 1",
            [$googleId, $email]
        );

        $validPicture = ($picture !== null && str_starts_with($picture, 'https://')) ? substr($picture, 0, 255) : null;

        if ($user) {
            if ((int)$user['is_active'] !== 1) {
                return ['success' => false, 'message' => 'This account has been deactivated. Please contact an administrator.'];
            }

            if (empty($user['google_id'])) {
                Database::execute(
                    "UPDATE `users` SET `google_id` = ?, `profile_photo` = COALESCE(`profile_photo`, ?) WHERE `id` = ?",
                    [$googleId, $validPicture, (int)$user['id']]
                );
                $user['google_id'] = $googleId;
                if (empty($user['profile_photo']) && $validPicture !== null) {
                    $user['profile_photo'] = $validPicture;
                }
            }
        } else {
            if (!self::isPublicSignupEnabled()) {
                return ['success' => false, 'message' => 'Public registration is disabled in production. Please contact an administrator.'];
            }

            if (strlen($name) < 2) {
                $parts = explode('@', $email);
                $name = ucfirst($parts[0] ?: 'ShopEase User');
            }

            $assignedRole = in_array($defaultRole, ['admin', 'cashier'], true) ? $defaultRole : 'admin';
            $randomHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT, ['cost' => 12]);

            Database::query(
                "INSERT INTO `users` (`name`, `email`, `google_id`, `password`, `role`, `is_active`, `profile_photo`, `theme`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, 1, ?, 'light', NOW())",
                [$name, $email, $googleId, $randomHash, $assignedRole, $validPicture]
            );

            $newUserId = (int)Database::lastInsertId();
            $user = Database::fetch(
                "SELECT `id`, `name`, `email`, `phone`, `google_id`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ?",
                [$newUserId]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($user['password']);
        $_SESSION[self::SESSION_USER_KEY] = $user;
        self::clearRequestCache();
        Csrf::regenerate();

        return [
            'success' => true,
            'message' => 'Signed in with Google.',
            'user'    => $user
        ];
    }

    /**
     * Retrieve the saved quick-Google account matching this browser's HttpOnly device cookie
     */
    public static function getSavedGoogleDeviceUser(): ?array {
        $rawCookie = (string)($_COOKIE['shopease_g_token'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $rawCookie)) {
            return null;
        }
        self::ensureUserAuthColumns();
        $tokenHash = 'gtok:' . hash('sha256', $rawCookie);
        try {
            $user = Database::fetch(
                "SELECT `id`, `name`, `email`, `role`, `profile_photo` FROM `users` WHERE `google_id` = ? AND `is_active` = 1 LIMIT 1",
                [$tokenHash]
            );
            return $user ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Issue a 180-day HttpOnly device token cookie for 1-tap Google Sign-In
     */
    public static function issueGoogleDeviceCookie(int $userId): void {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = 'gtok:' . hash('sha256', $rawToken);
        Database::execute(
            "UPDATE `users` SET `google_id` = ? WHERE `id` = ? AND (`google_id` IS NULL OR `google_id` = '' OR `google_id` LIKE 'gtok:%')",
            [$tokenHash, $userId]
        );
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
            setcookie('shopease_g_token', $rawToken, [
                'expires'  => time() + (86400 * 180),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Seamless Google account creation / 1-tap sign-in when external OAuth keys are unset.
     * Existing password accounts require one-time password verification unless the browser holds the device cookie.
     */
    public static function quickGoogleSignIn(string $email, string $name = '', string $role = 'admin', ?string $linkPassword = null): array {
        self::ensureUserAuthColumns();

        $email = strtolower(trim((string)filter_var($email, FILTER_SANITIZE_EMAIL)));
        $name = trim($name);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid Google email address (e.g. yourname@gmail.com).'];
        }

        $user = Database::fetch("SELECT * FROM `users` WHERE `email` = ? LIMIT 1", [$email]);

        if ($user) {
            if ((int)$user['is_active'] !== 1) {
                return ['success' => false, 'message' => 'This account has been deactivated. Please contact an administrator.'];
            }

            $rawCookie = (string)($_COOKIE['shopease_g_token'] ?? '');
            $expectedHash = preg_match('/^[a-f0-9]{64}$/', $rawCookie) ? ('gtok:' . hash('sha256', $rawCookie)) : '';
            $cookieMatched = ($expectedHash !== '' && !empty($user['google_id']) && hash_equals((string)$user['google_id'], $expectedHash));

            if (!$cookieMatched) {
                if ($linkPassword === null || $linkPassword === '') {
                    return [
                        'success'        => false,
                        'needs_password' => true,
                        'email'          => $email,
                        'message'        => 'An account with this email already exists. Enter your password once to link Google Sign-In.'
                    ];
                }

                if (self::isRateLimited($email)) {
                    return [
                        'success'        => false,
                        'needs_password' => true,
                        'email'          => $email,
                        'message'        => 'Too many failed attempts. Please try again after 15 minutes.'
                    ];
                }

                if (strlen($linkPassword) > 72 || !password_verify($linkPassword, $user['password'])) {
                    self::recordAttempt($email);
                    return [
                        'success'        => false,
                        'needs_password' => true,
                        'email'          => $email,
                        'message'        => 'Incorrect password for existing account.'
                    ];
                }

                self::clearAttempts($email);
                self::issueGoogleDeviceCookie((int)$user['id']);
            }
        } else {
            if (!self::isPublicSignupEnabled()) {
                return ['success' => false, 'message' => 'Public registration is disabled in production. Please contact an administrator.'];
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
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

            if (strlen($name) < 2) {
                $parts = explode('@', $email);
                $name = ucfirst($parts[0] ?: 'ShopEase User');
            }

            $assignedRole = in_array($role, ['admin', 'cashier'], true) ? $role : 'admin';
            $randomHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT, ['cost' => 12]);

            Database::query(
                "INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`, `theme`, `created_at`)
                 VALUES (?, ?, ?, ?, 1, 'light', NOW())",
                [$name, $email, $randomHash, $assignedRole]
            );

            $newUserId = (int)Database::lastInsertId();
            self::issueGoogleDeviceCookie($newUserId);
            $user = Database::fetch(
                "SELECT `id`, `name`, `email`, `phone`, `google_id`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ?",
                [$newUserId]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($user['password']);
        $_SESSION[self::SESSION_USER_KEY] = $user;
        self::clearRequestCache();
        Csrf::regenerate();

        return [
            'success' => true,
            'message' => 'Signed in with Google.',
            'user'    => $user
        ];
    }

    /**
     * Check if user is currently logged in and still active in database
     */
    public static function check(): bool {
        self::$dbCheckFailed = false;
        if (empty($_SESSION[self::SESSION_USER_KEY]['id'])) {
            self::clearRequestCache();
            return false;
        }

        // Re-verify against database once per request so role changes and deactivations take effect cleanly
        $userId = (int)$_SESSION[self::SESSION_USER_KEY]['id'];
        try {
            $dbId = spl_object_id(Database::getInstance());
            if (
                self::$verifiedUserCache !== null
                && self::$verifiedUserIdCache === $userId
                && self::$verifiedDbObjectId === $dbId
            ) {
                $_SESSION[self::SESSION_USER_KEY] = array_merge($_SESSION[self::SESSION_USER_KEY], self::$verifiedUserCache);
                return true;
            }
            $fresh = Database::fetch("SELECT `id`, `name`, `email`, `role`, `is_active`, `profile_photo`, `theme`, `created_at` FROM `users` WHERE `id` = ? LIMIT 1", [$userId]);
        } catch (Throwable $e) {
            // DB unavailable: fail closed. Do not treat cached session as authenticated.
            self::$dbCheckFailed = true;
            self::clearRequestCache();
            error_log('ShopEase Auth: Database error during session check for user ' . $userId . ': ' . $e->getMessage());
            return false;
        }

        if (!$fresh || (int)$fresh['is_active'] !== 1) {
            self::logout();
            return false;
        }

        // Keep session data fresh and memoize for the remainder of this PHP request
        self::$verifiedUserCache = $fresh;
        self::$verifiedUserIdCache = $userId;
        self::$verifiedDbObjectId = $dbId;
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
        self::clearRequestCache();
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
