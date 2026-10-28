<?php
/**
 * 404 Not Found - ShopEase
 * Custom branded 404 error page matching the locked "violet-glass" UI system.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

http_response_code(404);
$pageTitle = 'Page Not Found (404) - ' . APP_NAME;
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
        .error-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
            padding: 24px;
            position: relative;
            overflow: hidden;
        }
        .error-blob {
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(109, 91, 240, 0.15) 0%, rgba(147, 51, 234, 0.04) 70%, transparent 100%);
            filter: blur(60px);
            pointer-events: none;
        }
        .error-card {
            max-width: 520px;
            width: 100%;
            text-align: center;
            padding: 48px 36px;
            position: relative;
            z-index: 10;
        }
        .error-code {
            font-size: clamp(80px, 12vw, 120px);
            line-height: 1;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>

<div class="error-wrapper">
    <div class="error-blob" style="top: -100px; right: -100px;"></div>
    <div class="error-blob" style="bottom: -100px; left: -100px;"></div>

    <div class="se-card se-card-lg error-card">
        <div class="error-code font-heading grad-text">404</div>
        <h1 class="h4 mb-2">Resource or Page Not Found</h1>
        <p class="text-muted mb-4" style="font-size: 14.5px;">
            The page, product model, or record you requested could not be located in the ShopEase system.
        </p>

        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if (Auth::check()): ?>
                <a href="<?= url(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php') ?>" class="btn-primary-grad px-4 py-2">
                    <span>Return to <?= Auth::isAdmin() ? 'Dashboard' : 'POS Terminal' ?></span>
                </a>
            <?php else: ?>
                <a href="<?= url('index.php') ?>" class="btn-primary-grad px-4 py-2">
                    <span>Return to Homepage</span>
                </a>
                <a href="<?= url('login.php') ?>" class="btn-ghost px-4 py-2">
                    <span>Sign In</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
