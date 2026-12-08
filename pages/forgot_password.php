<?php
/**
 * Forgot Password - ShopEase
 * Generates a secure time-limited (1hr) password reset token.
 * Features an on-screen simulated email delivery link for offline/XAMPP examination.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

// Prevent caching so the CSRF token in the form is always fresh
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$error = '';
$success = '';
$resetUrl = '';
$otpCode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $identifier = trim($_POST['email'] ?? '');
        $otpRes = User::createVerificationCode($identifier);
        $linkRes = str_contains($identifier, '@') ? User::createPasswordReset($identifier) : ['reset_url' => ''];

        if ($otpRes['success']) {
            $success = $otpRes['message'];
            $otpCode = $otpRes['verification_code'] ?? '';
            $resetUrl = $linkRes['reset_url'] ?? '';
        } else {
            $error = $otpRes['message'];
        }
    }
}

$pageTitle = 'Reset Password - ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css">
    <link rel="stylesheet" href="<?= asset('css/theme.css') ?>">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: var(--bg);
        }
        .auth-card {
            width: 100%;
            max-width: 420px;
            padding: 36px 32px;
        }
    </style>
    <script src="<?= asset('js/ui-interactions.js') ?>" defer></script>
</head>
<body>

<div class="auth-wrapper">
    <div class="se-card se-card-lg auth-card">
        <div class="text-center mb-4">
            <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase"
                 style="width: 72px; height: 72px; border-radius: 18px; object-fit: cover; margin-bottom: 12px; box-shadow: 0 4px 18px rgba(109,91,240,0.18);">
            <h1 class="h4 mb-1">Reset Password</h1>
            <p class="text-muted small mb-0">Enter your registered email or phone number to receive a recovery code</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="se-alert danger mb-3" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="se-alert success mb-3" role="status">
                <?= e($success) ?>
            </div>

            <?php if (!empty($otpCode)): ?>
            <div class="p-3 mb-3 rounded text-center" style="background: var(--bg); border: 1px dashed var(--primary);">
                <div class="small fw-bold text-primary mb-1">6-Digit Verification Code (Local Preview)</div>
                <div class="h4 fw-bold mb-2" style="letter-spacing: 0.2em;"><?= e($otpCode) ?></div>
                <a href="<?= e(url('login.php?tab=verify')) ?>" class="btn-primary-grad w-100 py-2 text-center" style="font-size: 13px;">
                    Enter Code &amp; Reset Password
                </a>
            </div>
            <?php endif; ?>

            <!-- Simulated Email Delivery Box (Shown strictly in development/local test mode) -->
            <?php if (!empty($resetUrl) && defined('APP_ENV') && APP_ENV !== 'production'): ?>
            <div class="p-3 mb-4 rounded" style="background: var(--bg); border: 1px dashed var(--primary);">
                <div class="small fw-bold text-primary mb-1">📬 Simulated Email Delivery (Local Dev Mode)</div>
                <div class="small text-muted mb-2">On local offline environments without SMTP, use this direct token link to reset:</div>
                <a href="<?= e($resetUrl) ?>" class="btn-primary-grad w-100 py-2 text-center" style="font-size: 13px;">
                    <span>Open Reset Password Link</span>
                </a>
            </div>
            <?php endif; ?>
        <?php endif; ?>

        <form method="POST" action="forgot_password.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">

            <div class="mb-4">
                <label for="email" class="form-label small fw-semibold text-muted mb-1">Email Address or Phone Number</label>
                <input type="text" name="email" id="email" class="se-input"
                       placeholder="name@domain.com or 017XXXXXXXX" autocomplete="username" required autofocus>
            </div>

            <button type="submit" class="btn-primary-grad w-100 py-2 mb-3">
                <span>Send Reset Link</span>
                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>

            <div class="text-center">
                <a href="<?= url('login.php') ?>" class="small text-decoration-none" style="color: var(--muted); font-size: 13px;">
                    ← Back to Sign In
                </a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
