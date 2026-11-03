<?php
/**
 * Profit & Loss Report (PDF & Excel/CSV Export) - ShopEase
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$preset = $_GET['preset'] ?? 'month';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? date('Y-m-d');

if ($startDate === '') {
    if ($preset === 'today') {
        $startDate = date('Y-m-d');
    } elseif ($preset === 'week') {
        $startDate = date('Y-m-d', strtotime('-6 days'));
    } else {
        $startDate = date('Y-m-01');
    }
}

$branchId = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : null;
$pnl = Report::getProfitAndLoss($startDate, $endDate, $branchId);

if (($_GET['export'] ?? '') === 'csv') {
    Report::exportProfitAndLossCsv($pnl);
}

$branches = Branch::getAll();

$pageTitle = 'Profit & Loss Report - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Profit &amp; Loss <span class="grad-text">Statement</span></h1>
        <p class="text-muted small mb-0">Daily, weekly, and monthly revenue, COGS, refunds, VAT, expenses, and net profit.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&branch_id=<?= $branchId ?? '' ?>&export=csv"
           class="btn-ghost">
            Export Excel / CSV
        </a>
        <button type="button" onclick="window.print()" class="btn-primary-grad">
            Export PDF / Print
        </button>
    </div>
</div>

<!-- Filter & Presets -->
<div class="filter-bar mb-4 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">Quick Period</label>
            <div class="d-flex gap-1">
                <a href="?preset=today" class="btn-ghost flex-fill text-center <?= $preset === 'today' ? 'active' : '' ?>" style="padding: 6px; font-size: 12px;">Daily</a>
                <a href="?preset=week" class="btn-ghost flex-fill text-center <?= $preset === 'week' ? 'active' : '' ?>" style="padding: 6px; font-size: 12px;">Weekly</a>
                <a href="?preset=month" class="btn-ghost flex-fill text-center <?= $preset === 'month' ? 'active' : '' ?>" style="padding: 6px; font-size: 12px;">Monthly</a>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">Start Date</label>
            <input type="date" name="start_date" class="se-input" value="<?= e($startDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">End Date</label>
            <input type="date" name="end_date" class="se-input" value="<?= e($endDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">Branch</label>
            <div class="d-flex gap-2">
                <select name="branch_id" class="se-input">
                    <option value="">All Branches</option>
                    <?php foreach ($branches as $br): ?>
                        <option value="<?= (int)$br['id'] ?>" <?= ($branchId === (int)$br['id']) ? 'selected' : '' ?>><?= e($br['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary-grad" style="padding: 0 16px;">Apply</button>
            </div>
        </div>
    </form>
</div>

<!-- P&L Summary Statement Card -->
<div class="se-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
        <div>
            <h2 class="h5 mb-0"><?= APP_NAME ?> — Profit &amp; Loss Report</h2>
            <div class="small text-muted">Period: <?= e($pnl['start_date']) ?> to <?= e($pnl['end_date']) ?> • <?= (int)$pnl['invoices_count'] ?> Invoices</div>
        </div>
        <span class="status-pill <?= $pnl['net_profit'] >= 0 ? 'success' : 'danger' ?>" style="font-size: 13px;">
            Net <?= $pnl['net_profit'] >= 0 ? 'Profit' : 'Loss' ?>: <?= formatCurrency($pnl['net_profit']) ?>
        </span>
    </div>

    <div class="table-responsive">
        <table class="se-table mb-0">
            <tbody>
                <tr>
                    <td class="fw-semibold">Gross Sales Revenue</td>
                    <td class="col-right fw-semibold"><?= formatCurrency($pnl['gross_sales']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Less: Discounts &amp; Loyalty Redeemed</td>
                    <td class="col-right text-danger">-<?= formatCurrency($pnl['discounts']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">VAT / Tax Collected</td>
                    <td class="col-right"><?= formatCurrency($pnl['tax_collected']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Less: Sales Returns / Refunds (<?= (int)$pnl['returns_count'] ?>)</td>
                    <td class="col-right text-danger">-<?= formatCurrency($pnl['refunds_total']) ?></td>
                </tr>
                <tr>
                    <td class="fw-semibold">Net Sales Revenue (Excl. Tax &amp; Returns)</td>
                    <td class="col-right fw-bold"><?= formatCurrency($pnl['net_sales'] - $pnl['tax_collected'] - $pnl['refunds_total']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Less: Cost of Goods Sold (COGS)</td>
                    <td class="col-right text-danger">-<?= formatCurrency($pnl['cogs']) ?></td>
                </tr>
                <tr style="background: var(--bg);">
                    <td class="fw-bold">Gross Profit</td>
                    <td class="col-right fw-bold text-primary"><?= formatCurrency($pnl['gross_profit']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Less: Operating Expenses</td>
                    <td class="col-right text-danger">-<?= formatCurrency($pnl['expenses_total']) ?></td>
                </tr>
                <?php foreach ($pnl['expenses_by_cat'] as $ec): ?>
                <tr>
                    <td class="ps-4 small text-muted">&bull; <?= e($ec['category']) ?></td>
                    <td class="col-right small text-muted"><?= formatCurrency($ec['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background: var(--bg);">
                    <td class="fw-bold h6 mb-0">Net Profit / Loss</td>
                    <td class="col-right fw-bold h5 mb-0 <?= $pnl['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= formatCurrency($pnl['net_profit']) ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
