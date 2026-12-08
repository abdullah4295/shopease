<?php
/**
 * Invoice Viewer & Print Engine - ShopEase
 * Features dual print layouts: standard A4 corporate format and 80mm thermal POS receipt.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$saleId = (int)($_GET['id'] ?? 0);
$sale = Sale::getById($saleId);

if (!$sale) {
    http_response_code(404);
    die("Invoice not found or invalid transaction ID.");
}

// Access Control: Cashiers can only view their own invoices; Admins can view all
if (!Auth::isAdmin() && (int)$sale['cashier_id'] !== Auth::id()) {
    http_response_code(403);
    die("Access Denied: You do not have permission to view this invoice.");
}

$pageTitle = 'Invoice ' . e($sale['invoice_no']) . ' - ShopEase';

// Build plain-text receipt summary for WhatsApp / Email digital sharing
$waLines = [
    "*" . APP_NAME . " Digital Receipt*",
    "Invoice: " . $sale['invoice_no'],
    "Date: " . date('M d, Y h:i A', strtotime($sale['created_at'])),
    "Customer: " . ($sale['customer_name'] ?: 'Walk-in Customer'),
    "------------------------"
];
foreach ($sale['items'] as $it) {
    $waLines[] = $it['product_name'] . " x" . (int)$it['quantity'] . " = " . formatCurrency($it['subtotal']);
}
$waLines[] = "------------------------";
if ((float)($sale['tax_amount'] ?? 0) > 0) {
    $waLines[] = "VAT/Tax (" . number_format((float)$sale['tax_rate'], 1) . "%): " . formatCurrency($sale['tax_amount']);
}
$waLines[] = "*Total: " . formatCurrency($sale['total_amount']) . "*";
if ((float)($sale['due_amount'] ?? 0) > 0) {
    $waLines[] = "Paid: " . formatCurrency($sale['paid_amount']) . " | Due: " . formatCurrency($sale['due_amount']);
}
$waLines[] = "Thank you for shopping with " . APP_NAME . "!";
$shareText = implode("\n", $waLines);
$waPhone = preg_replace('/[^0-9]/', '', (string)($sale['customer_phone'] ?? ''));
$waUrl = "https://wa.me/" . $waPhone . "?text=" . rawurlencode($shareText);
$mailtoUrl = "mailto:?subject=" . rawurlencode(APP_NAME . " Invoice " . $sale['invoice_no']) . "&body=" . rawurlencode($shareText);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <script>
        (function() {
            const saved = localStorage.getItem('shopease_theme');
            if (saved) {
                document.documentElement.setAttribute('data-theme', saved);
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css">
    <link rel="stylesheet" href="<?= asset('css/theme.css') ?>">
    <script src="<?= asset('js/ui-interactions.js') ?>" defer></script>

    <style>
        /* Screen-only: clean card invoice wrapper */
        .invoice-box {
            max-width: 800px;
            margin: 40px auto;
            background: var(--surface);
            color: var(--ink);
            padding: 40px;
            border-radius: var(--radius-card);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-card);
        }
        /* Screen-only table styles for .se-table on invoice */
        .inv-table th {
            background: var(--bg);
            padding: 10px 14px;
            font-size: 12.5px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
        }
        .inv-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
        }
        #invoiceQrCode {
            width: 148px;
            height: 148px;
            margin: 0 auto 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
        }
        #invoiceQrCode img,
        #invoiceQrCode canvas,
        #invoiceQrCode table {
            display: block !important;
            width: 132px !important;
            height: 132px !important;
        }

        /* Screen thermal preview mode */
        .invoice-box.thermal-preview-80 { max-width: 80mm; padding: 14px; font-family: monospace; }
        .invoice-box.thermal-preview-58 { max-width: 58mm; padding: 10px; font-family: monospace; font-size: 11px; }

        /* 80mm / 58mm Thermal Receipt Print Styles */
        @media print {
            body { background: #FFF !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .invoice-box {
                max-width: 80mm !important;
                width: 80mm !important;
                margin: 0 !important;
                padding: 10px !important;
                border: none !important;
                box-shadow: none !important;
                font-size: 11px !important;
            }
            .invoice-box.thermal-preview-58 {
                max-width: 58mm !important;
                width: 58mm !important;
                font-size: 10px !important;
            }
            .inv-table th, .inv-table td { padding: 6px 4px !important; font-size: 10px !important; }
            .total-val { font-size: 14px !important; }
        }
    </style>
</head>
<body style="background: var(--bg); padding: 20px;">

<!-- Screen-only toolbar -->
<div class="no-print d-flex justify-content-between align-items-center flex-wrap gap-2 mx-auto mb-3" style="max-width: 800px;">
    <a href="<?= url('pages/pos.php') ?>" class="btn-ghost" aria-label="Back to 3D POS">
        ← Back to 3D POS
    </a>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-ghost" style="color: #15A35A; border-color: #15A35A;" title="Send digital receipt via WhatsApp">
            WhatsApp Receipt
        </a>
        <a href="<?= e($mailtoUrl) ?>" class="btn-ghost" title="Send digital receipt via Email">
            Email Invoice
        </a>
        <a href="<?= url('pages/returns.php?sale_id=' . (int)$sale['id']) ?>" class="btn-ghost" title="Return / Refund items">
            Return / Refund
        </a>
        <button type="button" class="btn-ghost" onclick="setReceiptMode('80mm')">80mm Thermal</button>
        <button type="button" class="btn-ghost" onclick="setReceiptMode('58mm')">58mm Thermal</button>
        <button onclick="window.print()"
                class="btn-primary-grad"
                aria-label="Print invoice <?= e($sale['invoice_no']) ?> (A4 or 80mm thermal)">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            <span>Print Invoice</span>
        </button>
    </div>
