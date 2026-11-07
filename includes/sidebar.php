<?php
/**
 * Sidebar Partial - ShopEase
 * Modern dark glass sidebar with role-filtered navigation & user mini-card.
 */
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$user = Auth::user();
$isAdmin = Auth::isAdmin();
$initial = strtoupper(substr($user['name'] ?? 'U', 0, 1));
$userPhoto = $user['profile_photo'] ?? null;
if (empty($userPhoto) && $isAdmin && file_exists(ROOT_PATH . '/assets/images/admin_avatar.png')) {
    $userPhoto = 'assets/images/admin_avatar.png';
}
?>
<aside class="sidebar" id="appSidebar" aria-label="Main navigation">
    <div>
        <!-- Brand Header -->
        <a href="<?= url('index.php') ?>" class="sidebar-brand" title="ShopEase Home">
            <div class="sidebar-brand-logo-wrap">
                <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase" class="sidebar-brand-img">
                <span class="sidebar-brand-glow" aria-hidden="true"></span>
            </div>
            <div class="sidebar-brand-info">
                <span class="brand-text">ShopEase</span>
                <span class="sidebar-brand-sub">POS &bull; v2.4</span>
            </div>
        </a>

        <!-- Navigation Links -->
        <nav class="sidebar-nav" aria-label="Main navigation">
            <?php if ($isAdmin): ?>
            <span class="sidebar-section-label">OVERVIEW</span>
            <a href="<?= url('pages/dashboard.php') ?>" class="sidebar-item <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>"
               title="Dashboard" <?= ($currentPage === 'dashboard.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                <span><?= e(__('dashboard')) ?></span>
            </a>
            <?php endif; ?>

            <span class="sidebar-section-label">SALES</span>
            <a href="<?= url('pages/pos.php') ?>" class="sidebar-item <?= ($currentPage === 'pos.php') ? 'active' : '' ?>"
               title="POS Terminal" <?= ($currentPage === 'pos.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span><?= e(__('pos_terminal')) ?></span>
            </a>

            <a href="<?= url('pages/customers.php') ?>" class="sidebar-item <?= ($currentPage === 'customers.php') ? 'active' : '' ?>"
               title="Customers & Due" <?= ($currentPage === 'customers.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span><?= e(__('customers_due')) ?></span>
            </a>

            <a href="<?= url('pages/returns.php') ?>" class="sidebar-item <?= ($currentPage === 'returns.php') ? 'active' : '' ?>"
               title="Sales Returns" <?= ($currentPage === 'returns.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path></svg>
                <span><?= e(__('sales_returns')) ?></span>
            </a>

            <span class="sidebar-section-label">MANAGEMENT</span>
            <a href="<?= url('pages/products.php') ?>" class="sidebar-item <?= ($currentPage === 'products.php') ? 'active' : '' ?>"
               title="Products" <?= ($currentPage === 'products.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                <span><?= e(__('products_3d')) ?></span>
            </a>

            <a href="<?= url('pages/categories.php') ?>" class="sidebar-item <?= ($currentPage === 'categories.php') ? 'active' : '' ?>"
               title="Categories" <?= ($currentPage === 'categories.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                <span><?= e(__('categories')) ?></span>
            </a>

            <a href="<?= url('pages/barcode_labels.php') ?>" class="sidebar-item <?= ($currentPage === 'barcode_labels.php') ? 'active' : '' ?>"
               title="Barcode & QR Labels" <?= ($currentPage === 'barcode_labels.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                <span><?= e(__('barcode_qr')) ?></span>
            </a>

            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/purchases.php') ?>" class="sidebar-item <?= ($currentPage === 'purchases.php') ? 'active' : '' ?>"
               title="Purchase Stock-In" <?= ($currentPage === 'purchases.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                <span><?= e(__('purchase_in')) ?></span>
            </a>

            <a href="<?= url('pages/suppliers.php') ?>" class="sidebar-item <?= ($currentPage === 'suppliers.php') ? 'active' : '' ?>"
               title="Suppliers" <?= ($currentPage === 'suppliers.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span><?= e(__('suppliers')) ?></span>
            </a>
            <?php endif; ?>

            <span class="sidebar-section-label">FINANCE</span>
            <a href="<?= url('pages/sales.php') ?>" class="sidebar-item <?= ($currentPage === 'sales.php') ? 'active' : '' ?>"
               title="Sales & Invoices" <?= ($currentPage === 'sales.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span><?= e(__('sales_invoices')) ?></span>
            </a>

            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/profit_loss.php') ?>" class="sidebar-item <?= ($currentPage === 'profit_loss.php') ? 'active' : '' ?>"
               title="Profit & Loss" <?= ($currentPage === 'profit_loss.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <span><?= e(__('profit_loss')) ?></span>
            </a>

            <a href="<?= url('pages/forecast.php') ?>" class="sidebar-item <?= ($currentPage === 'forecast.php') ? 'active' : '' ?>"
               title="AI Sales Forecasting" <?= ($currentPage === 'forecast.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                <span><?= e(__('ai_forecast')) ?></span>
            </a>

            <a href="<?= url('pages/expenses.php') ?>" class="sidebar-item <?= ($currentPage === 'expenses.php') ? 'active' : '' ?>"
               title="Expenses" <?= ($currentPage === 'expenses.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?= e(__('expenses')) ?></span>
            </a>

            <a href="<?= url('pages/daily_closing.php') ?>" class="sidebar-item <?= ($currentPage === 'daily_closing.php') ? 'active' : '' ?>"
               title="Daily Closing" <?= ($currentPage === 'daily_closing.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <span><?= e(__('daily_closing')) ?></span>
            </a>
            <?php endif; ?>

            <span class="sidebar-section-label">EXPLORE</span>
            <a href="<?= url('pages/showroom.php') ?>" class="sidebar-item <?= ($currentPage === 'showroom.php') ? 'active' : '' ?>"
               title="3D Showroom" <?= ($currentPage === 'showroom.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2-1M4 7l2 1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5"></path></svg>
                <span><?= e(__('showroom_3d')) ?></span>
            </a>

            <span class="sidebar-section-label">ACCOUNT &amp; SYSTEM</span>
            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/branches.php') ?>" class="sidebar-item <?= ($currentPage === 'branches.php') ? 'active' : '' ?>"
               title="Multi-Branch" <?= ($currentPage === 'branches.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span><?= e(__('branches')) ?></span>
            </a>

            <a href="<?= url('pages/audit_logs.php') ?>" class="sidebar-item <?= ($currentPage === 'audit_logs.php') ? 'active' : '' ?>"
               title="Audit Log" <?= ($currentPage === 'audit_logs.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span><?= e(__('audit_log')) ?></span>
            </a>

            <a href="<?= url('pages/backups.php') ?>" class="sidebar-item <?= ($currentPage === 'backups.php') ? 'active' : '' ?>"
               title="Cloud Backup" <?= ($currentPage === 'backups.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                <span><?= e(__('cloud_backup')) ?></span>
            </a>
            <?php endif; ?>

            <a href="<?= url('pages/profile.php') ?>" class="sidebar-item <?= ($currentPage === 'profile.php') ? 'active' : '' ?>"
               title="Profile & Settings" <?= ($currentPage === 'profile.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span><?= e(__('profile_settings')) ?></span>
            </a>
        </nav>
    </div>

    <!-- Pinned User Mini-Card -->
    <div class="sidebar-user-card">
        <a href="<?= url('pages/profile.php') ?>" class="d-flex align-items-center gap-2 flex-grow-1 text-decoration-none" style="color: inherit; min-width: 0;" title="View your profile">
            <div class="sidebar-avatar-wrap">
                <?php if (!empty($userPhoto)): ?>
                    <img src="<?= asset(e($userPhoto)) ?>" alt="<?= e($user['name'] ?? 'User') ?>" class="sidebar-avatar-img">
                <?php else: ?>
                    <div class="avatar-circle"><?= e($initial) ?></div>
                <?php endif; ?>
                <span class="avatar-status-dot" aria-hidden="true" title="Online"></span>
            </div>
            <div class="user-info-text flex-grow-1 text-truncate">
                <div class="user-name text-truncate"><?= e($user['name'] ?? 'User') ?></div>
                <div class="user-role-line">
                    <?php if ($isAdmin): ?>
                        <span class="user-role-badge admin">
                            <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd"></path>
                            </svg>
                            Admin
                        </span>
                    <?php else: ?>
                        <span class="user-role-badge cashier"><?= e(ucfirst($user['role'] ?? 'Cashier')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <!-- F.8: Logout via CSRF-protected POST form -->
        <form method="POST" action="<?= url('logout.php') ?>" style="margin:0;">
            <?= Csrf::field() ?>
            <button type="submit" class="sidebar-logout-btn" title="Sign out" aria-label="Sign out">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </button>
        </form>
    </div>
</aside>
