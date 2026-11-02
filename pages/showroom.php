<?php
/**
 * 3D Shop Showroom - ShopEase
 * Interactive isometric Three.js retail floor with clickable category hotspots.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$categories = Category::getAll();
$pageTitle = '3D Shop Showroom - ' . APP_NAME;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/product_detail_modal.php';
?>

<!-- Page Header -->
<div class="page-header mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 mb-0">3D Shop Showroom</h1>
            <span class="status-pill info" style="font-size: 11px;">Interactive Isometric Space</span>
        </div>
        <p class="text-muted small mb-0">Explore shop inventory by department pedestals or select a hotspot to view live catalog items.</p>
    </div>

    <!-- Viewport Toolbar -->
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn-ghost" id="btnResetCamera" style="padding: 6px 14px; font-size: 13px;" title="Reset Camera View" aria-label="Reset camera to default view">
            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
            <span>Reset View</span>
        </button>
        <button type="button" class="btn-ghost" id="btnToggleGrid" style="padding: 6px 14px; font-size: 13px;" title="Toggle Floor Grid" aria-label="Toggle showroom floor grid">
            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <span>Grid</span>
        </button>
        <a href="#storeFloorShelves" class="btn-primary-grad" style="padding: 6px 14px; font-size: 13px;">
            <span>Store Shelf Map</span>
        </a>
    </div>
</div>

<!-- Category Hotspot Filter Pills -->
<div class="d-flex gap-2 overflow-auto pb-2 mb-3" style="scrollbar-width: none;" role="toolbar" aria-label="Filter by category">
    <?php foreach ($categories as $cat): ?>
    <button type="button"
            class="pos-category-pill hotspot-filter-btn"
            data-cat-id="<?= (int)$cat['id'] ?>"
            data-cat-name="<?= e($cat['name']) ?>"
            aria-label="Browse <?= e($cat['name']) ?> department (<?= (int)$cat['product_count'] ?> products)">
        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); display: inline-block;"></span>
        <span><?= e($cat['name']) ?></span>
        <span class="text-muted small ms-1">(<?= (int)$cat['product_count'] ?>)</span>
    </button>
    <?php endforeach; ?>
</div>

<!-- 3D Showroom Viewport Container -->
<div class="se-card showroom-viewport">
    <div id="showroomContainer"
         style="width: 100%; height: 100%; cursor: grab;"
         aria-label="Interactive 3D shop showroom — use left click and drag to orbit, right click to pan, scroll to zoom, and click category pedestals to browse products"
         role="region">
    </div>

    <!-- Controls Overlay Hint -->
    <div style="position: absolute; bottom: 16px; left: 16px; pointer-events: none; z-index: 10; max-width: calc(100% - 32px);" aria-hidden="true">
        <span class="status-pill neutral d-inline-block text-truncate" style="max-width: 100%; background: rgba(20, 18, 31, 0.82); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.12); color: #E7E5F2; font-size: 11.5px;">
            🖱️ Drag to orbit • Right click to pan • Scroll to zoom • Click pedestal for products
        </span>
    </div>

    <!-- Fallback Layout for non-WebGL devices -->
    <div id="showroomFallback" style="display: none; position: absolute; inset: 0; background: var(--bg); padding: 24px 16px; align-items: center; justify-content: center; flex-direction: column; text-align: center; overflow-y: auto; z-index: 15;" role="alert" aria-live="polite">
        <div class="font-heading h5 mb-2">3D Acceleration Unavailable</div>
        <p class="text-muted small mb-4" style="max-width: 420px;">Your browser context does not support WebGL 3D rendering. Browse departments using the standard catalog view below.</p>
        <div class="row g-2 g-sm-3 w-100 justify-content-center" style="max-width: 680px;">
            <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-sm-4">
                <a href="<?= url('pages/products.php?category_id=' . (int)$cat['id']) ?>" class="se-card p-3 d-block text-decoration-none text-center h-100" style="color: inherit;">
                    <div class="fw-semibold small mb-1"><?= e($cat['name']) ?></div>
                    <div class="text-muted" style="font-size: 12px;"><?= (int)$cat['product_count'] ?> Products</div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Active Department Slide-over Drawer -->
    <div id="showroomDrawer"
         style="position: absolute; top: 0; right: 0; bottom: 0; width: 380px; max-width: 100%; background: var(--surface); border-left: 1px solid var(--border); box-shadow: -10px 0 30px rgba(0,0,0,0.18); transform: translateX(100%); transition: transform 260ms cubic-bezier(0.16, 1, 0.3, 1); z-index: 20; display: flex; flex-direction: column;"
         role="complementary"
         aria-label="Department product drawer">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h3 class="h6 mb-0" id="drawerCatTitle">Department Catalog</h3>
                <span class="text-muted small" id="drawerCatSubtitle">Loading items...</span>
            </div>
            <button type="button" class="btn-ghost" style="padding: 2px 8px;" onclick="closeShowroomDrawer()" aria-label="Close department drawer">✕</button>
        </div>

        <div id="drawerProductList" class="p-3 overflow-auto flex-grow-1 d-flex flex-column gap-3"></div>

        <div class="p-3 border-top" style="background: var(--bg);">
            <a href="<?= url('pages/products.php') ?>" class="btn-ghost w-100 py-2 small text-center d-block" id="drawerBrowseAllLink">View Full Inventory</a>
        </div>
    </div>
</div>

<!-- 3D Store Floor / Shelf Layout (Organized by Category Aisles) -->
<div class="se-card p-4 mt-4" id="storeFloorShelves">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h5 mb-1">3D Store Floor &amp; Shelf Layout</h2>
            <p class="text-muted small mb-0">Interactive aisle shelves organized by category — click any shelf bay to inspect live stock in 3D.</p>
        </div>
        <span class="status-pill success" style="font-size: 11px;"><?= count($categories) ?> Active Aisles</span>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $idx => $cat): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                 style="background: var(--bg); border: 1.5px solid var(--border); transition: transform 160ms ease, border-color 160ms ease; cursor: pointer;"
                 onclick="window.selectDepartment(<?= (int)$cat['id'] ?>, <?= htmlspecialchars(json_encode($cat['name']), ENT_QUOTES) ?>)">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="status-pill info" style="font-size: 10.5px;">Aisle #<?= $idx + 1 ?></span>
                        <span class="small text-muted fw-semibold"><?= (int)($cat['product_count'] ?? 0) ?> SKUs</span>
                    </div>
                    <h3 class="h6 mb-1"><?= e($cat['name']) ?></h3>
                    <p class="small text-muted mb-3"><?= e($cat['description'] ?: 'Department shelf display & 3D showcase') ?></p>
                </div>
                <div class="d-flex gap-1 pt-2 border-top" style="border-color: var(--border) !important;">
                    <span class="badge bg-secondary-subtle text-muted" style="font-size: 10px;">Top Shelf</span>
                    <span class="badge bg-secondary-subtle text-muted" style="font-size: 10px;">Eye-Level</span>
                    <span class="ms-auto small fw-semibold" style="color: var(--primary); font-size: 12px;">Open Shelf &rarr;</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Category Data for JavaScript Initialization -->
<script>
    window.SHOWROOM_CATEGORIES = <?= json_encode($categories, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
    window.BASE_URL = '<?= url('') ?>';
</script>

<!-- Defer Three.js, OrbitControls, and Showroom Engine -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js" defer></script>
<script src="<?= asset('js/showroom_3d.js') ?>" defer></script>

<script>
function closeShowroomDrawer() {
    const drawer = document.getElementById('showroomDrawer');
    if (drawer) drawer.style.transform = 'translateX(100%)';
}

window.selectDepartment = async function(catId, catName) {
    const drawer = document.getElementById('showroomDrawer');
    const title = document.getElementById('drawerCatTitle');
    const subtitle = document.getElementById('drawerCatSubtitle');
    const list = document.getElementById('drawerProductList');
    const browseLink = document.getElementById('drawerBrowseAllLink');

    if (!drawer || !list) return;

    title.textContent = catName || 'Department Items';
    subtitle.textContent = 'Fetching products...';
    list.innerHTML = '<div class="text-center py-4 text-muted small">Loading 3D catalog...</div>';
    drawer.style.transform = 'translateX(0)';

    if (browseLink) {
        browseLink.href = '<?= url('pages/products.php?category_id=') ?>' + catId;
    }

    try {
        const res = await fetch('<?= url('api/products.php?limit=12&category_id=') ?>' + catId);
        const json = await res.json();

        if (json.success && json.data && json.data.items && json.data.items.length > 0) {
            subtitle.textContent = json.data.items.length + ' products available';
            list.innerHTML = '';

            json.data.items.forEach(p => {
                const card = document.createElement('div');
                card.className = 'se-card p-2 d-flex align-items-center gap-3';
                card.style.background = 'var(--bg)';

                // Thumbnail container
                const thumb = document.createElement('div');
                thumb.style.cssText = 'width: 54px; height: 54px; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: var(--border);';
                if (p.image) {
                    const img = document.createElement('img');
                    img.src = `${window.BASE_URL}/${p.image}`;
                    img.alt = p.name || 'Product';
                    img.style.cssText = 'width: 100%; height: 100%; object-fit: cover;';
                    img.onerror = () => { thumb.textContent = '📦'; };
                    thumb.appendChild(img);
                } else {
                    thumb.textContent = '📦';
                }

                // Info container
                const info = document.createElement('div');
                info.className = 'flex-grow-1 min-w-0';

                const nameEl = document.createElement('div');
                nameEl.className = 'fw-semibold small text-truncate';
                nameEl.textContent = p.name || '';
                nameEl.title = p.name || '';

                const metaEl = document.createElement('div');
                metaEl.className = 'd-flex justify-content-between align-items-baseline';

                const priceEl = document.createElement('span');
                priceEl.className = 'font-heading text-primary';
                priceEl.style.fontSize = '13.5px';
                const curSym = window.SHOPEASE_CURRENCY || '৳';
                priceEl.textContent = curSym + parseFloat(p.selling_price || 0).toFixed(2);

                const stockEl = document.createElement('span');
                stockEl.className = 'text-muted';
                stockEl.style.fontSize = '11px';
                stockEl.textContent = 'Stock: ' + parseInt(p.stock_quantity || 0, 10);

                metaEl.appendChild(priceEl);
                metaEl.appendChild(stockEl);
                info.appendChild(nameEl);
                info.appendChild(metaEl);

                // 3D trigger button
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-ghost';
                btn.style.cssText = 'padding: 4px 8px; font-size: 11px;';
                btn.title = 'View in 3D';
                btn.setAttribute('aria-label', 'View ' + (p.name || 'product') + ' in 3D');
                btn.textContent = '3D';
                btn.addEventListener('click', () => {
                    if (typeof window.openProduct3DModal === 'function') {
                        window.openProduct3DModal(p);
                    }
                });

                card.appendChild(thumb);
                card.appendChild(info);
                card.appendChild(btn);

                list.appendChild(card);
            });
        } else {
            subtitle.textContent = '0 products in category';
            list.innerHTML = '<div class="text-center py-4 text-muted small">No products currently active in this department.</div>';
        }
    } catch (e) {
        subtitle.textContent = 'Error loading items';
        list.innerHTML = '<div class="text-center py-4 text-danger small">Failed to load department inventory.</div>';
    }
};

// Connect Filter Buttons
document.querySelectorAll('.hotspot-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const catId = btn.dataset.catId;
        const catName = btn.dataset.catName;
        window.selectDepartment(catId, catName);
        if (typeof window.focusCategoryPedestal === 'function') {
            window.focusCategoryPedestal(parseInt(catId, 10));
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