</div>

<div class="invoice-box" id="invoiceBox">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="brand-icon-box" style="width: 32px; height: 32px; font-size: 15px;">S</div>
                <h1 class="h4 mb-0"><?= APP_NAME ?></h1>
            </div>
            <p class="text-muted small mb-0">3D Shop Inventory &amp; Retail Systems</p>
            <p class="text-muted small mb-0">Dhaka, Bangladesh • support@shopease.local</p>
        </div>
        <div class="text-end">
            <div class="status-pill success mb-1">Paid • <?= e($sale['payment_type']) ?></div>
            <h2 class="h5 mb-0" style="font-family: monospace;"><?= e($sale['invoice_no']) ?></h2>
            <div class="small text-muted"><?= date('M d, Y • h:i A', strtotime($sale['created_at'])) ?></div>
        </div>
    </div>

    <!-- Metadata -->
    <div class="row g-3 mb-4">
        <div class="col-6">
            <span class="text-muted small d-block">Billed To:</span>
            <strong><?= e($sale['customer_name'] ?: 'Walk-in Customer') ?></strong>
            <?php if (!empty($sale['customer_phone'])): ?>
                <div class="small text-muted"><?= e($sale['customer_phone']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-6 text-end">
            <span class="text-muted small d-block">Served By:</span>
            <strong><?= e($sale['cashier_name']) ?></strong>
            <div class="small text-muted">Register Terminal #1</div>
        </div>
    </div>

    <!-- Items Table — .se-table for screen readability; .inv-table for print sizing -->
    <table class="w-100 inv-table se-table mb-4">
        <thead>
            <tr>
                <th>Item Description</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sale['items'] as $item): ?>
            <tr>
                <td>
                    <div class="fw-semibold"><?= e($item['product_name']) ?></div>
                    <span class="small text-muted" style="font-family: monospace; font-size: 11px;"><?= e($item['sku_code'] ?? 'SKU-ITEM') ?></span>
                </td>
                <td class="text-center"><?= (int)$item['quantity'] ?></td>
                <td class="text-end"><?= formatCurrency($item['unit_price']) ?></td>
                <td class="text-end fw-semibold"><?= formatCurrency($item['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals Summary -->
    <div class="d-flex justify-content-end">
        <div style="width: 280px;">
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Subtotal:</span>
                <span class="fw-semibold"><?= formatCurrency($sale['subtotal']) ?></span>
            </div>
            <?php if ((float)$sale['discount_amount'] > 0): ?>
            <div class="d-flex justify-content-between py-1 small text-success">
                <span>Discount Applied:</span>
                <span>-<?= formatCurrency($sale['discount_amount']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ((float)($sale['loyalty_discount'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between py-1 small text-success">
                <span>Loyalty Redeemed (<?= (int)$sale['points_redeemed'] ?> pts):</span>
                <span>-<?= formatCurrency($sale['loyalty_discount']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ((float)($sale['tax_amount'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">VAT / Tax (<?= number_format((float)$sale['tax_rate'], 1) ?>%):</span>
                <span>+<?= formatCurrency($sale['tax_amount']) ?></span>
            </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between py-2 border-top border-dark mt-2">
                <span class="fw-bold">Total Amount:</span>
                <span class="total-val grad-text" style="font-size: 20px;"><?= formatCurrency($sale['total_amount']) ?></span>
            </div>
            <?php if (!empty($sale['payment_split_json'])):
                $splits = json_decode($sale['payment_split_json'], true);
                if (is_array($splits)): ?>
                <div class="small text-muted border-top pt-2 mt-1">
                    <strong>Split Payment:</strong>
                    <?php foreach ($splits as $m => $amt): if ((float)$amt > 0): ?>
                        <div><?= e($m) ?>: <?= formatCurrency((float)$amt) ?></div>
                    <?php endif; endforeach; ?>
                </div>
            <?php endif; endif; ?>
            <?php if ((float)($sale['due_amount'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between py-1 small text-success mt-1">
                <span>Paid Now:</span>
                <span><?= formatCurrency($sale['paid_amount']) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 small text-danger fw-bold">
                <span>Due Balance:</span>
                <span><?= formatCurrency($sale['due_amount']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ((int)($sale['points_earned'] ?? 0) > 0): ?>
            <div class="small text-muted text-end mt-1">
                Loyalty Earned: +<?= (int)$sale['points_earned'] ?> pts
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center pt-4 border-top mt-4 text-muted small">
        <div id="invoiceQrCode" style="border-radius: 6px; border: 1px solid #e5e5e5;"></div>
        <div style="font-size: 10px; margin-bottom: 6px;">Scan QR to verify <?= e($sale['invoice_no']) ?></div>
        Thank you for shopping with ShopEase! Please retain this receipt for warranty and returns.
    </div>
</div>

<script src="<?= asset('js/qrcode.min.js') ?>"></script>
<script>
(function () {
    const qrEl = document.getElementById('invoiceQrCode');
    if (!qrEl || typeof QRCode === 'undefined') return;
    const payload = <?= json_encode(
        rtrim(url('pages/invoice.php?id=' . (int)$sale['id']), '') 
        . "\n" . $sale['invoice_no']
        . ' | ' . formatCurrency($sale['total_amount'])
    ) ?>;
    new QRCode(qrEl, {
        text: payload,
        width: 132,
        height: 132,
        colorDark: '#14131F',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
    });
})();
function setReceiptMode(mode) {
    const box = document.getElementById('invoiceBox');
    if (!box) return;
    box.classList.remove('thermal-preview-80', 'thermal-preview-58');
    if (mode === '80mm') box.classList.add('thermal-preview-80');
    if (mode === '58mm') box.classList.add('thermal-preview-58');
}
</script>

</body>
</html>
