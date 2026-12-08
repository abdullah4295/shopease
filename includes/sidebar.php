<?php
/**
 * Sidebar Partial - ShopEase
 * Luxury Frosted-Glass (215px / 68px) & Animated Executive Sidebar with ShopEase emblem,
 * 30px frosted branch pill, staggered cascade nav, tabular counters, and glass dock.
 */
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$currentAction = (string)($_GET['action'] ?? '');
$user = Auth::user();
$isAdmin = Auth::isAdmin();
$initial = strtoupper(substr($user['name'] ?? 'U', 0, 1));
$userPhoto = $user['profile_photo'] ?? null;
if (empty($userPhoto) && $isAdmin && file_exists(ROOT_PATH . '/assets/images/admin_avatar.png')) {
    $userPhoto = 'assets/images/admin_avatar.png';
}

$activeBranches = Branch::getActive();
$currentBranchId = Branch::getCurrentBranchId();
$currentBranch = ['id' => 1, 'name' => 'Main Store', 'code' => 'MAIN'];
foreach ($activeBranches as $br) {
    if ((int)$br['id'] === $currentBranchId) {
        $currentBranch = $br;
        break;
    }
}

$sidebarHeldCount = 0;
try {
    $heldRow = $isAdmin
        ? Database::fetch("SELECT COUNT(*) as cnt FROM `held_bills`")
        : Database::fetch("SELECT COUNT(*) as cnt FROM `held_bills` WHERE `cashier_id` = ?", [Auth::id()]);
    $sidebarHeldCount = (int)($heldRow['cnt'] ?? 0);
} catch (Throwable $t) {
    $sidebarHeldCount = 0;
}
$GLOBALS['__shopease_held_bills_count'] = $sidebarHeldCount;

