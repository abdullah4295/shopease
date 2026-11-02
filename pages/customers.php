<?php
/**
 * Customers, Loyalty Points & Due Collection - ShopEase
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_customer') {
        $res = Customer::create(
            (string)($_POST['name'] ?? ''),
            (string)($_POST['phone'] ?? ''),
            (string)($_POST['email'] ?? '')
        );
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'collect_due' && !empty($_POST['customer_id'])) {
        $res = Customer::recordDuePayment(
            (int)$_POST['customer_id'],
            (float)($_POST['amount'] ?? 0),
            (string)($_POST['payment_method'] ?? 'Cash'),
            (string)($_POST['note'] ?? '')
        );
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    }
}

$search = trim($_GET['search'] ?? '');
$onlyDue = !empty($_GET['only_due']);
$customers = Customer::getAll($search, $onlyDue);

$viewId = (int)($_GET['view_id'] ?? 0);
$viewCustomer = $viewId > 0 ? Customer::getById($viewId) : null;
$viewSales = $viewCustomer ? Customer::getSalesHistory($viewId) : [];
$viewPayments = $viewCustomer ? Customer::getDuePayments($viewId) : [];

$pageTitle = 'Customers, Loyalty & Due - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Customers, <span class="grad-text">Loyalty &amp; Due</span></h1>
        <p class="text-muted small mb-0">Manage customer profiles, track loyalty points, and collect credit/due balances.</p>
    </div>
    <button type="button" class="btn-primary-grad" onclick="document.getElementById('custModal').style.display='flex'">
        <span>+ Add Customer</span>
    </button>
</div>

<?php if ($msg): ?>
    <div class="se-alert <?= e($msgType) ?> mb-4"><?= e($msg) ?></div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
            <input type="text" name="search" class="se-input se-input-pill" placeholder="Search by name, phone, or email..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="d-flex align-items-center gap-2 small fw-semibold text-muted" style="cursor:pointer;">
                <input type="checkbox" name="only_due" value="1" <?= $onlyDue ? 'checked' : '' ?> onchange="this.form.submit()">
                <span>Only Customers with Due</span>
            </label>
        </div>
        <div class="col-md-3 text-end">
            <button type="submit" class="btn-primary-grad" style="padding: 8px 18px;">Filter</button>
            <a href="<?= url('pages/customers.php') ?>" class="btn-ghost" style="padding: 8px 14px;">Reset</a>
        </div>
    </form>
</div>

<?php if ($viewCustomer): ?>
<div class="se-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div>
            <h2 class="h5 mb-0"><?= e($viewCustomer['name']) ?></h2>
            <div class="small text-muted"><?= e($viewCustomer['phone'] ?? 'No phone') ?> • <?= e($viewCustomer['email'] ?? 'No email') ?></div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="status-pill info">Points: <?= (int)$viewCustomer['loyalty_points'] ?></span>
            <span class="status-pill <?= (float)$viewCustomer['due_balance'] > 0 ? 'danger' : 'success' ?>">Due: <?= formatCurrency($viewCustomer['due_balance']) ?></span>
            <a href="<?= url('pages/customers.php') ?>" class="btn-ghost" style="padding: 4px 10px; font-size: 12px;">Close</a>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-md-7">
            <h3 class="h6 mb-2">Purchase History</h3>
            <?php if (empty($viewSales)): ?>
                <div class="small text-muted">No invoices recorded for this customer yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="se-table mb-0">
                        <thead><tr><th>Invoice</th><th>Date</th><th class="col-right">Total</th><th class="col-right">Due</th></tr></thead>
                        <tbody>
                            <?php foreach ($viewSales as $vs): ?>
                            <tr>
                                <td><a href="<?= url('pages/invoice.php?id=' . (int)$vs['id']) ?>" class="fw-semibold"><?= e($vs['invoice_no']) ?></a></td>
                                <td class="small text-muted"><?= date('M d, Y', strtotime($vs['created_at'])) ?></td>
                                <td class="col-right"><?= formatCurrency($vs['total_amount']) ?></td>
                                <td class="col-right <?= (float)$vs['due_amount'] > 0 ? 'text-danger fw-bold' : 'text-muted' ?>"><?= formatCurrency($vs['due_amount']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-5">
            <h3 class="h6 mb-2">Due Collection Receipts</h3>
            <?php if (empty($viewPayments)): ?>
                <div class="small text-muted">No due payments collected yet.</div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($viewPayments as $vp): ?>
                    <div class="p-2 rounded border d-flex justify-content-between align-items-center" style="background: var(--bg);">
                        <div>
                            <div class="small fw-semibold"><?= formatCurrency($vp['amount']) ?> via <?= e($vp['payment_method']) ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?= date('M d, Y h:i A', strtotime($vp['created_at'])) ?></div>
                        </div>
                        <span class="status-pill success" style="font-size: 10px;">Collected</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="se-table-wrap">
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th class="col-right">Loyalty Points</th>
                    <th class="col-right">Total Spent</th>
                    <th class="col-right">Due Balance</th>
                    <th class="col-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No customers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($c['name']) ?></div>
                            <?php if (!empty($c['email'])): ?><div class="small text-muted"><?= e($c['email']) ?></div><?php endif; ?>
                        </td>
                        <td class="small" style="font-family: monospace;"><?= e($c['phone'] ?? '-') ?></td>
                        <td class="col-right"><span class="status-pill info"><?= (int)$c['loyalty_points'] ?> pts</span></td>
                        <td class="col-right"><?= formatCurrency($c['total_spent']) ?></td>
                        <td class="col-right <?= (float)$c['due_balance'] > 0 ? 'text-danger fw-bold' : 'text-success' ?>"><?= formatCurrency($c['due_balance']) ?></td>
                        <td class="col-right">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="<?= url('pages/customers.php?view_id=' . (int)$c['id']) ?>" class="btn-ghost" style="padding: 4px 10px; font-size: 11.5px;">History</a>
                                <?php if ((float)$c['due_balance'] > 0):
                                    $dueMsg = "Hello " . $c['name'] . ", friendly reminder from " . APP_NAME . ": your current due balance is " . formatCurrency($c['due_balance']) . ". Please settle at your convenience. Thank you!";
                                    $cleanPhone = preg_replace('/[^0-9]/', '', (string)($c['phone'] ?? ''));
                                ?>
                                    <a href="https://wa.me/<?= e($cleanPhone) ?>?text=<?= rawurlencode($dueMsg) ?>" target="_blank" rel="noopener noreferrer"
                                       class="btn-ghost" style="padding: 4px 8px; font-size: 11px; color: #15A35A; border-color: #15A35A;" title="Send WhatsApp Due Reminder">
                                        WhatsApp
                                    </a>
                                    <a href="sms:<?= e($cleanPhone) ?>?body=<?= rawurlencode($dueMsg) ?>"
                                       class="btn-ghost" style="padding: 4px 8px; font-size: 11px;" title="Send SMS Due Reminder">
                                        SMS
                                    </a>
                                    <button type="button" class="btn-primary-grad" style="padding: 4px 10px; font-size: 11.5px;"
                                            onclick="openCollectDueModal(<?= (int)$c['id'] ?>, '<?= e($c['name']) ?>', <?= (float)$c['due_balance'] ?>)">
                                        Collect Due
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

<!-- Add Customer Modal -->
<div id="custModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 440px;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title">Add Customer</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('custModal').style.display='none'">&#x2715;</button>
        </div>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="create_customer">
            <div class="form-group mb-3">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="se-input" required>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="se-input" placeholder="+880...">
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="se-input">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('custModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Collect Due Modal -->
<div id="collectDueModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 420px;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title" id="dueModalTitle">Collect Due Payment</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('collectDueModal').style.display='none'">&#x2715;</button>
        </div>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="collect_due">
            <input type="hidden" name="customer_id" id="dueCustomerId">
            <div class="form-group mb-3">
                <label class="form-label">Payment Amount (<?= CURRENCY_SYMBOL ?>)</label>
                <input type="number" name="amount" id="duePayAmount" class="se-input" step="0.01" min="0.01" required>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Payment Method</label>
                <select name="payment_method" class="se-input">
                    <option value="Cash">Cash</option>
                    <option value="bKash">bKash</option>
                    <option value="Card">Card</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <label class="form-label">Note</label>
                <input type="text" name="note" class="se-input" placeholder="Due settlement receipt note">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('collectDueModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCollectDueModal(id, name, due) {
    document.getElementById('dueCustomerId').value = id;
    document.getElementById('dueModalTitle').textContent = 'Collect Due: ' + name;
    document.getElementById('duePayAmount').value = due.toFixed(2);
    document.getElementById('duePayAmount').max = due.toFixed(2);
    document.getElementById('collectDueModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
