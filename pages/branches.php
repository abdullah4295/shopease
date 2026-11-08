<?php
/**
 * Multi-Branch / Multi-Store Management - ShopEase
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_branch') {
        $res = Branch::create(
            (string)($_POST['name'] ?? ''),
            (string)($_POST['code'] ?? ''),
            (string)($_POST['address'] ?? ''),
            (string)($_POST['phone'] ?? '')
        );
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'switch_branch' && !empty($_POST['branch_id'])) {
        Branch::setCurrentBranchId((int)$_POST['branch_id']);
        $msg = 'Active terminal branch switched successfully.';
        $msgType = 'success';
    } elseif ($action === 'toggle_branch' && !empty($_POST['branch_id'])) {
        $res = Branch::toggleActive((int)$_POST['branch_id']);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    }
}

$branches = Branch::getAll();
$currentBranchId = Branch::getCurrentBranchId();

$pageTitle = 'Multi-Branch Management - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Multi-Branch &amp; <span class="grad-text">Stores</span></h1>
        <p class="text-muted small mb-0">Manage multiple store branches and switch the active POS/reporting branch.</p>
    </div>
    <button type="button" class="btn-primary-grad" onclick="document.getElementById('branchModal').style.display='flex'">
        <span>+ Add Branch</span>
    </button>
</div>

<?php if ($msg): ?>
    <div class="se-alert <?= e($msgType) ?> mb-4"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($branches as $br):
        $isCurrent = ((int)$br['id'] === $currentBranchId);
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="se-card p-4 h-100 d-flex flex-column justify-content-between" style="<?= $isCurrent ? 'border-color: var(--primary);' : '' ?>">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="status-pill <?= (int)$br['is_active'] === 1 ? 'success' : 'danger' ?>">
                        <?= (int)$br['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                    </span>
                    <span class="small text-muted" style="font-family: monospace;"><?= e($br['code']) ?></span>
                </div>
                <h2 class="h5 mb-1"><?= e($br['name']) ?></h2>
                <p class="small text-muted mb-1"><?= e($br['address'] ?: 'No address specified') ?></p>
                <p class="small text-muted mb-3"><?= e($br['phone'] ?: 'No phone') ?></p>
            </div>
            <div class="d-flex gap-2 pt-3 border-top">
                <?php if ($isCurrent): ?>
                    <span class="status-pill info">Current Active Branch</span>
                <?php elseif ((int)$br['is_active'] === 1): ?>
                    <form method="POST" style="display:inline;">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="switch_branch">
                        <input type="hidden" name="branch_id" value="<?= (int)$br['id'] ?>">
                        <button type="submit" class="btn-primary-grad" style="padding: 5px 12px; font-size: 12px;">Switch Here</button>
                    </form>
                <?php endif; ?>
                <?php if ((int)$br['id'] !== 1): ?>
                    <form method="POST" style="display:inline;" class="ms-auto">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="toggle_branch">
                        <input type="hidden" name="branch_id" value="<?= (int)$br['id'] ?>">
                        <button type="submit" class="btn-ghost" style="padding: 5px 10px; font-size: 12px;">
                            <?= (int)$br['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Branch Modal -->
<div id="branchModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 440px;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title">Add Store Branch</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('branchModal').style.display='none'">&#x2715;</button>
        </div>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="create_branch">
            <div class="form-group mb-3">
                <label class="form-label">Branch Name *</label>
                <input type="text" name="name" class="se-input" placeholder="e.g. Banani Branch" required>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Branch Code *</label>
                <input type="text" name="code" class="se-input" placeholder="e.g. BNN01" required>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="se-input">
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="se-input">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('branchModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Save Branch</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
