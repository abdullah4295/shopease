<?php
/**
 * Sales Returns & Refunds - ShopEase
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_return') {
    Csrf::verify();
    $saleId = (int)($_POST['sale_id'] ?? 0);
    $refundMethod = (string)($_POST['refund_method'] ?? 'Cash');
    $reason = (string)($_POST['reason'] ?? '');
    $returnQtys = $_POST['return_qty'] ?? [];

    $res = SalesReturn::processReturn($saleId, $returnQtys, $refundMethod, $reason);
    $msg = $res['message'];
    $msgType = $res['success'] ? 'success' : 'danger';
}

$saleIdParam = (int)($_GET['sale_id'] ?? 0);
$invoiceSearch = trim($_GET['invoice_no'] ?? '');

$targetSale = null;
if ($saleIdParam > 0) {
    $targetSale = Sale::getById($saleIdParam);
} elseif ($invoiceSearch !== '') {
    $row = Database::fetch("SELECT id FROM `sales` WHERE `invoice_no` = ? LIMIT 1", [$invoiceSearch]);
    if ($row) {
        $targetSale = Sale::getById((int)$row['id']);
    } else {
        $msg = 'No invoice found matching ' . $invoiceSearch;
        $msgType = 'warning';
    }
}

$alreadyReturned = $targetSale ? SalesReturn::getReturnedQuantitiesBySale((int)$targetSale['id']) : [];
$recentReturns = SalesReturn::getAll();

$pageTitle = 'Sales Returns & Refunds - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Sales Returns &amp; <span class="grad-text">Refunds</span></h1>
        <p class="text-muted small mb-0">Process customer returns, restore inventory stock automatically, and issue refund receipts.</p>
    </div>
</div>

<?php if ($msg): ?>
    <div class="se-alert <?= e($msgType) ?> mb-4"><?= e($msg) ?></div>
<?php endif; ?>

<!-- Invoice Lookup -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-8">
            <input type="text" name="invoice_no" class="se-input se-input-pill" placeholder="Enter Invoice Number (e.g. INV-2026-0001)..." value="<?= e($invoiceSearch) ?>">
        </div>
        <div class="col-md-4 text-end">
            <button type="submit" class="btn-primary-grad w-100">Find Invoice for Return</button>
        </div>
    </form>
</div>

<?php if ($targetSale): ?>
<div class="se-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div>
            <h2 class="h5 mb-0">Return Items from <?= e($targetSale['invoice_no']) ?></h2>
            <div class="small text-muted">Customer: <?= e($targetSale['customer_name'] ?: 'Walk-in') ?> • Date: <?= date('M d, Y', strtotime($targetSale['created_at'])) ?></div>
        </div>
        <a href="<?= url('pages/invoice.php?id=' . (int)$targetSale['id']) ?>" class="btn-ghost" style="font-size: 12px;">View Original Invoice</a>
    </div>

    <form method="POST">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="process_return">
        <input type="hidden" name="sale_id" value="<?= (int)$targetSale['id'] ?>">

        <div class="table-responsive mb-3">
            <table class="se-table mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="col-right">Unit Price</th>
                        <th class="text-center">Sold Qty</th>
                        <th class="text-center">Already Returned</th>
                        <th class="text-center">Return Qty</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($targetSale['items'] as $si):
                        $pid = (int)$si['product_id'];
                        $retQty = $alreadyReturned[$pid] ?? 0;
                        $maxRet = max(0, (int)$si['quantity'] - $retQty);
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= e($si['product_name']) ?></td>
                        <td class="col-right"><?= formatCurrency($si['unit_price']) ?></td>
                        <td class="text-center"><?= (int)$si['quantity'] ?></td>
                        <td class="text-center text-muted"><?= $retQty ?></td>
                        <td class="text-center" style="width: 130px;">
                            <input type="number" name="return_qty[<?= $pid ?>]" class="se-input text-center"
                                   value="0" min="0" max="<?= $maxRet ?>" <?= $maxRet === 0 ? 'disabled' : '' ?>>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Refund Method</label>
                <select name="refund_method" class="se-input">
                    <option value="Cash">Cash Refund</option>
                    <option value="bKash">bKash Refund</option>
                    <option value="Card">Card Refund</option>
                    <option value="CreditAdjust">Adjust Customer Due Balance</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Return Reason</label>
                <input type="text" name="reason" class="se-input" placeholder="e.g. Defective item / Wrong size">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn-primary-grad w-100" onclick="return confirm('Confirm return and restore stock?')">Process Return</button>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Recent Returns Table -->
<div class="se-table-wrap">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">Recent Refund &amp; Return History</h2>
    </div>
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>Return No</th>
                    <th>Original Invoice</th>
                    <th>Customer</th>
                    <th>Refund Method</th>
                    <th>Reason</th>
                    <th class="col-right">Refund Amount</th>
                    <th class="col-right">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentReturns)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">No sales returns processed yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentReturns as $rr): ?>
                    <tr>
                        <td class="fw-bold" style="font-family: monospace;"><?= e($rr['return_no']) ?></td>
                        <td><a href="<?= url('pages/invoice.php?id=' . (int)$rr['sale_id']) ?>"><?= e($rr['invoice_no']) ?></a></td>
                        <td><?= e($rr['customer_name'] ?: 'Walk-in') ?></td>
                        <td><span class="status-pill info"><?= e($rr['refund_method']) ?></span></td>
                        <td class="small text-muted"><?= e($rr['reason'] ?: '-') ?></td>
                        <td class="col-right fw-bold text-danger"><?= formatCurrency($rr['refund_amount']) ?></td>
                        <td class="col-right small text-muted"><?= date('M d, Y h:i A', strtotime($rr['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
