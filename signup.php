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
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="se-card se-card-lg auth-card">
        <div class="text-center mb-4">
            <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase"
                 style="width: 68px; height: 68px; border-radius: 16px; object-fit: cover; margin-bottom: 10px; box-shadow: 0 4px 18px rgba(109,91,240,0.18);">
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

            <button type="submit" class="btn-primary-grad w-100 py-2 mb-2">
                <span>Create Cashier Account</span>
                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>

            <a href="<?= GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '' ? 'google_auth.php?action=redirect&role=cashier' : 'login.php?google_modal=1' ?>"
               class="btn-ghost w-100 py-2 mb-3 d-inline-flex align-items-center justify-content-center gap-2 text-decoration-none">
                <svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.48 1.16-4.22 1.16-3.25 0-6-2.19-6.98-5.14H1.01v3.14C3.05 21.2 7.24 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.02 14.01c-.25-.73-.39-1.52-.39-2.33s.14-1.6.39-2.33V6.21H1.01C.37 7.49 0 8.94 0 11.68s.37 4.19 1.01 5.47l4.01-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.62 4.67 1.83l3.5-3.5C18.07 1.19 15.3 0 12 0 7.24 0 3.05 2.8 1.01 6.21l4.01 3.14C6 6.94 8.75 4.75 12 4.75z"/>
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
