<?php
/**
 * Header Partial - ShopEase
 * HTML5 document head, meta tags, fonts, styles, and model-viewer loader.
 */
if (!defined('SHOPEASE_INIT')) {
    require_once __DIR__ . '/../config/config.php';
}

// Handle quick branch switching from sidebar pill before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['__action'] ?? '') === 'quick_switch_branch'
    && Auth::check()
    && Auth::isAdmin()
    && !empty($_POST['branch_id'])) {
    Csrf::verify();
    $targetBranchId = (int)$_POST['branch_id'];
    $targetBranch = Branch::getById($targetBranchId);
    if ($targetBranch && (int)($targetBranch['is_active'] ?? 0) === 1) {
        Branch::setCurrentBranchId($targetBranchId);
    }
    $redirectUri = $_SERVER['REQUEST_URI'] ?? url('pages/dashboard.php');
    header('Location: ' . $redirectUri);
    exit;
}

$pageTitle = $pageTitle ?? APP_NAME . ' - ' . APP_TAGLINE;
$currentUser = Auth::user();
$userTheme = $currentUser['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($userTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::getToken()) ?>">
    <link rel="manifest" href="<?= url('manifest.json') ?>">
    <meta name="theme-color" content="#1E1410">
    <title><?= e($pageTitle) ?></title>

    <!-- Instant Theme, Sidebar Rail State, PWA & Global Config Loader -->
    <script>
        (function() {
            const saved = localStorage.getItem('shopease_theme');
            if (saved) {
                document.documentElement.setAttribute('data-theme', saved);
            }
            if (localStorage.getItem('shopease_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
            window.BASE_URL = '<?= url('') ?>';
            window.SHOPEASE_BASE_URL = '<?= url('') ?>';
            window.SHOPEASE_CURRENCY = <?= json_encode(CURRENCY_SYMBOL, JSON_UNESCAPED_UNICODE) ?>;
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('<?= url('sw.js') ?>').catch(() => {});
            }
        })();
    </script>

    <!-- Google Fonts: Space Grotesk & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 Grid and Utilities Only -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css">

    <!-- Bootstrap Icons (Fallback icon set only) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Locked UI Design System (theme.css) -->
    <link rel="stylesheet" href="<?= asset('css/theme.css') ?>">

    <?php if (in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['pos.php', 'products.php', 'showroom.php'], true)): ?>
    <!-- Google <model-viewer> loaded only on 3D product pages -->
    <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js"></script>
    <?php endif; ?>

    <!-- Mobile Sidebar & Tactile Interaction Engine -->
    <script src="<?= asset('js/mobile-nav.js') ?>" defer></script>
    <script src="<?= asset('js/ui-interactions.js') ?>" defer></script>
</head>
<body>
<?php if (Auth::check()): ?>
<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="main-wrapper">
        <?php require_once __DIR__ . '/topbar.php'; ?>
        <main class="content-body">
<?php endif; ?>
