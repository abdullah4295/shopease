<?php
/**
 * Authentication Center - ShopEase
 * Coffee & Cream themed Facebook/Instagram style Auth UX:
 * 1. Log In
 * 2. Create New Account (Sign Up)
 * 3. Find Your Account (Forgot Password)
 * 4. Enter 6-Digit Confirmation Code (OTP) & Reset Password
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$validViews = ['login', 'signup', 'forgot', 'verify'];
$activeView = $_GET['tab'] ?? 'login';
if (!in_array($activeView, $validViews, true)) {
    $activeView = 'login';
}

$error = null;
$success = null;
$emailValue = trim($_GET['email'] ?? '');
$nameValue = '';
$devOtpCode = null;
$devResetUrl = null;

if (!empty($_GET['csrf_expired'])) {
    $error = 'Your session expired. Please try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        Csrf::regenerate();
        redirect('login.php?csrf_expired=1');
    }

    $authAction = $_POST['auth_action'] ?? 'login';

    if ($authAction === 'signup') {
        $activeView = 'signup';
        $nameValue = trim($_POST['name'] ?? '');
        $emailValue = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $roleValue = $_POST['role'] ?? 'admin';

        if (strlen($password) > 72) {
            $error = 'Password must not exceed 72 characters (bcrypt limit).';
        } else {
            $result = Auth::signup($nameValue, $emailValue, $password, $confirmPassword, $roleValue);
            if ($result['success']) {
                redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
            } else {
                $error = $result['message'];
            }
        }
    } elseif ($authAction === 'forgot') {
        $activeView = 'verify';
        $emailValue = trim($_POST['email'] ?? '');
        $otpRes = User::createVerificationCode($emailValue);
        $linkRes = User::createPasswordReset($emailValue);

        if ($otpRes['success']) {
            $success = $otpRes['message'];
            $devOtpCode = $otpRes['verification_code'] ?? null;
            $devResetUrl = $linkRes['reset_url'] ?? null;
        } else {
            $activeView = 'forgot';
            $error = $otpRes['message'] ?? 'Unable to process request.';
        }
    } elseif ($authAction === 'verify_code') {
        $activeView = 'verify';
        $emailValue = trim($_POST['email'] ?? '');
        $codeValue = trim($_POST['verification_code'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } else {
            $verifyRes = User::resetPasswordWithOtp($emailValue, $codeValue, $newPassword);
            if ($verifyRes['success']) {
                $success = $verifyRes['message'];
                $activeView = 'login';
            } else {
                $error = $verifyRes['message'];
            }
        }
    } else {
        $activeView = 'login';
        $emailValue = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $result = Auth::login($emailValue, $password);
        if ($result['success']) {
            redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'ShopEase — Log in or sign up';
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
        :root {
            --coffee-dark: #2A1D17;
            --coffee-roast: #4A3228;
            --coffee-mocha: #6F4E37;
            --coffee-caramel: #B88658;
            --cream-bg: #FAF4EC;
            --cream-card: #FFFDF9;
            --cream-soft: #F5EBE0;
            --cream-border: #E5D5C3;
            --coffee-muted: #7C6657;
        }
        body {
            background: linear-gradient(145deg, #FDF8F2 0%, #F2E6D8 100%);
            min-height: 100vh;
            margin: 0;
            color: var(--coffee-dark);
        }
        .coffee-auth-shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }
        .coffee-auth-wrap {
            width: 100%;
            max-width: 450px;
        }
        /* Top Brand Block (Pic 2 above Login) */
        .coffee-brand-top {
            text-align: center;
            margin-bottom: 20px;
        }
        .coffee-brand-row {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        .coffee-brand-logo {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid #E5D5C3;
            box-shadow: 0 6px 18px rgba(42, 29, 23, 0.14);
        }
        .coffee-brand-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--coffee-dark);
            margin: 0;
            line-height: 1;
        }
        .coffee-brand-tagline {
            font-size: 14.5px;
            line-height: 1.45;
            color: var(--coffee-muted);
            margin: 0 auto;
            max-width: 390px;
        }

        /* Main Cream & Coffee Card */
        .coffee-auth-card {
            background: var(--cream-card);
            border-radius: 16px;
            box-shadow: 0 12px 36px rgba(42, 29, 23, 0.1);
            border: 1px solid var(--cream-border);
            padding: 26px 24px 22px;
        }

        .auth-screen {
            display: none;
        }
        .auth-screen.active {
            display: block;
            animation: screenSlide 180ms ease;
        }
        @keyframes screenSlide {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .coffee-input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1.5px solid var(--cream-border);
            background: #FFFFFF;
            color: var(--coffee-dark);
            font-size: 14.5px;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .coffee-input::placeholder {
            color: #A59080;
        }
        .coffee-input:focus {
            border-color: var(--coffee-caramel);
            box-shadow: 0 0 0 3px rgba(184, 134, 88, 0.18);
        }

        .pw-field-wrap {
            position: relative;
        }
        .pw-field-wrap .coffee-input {
            padding-right: 44px;
        }
        .pw-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--coffee-muted);
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }
        .pw-toggle-btn:hover {
            color: var(--coffee-dark);
        }

        /* Primary Coffee Button (Log In / Send Code / Confirm) */
        .coffee-btn-primary {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #4A3228 0%, #2A1D17 100%);
            color: #FFFDF9;
            font-size: 15.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(42, 29, 23, 0.22);
            transition: filter 150ms ease, transform 120ms ease;
        }
        .coffee-btn-primary:hover {
            filter: brightness(1.08);
        }
        .coffee-btn-primary:active {
            transform: scale(0.99);
        }

        /* Secondary Caramel/Latte Button (Create new account / Sign Up) */
        .coffee-btn-create {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 24px;
            height: 44px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #B88658 0%, #8C5E3C 100%);
            color: #FFFDF9;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(140, 94, 60, 0.22);
            transition: filter 150ms ease, transform 120ms ease;
        }
        .coffee-btn-create:hover {
            filter: brightness(1.06);
        }

        .coffee-link {
            display: block;
            text-align: center;
            margin: 14px 0 4px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--coffee-mocha);
            background: none;
            border: none;
            width: 100%;
            cursor: pointer;
            text-decoration: none;
        }
        .coffee-link:hover {
            color: var(--coffee-dark);
            text-decoration: underline;
        }

        .coffee-or-divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 18px 0;
            color: var(--coffee-muted);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .coffee-or-divider::before,
        .coffee-or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--cream-border);
        }

        .screen-top-nav {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--cream-border);
        }
        .back-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid var(--cream-border);
            background: var(--cream-soft);
            color: var(--coffee-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .back-icon-btn:hover {
            border-color: var(--coffee-caramel);
            color: var(--coffee-mocha);
        }

        .ig-icon-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 2px solid var(--coffee-mocha);
            background: var(--cream-soft);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            color: var(--coffee-roast);
        }

        /* 6-Box OTP Code Input */
        .otp-boxes {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            margin: 10px 0 6px;
        }
        .otp-digit {
            width: 100%;
            height: 48px;
            text-align: center;
            font-family: 'Space Grotesk', monospace;
            font-size: 20px;
            font-weight: 700;
            border-radius: 8px;
            border: 1.5px solid var(--cream-border);
            background: var(--cream-soft);
            color: var(--coffee-dark);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .otp-digit:focus {
            border-color: var(--coffee-caramel);
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(184, 134, 88, 0.18);
        }

        .dev-otp-banner {
            background: var(--cream-soft);
            border: 1px dashed var(--coffee-caramel);
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 16px;
            text-align: center;
        }
        .dev-otp-pill {
            display: inline-block;
            font-family: 'Space Grotesk', monospace;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.2em;
            color: var(--coffee-roast);
            background: #FFFFFF;
            padding: 4px 12px;
            border-radius: 6px;
            border: 1px solid var(--cream-border);
            margin: 4px 0 8px;
        }

        .demo-chip {
            cursor: pointer;
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: var(--radius-pill);
            background: var(--cream-soft);
            border: 1px solid var(--cream-border);
            color: var(--coffee-roast);
            transition: all 150ms ease;
        }
        .demo-chip:hover {
            border-color: var(--coffee-caramel);
            background: #EFE0CE;
            color: var(--coffee-dark);
        }

        /* Bottom Feature Checklist (Last Pic below Admin Demo) */
        .coffee-feature-list {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--cream-border);
            display: flex;
            flex-direction: column;
            gap: 9px;
            color: var(--coffee-muted);
            font-size: 13px;
        }
        .coffee-feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .coffee-feature-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--cream-soft);
            border: 1px solid var(--cream-border);
            color: var(--coffee-mocha);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

