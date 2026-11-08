<?php
/**
 * Expenses Management - ShopEase
 * Track operational costs (Rent, Electricity, Salary, Transport, Supplies) for accurate Net Profit.
 * Role Guard: Admin Only
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $rawAmount = $_POST['amount'] ?? null;
        if (!is_numeric($rawAmount)) {
            $msg = 'Expense amount must be a valid numeric value.';
            $msgType = 'danger';
        } else {
            $amt = (float)$rawAmount;
            if (!is_finite($amt) || $amt <= 0 || $amt > 99999999.99) {
                $msg = 'Expense amount must be a finite number between 0.01 and 99,999,999.99.';
                $msgType = 'danger';
            } else {
                $res = Expense::create(
                    $_POST['expense_date'] ?? date('Y-m-d'),
                    $_POST['category'] ?? 'Other',
                    $_POST['title'] ?? '',
                    $amt,
                    $_POST['note'] ?? null,
                    Auth::id()
                );
                $msg = $res['message'];
                $msgType = $res['success'] ? 'success' : 'danger';
            }
        }
    } elseif ($action === 'update' && !empty($_POST['id'])) {
        $rawAmount = $_POST['amount'] ?? null;
        if (!is_numeric($rawAmount)) {
            $msg = 'Expense amount must be a valid numeric value.';
            $msgType = 'danger';
        } else {
            $amt = (float)$rawAmount;
            if (!is_finite($amt) || $amt <= 0 || $amt > 99999999.99) {
                $msg = 'Expense amount must be a finite number between 0.01 and 99,999,999.99.';
                $msgType = 'danger';
            } else {
                $res = Expense::update(
                    (int)$_POST['id'],
                    $_POST['expense_date'] ?? date('Y-m-d'),
                    $_POST['category'] ?? 'Other',
                    $_POST['title'] ?? '',
                    $amt,
                    $_POST['note'] ?? null
                );
                $msg = $res['message'];
                $msgType = $res['success'] ? 'success' : 'danger';
            }
        }
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $res = Expense::delete((int)$_POST['id']);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? null;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;

$expensesData = Expense::getPaginated($page, 12, [
    'search'     => $search,
    'category'   => $category,
    'start_date' => $startDate,
    'end_date'   => $endDate
]);

$pageTitle = 'Operating Expenses - ShopEase';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Operating <span class="grad-text">Expenses</span></h1>
        <p class="text-muted small mb-0">Record shop operational costs to calculate accurate Net Profit.</p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none d-sm-block">
            <span class="small text-muted d-block">Period Total</span>
            <strong class="h5 mb-0 text-danger" style="font-family: 'Space Grotesk', sans-serif;"><?= formatCurrency($expensesData['totalAmount']) ?></strong>
        </div>
        <button class="btn-primary-grad" onclick="openExpenseModal()">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Log Expense</span>
        </button>
    </div>
</div>

<?php if ($msg): ?>
<div class="se-alert <?= e($msgType) ?> mb-4" role="alert">
    <?= e($msg) ?>
</div>
<?php endif; ?>

<!-- Filters Bar -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <label class="visually-hidden" for="searchInput">Search expenses</label>
            <input type="text" id="searchInput" name="search" class="se-input se-input-pill" placeholder="Search title or note..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="visually-hidden" for="categoryFilter">Category</label>
            <select id="categoryFilter" name="category" class="se-input se-input-pill">
                <option value="">All Categories</option>
                <?php foreach (Expense::CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= ($category === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="visually-hidden" for="startDate">Start date</label>
            <input type="date" id="startDate" name="start_date" class="se-input se-input-pill" value="<?= e($startDate ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="visually-hidden" for="endDate">End date</label>
            <input type="date" id="endDate" name="end_date" class="se-input se-input-pill" value="<?= e($endDate ?? '') ?>">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn-primary-grad w-100 p-2">Filter</button>
            <?php if ($search || $category || $startDate || $endDate): ?>
                <a href="<?= url('pages/expenses.php') ?>" class="btn-ghost p-2" title="Reset filters" aria-label="Reset filters">✕</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Expenses Table -->
<div class="se-table-wrap mb-4">
    <table class="se-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Category</th>
                <th>Title &amp; Note</th>
                <th>Logged By</th>
                <th class="text-end">Amount (<?= CURRENCY_SYMBOL ?>)</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($expensesData['items'])): ?>
            <tr>
                <td colspan="6" class="text-center py-5 text-muted">No expense records found.</td>
            </tr>
            <?php endif; ?>

            <?php foreach ($expensesData['items'] as $exp): ?>
            <tr>
                <td style="font-family: monospace; font-size: 13px;">
                    <?= e($exp['expense_date']) ?>
                </td>
                <td>
                    <span class="status-pill warning" style="padding: 2px 8px; font-size: 11px;">
                        <?= e($exp['category']) ?>
                    </span>
                </td>
                <td>
                    <div class="fw-semibold text-truncate" style="max-width: 280px;"><?= e($exp['title']) ?></div>
                    <?php if (!empty($exp['note'])): ?>
                        <div class="small text-muted text-truncate" style="max-width: 280px;"><?= e($exp['note']) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-size: 13px; color: var(--muted);">
                    <?= e($exp['creator_name'] ?? 'Admin') ?>
                </td>
                <td class="text-end fw-bold" style="font-family: 'Space Grotesk', sans-serif; color: var(--danger);">
                    -<?= formatCurrency($exp['amount']) ?>
                </td>
                <td class="text-end">
                    <div class="d-inline-flex gap-2">
                        <button type="button" class="btn-ghost" style="padding: 3px 8px; font-size: 11.5px;"
                                aria-label="Edit expense: <?= e($exp['title']) ?>"
                                onclick='editExpense(<?= json_encode($exp, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>Edit</button>
                        <form method="POST" onsubmit="return confirm('Delete this expense?');" style="display:inline;">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$exp['id'] ?>">
                            <button type="submit" class="status-pill danger border-0" style="cursor: pointer; padding: 4px 8px; font-size: 11px;"
                                    aria-label="Delete expense: <?= e($exp['title']) ?>">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($expensesData['totalPages'] > 1): ?>
<nav class="se-pagination" aria-label="Expenses pages">
    <?php for ($i = 1; $i <= $expensesData['totalPages']; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category ?? '') ?>&start_date=<?= urlencode($startDate ?? '') ?>&end_date=<?= urlencode($endDate ?? '') ?>"
           class="se-page-btn<?= ($i === $expensesData['currentPage']) ? ' active' : '' ?>"
           <?= ($i === $expensesData['currentPage']) ? 'aria-current="page"' : '' ?>>
            <?= $i ?>
        </a>
    <?php endfor; ?>
</nav>
<?php endif; ?>

<!-- Add/Edit Expense Modal -->
<div id="expenseModal" class="se-modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="expModalTitle">
    <div class="se-modal" style="max-width: 460px;">
        <div class="se-modal-header">
            <h3 class="se-modal-title" id="expModalTitle">Log Expense</h3>
            <button type="button" class="se-modal-close" onclick="closeExpenseModal()" aria-label="Close modal">&#x2715;</button>
        </div>

        <form method="POST" id="expenseForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="expAction" value="create">
            <input type="hidden" name="id" id="expId" value="">

            <div class="form-group mb-3">
                <label class="form-label" for="expTitle">Expense Title</label>
                <input type="text" name="title" id="expTitle" class="se-input" placeholder="e.g. Electricity Bill DESCO" required>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="form-group">
                        <label class="form-label" for="expCat">Category</label>
                        <select name="category" id="expCat" class="se-input" required>
                            <?php foreach (Expense::CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="form-label" for="expDate">Date</label>
                        <input type="date" name="expense_date" id="expDate" class="se-input" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group mb-3">
                <label class="form-label" for="expAmount">Amount (<?= CURRENCY_SYMBOL ?>)</label>
                <input type="number" step="0.01" name="amount" id="expAmount" class="se-input" placeholder="0.00" required>
            </div>

            <div class="form-group mb-4">
                <label class="form-label" for="expNote">Note <span class="text-muted fw-normal">(optional)</span></label>
                <textarea name="note" id="expNote" class="se-input" rows="2" placeholder="Reference, voucher, or cheque no..."></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn-ghost" onclick="closeExpenseModal()">Cancel</button>
                <button type="submit" class="btn-primary-grad">Save Expense</button>
            </div>
        </form>
    </div>
</div>

<script>
function openExpenseModal() {
    document.getElementById('expModalTitle').textContent = 'Log New Expense';
    document.getElementById('expAction').value = 'create';
    document.getElementById('expId').value = '';
    document.getElementById('expTitle').value = '';
    document.getElementById('expAmount').value = '';
    document.getElementById('expDate').value = '<?= date('Y-m-d') ?>';
    document.getElementById('expCat').value = 'Other';
    document.getElementById('expNote').value = '';
    document.getElementById('expenseModal').style.display = 'flex';
}

function editExpense(exp) {
    document.getElementById('expModalTitle').textContent = 'Edit Expense';
    document.getElementById('expAction').value = 'update';
    document.getElementById('expId').value = exp.id;
    document.getElementById('expTitle').value = exp.title;
    document.getElementById('expAmount').value = exp.amount;
    document.getElementById('expDate').value = exp.expense_date;
    document.getElementById('expCat').value = exp.category;
    document.getElementById('expNote').value = exp.note || '';
    document.getElementById('expenseModal').style.display = 'flex';
}

function closeExpenseModal() {
    document.getElementById('expenseModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
