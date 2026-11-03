<?php
/**
 * Sales History & Invoices - ShopEase
 * Searchable, filterable ledger of all past sales with CSV export and invoice reprints.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$cashierId = !empty($_GET['cashier_id']) ? (int)$_GET['cashier_id'] : null;
$paymentType = $_GET['payment_type'] ?? null;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;

// Cashiers see and export only their own transactions unless admin
$filterCashier = Auth::isAdmin() ? $cashierId : Auth::id();

// CSV Export Trigger
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    Report::exportSalesCsv([
        'search'       => $search,
        'cashier_id'   => $filterCashier,
        'payment_type' => $paymentType,
        'start_date'   => $startDate,
        'end_date'     => $endDate
    ]);
}

$salesData = Report::getSalesHistory($page, 15, [
    'search'       => $search,
    'cashier_id'   => $filterCashier,
    'payment_type' => $paymentType,
    'start_date'   => $startDate,
    'end_date'     => $endDate
]);

$cashiers = Auth::isAdmin() ? Database::fetchAll("SELECT id, name FROM users WHERE role = 'cashier' OR role = 'admin'") : [];

$pageTitle = 'Sales History - ShopEase';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Sales &amp; <span class="grad-text">Invoices</span></h1>
        <p class="text-muted small mb-0">Audit completed customer transactions, payment types, and revenue.</p>
    </div>
    <div class="page-header-actions">
        <a href="?export=csv&search=<?= urlencode($search) ?>&cashier_id=<?= urlencode($cashierId ?? '') ?>&payment_type=<?= urlencode($paymentType ?? '') ?>&start_date=<?= urlencode($startDate ?? '') ?>&end_date=<?= urlencode($endDate ?? '') ?>" 
           class="btn-ghost" title="Export matching sales to CSV" aria-label="Export sales data as CSV">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Export CSV</span>
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter sales history">
        <div class="col-md-3">
            <label for="salesSearch" class="visually-hidden">Search invoice or customer</label>
            <input type="text" id="salesSearch" name="search" class="se-input se-input-pill" placeholder="Search invoice, customer..." value="<?= e($search) ?>">
        </div>
        <?php if (Auth::isAdmin()): ?>
        <div class="col-md-2">
            <label for="salesCashier" class="visually-hidden">Select Cashier</label>
            <select id="salesCashier" name="cashier_id" class="se-input se-input-pill">
                <option value="">All Cashiers</option>
                <?php foreach ($cashiers as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ($cashierId === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2">
            <label for="salesPayment" class="visually-hidden">Payment Method</label>
            <select id="salesPayment" name="payment_type" class="se-input se-input-pill">
                <option value="">All Payments</option>
                <option value="Cash" <?= ($paymentType === 'Cash') ? 'selected' : '' ?>>Cash</option>
                <option value="Card" <?= ($paymentType === 'Card') ? 'selected' : '' ?>>Card</option>
                <option value="bKash" <?= ($paymentType === 'bKash') ? 'selected' : '' ?>>bKash</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="salesStartDate" class="visually-hidden">Start Date</label>
            <input type="date" id="salesStartDate" name="start_date" class="se-input se-input-pill" value="<?= e($startDate ?? '') ?>" title="Start Date">
        </div>
        <div class="col-md-2">
            <label for="salesEndDate" class="visually-hidden">End Date</label>
            <input type="date" id="salesEndDate" name="end_date" class="se-input se-input-pill" value="<?= e($endDate ?? '') ?>" title="End Date">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn-primary-grad w-100 p-2" aria-label="Apply filters">Filter</button>
            <?php if ($search || $cashierId || $paymentType || $startDate || $endDate): ?>
                <a href="<?= url('pages/sales.php') ?>" class="btn-ghost p-2" title="Reset Filters" aria-label="Reset filters">&#x2715;</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Sales Table -->
<div class="se-table-wrap mb-4">
    <div class="table-responsive">
        <table class="se-table">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Date &amp; Time</th>
                    <th>Cashier</th>
                    <th>Customer</th>
                    <th>Payment</th>
                    <th class="col-right">Total (<?= CURRENCY_SYMBOL ?>)</th>
                    <th class="col-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($salesData['items'])): ?>
                <tr>
                    <td colspan="7" class="se-table-empty">No completed sales records match your criteria.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($salesData['items'] as $s): ?>
                <tr>
                    <td class="col-mono">
                        <?= e($s['invoice_no']) ?>
                    </td>
                    <td style="font-size: 13px;">
                        <?= date('M d, Y • h:i A', strtotime($s['created_at'])) ?>
                    </td>
                    <td style="font-size: 13px;">
                        <?= e($s['cashier_name']) ?>
                    </td>
                    <td style="font-size: 13px;">
                        <?= e($s['customer_name'] ?: 'Walk-in') ?>
                    </td>
                    <td>
                        <span class="status-pill <?= ($s['payment_type'] === 'Cash') ? 'success' : (($s['payment_type'] === 'Card') ? 'neutral' : 'warning') ?> sm">
                            <?= e($s['payment_type']) ?>
                        </span>
                    </td>
                    <td class="col-right col-num">
                        <?= formatCurrency($s['total_amount']) ?>
                    </td>
                    <td class="col-right">
                        <a href="<?= url('pages/invoice.php?id=' . $s['id']) ?>" class="btn-ghost btn-sm" title="View &amp; print receipt for <?= e($s['invoice_no']) ?>">
                            Reprint
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($salesData['totalPages'] > 1): ?>
<nav class="se-pagination" aria-label="Sales pagination">
    <?php for ($i = 1; $i <= $salesData['totalPages']; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&cashier_id=<?= urlencode($cashierId ?? '') ?>&payment_type=<?= urlencode($paymentType ?? '') ?>&start_date=<?= urlencode($startDate ?? '') ?>&end_date=<?= urlencode($endDate ?? '') ?>" 
           class="se-page-btn<?= ($i === $salesData['currentPage']) ? ' active' : '' ?>"
           <?= ($i === $salesData['currentPage']) ? 'aria-current="page"' : '' ?>>
            <?= $i ?>
        </a>
    <?php endfor; ?>
</nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