$nextLang = (currentLang() === 'bn') ? 'en' : 'bn';
$isHeldBillsActive = ($currentPage === 'pos.php' && $currentAction === 'held_bills');
$isPosActive = ($currentPage === 'pos.php' && $currentAction !== 'held_bills');
$roleLabel = $isAdmin ? 'ADMIN' : strtoupper($user['role'] ?? 'CASHIER');
$staggerIdx = 0;
?>
<aside class="sidebar" id="appSidebar" aria-label="Main navigation">
    <div>
        <!-- Compact Glass Brand Header + Collapse Toggle -->
        <div class="sidebar-header-row">
            <a href="<?= url('index.php') ?>" class="sidebar-brand" title="ShopEase Home">
                <div class="sidebar-brand-logo-wrap">
                    <img src="<?= asset('images/logo.jpg') ?>" alt="ShopEase" class="sidebar-brand-img">
                </div>
                <span class="brand-text">ShopEase</span>
            </a>
            <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Toggle compact sidebar rail" aria-expanded="true" title="Collapse sidebar">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
            </button>
        </div>

        <!-- 30px Frosted Active Branch Selector Pill -->
        <div class="sidebar-branch-wrap">
            <button type="button" class="sidebar-branch-pill" id="branchSwitcherBtn"
                    aria-haspopup="<?= $isAdmin ? 'true' : 'false' ?>" aria-expanded="false"
                    title="Active Branch: <?= e($currentBranch['name'] ?? 'Main Store') ?>">
                <span class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                    <span class="sidebar-branch-dot" aria-hidden="true"></span>
                    <span class="sidebar-branch-name text-truncate"><?= e($currentBranch['name'] ?? 'Main Store') ?></span>
                </span>
                <span class="d-flex align-items-center gap-1 flex-shrink-0">
                    <span class="sidebar-branch-code"><?= e($currentBranch['code'] ?? 'MAIN') ?></span>
                    <?php if ($isAdmin): ?>
                        <svg class="sidebar-branch-chevron" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                    <?php endif; ?>
                </span>
            </button>

            <?php if ($isAdmin): ?>
            <div class="sidebar-branch-menu" id="branchSwitcherMenu" role="menu" aria-label="Switch active branch">
                <?php foreach ($activeBranches as $br):
                    $isActiveBr = ((int)$br['id'] === $currentBranchId);
                ?>
                <form method="POST" style="margin:0;">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="__action" value="quick_switch_branch">
                    <input type="hidden" name="branch_id" value="<?= (int)$br['id'] ?>">
                    <button type="submit" class="sidebar-branch-option <?= $isActiveBr ? 'is-active' : '' ?>" role="menuitem" data-no-loading="true">
                        <span class="text-truncate"><?= e($br['name']) ?></span>
                        <span class="sidebar-branch-code"><?= e($br['code']) ?></span>
                    </button>
                </form>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Categorized Glass Navigation Groups -->
        <nav class="sidebar-nav" aria-label="Main navigation">
            <!-- 1. OPERATIONS -->
            <span class="sidebar-section-label"><?= e(__('sec_operations')) ?></span>
            <a href="<?= url('pages/pos.php') ?>" class="sidebar-item sidebar-nav-item <?= $isPosActive ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('pos_terminal')) ?>" title="<?= e(__('pos_terminal')) ?>" <?= $isPosActive ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span><?= e(__('pos_terminal')) ?></span>
            </a>

            <a href="<?= url('pages/pos.php?action=held_bills') ?>" class="sidebar-item sidebar-nav-item <?= $isHeldBillsActive ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('held_bills')) ?>" title="<?= e(__('held_bills')) ?>" <?= $isHeldBillsActive ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?= e(__('held_bills')) ?></span>
                <?php if ($sidebarHeldCount > 0): ?>
                    <span class="sidebar-nav-badge"><?= $sidebarHeldCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= url('pages/sales.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'sales.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('sales_invoices')) ?>" title="<?= e(__('sales_invoices')) ?>" <?= ($currentPage === 'sales.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span><?= e(__('sales_invoices')) ?></span>
            </a>

            <a href="<?= url('pages/returns.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'returns.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('sales_returns')) ?>" title="<?= e(__('sales_returns')) ?>" <?= ($currentPage === 'returns.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path></svg>
                <span><?= e(__('sales_returns')) ?></span>
            </a>

            <!-- 2. INVENTORY & SUPPLY -->
            <span class="sidebar-section-label"><?= e(__('sec_inventory')) ?></span>
            <a href="<?= url('pages/products.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'products.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('products_3d')) ?>" title="<?= e(__('products_3d')) ?>" <?= ($currentPage === 'products.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                <span><?= e(__('products_3d')) ?></span>
            </a>

            <a href="<?= url('pages/categories.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'categories.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('categories')) ?>" title="<?= e(__('categories')) ?>" <?= ($currentPage === 'categories.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                <span><?= e(__('categories')) ?></span>
            </a>

            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/suppliers.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'suppliers.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('suppliers')) ?>" title="<?= e(__('suppliers')) ?>" <?= ($currentPage === 'suppliers.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span><?= e(__('suppliers')) ?></span>
            </a>

            <a href="<?= url('pages/purchases.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'purchases.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('purchase_in')) ?>" title="<?= e(__('purchase_in')) ?>" <?= ($currentPage === 'purchases.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                <span><?= e(__('purchase_in')) ?></span>
            </a>
            <?php endif; ?>

            <a href="<?= url('pages/barcode_labels.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'barcode_labels.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('barcode_qr')) ?>" title="<?= e(__('barcode_qr')) ?>" <?= ($currentPage === 'barcode_labels.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                <span><?= e(__('barcode_qr')) ?></span>
            </a>

            <!-- 3. FINANCE & ANALYTICS -->
            <span class="sidebar-section-label"><?= e(__('sec_finance')) ?></span>
            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/dashboard.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('dashboard')) ?>" title="<?= e(__('dashboard')) ?>" <?= ($currentPage === 'dashboard.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                <span><?= e(__('dashboard')) ?></span>
            </a>

            <a href="<?= url('pages/daily_closing.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'daily_closing.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('daily_closing')) ?>" title="<?= e(__('daily_closing')) ?>" <?= ($currentPage === 'daily_closing.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <span><?= e(__('daily_closing')) ?></span>
            </a>

            <a href="<?= url('pages/expenses.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'expenses.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('expenses')) ?>" title="<?= e(__('expenses')) ?>" <?= ($currentPage === 'expenses.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?= e(__('expenses')) ?></span>
            </a>

            <a href="<?= url('pages/profit_loss.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'profit_loss.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('profit_loss')) ?>" title="<?= e(__('profit_loss')) ?>" <?= ($currentPage === 'profit_loss.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <span><?= e(__('profit_loss')) ?></span>
            </a>

            <a href="<?= url('pages/forecast.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'forecast.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('ai_forecast')) ?>" title="<?= e(__('ai_forecast')) ?>" <?= ($currentPage === 'forecast.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                <span><?= e(__('ai_forecast')) ?></span>
            </a>
            <?php endif; ?>

            <a href="<?= url('pages/customers.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'customers.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('customers_due')) ?>" title="<?= e(__('customers_due')) ?>" <?= ($currentPage === 'customers.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span><?= e(__('customers_due')) ?></span>
            </a>

            <!-- 4. SYSTEM -->
            <span class="sidebar-section-label"><?= e(__('sec_system')) ?></span>
            <?php if ($isAdmin): ?>
            <a href="<?= url('pages/branches.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'branches.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('branches')) ?>" title="<?= e(__('branches')) ?>" <?= ($currentPage === 'branches.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span><?= e(__('branches')) ?></span>
            </a>

            <a href="<?= url('pages/audit_logs.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'audit_logs.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('audit_log')) ?>" title="<?= e(__('audit_log')) ?>" <?= ($currentPage === 'audit_logs.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span><?= e(__('audit_log')) ?></span>
            </a>

            <a href="<?= url('pages/backups.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'backups.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('cloud_backup')) ?>" title="<?= e(__('cloud_backup')) ?>" <?= ($currentPage === 'backups.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                <span><?= e(__('cloud_backup')) ?></span>
            </a>
            <?php endif; ?>

            <a href="<?= url('pages/profile.php') ?>" class="sidebar-item sidebar-nav-item <?= ($currentPage === 'profile.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('profile_settings')) ?>" title="<?= e(__('profile_settings')) ?>" <?= ($currentPage === 'profile.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span><?= e(__('profile_settings')) ?></span>
            </a>

            <a href="<?= url('pages/showroom.php') ?>" class="sidebar-item sidebar-nav-item sidebar-item-showroom <?= ($currentPage === 'showroom.php') ? 'active' : '' ?>"
               style="--stagger-index: <?= $staggerIdx++ ?>;" data-tooltip="<?= e(__('showroom_3d')) ?>" title="<?= e(__('showroom_3d')) ?>" <?= ($currentPage === 'showroom.php') ? 'aria-current="page"' : '' ?>>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2-1M4 7l2 1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5"></path></svg>
                <span><?= e(__('showroom_3d')) ?></span>
            </a>
        </nav>
    </div>

    <!-- Floating Glass Profile & Utility Dock (Pinned Footer) -->
    <div class="sidebar-dock">
        <div class="sidebar-user-card">
            <a href="<?= url('pages/profile.php') ?>" class="sidebar-profile-link" data-tooltip="<?= e($user['name'] ?? 'Profile') ?>" title="<?= e($user['name'] ?? 'Profile') ?> (<?= e($roleLabel) ?>)">
                <div class="sidebar-avatar-wrap">
                    <?php if (!empty($userPhoto)): ?>
                        <img src="<?= asset(e($userPhoto)) ?>" alt="<?= e($user['name'] ?? 'User') ?>" class="sidebar-avatar-img">
                    <?php else: ?>
                        <div class="avatar-circle"><?= e($initial) ?></div>
                    <?php endif; ?>
                    <span class="avatar-status-dot" aria-hidden="true" title="Online"></span>
                </div>
                <div class="user-info-text">
                    <div class="user-name"><?= e($user['name'] ?? 'User') ?></div>
                    <span class="user-role-badge <?= $isAdmin ? 'admin' : 'cashier' ?>"><?= e($roleLabel) ?></span>
                </div>
            </a>

            <div class="sidebar-dock-actions">
                <button type="button" class="sidebar-dock-icon-btn" id="sidebarThemeToggleBtn" data-tooltip="Toggle Theme" title="Toggle Dark/Light Theme" aria-label="Toggle theme" data-no-loading="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>
                <a href="?lang=<?= $nextLang ?>" class="sidebar-dock-icon-btn" data-tooltip="<?= (currentLang() === 'bn') ? 'English' : 'বাংলা' ?>" title="Switch Language (EN / বাংলা)" aria-label="Switch Language"
                   onclick="document.cookie='shopease_lang=<?= $nextLang ?>;path=/;max-age=31536000'">
                    <span style="font-size: 9.5px; font-weight: 700; line-height: 1;"><?= (currentLang() === 'bn') ? 'EN' : 'বা' ?></span>
                </a>
                <form method="POST" action="<?= url('logout.php') ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="sidebar-dock-icon-btn sidebar-logout-btn" data-tooltip="Sign Out" title="Sign out" aria-label="Sign out" data-no-loading="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