<div class="coffee-auth-shell">
    <div class="coffee-auth-wrap">

        <!-- 2nd Pic Content: Brand Logo & Tagline ABOVE Login -->
        <div class="coffee-brand-top">
            <div class="coffee-brand-row">
                <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase" class="coffee-brand-logo">
                <h1 class="coffee-brand-title">ShopEase</h1>
            </div>
            <p class="coffee-brand-tagline">
                Run your store smarter with real-time 3D POS, inventory tracking, and daily closing reports.
            </p>
        </div>

        <!-- Main Cream & Coffee Auth Card -->
        <div class="coffee-auth-card">

            <?php if ($error): ?>
                <div class="se-alert danger mb-3" role="alert" id="auth-error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="se-alert success mb-3" role="status" id="auth-success">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($devOtpCode)): ?>
                <div class="dev-otp-banner">
                    <div class="small fw-bold" style="color: var(--coffee-roast);">6-Digit Verification Code (Local Preview)</div>
                    <div class="dev-otp-pill" id="devOtpCodeVal"><?= e($devOtpCode) ?></div>
                    <div>
                        <button type="button" class="demo-chip" onclick="autoFillOtp('<?= e($devOtpCode) ?>')">
                            Auto-fill Code into Boxes
                        </button>
                        <?php if (!empty($devResetUrl)): ?>
                            <a href="<?= e($devResetUrl) ?>" class="demo-chip text-decoration-none">Open Link</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SCREEN 1: LOG IN -->
            <div id="screen-login" class="auth-screen <?= $activeView === 'login' ? 'active' : '' ?>">
                <form method="POST" action="login.php" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="login">

                    <div class="mb-3">
                        <label for="login_email" class="visually-hidden">Email address</label>
                        <input type="email" name="email" id="login_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address"
                               autocomplete="email" required>
                    </div>

                    <div class="mb-3 pw-field-wrap">
                        <label for="login_password" class="visually-hidden">Password</label>
                        <input type="password" name="password" id="login_password" class="coffee-input"
                               placeholder="Password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle-btn" onclick="togglePassword('login_password', this)" aria-label="Show password">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </button>
                    </div>

                    <button type="submit" class="coffee-btn-primary">Log In</button>

                    <button type="button" class="coffee-link" onclick="showAuthScreen('forgot')">
                        Forgotten password?
                    </button>
                </form>

                <div class="coffee-or-divider">or</div>

                <div class="text-center">
                    <button type="button" class="coffee-btn-create" onclick="showAuthScreen('signup')">
                        Create new account
                    </button>
                </div>

                <!-- Demo Quick-Fill Section -->
                <div class="mt-3 pt-3 text-center" style="border-top: 1px solid var(--cream-border);">
                    <span class="small d-block mb-2" style="font-size: 11px; color: var(--coffee-muted);">Quick-fill demo accounts:</span>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="demo-chip" onclick="fillDemo('admin@shopease.local', 'Admin123!')">Admin Demo</button>
                        <button type="button" class="demo-chip" onclick="fillDemo('john@shopease.local', 'Cashier123!')">Cashier Demo</button>
                    </div>
                </div>

                <!-- Last Pic Content: 3 Feature Highlights BELOW Admin Demo -->
                <div class="coffee-feature-list">
                    <div class="coffee-feature-item">
                        <span class="coffee-feature-dot">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                        <span>Fast barcode &amp; 3D product checkout terminal</span>
                    </div>
                    <div class="coffee-feature-item">
                        <span class="coffee-feature-dot">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                        <span>Automated profit, expense &amp; daily register closing</span>
                    </div>
                    <div class="coffee-feature-item">
                        <span class="coffee-feature-dot">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                        <span>Secure staff accounts with 6-digit verification recovery</span>
                    </div>
                </div>
            </div>

            <!-- SCREEN 2: CREATE NEW ACCOUNT (SIGN UP) -->
            <div id="screen-signup" class="auth-screen <?= $activeView === 'signup' ? 'active' : '' ?>">
                <div class="screen-top-nav">
                    <button type="button" class="back-icon-btn" onclick="showAuthScreen('login')" aria-label="Back to log in">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <div>
                        <div class="fw-bold" style="font-size: 17px; line-height: 1.2; color: var(--coffee-dark);">Create a new account</div>
                        <div style="font-size: 12px; color: var(--coffee-muted);">Starts fresh — Admin adds products for your store.</div>
                    </div>
                </div>

                <form method="POST" action="login.php?tab=signup" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="signup">

                    <div class="mb-2">
                        <label for="signup_name" class="visually-hidden">Full name</label>
                        <input type="text" name="name" id="signup_name" class="coffee-input"
                               value="<?= e($nameValue) ?>" placeholder="Full name"
                               autocomplete="name" required>
                    </div>

                    <div class="mb-2">
                        <label for="signup_email" class="visually-hidden">Email address</label>
                        <input type="email" name="email" id="signup_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address"
                               autocomplete="email" required>
                    </div>

                    <div class="mb-2 pw-field-wrap">
                        <label for="signup_password" class="visually-hidden">New password</label>
                        <input type="password" name="password" id="signup_password" class="coffee-input"
                               placeholder="New password (8+ chars)" minlength="8" maxlength="72"
                               autocomplete="new-password" required>
                        <button type="button" class="pw-toggle-btn" onclick="togglePassword('signup_password', this)" aria-label="Show password">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </button>
                    </div>

                    <div class="mb-2 pw-field-wrap">
                        <label for="signup_confirm" class="visually-hidden">Confirm password</label>
                        <input type="password" name="confirm_password" id="signup_confirm" class="coffee-input"
                               placeholder="Confirm password" minlength="8" maxlength="72"
                               autocomplete="new-password" required>
                    </div>

                    <div class="mb-3">
                        <label for="signup_role" class="small fw-semibold d-block mb-1" style="color: var(--coffee-muted);">Account Type</label>
                        <select name="role" id="signup_role" class="coffee-input">
                            <option value="admin" selected>Store Admin (Add / Delete Products &amp; Categories)</option>
                            <option value="cashier">Sales Cashier (POS Terminal Only)</option>
                        </select>
                    </div>

                    <button type="submit" class="coffee-btn-create w-100 mb-3">Sign Up</button>

                    <div class="text-center">
                        <button type="button" class="coffee-link m-0" onclick="showAuthScreen('login')">
                            Already have an account? Log in
                        </button>
                    </div>
                </form>
            </div>

            <!-- SCREEN 3: TROUBLE LOGGING IN? (FORGOT PASSWORD) -->
            <div id="screen-forgot" class="auth-screen <?= $activeView === 'forgot' ? 'active' : '' ?>">
                <div class="screen-top-nav">
                    <button type="button" class="back-icon-btn" onclick="showAuthScreen('login')" aria-label="Back to log in">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <div class="fw-bold" style="font-size: 16px; color: var(--coffee-dark);">Find your account</div>
                </div>

                <div class="text-center mb-3">
                    <div class="ig-icon-circle">
                        <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    </div>
                    <h2 class="h6 fw-bold mb-1" style="color: var(--coffee-dark);">Trouble logging in?</h2>
                    <p class="small mb-0" style="color: var(--coffee-muted);">
                        Enter your email and we'll send you a 6-digit verification code to reset your password.
                    </p>
                </div>

                <form method="POST" action="login.php?tab=forgot" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="forgot">

                    <div class="mb-3">
                        <label for="forgot_email" class="visually-hidden">Email address</label>
                        <input type="email" name="email" id="forgot_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address"
                               autocomplete="email" required>
                    </div>

                    <button type="submit" class="coffee-btn-primary">Send verification code</button>
                </form>

                <div class="coffee-or-divider">or</div>

                <div class="text-center d-flex flex-column gap-2">
                    <button type="button" class="coffee-link m-0" onclick="showAuthScreen('verify')">
                        Already have a 6-digit code? Enter it here
                    </button>
                    <button type="button" class="coffee-link m-0" style="color: var(--coffee-muted);" onclick="showAuthScreen('signup')">
                        Create new account
                    </button>
                </div>
            </div>

            <!-- SCREEN 4: ENTER 6-DIGIT CONFIRMATION CODE (OTP) -->
            <div id="screen-verify" class="auth-screen <?= $activeView === 'verify' ? 'active' : '' ?>">
                <div class="screen-top-nav">
                    <button type="button" class="back-icon-btn" onclick="showAuthScreen('forgot')" aria-label="Back">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <div class="fw-bold" style="font-size: 16px; color: var(--coffee-dark);">Enter confirmation code</div>
                </div>

                <div class="text-center mb-3">
                    <div class="ig-icon-circle">
                        <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <p class="small mb-0" style="color: var(--coffee-muted);">
                        Enter the 6-digit code sent to <strong id="verifyEmailDisplay" style="color: var(--coffee-dark);"><?= e($emailValue ?: 'your email') ?></strong>
                    </p>
                </div>

                <form method="POST" action="login.php?tab=verify" id="verifyOtpForm" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="verify_code">
                    <input type="hidden" name="verification_code" id="verification_code_hidden" value="">

                    <div class="mb-2">
                        <label for="verify_email" class="visually-hidden">Email address</label>
                        <input type="email" name="email" id="verify_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address"
                               autocomplete="email" required oninput="document.getElementById('verifyEmailDisplay').textContent = this.value || 'your email';">
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold mb-1" style="color: var(--coffee-muted);">6-Digit Confirmation Code</div>
                        <div class="otp-boxes" id="otpBoxes">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 1">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 2">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 3">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 4">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 5">
                            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="\d" aria-label="Digit 6">
                        </div>
                    </div>

                    <div class="mb-2 pw-field-wrap">
                        <label for="verify_new_password" class="visually-hidden">New password</label>
                        <input type="password" name="new_password" id="verify_new_password" class="coffee-input"
                               placeholder="New password (8+ chars)" minlength="8" maxlength="72"
                               autocomplete="new-password" required>
                        <button type="button" class="pw-toggle-btn" onclick="togglePassword('verify_new_password', this)" aria-label="Show password">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </button>
                    </div>

                    <div class="mb-3">
                        <label for="verify_confirm_password" class="visually-hidden">Confirm new password</label>
                        <input type="password" name="confirm_password" id="verify_confirm_password" class="coffee-input"
                               placeholder="Confirm new password" minlength="8" maxlength="72"
                               autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="coffee-btn-primary mb-2">Confirm &amp; Reset Password</button>

                    <div class="text-center">
                        <button type="button" class="coffee-link m-0" onclick="showAuthScreen('forgot')">
                            Didn't receive a code? Resend code
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
function showAuthScreen(name) {
    document.querySelectorAll('.auth-screen').forEach(el => {
        el.classList.toggle('active', el.id === 'screen-' + name);
    });
}

