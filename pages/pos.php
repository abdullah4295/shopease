<?php
/**
 * 3D POS Terminal - ShopEase
 * High-speed POS sales terminal matching Section 13 approved UI.
 * Integrates <model-viewer> 3D thumbnails, real-time cart, atomic checkout, and F8 hold bill.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();
$isPosAdmin = Auth::isAdmin();

$categories = Category::getAll();
$initialPosResult = Product::getPaginated(1, 30, []);
$initialPosItems = Product::formatApiList($initialPosResult['items'], $isPosAdmin);
$pageTitle = 'POS Terminal - ShopEase';
require_once __DIR__ . '/../includes/header.php';
?>
<style>
.content-body:has(.pos-terminal) {
    display: flex;
    flex-direction: column;
    height: calc(100dvh - 64px);
    max-height: calc(100dvh - 64px);
    overflow: hidden;
    padding: 14px;
}
.pos-terminal {
    flex: 1;
    min-height: 0;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 380px;
    gap: 14px;
}
.pos-catalog,
.pos-ticket { min-height: 0; min-width: 0; }
.pos-catalog { display: flex; flex-direction: column; gap: 12px; }
.pos-toolbar {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    flex: 0 0 auto;
}
.pos-toolbar-row { display: flex; gap: 8px; align-items: center; }
.pos-toolbar-row .pos-search { flex: 1; min-width: 0; }
.pos-scan-btn { flex-shrink: 0; padding: 8px 14px; white-space: nowrap; }
#categoryFilterBar { scrollbar-width: none; }
#categoryFilterBar::-webkit-scrollbar { display: none; }
#posProductGrid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(168px, 1fr));
    grid-auto-rows: max-content;
    gap: 12px;
    align-content: start;
    align-items: start;
    overflow: auto;
    min-height: 0;
    flex: 1 1 auto;
    padding-bottom: 8px;
}
#posProductGrid > .pos-product-card {
    height: auto;
    min-height: 228px;
    align-self: start;
}
.pos-terminal .pos-product-card {
    display: flex;
    flex-direction: column;
    gap: 0;
    padding: 0;
    overflow: hidden;
    cursor: pointer;
    border-radius: 14px;
    flex-shrink: 0;
}
.pos-product-open {
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    padding: 10px 10px 8px;
    border: 0;
    background: transparent;
    color: inherit;
    text-align: left;
    cursor: pointer;
    flex: 0 0 auto;
}
.pos-terminal .pos-product-media {
    height: 128px;
    min-height: 128px;
    flex: 0 0 128px;
    margin: 0;
    border-radius: 10px;
}
.pos-terminal .pos-product-image,
.pos-terminal .pos-product-model {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.pos-terminal .pos-product-name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    white-space: normal;
    min-height: 34px;
    font-size: 13.5px;
    line-height: 1.3;
}
.pos-product-copy { min-width: 0; flex: 0 0 auto; }
.pos-product-meta { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
.pos-terminal .pos-product-price { font-size: 14px; }
.pos-product-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    padding: 8px 10px 10px;
    border-top: 1px solid var(--border);
}
.pos-product-sku { font-size: 11px; color: var(--muted); font-family: ui-monospace, monospace; }
.pos-terminal .pos-product-add { width: auto; height: 32px; padding: 0 12px; border-radius: 999px; font-size: 12.5px; }
.pos-ticket { display: flex; }
.pos-terminal .pos-cart-panel {
    position: static;
    top: auto;
    width: 100%;
    height: 100%;
    max-height: none;
    overflow: hidden;
    margin: 0;
}
.pos-ticket-scroll { flex: 1 1 auto; min-height: 0; overflow: auto; }
.pos-ticket-pay { flex: 0 0 auto; }
.pos-terminal #cartItemsList { max-height: none !important; overflow: visible; }
.pos-line {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    gap: 8px;
    align-items: center;
    padding: 8px;
    border-radius: 10px;
    background: var(--bg);
}
.pos-line-name { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pos-line-meta { font-size: 11px; color: var(--muted); }
.pos-line-total { font-size: 13px; font-weight: 700; white-space: nowrap; }
.pos-sheet-close { display: none; }
.pos-bill-dock, .pos-bill-backdrop { display: none; }

@media (max-width: 991.98px) {
    .content-body:has(.pos-terminal) {
        height: calc(100dvh - 64px);
        max-height: calc(100dvh - 64px);
        padding: 10px 10px 0;
    }
    .pos-terminal {
        display: flex;
        flex-direction: column;
        padding-bottom: 78px;
    }
    .pos-catalog { flex: 1; overflow: hidden; }
    #posProductGrid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    #posProductGrid > .pos-product-card { min-height: 214px; }
    .pos-terminal .pos-product-media {
        height: 118px;
        min-height: 118px;
        flex-basis: 118px;
    }
    .pos-ticket {
        position: fixed;
        left: 10px;
        right: 10px;
        bottom: 78px;
        z-index: 140;
        height: min(74vh, 640px);
        transform: translateY(120%);
        transition: transform 220ms ease;
    }
    .pos-terminal.is-bill-open .pos-ticket { transform: translateY(0); }
    .pos-bill-backdrop {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(20, 19, 31, 0.46);
        z-index: 130;
        opacity: 0;
        pointer-events: none;
        transition: opacity 180ms ease;
    }
    .pos-terminal.is-bill-open .pos-bill-backdrop { opacity: 1; pointer-events: auto; }
    .pos-bill-dock {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        position: fixed;
        left: 10px;
        right: 10px;
        bottom: 10px;
        z-index: 150;
        height: 58px;
        padding: 8px 8px 8px 16px;
        border: 0;
        border-radius: 16px;
        background: var(--ink);
        color: #fff;
        box-shadow: 0 10px 24px rgba(20, 19, 31, 0.28);
        cursor: pointer;
    }
    .pos-bill-dock-count { display: block; font-size: 11px; opacity: 0.72; }
    .pos-bill-dock-total { font-family: 'Space Grotesk', sans-serif; font-size: 18px; font-weight: 700; }
    .pos-bill-dock-action {
        background: #fff;
        color: var(--ink);
        border-radius: 12px;
        padding: 8px 12px;
        font-size: 13px;
        font-weight: 700;
    }
    .pos-sheet-close { display: inline-flex; }
}
@media (max-width: 576px) {
    .content-body:has(.pos-terminal) {
        height: calc(100dvh - 60px);
        max-height: calc(100dvh - 60px);
    }
}
</style>

<div class="pos-terminal" id="posTerminal">
    <section class="pos-catalog" aria-label="Products">
        <div class="se-card pos-toolbar">
            <div class="pos-toolbar-row">
                <div class="position-relative pos-search">
                    <svg style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="posSearchInput" class="se-input se-input-pill" style="padding-left: 38px;" placeholder="Search name or SKU" aria-label="Search products by name or SKU">
                </div>
                <button type="button" class="btn-primary-grad pos-scan-btn" id="btnOpenScanner" onclick="openBarcodeScanner()">Scan</button>
            </div>
            <div class="d-flex gap-1 overflow-x-auto" id="categoryFilterBar">
                <button type="button" class="status-pill success cat-filter-btn" data-cat="" style="cursor: pointer; border: none;">All</button>
                <?php foreach ($categories as $cat): ?>
                    <button type="button" class="status-pill neutral cat-filter-btn" data-cat="<?= (int)$cat['id'] ?>" style="cursor: pointer; border: none;">
                        <?= e($cat['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="posProductGrid" aria-live="polite"></div>
    </section>

    <aside class="pos-ticket" id="posTicket" aria-label="Bill">
        <?php require_once __DIR__ . '/../includes/pos_cart.php'; ?>
    </aside>

    <div class="pos-bill-backdrop" onclick="togglePosBill(false)"></div>
    <button type="button" class="pos-bill-dock" id="posBillDock" onclick="togglePosBill()">
        <span>
            <span class="pos-bill-dock-count" id="posBillCount">0 items</span>
            <span class="pos-bill-dock-total" id="posBillTotal"><?= formatCurrency(0) ?></span>
        </span>
        <span class="pos-bill-dock-action" id="posBillAction">View bill</span>
    </button>
</div>

<div id="posProductDetail" class="se-modal-backdrop" style="display:none; z-index:1085;" role="dialog" aria-modal="true" aria-labelledby="posDetailName">
    <div class="se-modal" style="max-width: 460px;">
        <div class="se-modal-header">
            <div>
                <h3 class="se-modal-title" id="posDetailName">Product</h3>
                <span class="text-muted small" id="posDetailSku"></span>
            </div>
            <button type="button" class="se-modal-close" onclick="closePosDetail()" aria-label="Close product details">&#x2715;</button>
        </div>
        <div id="posDetailImage" style="height: 180px; border-radius: 12px; overflow: hidden; background: var(--bg); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; margin-bottom: 14px;"></div>
        <div id="posDetailFacts" style="display: grid; gap: 8px; margin-bottom: 16px;"></div>
        <div class="d-flex gap-2">
            <button type="button" class="btn-ghost flex-fill" onclick="closePosDetail()">Close</button>
            <button type="button" class="btn-primary-grad flex-fill" id="posDetailAdd" onclick="addPosDetailToCart()">Add to bill</button>
        </div>
    </div>
</div>

<!-- Camera Barcode & QR Scanner Modal -->
<div id="scannerModal" class="se-modal-backdrop" style="display:none; z-index:1080;" role="dialog" aria-modal="true" aria-labelledby="scannerModalTitle">
    <div class="se-modal" style="max-width: 460px; width: 95%;">
        <div class="se-modal-header mb-2">
            <h3 class="se-modal-title" id="scannerModalTitle">Scan Barcode / QR Code</h3>
            <button type="button" class="se-modal-close" onclick="closeBarcodeScanner()" aria-label="Close scanner">&#x2715;</button>
        </div>
        <p class="text-muted small mb-3">Point your camera at any product Barcode or QR Code, or type the SKU below.</p>
        <div id="qrReaderBox" style="width: 100%; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); background: #000; min-height: 240px;"></div>
        <div id="scannerStatusMsg" class="small text-muted mt-2 text-center">Starting camera...</div>
        <div class="input-group mt-3 d-flex gap-2">
            <input type="text" id="manualBarcodeInput" class="se-input" placeholder="Or enter Barcode / SKU manually...">
            <button type="button" class="btn-primary-grad" onclick="handleScannedCode(document.getElementById('manualBarcodeInput').value)">Add</button>
        </div>
    </div>
</div>

<script>
    window.SHOPEASE_BASE_URL = '<?= url('') ?>';
    window.__POS_INITIAL_PRODUCTS = <?= json_encode($initialPosItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= asset('js/tilt.js') ?>"></script>
<script src="<?= asset('js/pos.js') ?>"></script>

<script>
function togglePosBill(force) {
    const root = document.getElementById('posTerminal');
    if (!root || window.innerWidth > 991) return;
    const open = typeof force === 'boolean' ? force : !root.classList.contains('is-bill-open');
    root.classList.toggle('is-bill-open', open);
    const action = document.getElementById('posBillAction');
    if (action) action.textContent = open ? 'Hide bill' : 'View bill';
}

let html5QrScanner = null;
let scannerLibraryPromise = null;

function loadBarcodeScannerLibrary() {
    if (typeof Html5Qrcode !== 'undefined') return Promise.resolve();
    if (scannerLibraryPromise) return scannerLibraryPromise;

    scannerLibraryPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => {
            scannerLibraryPromise = null;
            reject(new Error('Barcode scanner library could not be loaded.'));
        };
        document.head.appendChild(script);
    });

    return scannerLibraryPromise;
}

async function openBarcodeScanner() {
    const modal = document.getElementById('scannerModal');
    const statusEl = document.getElementById('scannerStatusMsg');
    if (!modal) return;
    modal.style.display = 'flex';
    statusEl.textContent = 'Initializing camera scanner...';

    try {
        await loadBarcodeScannerLibrary();
    } catch (error) {
        statusEl.textContent = 'Camera library unavailable — use manual SKU input below or USB scanner in search bar.';
        return;
    }

    if (modal.style.display === 'none') return;
    if (typeof Html5Qrcode === 'undefined') {
        statusEl.textContent = 'Camera library unavailable offline — use manual SKU input below or USB scanner in search bar.';
        return;
    }

    html5QrScanner = new Html5Qrcode('qrReaderBox');
    html5QrScanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 240, height: 160 } },
        (decodedText) => {
            handleScannedCode(decodedText);
            closeBarcodeScanner();
        },
        () => {}
    ).then(() => {
        statusEl.textContent = 'Camera active — align Barcode or QR code inside the frame.';
    }).catch(() => {
        statusEl.textContent = 'Camera permission denied or no camera found. Use manual SKU input below or USB scanner.';
    });
}

function closeBarcodeScanner() {
    const modal = document.getElementById('scannerModal');
    if (modal) modal.style.display = 'none';
    if (html5QrScanner) {
        html5QrScanner.stop().catch(() => {}).finally(() => {
            html5QrScanner.clear();
            html5QrScanner = null;
        });
    }
}

async function handleScannedCode(code) {
    code = (code || '').trim();
    if (!code) return;
    try {
        const res = await fetch(`${window.SHOPEASE_BASE_URL || ''}/api/products.php?search=${encodeURIComponent(code)}&limit=10`);
        const json = await res.json();
        const items = json?.data?.items || [];
        const exact = items.find(p => (p.sku_code || '').toLowerCase() === code.toLowerCase()) || items[0];
        if (exact && window.posAddToCart) {
            window.posAddToCart(exact);
            if (window.showToast) window.showToast(`Scanned: ${exact.name} added to cart.`, 'success');
        } else {
            if (window.showToast) window.showToast(`No product found for code "${code}".`, 'warning');
        }
    } catch (e) {
        if (window.showToast) window.showToast('Failed to lookup scanned code.', 'danger');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
