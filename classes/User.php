<?php
/**
 * User - User Account Management & Password Recovery
 * Handles user profiles, password changes, theme preferences, and reset tokens.
 */

class User {
    /**
     * Optional custom mail sender callback for testing / extensible transport
     * Signature: function(string $to, string $subject, string $body, string $headers): bool
     */
    public static $mailSender = null;
    /**
     * Find user by ID
     */
    public static function getById(int $id): ?array {
        return Database::fetch("SELECT id, name, email, role, is_active, profile_photo, theme, created_at FROM `users` WHERE `id` = ? LIMIT 1", [$id]);
    }

    /**
     * Retrieve all users for admin management
     */
    public static function getAll(): array {
        return Database::fetchAll("SELECT id, name, email, role, is_active, profile_photo, theme, created_at FROM `users` ORDER BY `id` ASC");
    }

    /**
     * Update basic profile info (Name and optional profile photo)
     */
    public static function updateProfile(int $id, string $name, ?string $photoPath = null): bool {
        $name = trim($name);
        if (empty($name)) {
            return false;
        }

        if ($photoPath !== null) {
            $updated = Database::execute("UPDATE `users` SET `name` = ?, `profile_photo` = ? WHERE `id` = ?", [$name, $photoPath, $id]);
        } else {
            $updated = Database::execute("UPDATE `users` SET `name` = ? WHERE `id` = ?", [$name, $id]);
        }

        if ($updated > 0 && isset($_SESSION['shopease_auth_user']) && (int)$_SESSION['shopease_auth_user']['id'] === $id) {
            $_SESSION['shopease_auth_user']['name'] = $name;
            if ($photoPath !== null) {
                $_SESSION['shopease_auth_user']['profile_photo'] = $photoPath;
            }
        }

        return $updated >= 0;
    }

    /**
     * Change user password with current verification
     */
    public static function updatePassword(int $id, string $currentPassword, string $newPassword): array {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
        }

        if (strlen($newPassword) > 72) {
            return ['success' => false, 'message' => 'New password must not exceed 72 characters (bcrypt limit).'];
        }

