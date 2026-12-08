<?php
/**
 * Reset Password - ShopEase
 * Verifies the 64-char hex token, accepts new password, updates DB hash, and consumes token.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$success = '';
$validReset = null;

if (empty($token)) {
    $error = 'No reset token provided. Please request a new password reset.';
} else {
    $validReset = User::verifyResetToken($token);
    if (!$validReset) {
        $error = 'This password reset link is invalid or has expired.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validReset) {
    if (!Csrf::validateRequest()) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $resetResult = User::resetPassword($token, $password);
            if ($resetResult['success']) {
                $success = $resetResult['message'];
                $validReset = null; // Prevent resubmitting
            } else {
                $error = $resetResult['message'];
            }
        }
    }
}

$pageTitle = 'Set New Password - ' . APP_NAME;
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
            <h1 class="h4 mb-1">Set New Password</h1>
            <?php if ($validReset): ?>
                <p class="text-muted small mb-0">Resetting password for <strong><?= e($validReset['email']) ?></strong></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="se-alert danger mb-3" role="alert" id="reset-error">
                <?= e($error) ?>
            </div>
            <?php if (!$validReset && empty($success)): ?>
                <div class="text-center mt-3">
                    <a href="<?= url('pages/forgot_password.php') ?>" class="btn-ghost px-3 py-2 small">Request New Link</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="se-alert success mb-4" role="status">
                <?= e($success) ?>
            </div>
            <div class="text-center">
                <a href="<?= url('login.php') ?>" class="btn-primary-grad w-100 py-2">
                    <span>Proceed to Sign In</span>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($validReset): ?>
        <form method="POST" action="reset_password.php" novalidate<?= !empty($error) ? ' aria-describedby="reset-error"' : '' ?>>
            <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold text-muted mb-1">New Password</label>
                <input type="password" name="password" id="password" class="se-input"
                       minlength="8" maxlength="72" autocomplete="new-password" required autofocus>
                <div class="se-help-text mt-1">8–72 characters required</div>
            </div>

            <div class="mb-4">
                <label for="confirm_password" class="form-label small fw-semibold text-muted mb-1">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="se-input"
                       minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-primary-grad w-100 py-2 mb-3">
                <span>Update &amp; Save Password</span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
