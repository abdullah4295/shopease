<?php
/**
 * ShopEase - Locked UI Landing Page (v3 "violet-glass")
 * Portfolio-quality landing page matching Section 13 approved mockup.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

// Route authenticated users to appropriate workspace
if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

$pageTitle = 'ShopEase - 3D Shop Inventory & Sales Management';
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
        .glass-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 16px 0;
        }
        .hero-section {
            min-height: 100vh;
            padding-top: 120px;
            padding-bottom: 60px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            background: var(--bg);
        }
        .hero-blob {
            position: absolute;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(109, 91, 240, 0.16) 0%, rgba(147, 51, 234, 0.04) 70%, transparent 100%);
            filter: blur(70px);
            pointer-events: none;
            z-index: 1;
        }
        .hero-headline {
            font-size: clamp(38px, 5.2vw, 54px);
            line-height: 1.08;
            letter-spacing: -0.03em;
        }
        .hero-3d-card {
            width: 100%;
            max-width: 360px;
            height: 400px;
            border-radius: 28px;
            background: var(--primary-grad);
            position: relative;
            box-shadow: var(--shadow-cta);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: visible;
        }
        .glass-overlay-card {
            position: absolute;
            bottom: -24px;
            left: -20px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: var(--radius-card);
            padding: 14px 18px;
            box-shadow: 0 12px 30px rgba(20, 19, 31, 0.12);
            min-width: 220px;
            z-index: 10;
        }
        [data-theme="dark"] .glass-overlay-card {
            background: rgba(30, 20, 16, 0.90);
            border-color: var(--border);
        }
        .nav-brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            object-fit: cover;
            object-position: center 20%;
            background: #f4efe6;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(20, 19, 31, 0.12);
        }
        .icon-chip {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 14px;
        }
    </style>
</head>
<body>

<!-- Glass Navbar -->
<header class="glass-nav">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-decoration-none" style="color: var(--ink);">
            <img src="<?= asset('images/shopease-mark.png') ?>" alt="" class="nav-brand-mark" width="38" height="38">
            <span style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 18px;">ShopEase</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="<?= url('login.php') ?>" class="btn-ghost" style="padding: 8px 18px; font-size: 13.5px;">Sign In</a>
            <a href="<?= url('signup.php') ?>" class="btn-primary-grad" style="padding: 8px 18px; font-size: 13.5px;">
                <span>Start Free</span>
            </a>
        </div>
    </div>
</header>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-blob" style="top: -120px; right: -100px;"></div>
    <div class="hero-blob" style="bottom: -150px; left: -100px;"></div>

    <div class="container position-relative" style="z-index: 5;">
        <div class="row align-items-center gy-5">
            <!-- Left Hero Content -->
            <div class="col-lg-7">
                <div class="eyebrow-pill" style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: #FFFFFF; border: 1px solid var(--border); border-radius: var(--radius-pill); font-size: 13px; font-weight: 600; margin-bottom: 24px; box-shadow: var(--shadow-card);">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block;"></span>
                    <span>Live POS & 3D Inventory System v3.0</span>
                </div>

                <h1 class="hero-headline mb-3">
                    Experience your shop inventory come <span class="grad-text">alive.</span>
                </h1>

                <p class="text-muted mb-4" style="max-width: 440px; font-size: 16px; line-height: 1.6;">
                    Ultra-fast POS retail billing, intelligent hold-bills, atomic inventory locks, and interactive 3D product previews with native Augmented Reality.
                </p>

                <div class="d-flex gap-3 flex-wrap mb-5">
                    <a href="<?= url('login.php') ?>" class="btn-primary-grad px-4 py-2" style="font-size: 15px;">
                        <span>Sign in to System</span>
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                    <a href="<?= url('signup.php') ?>" class="btn-ghost px-4 py-2" style="font-size: 15px;">
                        <span>Cashier Signup</span>
                    </a>
                </div>

                <!-- 3-Stat Metric Row -->
                <div class="row g-4 pt-2 border-top" style="max-width: 520px; border-color: var(--border) !important;">
                    <div class="col-4">
                        <div class="font-heading" style="font-size: 26px; color: var(--ink);">0.3s</div>
                        <div class="text-muted" style="font-size: 12px; font-weight: 500;">POS Checkout</div>
                    </div>
                    <div class="col-4">
                        <div class="font-heading" style="font-size: 26px; color: var(--ink);">100%</div>
                        <div class="text-muted" style="font-size: 12px; font-weight: 500;">ACID Locks</div>
                    </div>
                    <div class="col-4">
                        <div class="font-heading" style="font-size: 26px; color: var(--ink);">3D / AR</div>
                        <div class="text-muted" style="font-size: 12px; font-weight: 500;">WebXR Ready</div>
                    </div>
                </div>
            </div>

            <!-- Right Hero 3D Visual -->
            <div class="col-lg-5 d-flex justify-content-center">
                <div class="hero-3d-card" id="hero3dContainer">
                    <div id="hero3dFallback" style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; color: white;">
                        <svg style="width: 90px; height: 90px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </div>

                    <!-- Overlapping Glass Card -->
                    <div class="glass-overlay-card">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block;"></span>
                            <span style="font-size: 12px; font-weight: 700; color: var(--ink);">Live sync</span>
                        </div>
                        <div style="font-size: 11px; color: var(--muted);">Real-time stock & transactions</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3-Up Feature Grid -->
        <div class="row g-4 mt-5 pt-4">
            <div class="col-md-4">
                <div class="se-card p-4 h-100">
                    <div class="icon-chip" style="background: rgba(109, 91, 240, 0.12); color: var(--primary);">✦</div>
                    <h3 class="h6 mb-2">Interactive 3D Showroom</h3>
                    <p class="text-muted mb-0" style="font-size: 13.5px;">Rotate, zoom, and inspect products in real-time 3D with Google &lt;model-viewer&gt; and instant mobile AR.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="se-card p-4 h-100">
                    <div class="icon-chip" style="background: var(--success-bg); color: var(--success);">⚡</div>
                    <h3 class="h6 mb-2">High-Velocity POS Terminal</h3>
                    <p class="text-muted mb-0" style="font-size: 13.5px;">F8 bill hold/resume, live debounced search, keyboard shortcuts, and dual 80mm thermal / A4 receipts.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="se-card p-4 h-100">
                    <div class="icon-chip" style="background: var(--warning-bg); color: var(--warning);">🛡️</div>
                    <h3 class="h6 mb-2">Atomic Financial Auditing</h3>
                    <p class="text-muted mb-0" style="font-size: 13.5px;">COGS computation, operational expense tracking, daily drawer reconciliations, and Chart.js analytics.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Defer Three.js and Hero Scene Script (Isolated from CRUD pages) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" defer></script>
<script src="<?= asset('js/hero_3d.js') ?>" defer></script>

</body>
</html>
