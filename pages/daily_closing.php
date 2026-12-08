<?php
/**
 * Daily Closing Report & Register Balancing - ShopEase
 * Audits daily cash drawers, reconciles payments, and creates permanent closing snapshots.
 * Role Guard: Admin Only
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$closingData = DailyClosing::getMetricsForDate($selectedDate);
$historyPage = max(1, (int)($_GET['hpage'] ?? 1));
$pastClosings = DailyClosing::getHistory($historyPage, 8);

// CSV Export for Daily Closing
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=closing_' . $selectedDate . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Metric', 'Amount (' . CURRENCY_SYMBOL . ')']);
    fputcsv($out, ['Closing Date', $selectedDate]);
    fputcsv($out, ['Invoice Count', $closingData['invoices_count']]);
    fputcsv($out, ['Gross Sales', $closingData['gross_sales']]);
    fputcsv($out, ['Discounts', $closingData['discounts']]);
    fputcsv($out, ['Net Sales', $closingData['net_sales']]);
    fputcsv($out, ['COGS', $closingData['cogs']]);
    fputcsv($out, ['Gross Profit', $closingData['gross_profit']]);
    fputcsv($out, ['Expenses Total', $closingData['expenses_total']]);
    fputcsv($out, ['Net Profit', $closingData['net_profit']]);
    fputcsv($out, ['Expected Cash', $closingData['expected_cash']]);
    fputcsv($out, ['Card Total', $closingData['payments']['Card']]);
    fputcsv($out, ['bKash Total', $closingData['payments']['bKash']]);
    fclose($out);
    exit;
}

$pageTitle = 'Daily Closing Report - ShopEase';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Daily Register <span class="grad-text">Closing</span></h1>
        <p class="text-muted small mb-0">Balance cash drawers, reconcile payments, and archive end-of-day snapshots.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <form method="GET" class="d-flex align-items-center gap-2">
            <label for="dateSelect" class="visually-hidden">Select closing date</label>
            <input type="date" id="dateSelect" name="date" class="se-input se-input-pill" value="<?= e($selectedDate) ?>" onchange="this.form.submit()">
        </form>
        <?php
            $summaryText = APP_NAME . " Daily Summary (" . $selectedDate . ")\n"
                . "Invoices: " . (int)($closingData['invoices_count'] ?? 0) . "\n"
                . "Net Sales: " . formatCurrency($closingData['net_sales'] ?? 0) . "\n"
                . "Expenses: " . formatCurrency($closingData['expenses_total'] ?? 0) . "\n"
                . "Net Profit: " . formatCurrency($closingData['net_profit'] ?? 0);
        ?>
        <a href="https://wa.me/?text=<?= rawurlencode($summaryText) ?>" target="_blank" rel="noopener noreferrer"
           class="btn-ghost" style="color: #15A35A; border-color: #15A35A;" title="Send daily sales summary via WhatsApp">
            WhatsApp Summary
        </a>
        <a href="sms:?body=<?= rawurlencode($summaryText) ?>"
           class="btn-ghost" title="Send daily sales summary via SMS">
            SMS Summary
        </a>
        <a href="?date=<?= urlencode($selectedDate) ?>&export=csv"
           class="btn-ghost"
           aria-label="Export daily closing data for <?= e($selectedDate) ?> as CSV">
            CSV Export
        </a>
        <button type="button" class="btn-solid-dark" onclick="window.print()" aria-label="Print daily closing report">
            Print Report
        </button>
    </div>
</div>

<!-- Closing Status Banner -->
<?php if ($closingData['is_closed']): ?>
<div class="se-alert success mb-4 d-flex justify-content-between align-items-center px-3">
    <span>Register for <strong><?= e($selectedDate) ?></strong> was closed on <?= date('h:i A', strtotime($closingData['closing_record']['closed_at'])) ?></span>
    <span>Counted Cash: <?= formatCurrency($closingData['closing_record']['counted_cash']) ?> (Diff: <?= formatCurrency($closingData['closing_record']['cash_difference']) ?>)</span>
</div>
<?php endif; ?>

<!-- Daily Metrics Overview (4 Grid Cards) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="se-card p-3">
            <span class="small text-muted fw-semibold d-block mb-1">Completed Sales</span>
            <div class="h3 mb-1 total-val"><?= formatCurrency($closingData['net_sales']) ?></div>
            <span class="small text-muted"><?= $closingData['invoices_count'] ?> Invoices • Dis: -<?= formatCurrency($closingData['discounts']) ?></span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="se-card p-3">
            <span class="small text-muted fw-semibold d-block mb-1">COGS (Product Cost)</span>
            <div class="h3 mb-1 text-muted"><?= formatCurrency($closingData['cogs']) ?></div>
            <span class="small text-muted">Gross Profit: <?= formatCurrency($closingData['gross_profit']) ?></span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="se-card p-3">
            <span class="small text-muted fw-semibold d-block mb-1">Day's Expenses</span>
            <div class="h3 mb-1 text-danger">-<?= formatCurrency($closingData['expenses_total']) ?></div>
            <span class="small text-muted">Operating overheads</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="se-card p-3 text-white" style="background: var(--primary-grad); border: none;">
            <span class="small text-white-50 fw-semibold d-block mb-1">Day's Net Profit</span>
            <div class="h3 mb-1 text-white"><?= formatCurrency($closingData['net_profit']) ?></div>
            <span class="small text-white-50">Sales − COGS − Exp</span>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Payment Methods Breakdown -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100">
            <h2 class="h5 mb-3">Payment Breakdown</h2>
            <div class="d-flex flex-column gap-3">
                <?php 
                $net = max(0.01, $closingData['net_sales']);
                foreach ($closingData['payments'] as $type => $amt): 
                    $pct = min(100, round(($amt / $net) * 100, 1));
                ?>
                <div>
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span><?= e($type) ?> Payment</span>
                        <span><?= formatCurrency($amt) ?> (<?= $pct ?>%)</span>
                    </div>
                    <div style="height: 6px; border-radius: 999px; background: var(--bg); overflow: hidden;" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($type) ?> payment share">
                        <div style="height: 100%; width: <?= $pct ?>%; background: <?= ($type === 'Cash') ? 'var(--success)' : (($type === 'Card') ? 'var(--primary)' : 'var(--warning)') ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Cashier Shifts -->
            <h3 class="h6 mt-4 mb-2 pt-2 border-top">Staff Performance</h3>
            <div class="d-flex flex-column gap-1">
                <?php foreach ($closingData['cashiers'] as $c): ?>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span><?= e($c['name']) ?> (<?= $c['orders'] ?> bills)</span>
                        <span class="fw-semibold"><?= formatCurrency($c['revenue']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Cash Drawer Check & Register Close Action -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h2 class="h5 mb-2">Cash Drawer Audit</h2>
                <p class="text-muted small mb-3">Compare counted physical cash with system-expected cash.</p>

                <div class="p-3 mb-3 rounded" style="background: var(--bg); border: 1px solid var(--border);">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Expected Drawer Cash:</span>
                        <strong class="h6 mb-0" id="expectedCashVal" data-val="<?= $closingData['expected_cash'] ?>">
                            <?= formatCurrency($closingData['expected_cash']) ?>
                        </strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <label for="countedCashInput" class="small fw-semibold text-muted mb-0">Counted Physical Cash:</label>
                        <input type="number" step="0.01" id="countedCashInput" class="se-input text-end fw-bold"
                               value="<?= $closingData['is_closed'] ? $closingData['closing_record']['counted_cash'] : $closingData['expected_cash'] ?>"
                               style="width: 130px; font-size: 15px;" <?= $closingData['is_closed'] ? 'disabled' : '' ?> oninput="calcDifference()">
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                        <span class="small fw-semibold">Discrepancy / Difference:</span>
                        <span id="diffDisplay" class="status-pill success"><?= formatCurrency(0) ?> (Balanced)</span>
                    </div>
                </div>

                <?php if (!$closingData['is_closed']): ?>
                <div class="form-group mb-3">
                    <label class="form-label" for="closingNote">Closing Note</label>
                    <textarea id="closingNote" class="se-input" rows="2" placeholder="Float notes, shortages, or discrepancies..."></textarea>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!$closingData['is_closed']): ?>
            <p id="closeRegisterDesc" class="visually-hidden">
                This will permanently lock and archive the register for <?= e($selectedDate) ?>. This action cannot be undone.
            </p>
            <button type="button" id="btnSubmitDayClose" class="btn-success w-100 py-2 mt-3"
                    onclick="submitDayClose()"
                    aria-describedby="closeRegisterDesc">
                Close &amp; Archive Register for <?= e($selectedDate) ?>
            </button>
            <?php else: ?>
            <div class="text-center text-muted small py-2">
                This register is closed. Review historical record below.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Past Closings History -->
<div class="se-table-wrap">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0">Past Daily Closings Archive</h3>
        <span class="small text-muted"><?= $pastClosings['total'] ?> past closing records</span>
    </div>
    <table class="se-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Invoices</th>
                <th>Net Sales</th>
                <th>Expenses</th>
                <th>Net Profit</th>
                <th>Cash Diff</th>
                <th>Closed By</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pastClosings['items'] as $pc): ?>
            <tr>
                <td style="font-family: monospace; font-weight: 700;"><?= e($pc['closing_date']) ?></td>
                <td><?= (int)$pc['invoices_count'] ?></td>
                <td><?= formatCurrency($pc['gross_sales']) ?></td>
                <td style="color: var(--danger);">-<?= formatCurrency($pc['expenses_total']) ?></td>
                <td style="font-weight: 700; color: var(--primary);"><?= formatCurrency($pc['net_profit']) ?></td>
                <td>
                    <span class="status-pill <?= ((float)$pc['cash_difference'] >= 0) ? 'success' : 'danger' ?>" style="font-size: 11px;">
                        <?= formatCurrency($pc['cash_difference']) ?>
                    </span>
                </td>
                <td style="color: var(--muted);"><?= e($pc['closed_by_name'] ?? 'Admin') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function calcDifference() {
    const expected = parseFloat(document.getElementById('expectedCashVal').dataset.val) || 0;
    const counted = parseFloat(document.getElementById('countedCashInput').value) || 0;
    const diff = counted - expected;
    const diffElem = document.getElementById('diffDisplay');
    const cur = window.SHOPEASE_CURRENCY || '৳';

    if (Math.abs(diff) < 0.01) {
        diffElem.className = 'status-pill success';
        diffElem.textContent = `${cur}0.00 (Balanced)`;
    } else if (diff > 0) {
        diffElem.className = 'status-pill success';
        diffElem.textContent = `+${cur}${diff.toFixed(2)} (Overage)`;
    } else {
        diffElem.className = 'status-pill danger';
        diffElem.textContent = `-${cur}${Math.abs(diff).toFixed(2)} (Shortage)`;
    }
}

async function submitDayClose() {
    if (!confirm('Are you sure you want to officially close and lock the register for <?= e($selectedDate) ?>?')) {
        return;
    }

    const counted = parseFloat(document.getElementById('countedCashInput').value) || 0;
    const note = document.getElementById('closingNote').value;
    const closeBtn = document.getElementById('btnSubmitDayClose');

    window.ShopEaseUI?.setButtonLoading(closeBtn, true, 'Closing register...');

    try {
        const res = await fetchWithCsrf('<?= url('api/daily_closing.php') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                date: '<?= e($selectedDate) ?>',
                counted_cash: counted,
                note: note
            })
        });

        const json = await res.json();
        if (json.success) {
            window.ShopEaseUI?.setButtonSuccess(closeBtn, 'Register Closed', 0);
            showToast(json.message, 'success');
            setTimeout(() => window.location.reload(), 950);
        } else {
            window.ShopEaseUI?.setButtonLoading(closeBtn, false);
            showToast(json.message, 'danger');
        }
    } catch (e) {
        window.ShopEaseUI?.setButtonLoading(closeBtn, false);
        showToast('Failed to close register.', 'danger');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