        if (strlen($currentPassword) > 72) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updated = Database::transaction(function() use ($id, $currentPassword, $newHash) {
            $user = Database::fetch(
                "SELECT `password` FROM `users` WHERE `id` = ? FOR UPDATE",
                [$id]
            );
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return false;
            }

            if (Database::execute("UPDATE `users` SET `password` = ? WHERE `id` = ?", [$newHash, $id]) !== 1) {
                return false;
            }

            Database::execute(
                "UPDATE `password_resets` SET `used_at` = NOW()
                 WHERE `user_id` = ? AND `used_at` IS NULL",
                [$id]
            );
            return true;
        });
        if (!$updated) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        return ['success' => true, 'message' => 'Password updated successfully.'];
    }

    /**
     * Update user theme preference (light/dark)
     */
    public static function updateTheme(int $id, string $theme): bool {
        $theme = in_array($theme, ['light', 'dark'], true) ? $theme : 'light';
        $res = Database::execute("UPDATE `users` SET `theme` = ? WHERE `id` = ?", [$theme, $id]);

        if (isset($_SESSION['shopease_auth_user']) && (int)$_SESSION['shopease_auth_user']['id'] === $id) {
            $_SESSION['shopease_auth_user']['theme'] = $theme;
        }

        return $res >= 0;
    }

    /**
     * Admin toggle user active/deactive status
     */
    public static function toggleStatus(int $id): bool {
        return Database::execute("UPDATE `users` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ?", [$id]) > 0;
    }

    /**
     * Admin update user role
     */
    public static function updateRole(int $id, string $role): bool {
        if (!in_array($role, ['admin', 'cashier'], true)) {
            return false;
        }
        return Database::execute("UPDATE `users` SET `role` = ? WHERE `id` = ?", [$role, $id]) > 0;
    }

    /**
     * Create a password reset token with rate limiting and anti-enumeration safeguards
     */
    public static function createPasswordReset(string $email): array {
        $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $genericMsg = 'If an active account exists with that email address, password reset instructions have been sent.';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        $attemptKey = 'reset:' . hash('sha256', strtolower($email));
        // Prune expired or older used password resets
        self::pruneExpiredResets();

        // Rate limit: max 3 requests per 15 minutes per email/IP
        $timeWindow = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        $recentAttempts = Database::fetch(
            "SELECT COUNT(*) as cnt FROM `login_attempts`
             WHERE (`email` = ? OR `ip_address` = ?)
               AND `email` LIKE 'reset:%'
               AND `attempted_at` > ?",
            [$attemptKey, $ip, $timeWindow]
        );

        if ($recentAttempts && (int)$recentAttempts['cnt'] >= 3) {
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        // Record attempt for rate limiting
        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            [$attemptKey, $ip]
        );

        $user = Database::fetch("SELECT `id`, `name`, `email` FROM `users` WHERE `email` = ? AND `is_active` = 1 LIMIT 1", [$email]);

        if (!$user) {
            // Anti-enumeration: return identical success message even if email not found
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        $isProduction = defined('APP_ENV') && APP_ENV === 'production';
        $trustedBase = defined('TRUSTED_BASE_URL') ? TRUSTED_BASE_URL : null;
        $fromAddress = defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : '';
        $trustedParts = is_string($trustedBase) ? parse_url($trustedBase) : false;
        $validTrustedBase = filter_var($trustedBase, FILTER_VALIDATE_URL)
            && is_array($trustedParts)
            && strtolower((string)($trustedParts['scheme'] ?? '')) === 'https'
            && !empty($trustedParts['host']);
        if ($isProduction && (
            !$validTrustedBase
            || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
        )) {
            error_log("Password reset configuration error for user ID {$user['id']}.");
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        Database::execute(
            "INSERT INTO `password_resets` (`user_id`, `token_hash`, `expires_at`) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))",
            [$user['id'], $tokenHash]
        );

        $resetUrl = $isProduction
            ? rtrim($trustedBase, '/') . '/pages/reset_password.php?token=' . urlencode($rawToken)
            : url('pages/reset_password.php?token=' . urlencode($rawToken));

        if ($isProduction) {
            $subject = 'ShopEase Password Reset Instructions';
            $body = "Hello " . $user['name'] . ",\n\n"
                  . "A password reset request was received for your ShopEase account.\n"
                  . "Click the link below to set a new password:\n"
                  . $resetUrl . "\n\n"
                  . "This link will expire in 1 hour.\n"
                  . "If you did not request this, please disregard this email.";
            $headers = 'From: ' . $fromAddress . "\r\n"
                     . 'Reply-To: ' . $fromAddress . "\r\n"
                     . 'X-Mailer: PHP/' . phpversion();

            $mailSent = false;
            try {
                if (self::$mailSender !== null && is_callable(self::$mailSender)) {
                    $mailSent = (bool)call_user_func(self::$mailSender, $user['email'], $subject, $body, $headers);
                } else {
                    $mailSent = @mail($user['email'], $subject, $body, $headers);
                }
            } catch (Throwable $e) {
                error_log("Password reset mail transport raised " . get_class($e) . " for user ID {$user['id']}.");
            }

            if (!$mailSent) {
                Database::execute("DELETE FROM `password_resets` WHERE `token_hash` = ? AND `used_at` IS NULL", [$tokenHash]);
                error_log("Password reset mail delivery failed for user ID {$user['id']}.");
                return [
                    'success' => true,
                    'message' => $genericMsg
                ];
            }
        }

        return [
            'success'   => true,
            'message'   => $genericMsg,
            'raw_token' => (defined('APP_ENV') && APP_ENV !== 'production') ? $rawToken : null,
            'reset_url' => (defined('APP_ENV') && APP_ENV !== 'production') ? $resetUrl : null
        ];
    }

    /**
     * Verify token validity
     */
    public static function verifyResetToken(string $rawToken): ?array {
        $tokenHash = hash('sha256', $rawToken);
        return Database::fetch(
            "SELECT r.*, u.email, u.name 
             FROM `password_resets` r 
             JOIN `users` u ON r.user_id = u.id 
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()
               AND u.is_active = 1
             LIMIT 1",
            [$tokenHash]
        );
    }

    /**
     * Execute password reset using verified token
     */
    public static function resetPassword(string $rawToken, string $newPassword): array {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters long.'];
        }

        if (strlen($newPassword) > 72) {
            return ['success' => false, 'message' => 'Password must not exceed 72 characters (bcrypt limit).'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $tokenHash = hash('sha256', $rawToken);
        $tokenOwner = Database::fetch(
            "SELECT `user_id` FROM `password_resets` WHERE `token_hash` = ? LIMIT 1",
            [$tokenHash]
        );
        if (!$tokenOwner) {
            return ['success' => false, 'message' => 'Invalid or expired password reset link.'];
        }

        $reset = Database::transaction(function() use ($tokenHash, $newHash, $tokenOwner) {
            $user = Database::fetch(
                "SELECT `id` FROM `users` WHERE `id` = ? AND `is_active` = 1 FOR UPDATE",
                [$tokenOwner['user_id']]
            );
            if (!$user) {
                return false;
            }

            $reset = Database::fetch(
                "SELECT `id`, `user_id` FROM `password_resets`
                 WHERE `token_hash` = ? AND `user_id` = ?
                   AND `used_at` IS NULL AND `expires_at` > NOW()
                 LIMIT 1 FOR UPDATE",
                [$tokenHash, $tokenOwner['user_id']]
            );
            if (!$reset) {
                return false;
            }

            $updated = Database::execute(
                "UPDATE `users` SET `password` = ? WHERE `id` = ? AND `is_active` = 1",
                [$newHash, $reset['user_id']]
            );
            if ($updated !== 1) {
                return false;
            }

            Database::execute(
                "UPDATE `password_resets` SET `used_at` = NOW()
                 WHERE `user_id` = ? AND `used_at` IS NULL",
                [$reset['user_id']]
            );
            return true;
        });

        if (!$reset) {
            return ['success' => false, 'message' => 'Invalid or expired password reset link.'];
        }

        return ['success' => true, 'message' => 'Your password has been successfully reset. Please log in.'];
    }

    /**
     * Resolve Email or Phone identifier for OTP verification. Returns [$lookupValue, $isPhone] or [null, false].
     */
    private static function parseOtpIdentifier(string $identifier): array {
        $raw = trim($identifier);
        if ($raw === '') {
            return [null, false];
        }
        if (str_contains($raw, '@')) {
            $email = strtolower(trim((string)filter_var($raw, FILTER_SANITIZE_EMAIL)));
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? [$email, false] : [null, false];
        }
        $phone = Auth::normalizePhone($raw);
        return $phone !== null ? [$phone, true] : [null, false];
    }

    /**
     * Create a 6-digit verification code (OTP) for password reset via Email or Phone Number.
     */
    public static function createVerificationCode(string $identifier): array {
        [$lookup, $isPhone] = self::parseOtpIdentifier($identifier);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $genericMsg = 'If an active account exists with that email or phone number, a 6-digit verification code has been sent.';

        if ($lookup === null) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address or phone number.'
            ];
        }

        $attemptKey = 'otp:' . hash('sha256', strtolower($lookup));
        self::pruneExpiredResets();

        // Rate limit: max 5 OTP requests per 15 minutes per identifier/IP
        $timeWindow = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        $recentAttempts = Database::fetch(
            "SELECT COUNT(*) as cnt FROM `login_attempts`
             WHERE (`email` = ? OR `ip_address` = ?)
               AND `email` LIKE 'otp:%'
               AND `attempted_at` > ?",
            [$attemptKey, $ip, $timeWindow]
        );

        if ($recentAttempts && (int)$recentAttempts['cnt'] >= 5) {
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        Database::query(
            "INSERT INTO `login_attempts` (`email`, `ip_address`, `attempted_at`) VALUES (?, ?, NOW())",
            [$attemptKey, $ip]
        );

        if ($isPhone) {
            $user = Database::fetch(
                "SELECT `id`, `name`, `email`, `phone` FROM `users` WHERE (`phone` = ? OR `email` = ?) AND `is_active` = 1 LIMIT 1",
                [$lookup, $lookup]
            );
        } else {
            $user = Database::fetch(
                "SELECT `id`, `name`, `email`, `phone` FROM `users` WHERE `email` = ? AND `is_active` = 1 LIMIT 1",
                [$lookup]
            );
        }

        if (!$user) {
            return [
                'success' => true,
                'message' => $genericMsg
            ];
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $tokenHash = hash('sha256', 'OTP:UID:' . (int)$user['id'] . ':' . $code);

        Database::execute(
            "INSERT INTO `password_resets` (`user_id`, `token_hash`, `expires_at`) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))",
            [$user['id'], $tokenHash]
        );

        $isProduction = defined('APP_ENV') && APP_ENV === 'production';
        $hostOnly = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $isLocalHost = in_array($hostOnly, ['127.0.0.1', 'localhost', '::1'], true)
            || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

        $sent = false;
        $configured = false;

        if ($isPhone) {
            $configured = OtpMailer::isSmsConfigured();
            if ($configured) {
                $sent = OtpMailer::sendOtpSms($lookup, $code);
            } elseif (!empty($user['email']) && filter_var($user['email'], FILTER_VALIDATE_EMAIL) && OtpMailer::isEmailConfigured()) {
                $configured = true;
                $sent = OtpMailer::sendOtpEmail((string)$user['email'], (string)$user['name'], $code);
            }
        } else {
            $configured = OtpMailer::isEmailConfigured();
            if ($configured) {
                $sent = OtpMailer::sendOtpEmail((string)$user['email'], (string)$user['name'], $code);
            }
        }

        if (!$sent && $isProduction) {
            error_log(sprintf(
                'ShopEase OTP delivery skipped/failed for user ID %d (%s). Configure BREVO_API_KEY, RESEND_API_KEY, SMTP_HOST, or SMS_API_URL.',
                (int)$user['id'],
                $isPhone ? 'phone' : 'email'
            ));
        }

        $displayMsg = $genericMsg;
        if ($sent) {
            $displayMsg = $isPhone
                ? 'A 6-digit verification code has been sent to your phone number.'
                : 'A 6-digit verification code has been sent to your email address.';
        } elseif (!$configured && (!$isProduction || $isLocalHost)) {
            $displayMsg = 'SMTP/SMS gateway is not configured yet — use the 6-digit preview code shown below.';
        }

        return [
            'success'             => true,
            'message'             => $displayMsg,
            'delivered'           => $sent,
            'provider_configured' => $configured,
            'verification_code'   => (!$isProduction || $isLocalHost) ? $code : null
        ];
    }

    /**
     * Verify a 6-digit OTP code (by Email or Phone) and reset the user's password atomically.
     */
    public static function resetPasswordWithOtp(string $identifier, string $code, string $newPassword): array {
        [$lookup, $isPhone] = self::parseOtpIdentifier($identifier);
        $code = preg_replace('/\s+/', '', trim($code));

        if ($lookup === null) {
            return ['success' => false, 'message' => 'Please enter a valid email address or phone number.'];
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            return ['success' => false, 'message' => 'Please enter a valid 6-digit verification code.'];
        }

        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters long.'];
        }

        if (strlen($newPassword) > 72) {
            return ['success' => false, 'message' => 'Password must not exceed 72 characters (bcrypt limit).'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $result = Database::transaction(function() use ($lookup, $isPhone, $code, $newHash) {
            if ($isPhone) {
                $user = Database::fetch(
                    "SELECT `id`, `email` FROM `users` WHERE (`phone` = ? OR `email` = ?) AND `is_active` = 1 LIMIT 1 FOR UPDATE",
                    [$lookup, $lookup]
                );
            } else {
                $user = Database::fetch(
                    "SELECT `id`, `email` FROM `users` WHERE `email` = ? AND `is_active` = 1 LIMIT 1 FOR UPDATE",
                    [$lookup]
                );
            }
            if (!$user) {
                return false;
            }

            $uidHash = hash('sha256', 'OTP:UID:' . (int)$user['id'] . ':' . $code);
            $legacyHash = hash('sha256', 'OTP:' . strtolower((string)$user['email']) . ':' . $code);

            $reset = Database::fetch(
                "SELECT `id`, `user_id` FROM `password_resets`
                 WHERE `token_hash` IN (?, ?) AND `user_id` = ?
                   AND `used_at` IS NULL AND `expires_at` > NOW()
                 LIMIT 1 FOR UPDATE",
                [$uidHash, $legacyHash, $user['id']]
            );
            if (!$reset) {
                return false;
            }

            $updated = Database::execute(
                "UPDATE `users` SET `password` = ? WHERE `id` = ? AND `is_active` = 1",
                [$newHash, $user['id']]
            );
            if ($updated !== 1) {
                return false;
            }

            Database::execute(
                "UPDATE `password_resets` SET `used_at` = NOW()
                 WHERE `user_id` = ? AND `used_at` IS NULL",
                [$user['id']]
            );
            return true;
        });

        if (!$result) {
            return ['success' => false, 'message' => 'Invalid or expired verification code.'];
        }

        return ['success' => true, 'message' => 'Verification successful! Your password has been updated. Please sign in.'];
    }

    /**
     * Prune expired or old used password reset tokens
     */
    public static function pruneExpiredResets(): int {
        try {
            $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));
            $stmt = Database::query(
                "DELETE FROM `password_resets` 
                 WHERE (`expires_at` < ? AND `used_at` IS NULL)
                    OR (`used_at` IS NOT NULL AND `used_at` < ?)",
                [$cutoff, $cutoff]
            );
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log("ShopEase User: Failed to prune expired password resets: " . $e->getMessage());
            return 0;
        }
    }
}
