<?php
/**
 * Staff Activity & Audit Log - ShopEase
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$actionFilter = trim($_GET['action_filter'] ?? '');
$logs = AuditLog::getRecent(150, $actionFilter);

$pageTitle = 'Staff Activity & Audit Log - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Staff Activity &amp; <span class="grad-text">Audit Log</span></h1>
        <p class="text-muted small mb-0">Complete audit trail of product edits/deletes, sales checkouts, returns, POs, and due collections.</p>
    </div>
</div>

<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-8">
            <input type="text" name="action_filter" class="se-input se-input-pill" placeholder="Filter by action (e.g. PRODUCT, CHECKOUT, RETURN, PO, DUE)..." value="<?= e($actionFilter) ?>">
        </div>
        <div class="col-md-4 text-end">
            <button type="submit" class="btn-primary-grad">Filter Logs</button>
            <a href="<?= url('pages/audit_logs.php') ?>" class="btn-ghost">Reset</a>
        </div>
    </form>
</div>

<div class="se-table-wrap">
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Staff Member</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>Details</th>
                    <th class="col-right">IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No audit activity recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="small text-muted" style="white-space:nowrap;"><?= date('M d, Y h:i:s A', strtotime($l['created_at'])) ?></td>
                        <td class="fw-semibold small"><?= e($l['user_name'] ?: 'System') ?></td>
                        <td><span class="status-pill info" style="font-size: 10.5px;"><?= e($l['action']) ?></span></td>
                        <td class="small text-muted"><?= e($l['entity_type']) ?> <?= $l['entity_id'] ? '#' . (int)$l['entity_id'] : '' ?></td>
                        <td class="small"><?= e($l['details'] ?? '-') ?></td>
                        <td class="col-right small text-muted" style="font-family: monospace;"><?= e($l['ip_address'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
