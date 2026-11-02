<?php
/**
 * Executive Dashboard - ShopEase
 * KPI Cards with requestAnimationFrame counter, Chart.js 4 charts, and Low Stock Alert stub.
 * Role Guard: Admin Only
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

$kpis = Report::getDashboardKpis();
$monthlyData = Report::getMonthlyChartData();
$categoryExpenses = Expense::getCategoryTotals(date('Y-m-01'), date('Y-m-d'));
$topProducts = Report::getTopProducts(5);
$lowStockAlerts = LowStockChecker::check();
$expiringSoon = Product::getExpiringSoon(15);

$pageTitle = 'Executive Dashboard - ShopEase';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Chart.js 4 CDN (Loaded only on pages that use it) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Executive <span class="grad-text">Dashboard</span></h1>
        <p class="text-muted small mb-0">Monthly business overview, cashflow analytics, and stock health.</p>
    </div>
    <div>
        <span class="status-pill neutral">
            <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--success);"></span>
            Live Sync • <?= date('F Y') ?>
        </span>
    </div>
</div>

<!-- KPI Row: 3 Standard Cards + 1 Featured Net Profit Card -->
<div class="row g-3 mb-4">
    <!-- Card 1: Gross Sales -->
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card">
            <div class="kpi-card-header">
                <span class="kpi-card-label">Monthly Sales</span>
                <div class="kpi-card-icon" style="background: rgba(109,91,240,0.1); color: var(--primary);">
                    <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="kpi-card-value kpi-num" data-target="<?= $kpis['gross_sales'] ?>" data-prefix="<?= CURRENCY_SYMBOL ?>"><?= formatCurrency(0) ?></div>
            <div class="kpi-card-footer">
                <span class="kpi-card-meta">This month</span>
                <span class="kpi-card-meta">Gross</span>
            </div>
        </div>
    </div>

    <!-- Card 2: Operating Expenses -->
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card">
            <div class="kpi-card-header">
                <span class="kpi-card-label">Operating Expenses</span>
                <div class="kpi-card-icon" style="background: var(--danger-bg); color: var(--danger);">
                    <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path></svg>
                </div>
            </div>
            <div class="kpi-card-value kpi-num" data-target="<?= $kpis['total_expenses'] ?>" data-prefix="<?= CURRENCY_SYMBOL ?>"><?= formatCurrency(0) ?></div>
            <div class="kpi-card-footer">
                <span class="kpi-card-meta">This month</span>
                <span class="kpi-card-meta">Overhead</span>
            </div>
        </div>
    </div>

    <!-- Card 3: Invoices Count -->
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card">
            <div class="kpi-card-header">
                <span class="kpi-card-label">Completed Orders</span>
                <div class="kpi-card-icon" style="background: rgba(21,163,90,0.1); color: var(--success);">
                    <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
            </div>
            <div class="kpi-card-value kpi-num" data-target="<?= $kpis['invoices_count'] ?>" data-prefix="">0</div>
            <div class="kpi-card-footer">
                <span class="kpi-card-meta"><?= $kpis['invoices_count'] ?> invoices</span>
                <span class="kpi-card-meta">Avg <?= $kpis['invoices_count'] ? formatCurrency($kpis['gross_sales'] / $kpis['invoices_count']) : formatCurrency(0) ?></span>
            </div>
        </div>
    </div>

    <!-- Card 4: Net Profit (Restrained Reusable Treatment) -->
    <div class="col-sm-6 col-lg-3">
        <div class="kpi-card kpi-card-featured">
            <div class="kpi-card-header">
                <span class="kpi-card-label">Net Profit</span>
                <div class="kpi-card-icon" style="background: rgba(109,91,240,0.12); color: var(--primary);">
                    <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                </div>
            </div>
            <div class="kpi-card-value kpi-num" data-target="<?= $kpis['net_profit'] ?>" data-prefix="<?= CURRENCY_SYMBOL ?>"><?= formatCurrency(0) ?></div>
            <div class="kpi-card-footer">
                <span class="status-pill info sm">Sales − COGS − Exp</span>
                <span class="kpi-card-meta">Net Margin</span>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row: Monthly Performance + Donut Expenses -->
<div class="row g-3 mb-4">
    <!-- Monthly Bar Chart -->
    <div class="col-lg-8">
        <div class="se-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Revenue &amp; Net Profit Trend</h2>
                <span class="text-muted small">Past 6 Months</span>
            </div>
            <div style="height: 280px; position: relative;">
                <canvas id="monthlySalesChart" aria-label="Monthly sales bar chart" role="img"></canvas>
            </div>
        </div>
    </div>

    <!-- Donut Chart: Expenses by Category -->
    <div class="col-lg-4">
        <div class="se-card p-4 h-100">
            <h2 class="h5 mb-3">Expenses Breakdown</h2>
            <div style="height: 180px; position: relative;" class="mb-3">
                <canvas id="expenseDonutChart" aria-label="Expense breakdown donut chart" role="img"></canvas>
            </div>
            <div class="d-flex flex-column gap-2 border-top pt-3">
                <?php foreach ($categoryExpenses as $idx => $ce): ?>
                    <div class="d-flex justify-content-between align-items-center small">
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: <?= ['#6D5BF0', '#9333EA', '#15A35A', '#F2994A', '#E5484D', '#6B6B7D'][$idx % 6] ?>;"></span>
                            <span><?= e($ce['category']) ?></span>
                        </div>
                        <span class="fw-semibold"><?= formatCurrency($ce['total']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row: Low Stock Alerts + Top 5 Products -->
<div class="row g-3">
    <!-- Low Stock Alert Card -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h5 mb-0">Low Stock Warning</h2>
                    <span class="status-pill <?= count($lowStockAlerts) > 0 ? 'danger' : 'success' ?>" style="font-size: 11px;">
                        <?= count($lowStockAlerts) > 0 ? count($lowStockAlerts) . ' Alert' . (count($lowStockAlerts) > 1 ? 's' : '') : 'Stock Healthy' ?>
                    </span>
                </div>
                <a href="<?= url('pages/products.php?stock_status=low') ?>" class="small text-decoration-none" style="color: var(--primary);">View Inventory</a>
            </div>

            <?php if (empty($lowStockAlerts)): ?>
                <div class="p-4 rounded text-center" style="background: var(--bg); border: 1.5px dashed var(--border);">
                    <svg style="width: 32px; height: 32px; color: var(--success); opacity: 0.7; margin-bottom: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <div class="fw-semibold small text-success mb-1">Inventory Levels Healthy</div>
                    <p class="small text-muted mb-0" style="font-size: 12px;">All active products are currently above their minimum reorder thresholds.</p>
                </div>
            <?php else: ?>
                <div class="se-table-wrap" style="max-height: 220px; overflow-y: auto;">
                    <table class="se-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU / Category</th>
                                <th class="col-right">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockAlerts as $item): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($item['name']) ?></td>
                                <td class="text-muted" style="font-size: 10.5px;"><?= e($item['sku_code']) ?> • <?= e($item['category_name'] ?? 'General') ?></td>
                                <td class="col-right"><span class="status-pill danger" style="font-size: 11px; white-space: nowrap;"><?= (int)$item['stock_quantity'] ?> left</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top Selling Products Card -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Top Performing Products</h2>
                <span class="text-muted small">By Units Sold</span>
            </div>

            <div class="d-flex flex-column gap-2">
                <?php foreach ($topProducts as $idx => $tp): ?>
                <div class="d-flex justify-content-between align-items-center p-2 rounded" style="background: var(--bg);">
                    <div class="d-flex align-items-center gap-3">
                        <span class="fw-bold" style="font-family: 'Space Grotesk', sans-serif; color: var(--primary); font-size: 14px;">#<?= $idx + 1 ?></span>
                        <div>
                            <div class="small fw-semibold text-truncate" style="max-width: 220px;"><?= e($tp['product_name']) ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?= (int)$tp['total_qty'] ?> units sold</div>
                        </div>
                    </div>
                    <span class="fw-bold" style="font-family: 'Space Grotesk', sans-serif; font-size: 14px;">
                        <?= formatCurrency($tp['total_revenue']) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Stock Expiry Alerts (7 / 15 Days) -->
<div class="row g-3 mt-1">
    <div class="col-12">
        <div class="se-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h5 mb-0">Stock Expiry Alerts (Next 15 Days)</h2>
                    <span class="status-pill <?= count($expiringSoon) > 0 ? 'warning' : 'success' ?>" style="font-size: 11px;">
                        <?= count($expiringSoon) > 0 ? count($expiringSoon) . ' Expiring / Expired' : 'No Expiring Stock' ?>
                    </span>
                </div>
                <a href="<?= url('pages/products.php') ?>" class="small text-decoration-none" style="color: var(--primary);">Manage Expiry Dates</a>
            </div>
            <?php if (empty($expiringSoon)): ?>
                <div class="p-3 rounded text-center text-muted small" style="background: var(--bg); border: 1px dashed var(--border);">
                    No active products are expired or expiring within the next 15 days.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="se-table mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Expiry Date</th>
                                <th>Stock</th>
                                <th class="col-right">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expiringSoon as $ex):
                                $daysLeft = (int)$ex['days_left'];
                                $badgeClass = $daysLeft < 0 ? 'danger' : ($daysLeft <= 7 ? 'danger' : 'warning');
                                $badgeText = $daysLeft < 0 ? 'Expired (' . abs($daysLeft) . 'd ago)' : ($daysLeft === 0 ? 'Expires Today' : $daysLeft . ' days left');
                            ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($ex['name']) ?></td>
                                <td class="text-muted small" style="font-family: monospace;"><?= e($ex['sku_code']) ?></td>
                                <td class="small"><?= e($ex['expiry_date']) ?></td>
                                <td class="small"><?= (int)$ex['stock_quantity'] ?> units</td>
                                <td class="col-right"><span class="status-pill <?= $badgeClass ?>" style="font-size: 11px;"><?= e($badgeText) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- requestAnimationFrame Number Counter & Chart.js Config -->
<script src="<?= asset('js/tilt.js') ?>"></script>
<script>
// 1. requestAnimationFrame Smooth Number Counter
function animateCounters() {
    const counters = document.querySelectorAll('.kpi-num');
    counters.forEach(counter => {
        const target = parseFloat(counter.dataset.target) || 0;
        const prefix = counter.dataset.prefix || '';
        const duration = 1200; // ms
        const startTime = performance.now();

        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            // Ease-out cubic
            const ease = 1 - Math.pow(1 - progress, 3);
            const current = target * ease;

            if (prefix) {
                counter.textContent = prefix + current.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            } else {
                counter.textContent = Math.round(current).toLocaleString();
            }

            if (progress < 1) {
                requestAnimationFrame(update);
            }
        }

        requestAnimationFrame(update);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    animateCounters();
    initDashboardCharts();
});

// 2. Chart.js 4 Configuration (Violet-Glass Styling)
function initDashboardCharts() {
    const monthlyData = <?= json_encode($monthlyData) ?>;
    const catData = <?= json_encode($categoryExpenses) ?>;

    // Monthly Bar Chart
    const ctxBar = document.getElementById('monthlySalesChart')?.getContext('2d');
    if (ctxBar) {
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: monthlyData.map(d => d.label),
                datasets: [
                    {
                        label: 'Sales Revenue',
                        data: monthlyData.map(d => d.sales),
                        backgroundColor: 'rgba(109, 91, 240, 0.45)',
                        hoverBackgroundColor: '#6D5BF0',
                        borderRadius: 6
                    },
                    {
                        label: 'Net Profit',
                        data: monthlyData.map(d => d.net_profit),
                        backgroundColor: '#9333EA',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { family: 'Inter', size: 12 } } }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { grid: { color: '#E7E5F2' }, ticks: { callback: v => '<?= CURRENCY_SYMBOL ?>' + v } }
                }
            }
        });
    }

    // Expense Donut Chart
    const ctxDonut = document.getElementById('expenseDonutChart')?.getContext('2d');
    if (ctxDonut) {
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: catData.map(c => c.category),
                datasets: [{
                    data: catData.map(c => parseFloat(c.total)),
                    backgroundColor: ['#6D5BF0', '#9333EA', '#15A35A', '#F2994A', '#E5484D', '#6B6B7D'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false } }
            }
        });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
