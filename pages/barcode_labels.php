<?php
/**
 * Barcode & QR Code Label Generator - ShopEase
 * Generates printable CODE128 barcodes and QR codes for products.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$search = trim($_GET['search'] ?? '');
$catalog = Product::getPaginated(1, 60, ['search' => $search]);
$products = $catalog['items'];

$pageTitle = 'Barcode & QR Labels - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Barcode &amp; <span class="grad-text">QR Labels</span></h1>
        <p class="text-muted small mb-0">Generate and print CODE128 barcodes and QR code stickers for your inventory.</p>
    </div>
    <button type="button" class="btn-primary-grad" onclick="window.print()">
        <span>Print Labels</span>
    </button>
</div>

<div class="filter-bar mb-4 no-print">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-8">
            <input type="text" name="search" class="se-input se-input-pill" placeholder="Search product name or SKU..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-4 text-end">
            <button type="submit" class="btn-primary-grad">Filter</button>
            <a href="<?= url('pages/barcode_labels.php') ?>" class="btn-ghost">Reset</a>
        </div>
    </form>
</div>

<style>
.label-card {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: 10px;
    padding: 14px;
    text-align: center;
    page-break-inside: avoid;
}
.qr-box canvas, .qr-box img {
    margin: 0 auto;
    display: block;
}
@media print {
    .sidebar, .topbar, .no-print { display: none !important; }
    .main-wrapper { margin-left: 0 !important; }
    .content-body { padding: 0 !important; }
    .label-card { border: 1px dashed #999 !important; background: #fff !important; color: #000 !important; }
}
</style>

<?php if (empty($products)): ?>
    <div class="se-card p-5 text-center text-muted">No products found to generate labels.</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($products as $p): ?>
    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="label-card h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="fw-bold small text-truncate"><?= e($p['name']) ?></div>
                <div class="fw-bold text-primary small mb-2"><?= formatCurrency($p['selling_price']) ?></div>
            </div>
            <div class="my-1">
                <svg class="barcode-svg" data-sku="<?= e($p['sku_code']) ?>" style="max-width: 100%; height: 48px;"></svg>
            </div>
            <div class="qr-box mt-2" data-qr="<?= e($p['sku_code']) ?>"></div>
            <div class="text-muted mt-1" style="font-size: 10px; font-family: monospace;"><?= e($p['sku_code']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof JsBarcode !== 'undefined') {
        document.querySelectorAll('.barcode-svg').forEach(svg => {
            const sku = svg.dataset.sku || 'SKU';
            try {
                JsBarcode(svg, sku, {
                    format: 'CODE128',
                    width: 1.5,
                    height: 38,
                    displayValue: false,
                    margin: 4
                });
            } catch (e) {}
        });
    }
    if (typeof QRCode !== 'undefined') {
        document.querySelectorAll('.qr-box').forEach(el => {
            const val = el.dataset.qr || '';
            if (val) {
                new QRCode(el, {
                    text: val,
                    width: 64,
                    height: 64,
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
