<?php
/**
 * AI Sales & Stockout Forecasting - ShopEase
 * Weighted demand velocity predictions, stockout countdown, and automated reorder recommendations.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$data = Forecast::getProductForecasts();
$items = $data['items'];

$chartItems = array_slice($items, 0, 8);
$chartLabels = array_map(static fn($i) => mb_strimwidth($i['name'], 0, 18, '...'), $chartItems);
$chartStock = array_map(static fn($i) => $i['stock_quantity'], $chartItems);
$chartPred14 = array_map(static fn($i) => (int)round($i['daily_velocity'] * 14), $chartItems);

$pageTitle = 'AI Sales Forecasting - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">AI Sales &amp; <span class="grad-text">Stockout Forecast</span></h1>
        <p class="text-muted small mb-0">Weighted demand velocity predictions based on 7-day momentum and 30-day sales history.</p>
    </div>
    <a href="<?= url('pages/purchases.php') ?>" class="btn-primary-grad">
        <span>Create Reorder PO</span>
    </a>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card p-3 h-100">
            <span class="small text-muted fw-semibold d-block mb-1">Predicted 7-Day Revenue</span>
            <div class="h4 fw-bold mb-0" style="color: var(--primary);"><?= formatCurrency($data['pred_7d_revenue']) ?></div>
            <span class="text-muted" style="font-size: 11px;">Based on active velocity</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card p-3 h-100">
            <span class="small text-muted fw-semibold d-block mb-1">Predicted 30-Day Revenue</span>
            <div class="h4 fw-bold mb-0 text-success"><?= formatCurrency($data['pred_30d_revenue']) ?></div>
            <span class="text-muted" style="font-size: 11px;">Projected monthly run-rate</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card p-3 h-100">
            <span class="small text-muted fw-semibold d-block mb-1">Critical Stockouts (&le;3d)</span>
            <div class="h4 fw-bold mb-0 text-danger"><?= (int)$data['critical_count'] ?></div>
            <span class="text-muted" style="font-size: 11px;">Immediate restock needed</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card p-3 h-100">
            <span class="small text-muted fw-semibold d-block mb-1">Reorder Soon (&le;7d)</span>
            <div class="h4 fw-bold mb-0 text-warning"><?= (int)$data['reorder_count'] ?></div>
            <span class="text-muted" style="font-size: 11px;">Plan supplier PO this week</span>
        </div>
    </div>
</div>

<!-- Chart: Current Stock vs 14-Day Predicted Demand -->
<div class="se-card p-4 mb-4">
    <h2 class="h6 mb-3">Top Movers: Current Stock vs Predicted 14-Day Demand</h2>
    <div style="height: 260px;">
        <canvas id="forecastChart"></canvas>
    </div>
</div>

<!-- Product-Level AI Forecast Table -->
<div class="se-table-wrap">
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="col-right">Current Stock</th>
                    <th class="col-right">Sold (7d / 30d)</th>
                    <th class="col-right">Daily Velocity</th>
                    <th class="col-right">Pred. 30d Demand</th>
                    <th class="col-right">Days Until Stockout</th>
                    <th class="col-right">Recommended Reorder</th>
                    <th class="col-right">Urgency</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">No active products available for forecasting.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it):
                        $urgClass = match ($it['urgency']) {
                            'Critical'     => 'danger',
                            'Reorder Soon' => 'warning',
                            'Watch'        => 'info',
                            default        => 'success',
                        };
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold small"><?= e($it['name']) ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?= e($it['sku_code']) ?> • <?= e($it['category_name']) ?></div>
                        </td>
                        <td class="col-right fw-semibold"><?= (int)$it['stock_quantity'] ?></td>
                        <td class="col-right small text-muted"><?= (int)$it['sold_7d'] ?> / <?= (int)$it['sold_30d'] ?></td>
                        <td class="col-right small"><?= number_format($it['daily_velocity'], 2) ?>/day</td>
                        <td class="col-right fw-semibold"><?= (int)$it['pred_30d_units'] ?> units</td>
                        <td class="col-right small fw-bold">
                            <?= $it['days_until_stockout'] >= 999 ? '∞ (No sales)' : (int)$it['days_until_stockout'] . ' days' ?>
                        </td>
                        <td class="col-right">
                            <?php if ($it['recommended_reorder'] > 0): ?>
                                <span class="fw-bold text-primary">+<?= (int)$it['recommended_reorder'] ?> units</span>
                            <?php else: ?>
                                <span class="text-muted small">Sufficient</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-right">
                            <span class="status-pill <?= $urgClass ?>" style="font-size: 10.5px;"><?= e($it['urgency']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('forecastChart');
    if (!ctx || typeof Chart === 'undefined') return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Current Stock',
                    data: <?= json_encode($chartStock) ?>,
                    backgroundColor: 'rgba(91, 79, 232, 0.75)',
                    borderRadius: 6
                },
                {
                    label: 'Predicted 14-Day Demand',
                    data: <?= json_encode($chartPred14) ?>,
                    backgroundColor: 'rgba(212, 163, 115, 0.85)',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
