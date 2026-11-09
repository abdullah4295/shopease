<?php
/**
 * Purchase Orders & Supplier Stock-In - ShopEase
 * Create POs, receive stock (auto-increments inventory), and track supplier payments/dues.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_po') {
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $branchId = (int)($_POST['branch_id'] ?? Branch::getCurrentBranchId());
        $paidAmount = (float)($_POST['paid_amount'] ?? 0);
        $note = trim($_POST['note'] ?? '');

        $pids = $_POST['product_id'] ?? [];
        $qtys = $_POST['quantity'] ?? [];
        $costs = $_POST['unit_cost'] ?? [];

        $items = [];
        foreach ($pids as $i => $pid) {
            $items[] = [
                'product_id' => (int)$pid,
                'quantity'   => (int)($qtys[$i] ?? 0),
                'unit_cost'  => (float)($costs[$i] ?? 0)
            ];
        }

        $res = PurchaseOrder::create($supplierId, $items, $paidAmount, $note, $branchId);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'receive_po' && !empty($_POST['po_id'])) {
        $res = PurchaseOrder::receive((int)$_POST['po_id']);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'pay_po' && !empty($_POST['po_id'])) {
        $res = PurchaseOrder::recordPayment(
            (int)$_POST['po_id'],
            (float)($_POST['amount'] ?? 0),
            (string)($_POST['payment_method'] ?? 'Cash'),
            (string)($_POST['note'] ?? '')
        );
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    }
}

$suppliers = Database::fetchAll("SELECT id, name FROM `suppliers` ORDER BY `name` ASC");
$products = Product::getPaginated(1, 200)['items'];
$branches = Branch::getActive();
$orders = PurchaseOrder::getAll();

$pageTitle = 'Purchase Orders & Stock-In - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Purchase Orders &amp; <span class="grad-text">Stock-In</span></h1>
        <p class="text-muted small mb-0">Order stock from suppliers, receive deliveries into inventory, and track supplier dues.</p>
    </div>
    <button type="button" class="btn-primary-grad" onclick="document.getElementById('poModal').style.display='flex'">
        <span>+ New Purchase Order</span>
    </button>
</div>

<?php if ($msg): ?>
    <div class="se-alert <?= e($msgType) ?> mb-4"><?= e($msg) ?></div>
<?php endif; ?>

<div class="se-table-wrap">
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Branch</th>
                    <th>Status</th>
                    <th class="col-right">Total</th>
                    <th class="col-right">Paid</th>
                    <th class="col-right">Due</th>
                    <th class="col-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">No purchase orders recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $po): ?>
                    <tr>
                        <td class="fw-bold" style="font-family: monospace;"><?= e($po['po_number']) ?></td>
                        <td><?= e($po['supplier_name'] ?? 'Supplier') ?></td>
                        <td class="small text-muted"><?= e($po['branch_name'] ?? 'Main Store') ?></td>
                        <td>
                            <span class="status-pill <?= $po['status'] === 'Received' ? 'success' : ($po['status'] === 'Pending' ? 'warning' : 'danger') ?>">
                                <?= e($po['status']) ?>
                            </span>
                        </td>
                        <td class="col-right fw-semibold"><?= formatCurrency($po['total_amount']) ?></td>
                        <td class="col-right text-success"><?= formatCurrency($po['paid_amount']) ?></td>
                        <td class="col-right <?= (float)$po['due_amount'] > 0 ? 'text-danger fw-bold' : 'text-muted' ?>"><?= formatCurrency($po['due_amount']) ?></td>
                        <td class="col-right">
                            <div class="d-flex justify-content-end gap-2">
                                <?php if ($po['status'] === 'Pending'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Receive stock for <?= e($po['po_number']) ?>? Inventory will increment automatically.');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="receive_po">
                                        <input type="hidden" name="po_id" value="<?= (int)$po['id'] ?>">
                                        <button type="submit" class="btn-primary-grad" style="padding: 4px 10px; font-size: 11.5px;">Receive Stock</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((float)$po['due_amount'] > 0): ?>
                                    <button type="button" class="btn-ghost" style="padding: 4px 10px; font-size: 11.5px;"
                                            onclick="openSupplierPayModal(<?= (int)$po['id'] ?>, '<?= e($po['po_number']) ?>', <?= (float)$po['due_amount'] ?>)">
                                        Pay Due
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create PO Modal -->
<div id="poModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 680px; width: 95%; max-height: 90vh; overflow-y: auto;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title">Create Purchase Order</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('poModal').style.display='none'">&#x2715;</button>
        </div>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="create_po">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="se-input" required>
                        <option value="">Select Supplier...</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= (int)$sup['id'] ?>"><?= e($sup['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="se-input">
                        <?php foreach ($branches as $br): ?>
                            <option value="<?= (int)$br['id'] ?>"><?= e($br['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Order Items</label>
                    <button type="button" class="btn-ghost" style="padding: 3px 10px; font-size: 11.5px;" onclick="addPoRow()">+ Add Line</button>
                </div>
                <div id="poItemsContainer" class="d-flex flex-column gap-2">
                    <div class="row g-2 po-item-row">
                        <div class="col-6">
                            <select name="product_id[]" class="se-input" required>
                                <option value="">Select Product...</option>
                                <?php foreach ($products as $pr): ?>
                                    <option value="<?= (int)$pr['id'] ?>"><?= e($pr['name']) ?> (Stock: <?= (int)$pr['stock_quantity'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-3">
                            <input type="number" name="quantity[]" class="se-input" placeholder="Qty" min="1" value="10" required>
                        </div>
                        <div class="col-3">
                            <input type="number" name="unit_cost[]" class="se-input" placeholder="Unit Cost" min="0" step="0.01" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Initial Paid Amount (<?= CURRENCY_SYMBOL ?>)</label>
                    <input type="number" name="paid_amount" class="se-input" value="0.00" min="0" step="0.01">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Note</label>
                    <input type="text" name="note" class="se-input" placeholder="Optional reference note">
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('poModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Save Purchase Order</button>
            </div>
        </form>
    </div>
</div>

<!-- Supplier Payment Modal -->
<div id="supplierPayModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 420px;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title" id="supPayTitle">Record Supplier Payment</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('supplierPayModal').style.display='none'">&#x2715;</button>
        </div>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="pay_po">
            <input type="hidden" name="po_id" id="supPayPoId">
            <div class="form-group mb-3">
                <label class="form-label">Amount (<?= CURRENCY_SYMBOL ?>)</label>
                <input type="number" name="amount" id="supPayAmount" class="se-input" step="0.01" min="0.01" required>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Method</label>
                <select name="payment_method" class="se-input">
                    <option value="Cash">Cash</option>
                    <option value="Bank">Bank Transfer</option>
                    <option value="bKash">bKash</option>
                    <option value="Card">Card</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Note</label>
                <input type="text" name="note" class="se-input" placeholder="Payment reference">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('supplierPayModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function addPoRow() {
    const container = document.getElementById('poItemsContainer');
    const first = container.querySelector('.po-item-row');
    if (first) {
        const clone = first.cloneNode(true);
        clone.querySelectorAll('input').forEach(inp => inp.value = inp.name === 'quantity[]' ? '10' : '');
        container.appendChild(clone);
    }
}
function openSupplierPayModal(poId, poNum, due) {
    document.getElementById('supPayPoId').value = poId;
    document.getElementById('supPayTitle').textContent = 'Pay Due: ' + poNum;
    document.getElementById('supPayAmount').value = due.toFixed(2);
    document.getElementById('supPayAmount').max = due.toFixed(2);
    document.getElementById('supplierPayModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
