<?php
/**
 * Signup Page - ShopEase
 * Public cashier account registration with validation and CSRF protection.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

// Prevent browser from caching page (keeps CSRF token fresh)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$error = null;
$nameValue = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        Csrf::regenerate();
        redirect('signup.php?csrf_expired=1');
    }

    $nameValue = trim($_POST['name'] ?? '');
    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) > 72) {
        $error = 'Password must not exceed 72 characters (bcrypt limit).';
    } else {
        $result = Auth::signup($nameValue, $emailValue, $password, $confirmPassword);

        if ($result['success']) {
            redirect('pages/pos.php');
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Cashier Signup - ShopEase';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('shopease_theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            }
        })();
    </script>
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
            max-width: 440px;
            padding: 36px 32px;
        }
        .signup-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 14px 0;
            color: var(--muted);
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .signup-divider::before,
        .signup-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
    </style>
    <script src="<?= asset('js/ui-interactions.js') ?>" defer></script>
</head>
<body>

<div class="auth-wrapper">
    <div class="se-card se-card-lg auth-card">
        <div class="text-center mb-4">
            <div class="brand-badge-orbit mx-auto mb-2" role="button" tabindex="0" aria-label="ShopEase Logo"
                 style="width: 68px; height: 68px; border-radius: 16px; padding: 2px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #06b6d4 100%); box-shadow: 0 10px 25px rgba(99,102,241,0.32);">
                <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase"
                     style="width: 100%; height: 100%; border-radius: 14px; object-fit: cover; display: block; position: relative; z-index: 1;">
            </div>
            <h1 class="h4 mb-1">Create <span class="grad-text">Staff Account</span></h1>
            <p class="text-muted small mb-0">Join ShopEase as a Sales Cashier</p>
        </div>

        <?php if ($error): ?>
            <div class="se-alert danger mb-3" role="alert" id="signup-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="signup.php" novalidate<?= $error ? ' aria-describedby="signup-error"' : '' ?>>
            <?= Csrf::field() ?>

            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold text-muted mb-1">Full Name</label>
                <input type="text" name="name" id="name" class="se-input"
                       value="<?= e($nameValue) ?>" placeholder="e.g. John Doe"
                       autocomplete="name" required autofocus>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-muted mb-1">Email Address or Phone Number</label>
                <input type="text" name="email" id="email" class="se-input"
                       value="<?= e($emailValue) ?>" placeholder="name@domain.com or 017XXXXXXXX"
                       autocomplete="username" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold text-muted mb-1">Password</label>
                <input type="password" name="password" id="password" class="se-input"
                       placeholder="••••••••" maxlength="72"
                       autocomplete="new-password" required>
                <div class="se-help-text mt-1">8–72 characters required</div>
            </div>

            <div class="mb-4">
                <label for="confirm_password" class="form-label small fw-semibold text-muted mb-1">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="se-input"
                       placeholder="••••••••" maxlength="72"
                       autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-primary-grad w-100 py-2 mb-2" style="border-radius: 999px;">
                <span>Create Cashier Account</span>
                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>

            <div class="signup-divider">OR CONTINUE WITH</div>

            <a href="<?= url('google_login.php?role=cashier') ?>"
               class="btn-orbit-google coffee-btn-google mb-3" id="googleStaffSignupBtn">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.7-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                </svg>
                <span>Continue with Google</span>
            </a>
        </form>

        <div class="text-center pt-2 border-top">
            <span class="small text-muted">Already have an account? </span>
            <a href="login.php" class="small fw-semibold text-decoration-none" style="color: var(--primary);">Sign in here</a>
        </div>
    </div>
</div>

</body>
</html>