function togglePassword(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const isPw = inp.type === 'password';
    inp.type = isPw ? 'text' : 'password';
    btn.setAttribute('aria-label', isPw ? 'Hide password' : 'Show password');
}

function fillDemo(email, pass) {
    showAuthScreen('login');
    document.getElementById('login_email').value = email;
    document.getElementById('login_password').value = pass;
}

const otpDigits = Array.from(document.querySelectorAll('#otpBoxes .otp-digit'));
const hiddenOtp = document.getElementById('verification_code_hidden');

function syncOtpHidden() {
    if (hiddenOtp) {
        hiddenOtp.value = otpDigits.map(d => d.value.trim()).join('');
    }
}

function autoFillOtp(code) {
    showAuthScreen('verify');
    const chars = String(code).replace(/\D/g, '').slice(0, 6).split('');
    otpDigits.forEach((box, i) => {
        box.value = chars[i] || '';
    });
    syncOtpHidden();
    document.getElementById('verify_new_password').focus();
}

otpDigits.forEach((box, idx) => {
    box.addEventListener('input', () => {
        const val = box.value.replace(/\D/g, '');
        if (val.length > 1) {
            autoFillOtp(val);
            return;
        }
        box.value = val;
        syncOtpHidden();
        if (val && idx < otpDigits.length - 1) {
            otpDigits[idx + 1].focus();
        }
    });

    box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !box.value && idx > 0) {
            otpDigits[idx - 1].focus();
        }
    });

    box.addEventListener('paste', (e) => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData).getData('text');
        autoFillOtp(pasted);
    });
});

document.getElementById('verifyOtpForm')?.addEventListener('submit', syncOtpHidden);

showAuthScreen(<?= json_encode($activeView) ?>);
</script>
</body>
</html>
