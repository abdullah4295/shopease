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
$savedGoogleUser = Auth::getSavedGoogleDeviceUser();
$googleLinkEmail = trim((string)($_GET['google_link_email'] ?? ''));
$googlePrefillEmail = trim((string)($_GET['google_email'] ?? $googleLinkEmail));
$googlePrefillName = trim((string)($_GET['google_name'] ?? ''));
$openGoogleModal = !empty($_GET['google_modal']) || $googleLinkEmail !== '';

if (!empty($_GET['csrf_expired'])) {
    $error = 'Your session expired. Please try again.';
} elseif (!empty($_GET['google_error'])) {
    $error = (string)$_GET['google_error'];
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
        $linkRes = str_contains($emailValue, '@') ? User::createPasswordReset($emailValue) : ['reset_url' => null];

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
            --orbit-glow-1: rgba(99, 102, 241, 0.16);
            --orbit-glow-2: rgba(168, 85, 247, 0.14);
        }
        :root[data-theme="dark"] {
            --coffee-dark: #FBF4EE;
            --coffee-roast: #EAD9CB;
            --coffee-mocha: #D8A474;
            --coffee-caramel: #C78C56;
            --cream-bg: #120B08;
            --cream-card: rgba(30, 20, 15, 0.88);
            --cream-soft: rgba(245, 230, 216, 0.07);
            --cream-border: rgba(212, 163, 115, 0.20);
            --coffee-muted: #BCA594;
        }
        body {
            background: radial-gradient(circle at 18% 15%, var(--orbit-glow-1), transparent 42%),
                        radial-gradient(circle at 82% 85%, var(--orbit-glow-2), transparent 44%),
                        linear-gradient(145deg, #FDF8F2 0%, #F2E6D8 100%);
            min-height: 100vh;
            margin: 0;
            color: var(--coffee-dark);
            transition: background-color 0.35s ease, color 0.25s ease;
        }
        [data-theme="dark"] body {
            background: radial-gradient(circle at 18% 15%, rgba(166, 108, 62, 0.24), transparent 44%),
                        radial-gradient(circle at 82% 85%, rgba(111, 68, 42, 0.28), transparent 46%),
                        radial-gradient(circle at 50% 50%, rgba(212, 163, 115, 0.08), transparent 55%),
                        #120B08;
        }
        [data-theme="dark"] .coffee-brand-logo-wrap {
            background: linear-gradient(135deg, #B88658 0%, #7C4D2F 55%, #4A2B19 100%);
            box-shadow: 0 10px 26px rgba(166, 108, 62, 0.40);
        }
        [data-theme="dark"] .brand-badge-orbit::before {
            border-color: rgba(212, 163, 115, 0.48);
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
        /* Top Brand Block with Orbit Emblem */
        .coffee-brand-top {
            text-align: center;
            margin-bottom: 20px;
        }
        .coffee-brand-row {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 10px;
            cursor: pointer;
            user-select: none;
        }
        .coffee-brand-logo-wrap {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            padding: 2px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #06b6d4 100%);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.35);
            flex-shrink: 0;
        }
        .coffee-brand-logo {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            border-radius: 14px;
            object-fit: cover;
            display: block;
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

        /* Main Cream & Coffee / Dark Glass Auth Card */
        .coffee-auth-card {
            position: relative;
            background: var(--cream-card);
            border-radius: 20px;
            box-shadow: 0 14px 40px rgba(42, 29, 23, 0.11);
            border: 1px solid var(--cream-border);
            padding: 20px 24px 22px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }
        [data-theme="dark"] .coffee-auth-card {
            background: linear-gradient(155deg, rgba(38, 25, 19, 0.88) 0%, rgba(22, 14, 10, 0.84) 100%);
            border-color: rgba(212, 163, 115, 0.22);
            box-shadow: inset 0 1px 0 rgba(255, 240, 224, 0.14), 0 24px 60px rgba(8, 4, 2, 0.62);
        }
        .auth-card-meta {
            min-height: 36px;
            display: flex;
            align-items: center;
            margin-bottom: 14px;
            padding-right: 48px;
        }
        .auth-card-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--coffee-muted);
        }
        .auth-card-badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 8px rgba(16, 185, 129, 0.65);
        }
        .auth-theme-toggle {
            position: absolute;
            top: 16px;
            right: 16px;
            width: 38px;
            height: 38px;
            border-radius: 999px;
            border: 1px solid var(--cream-border);
            background: rgba(255, 255, 255, 0.88);
            color: #d97706;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 3;
            box-shadow: 0 4px 12px rgba(42, 29, 23, 0.08);
        }
        [data-theme="dark"] .auth-theme-toggle {
            border-color: rgba(212, 163, 115, 0.26);
            background: rgba(245, 230, 216, 0.08);
            color: #F5C26B;
            box-shadow: inset 0 1px 0 rgba(255, 244, 232, 0.18);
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
            border-radius: 12px;
            border: 1.5px solid var(--cream-border);
            background: #FFFFFF;
            color: var(--coffee-dark);
            font-size: 14.5px;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }
        .coffee-input::placeholder {
            color: #A59080;
        }
        .coffee-input:focus {
            border-color: var(--coffee-caramel);
            box-shadow: 0 0 0 3px rgba(184, 134, 88, 0.18);
        }
        [data-theme="dark"] .coffee-input {
            background: rgba(18, 11, 8, 0.72);
            border-color: rgba(212, 163, 115, 0.20);
            color: #FBF4EE;
        }
        [data-theme="dark"] .coffee-input::placeholder {
            color: #9A8271;
        }
        [data-theme="dark"] .coffee-input:focus {
            background: rgba(24, 15, 11, 0.90);
            border-color: rgba(212, 163, 115, 0.72);
            box-shadow: 0 0 0 3px rgba(184, 134, 88, 0.24);
        }
        [data-theme="dark"] .coffee-input option {
            background: #1C120D;
            color: #FBF4EE;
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
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
        }
        .pw-toggle-btn:hover {
            color: var(--coffee-dark);
        }

        /* Primary Pill Button (Log In / Send Code / Confirm) */
        .coffee-btn-primary {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, #4A3228 0%, #2A1D17 100%);
            color: #FFFDF9;
            font-size: 15.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.24), 0 8px 20px rgba(42, 29, 23, 0.24);
        }
        .coffee-btn-primary:hover {
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.34), 0 12px 26px rgba(42, 29, 23, 0.32);
            transform: translateY(-2px);
        }
        [data-theme="dark"] .coffee-btn-primary {
            background: linear-gradient(135deg, #8C5A37 0%, #5E3922 55%, #3E2415 100%);
            color: #FFFDF9;
            box-shadow: inset 0 1px 0 rgba(255, 240, 224, 0.30), 0 10px 26px rgba(12, 6, 3, 0.55);
        }
        [data-theme="dark"] .coffee-btn-primary:hover {
            box-shadow: inset 0 1px 0 rgba(255, 240, 224, 0.40), 0 12px 30px rgba(166, 108, 62, 0.42);
        }

        /* Secondary Caramel/Latte Pill Button (Create new account / Sign Up) */
        .coffee-btn-create {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 26px;
            height: 46px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #B88658 0%, #8C5E3C 100%);
            color: #FFFDF9;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 6px 16px rgba(140, 94, 60, 0.24);
        }
        .coffee-btn-create:hover {
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.32), 0 10px 22px rgba(140, 94, 60, 0.34);
            transform: translateY(-2px);
        }

        .google-setup-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(42, 29, 23, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 1090;
        }
        .google-setup-backdrop.open {
            display: flex;
        }
        .google-setup-card {
            width: 100%;
            max-width: 420px;
            background: var(--cream-card);
            border: 1px solid var(--cream-border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 18px 44px rgba(42, 29, 23, 0.22);
        }
        .google-uri-box {
            background: var(--cream-soft);
            border: 1px solid var(--cream-border);
            border-radius: 8px;
            padding: 8px 10px;
            font-family: ui-monospace, monospace;
            font-size: 12px;
            color: var(--coffee-dark);
            word-break: break-all;
        }
        .google-account-chip {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid var(--cream-border);
            background: #FFFFFF;
            color: var(--coffee-dark);
            text-align: left;
            cursor: pointer;
            transition: background 150ms ease, border-color 150ms ease;
        }
        .google-account-chip:hover {
            background: var(--cream-soft);
            border-color: var(--coffee-caramel);
        }
        .google-avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4285F4, #34A853);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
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
        }
        .demo-chip:hover {
            border-color: var(--coffee-caramel);
            background: #EFE0CE;
            color: var(--coffee-dark);
        }
        [data-theme="dark"] .demo-chip:hover {
            background: rgba(184, 134, 88, 0.24);
            border-color: rgba(212, 163, 115, 0.48);
            color: #FFFDF9;
        }
        [data-theme="dark"] .google-setup-card {
            background: #1C120E;
            border-color: rgba(212, 163, 115, 0.22);
        }
        [data-theme="dark"] .google-account-chip,
        [data-theme="dark"] .dev-otp-pill {
            background: rgba(245, 230, 216, 0.06);
        }
        [data-theme="dark"] .google-account-chip:hover {
            background: rgba(184, 134, 88, 0.20);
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
    <script src="<?= asset('js/ui-interactions.js') ?>" defer></script>
</head>
<body>

<div class="coffee-auth-shell">
    <div class="coffee-auth-wrap">

        <!-- 2nd Pic Content: Brand Logo & Tagline ABOVE Login -->
        <div class="coffee-brand-top">
            <div class="coffee-brand-row" role="button" tabindex="0" aria-label="ShopEase Logo">
                <div class="coffee-brand-logo-wrap brand-badge-orbit">
                    <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase" class="coffee-brand-logo">
                </div>
                <h1 class="coffee-brand-title">ShopEase</h1>
            </div>
            <p class="coffee-brand-tagline">
                Run your store smarter with real-time 3D POS, inventory tracking, and daily closing reports.
            </p>
        </div>

        <!-- Main Cream & Coffee Auth Card -->
        <div class="coffee-auth-card">
            <div class="auth-card-meta">
                <span class="auth-card-badge">
                    <span class="auth-card-badge-dot" aria-hidden="true"></span>
                    <span>ShopEase Auth</span>
                </span>
            </div>
            <button type="button" class="auth-theme-toggle" id="authThemeToggle" title="Toggle Dark/Light Mode" aria-label="Toggle Theme" onclick="toggleAuthTheme()">
                <svg id="authThemeIconMoon" width="17" height="17" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 .278a.77.77 0 0 1 .08.858 7.2 7.2 0 0 0-.878 3.46c0 4.021 3.278 7.277 7.318 7.277q.792-.001 1.533-.16a.79.79 0 0 1 .81.316.73.73 0 0 1-.031.893A8.35 8.35 0 0 1 8.344 16C3.734 16 0 12.286 0 7.71 0 4.266 2.114 1.312 5.124.06A.75.75 0 0 1 6 .278"/><path d="M10.794 3.148a.217.217 0 0 1 .412 0l.387 1.162c.173.518.579.924 1.097 1.097l1.162.387a.217.217 0 0 1 0 .412l-1.162.387a1.73 1.73 0 0 0-1.097 1.097l-.387 1.162a.217.217 0 0 1-.412 0l-.387-1.162A1.73 1.73 0 0 0 9.31 6.593l-1.162-.387a.217.217 0 0 1 0-.412l1.162-.387a1.73 1.73 0 0 0 1.097-1.097z"/></svg>
                <svg id="authThemeIconSun" width="17" height="17" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="display:none;"><path d="M8 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M8 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 0m0 13a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 13m8-5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2a.5.5 0 0 1 .5.5M3 8a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2A.5.5 0 0 1 3 8m10.657-5.657a.5.5 0 0 1 0 .707l-1.414 1.415a.5.5 0 1 1-.707-.708l1.414-1.414a.5.5 0 0 1 .707 0m-9.193 9.193a.5.5 0 0 1 0 .707L3.05 13.657a.5.5 0 0 1-.707-.707l1.414-1.414a.5.5 0 0 1 .707 0m9.193 2.121a.5.5 0 0 1-.707 0l-1.414-1.414a.5.5 0 0 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .707M4.464 4.465a.5.5 0 0 1-.707 0L2.343 3.05a.5.5 0 1 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .708"/></svg>
            </button>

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
                        <label for="login_email" class="visually-hidden">Email address or phone number</label>
                        <input type="text" name="email" id="login_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address or phone number"
                               autocomplete="username" required>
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

                <div class="coffee-or-divider">OR CONTINUE WITH</div>

                <div class="text-center d-flex flex-column align-items-center gap-2">
                    <button type="button" class="btn-orbit-google coffee-btn-google mt-1" id="googleLoginBtn" onclick="startGoogleSignIn()">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.7-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

                    <button type="button" class="coffee-btn-create w-100 mt-1" onclick="showAuthScreen('signup')">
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
                        <label for="signup_email" class="visually-hidden">Email address or phone number</label>
                        <input type="text" name="email" id="signup_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address or phone number"
                               autocomplete="username" required>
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

                    <button type="submit" class="coffee-btn-create w-100 mb-2">Sign Up</button>

                    <div class="coffee-or-divider my-2">OR CONTINUE WITH</div>

                    <button type="button" class="btn-orbit-google coffee-btn-google mb-3" id="googleSignupBtn" onclick="startGoogleSignIn()">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.7-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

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
                        Enter your email address or phone number and we'll send you a 6-digit verification code to reset your password.
                    </p>
                </div>

                <form method="POST" action="login.php?tab=forgot" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="forgot">

                    <div class="mb-3">
                        <label for="forgot_email" class="visually-hidden">Email address or phone number</label>
                        <input type="text" name="email" id="forgot_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address or phone number"
                               autocomplete="username" required>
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
                        Enter the 6-digit code sent to <strong id="verifyEmailDisplay" style="color: var(--coffee-dark);"><?= e($emailValue ?: 'your email or phone') ?></strong>
                    </p>
                </div>

                <form method="POST" action="login.php?tab=verify" id="verifyOtpForm" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="auth_action" value="verify_code">
                    <input type="hidden" name="verification_code" id="verification_code_hidden" value="">

                    <div class="mb-2">
                        <label for="verify_email" class="visually-hidden">Email address or phone number</label>
                        <input type="text" name="email" id="verify_email" class="coffee-input"
                               value="<?= e($emailValue) ?>" placeholder="Email address or phone number"
                               autocomplete="username" required oninput="document.getElementById('verifyEmailDisplay').textContent = this.value || 'your email or phone';">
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

<!-- Hidden POST Form for Google Identity Services credential / access_token submission -->
<form method="POST" action="google_auth.php" id="googleCredentialForm" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="credential" id="googleCredentialInput" value="">
    <input type="hidden" name="access_token" id="googleAccessTokenInput" value="">
    <input type="hidden" name="role" id="googleRoleInput" value="admin">
</form>

<!-- Continue with Google Dialog (works seamlessly via GIS/OAuth when keys set, or 1-tap/email account chooser) -->
<div id="googleSignInModal" class="google-setup-backdrop <?= $openGoogleModal ? 'open' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="googleSignInTitle" onclick="if (event.target === this) closeGoogleSignInModal()">
    <div class="google-setup-card">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-2">
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.48 1.16-4.22 1.16-3.25 0-6-2.19-6.98-5.14H1.01v3.14C3.05 21.2 7.24 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.02 14.01c-.25-.73-.39-1.52-.39-2.33s.14-1.6.39-2.33V6.21H1.01C.37 7.49 0 8.94 0 11.68s.37 4.19 1.01 5.47l4.01-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.62 4.67 1.83l3.5-3.5C18.07 1.19 15.3 0 12 0 7.24 0 3.05 2.8 1.01 6.21l4.01 3.14C6 6.94 8.75 4.75 12 4.75z"/>
                </svg>
                <h3 class="h6 fw-bold mb-0" id="googleSignInTitle" style="color: var(--coffee-dark);">Sign in with Google</h3>
            </div>
            <button type="button" class="back-icon-btn" style="width:28px;height:28px;" onclick="closeGoogleSignInModal()" aria-label="Close">&#x2715;</button>
        </div>
        <p class="small mb-3" style="color: var(--coffee-muted);">Continue to <strong>ShopEase</strong> using your Google account.</p>

        <?php if ($openGoogleModal && $error): ?>
            <div class="se-alert danger mb-3"><?= e($error) ?></div>
        <?php endif; ?>

        <div id="gisButtonHost" class="mb-2"></div>

        <?php if ($savedGoogleUser && $googleLinkEmail === ''): ?>
            <form method="POST" action="google_auth.php" class="mb-2">
                <?= Csrf::field() ?>
                <input type="hidden" name="auth_mode" value="quick_google">
                <input type="hidden" name="use_saved_device" value="1">
                <button type="submit" class="google-account-chip">
                    <span class="google-avatar-circle"><?= e(strtoupper(substr((string)$savedGoogleUser['name'], 0, 1))) ?></span>
                    <span class="flex-grow-1" style="min-width:0;">
                        <span class="d-block fw-bold text-truncate" style="font-size:14px;">Continue as <?= e($savedGoogleUser['name']) ?></span>
                        <span class="d-block text-truncate" style="font-size:12px; color: var(--coffee-muted);"><?= e($savedGoogleUser['email']) ?></span>
                    </span>
                </button>
            </form>

            <button type="button" class="coffee-link mt-1 mb-2" style="font-size:12.5px;" onclick="document.getElementById('quickGoogleForm').style.display='block'; this.style.display='none'; document.getElementById('quick_google_email')?.focus();">
                Use another Google account
            </button>
        <?php endif; ?>

        <form method="POST" action="google_auth.php" id="quickGoogleForm" autocomplete="on" style="<?= ($savedGoogleUser && $googleLinkEmail === '' && empty($_GET['google_modal'])) ? 'display:none;' : '' ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="auth_mode" value="quick_google">

            <?php if ($googleLinkEmail !== ''): ?>
                <div class="mb-2">
                    <label for="quick_google_email" class="small fw-semibold d-block mb-1" style="color: var(--coffee-roast);">Google Email</label>
                    <input type="email" name="email" id="quick_google_email" class="coffee-input" value="<?= e($googleLinkEmail) ?>" readonly>
                </div>
                <div class="mb-3 pw-field-wrap">
                    <label for="quick_google_link_pw" class="small fw-semibold d-block mb-1" style="color: var(--coffee-roast);">Verify Account Password (one time)</label>
                    <input type="password" name="link_password" id="quick_google_link_pw" class="coffee-input" placeholder="Enter your ShopEase password" required autofocus>
                </div>
                <button type="submit" class="coffee-btn-primary" style="height:42px;font-size:14px;">Verify &amp; Continue with Google</button>
            <?php else: ?>
                <div class="mb-2">
                    <label for="quick_google_email" class="visually-hidden">Google email</label>
                    <input type="email" name="email" id="quick_google_email" class="coffee-input"
                           value="<?= e($googlePrefillEmail) ?>" placeholder="Tap to select your Google email"
                           autocomplete="email" inputmode="email" required>
                </div>
                <div class="mb-2">
                    <label for="quick_google_name" class="visually-hidden">Your name (optional)</label>
                    <input type="text" name="name" id="quick_google_name" class="coffee-input"
                           value="<?= e($googlePrefillName) ?>" placeholder="Your Name (optional)"
                           autocomplete="name">
                </div>
                <div class="mb-3">
                    <label for="quick_google_role" class="small fw-semibold d-block mb-1" style="color: var(--coffee-muted);">Account Type</label>
                    <select name="role" id="quick_google_role" class="coffee-input">
                        <option value="admin" selected>Store Admin (Add / Delete Products &amp; Categories)</option>
                        <option value="cashier">Sales Cashier (POS Terminal Only)</option>
                    </select>
                </div>
                <button type="submit" class="coffee-btn-primary" style="height:42px;font-size:14px;">Continue with Google</button>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if (GOOGLE_CLIENT_ID !== ''): ?>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<?php endif; ?>

<script>
const GOOGLE_CLIENT_ID = <?= json_encode(GOOGLE_CLIENT_ID) ?>;
const HAS_GOOGLE_SECRET = <?= json_encode(GOOGLE_CLIENT_SECRET !== '') ?>;

function closeGoogleSignInModal() {
    document.getElementById('googleSignInModal')?.classList.remove('open');
}

function syncAuthThemeIcons(theme) {
    const moon = document.getElementById('authThemeIconMoon');
    const sun = document.getElementById('authThemeIconSun');
    if (!moon || !sun) return;
    const isDark = theme === 'dark';
    moon.style.display = isDark ? 'none' : 'inline-block';
    sun.style.display = isDark ? 'inline-block' : 'none';
}

function toggleAuthTheme() {
    const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('shopease_theme', next);
    syncAuthThemeIcons(next);
}

syncAuthThemeIcons(document.documentElement.getAttribute('data-theme') || 'light');

function handleGoogleCredentialResponse(response) {
    if (!response || !response.credential) return;
    const roleSelect = document.getElementById('signup_role');
    document.getElementById('googleCredentialInput').value = response.credential;
    document.getElementById('googleAccessTokenInput').value = '';
    document.getElementById('googleRoleInput').value = roleSelect ? roleSelect.value : 'admin';
    document.getElementById('googleCredentialForm').submit();
}

function startGoogleSignIn() {
    const roleSelect = document.getElementById('signup_role');
    const roleVal = roleSelect ? roleSelect.value : 'admin';

    if (GOOGLE_CLIENT_ID && HAS_GOOGLE_SECRET) {
        window.location.href = 'google_login.php?role=' + encodeURIComponent(roleVal);
        return;
    }

    if (!GOOGLE_CLIENT_ID) {
        document.getElementById('googleSignInModal')?.classList.add('open');
        setTimeout(() => {
            const pwInput = document.getElementById('quick_google_link_pw');
            const emailInput = document.getElementById('quick_google_email');
            if (pwInput) pwInput.focus();
            else if (emailInput && emailInput.offsetParent !== null) emailInput.focus();
        }, 60);
        return;
    }

    // Native Google Account Chooser popup (lists all Google accounts on the device)
    if (window.google && google.accounts && google.accounts.oauth2) {
        const tokenClient = google.accounts.oauth2.initTokenClient({
            client_id: GOOGLE_CLIENT_ID,
            scope: 'openid email profile',
            prompt: 'select_account',
            callback: (tokenResponse) => {
                if (tokenResponse && tokenResponse.access_token) {
                    document.getElementById('googleCredentialInput').value = '';
                    document.getElementById('googleAccessTokenInput').value = tokenResponse.access_token;
                    document.getElementById('googleRoleInput').value = roleVal;
                    document.getElementById('googleCredentialForm').submit();
                }
            }
        });
        tokenClient.requestAccessToken();
        return;
    }

    if (HAS_GOOGLE_SECRET) {
        window.location.href = 'google_auth.php?action=redirect&role=' + encodeURIComponent(roleVal);
        return;
    }

    if (window.google && google.accounts && google.accounts.id) {
        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: handleGoogleCredentialResponse,
            ux_mode: 'popup'
        });
        google.accounts.id.prompt((notification) => {
            if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
                const host = document.getElementById('gisButtonHost');
                if (host) {
                    host.innerHTML = '';
                    google.accounts.id.renderButton(host, { theme: 'outline', size: 'large', width: 360 });
                    document.getElementById('googleSignInModal')?.classList.add('open');
                }
            }
        });
    } else {
        document.getElementById('googleSignInModal')?.classList.add('open');
    }
}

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
