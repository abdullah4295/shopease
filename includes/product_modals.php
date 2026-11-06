<?php
/**
 * Product Modals Partial - ShopEase
 * Add/Edit Product Modal & Interactive 3D Model Inspection Modal
 */
?>
<!-- Product detail (opened by clicking a product card) -->
<div id="productDetailModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true" aria-labelledby="productDetailName">
    <div class="se-modal" style="max-width: 640px;">
        <div class="se-modal-header">
            <div>
                <h3 class="se-modal-title" id="productDetailName">Product</h3>
                <span class="text-muted small" id="productDetailSku"></span>
            </div>
            <button type="button" class="se-modal-close" onclick="closeProductDetail()" aria-label="Close product details">&#x2715;</button>
        </div>
        <div class="row g-3 align-items-start">
            <div class="col-md-5">
                <div id="productDetailImage" style="height: 220px; border-radius: 12px; background: var(--bg); border: 1px solid var(--border); overflow: hidden; display: flex; align-items: center; justify-content: center;"></div>
            </div>
            <div class="col-md-7">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="status-pill neutral" id="productDetailCategory">Category</span>
                    <span class="status-pill success" id="productDetailStock">In stock</span>
                </div>
                <div id="productDetailRows" style="display: grid; gap: 8px;"></div>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-3 pt-2 border-top">
            <button type="button" class="btn-solid-dark" onclick="closeProductDetail()">Close</button>
        </div>
    </div>
</div>

<!-- 3D Inspection Modal (<model-viewer>) -->
<div id="product3DModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true" aria-labelledby="modal3DTitle">
    <div class="se-modal" style="max-width: 580px;">
        <div class="se-modal-header">
            <div>
                <h3 class="se-modal-title" id="modal3DTitle">Interactive 3D View</h3>
                <span class="text-muted small" id="modal3DSKU"></span>
            </div>
            <button type="button" class="se-modal-close" onclick="close3DModal()" aria-label="Close 3D viewer">&#x2715;</button>
        </div>

        <div id="modelViewerWrapper" style="width: 100%; height: 320px; background: radial-gradient(circle, var(--bg) 0%, rgba(109,91,240,0.08) 100%); border-radius: 14px; overflow: hidden; display: flex; align-items: center; justify-content: center; position: relative;">
            <!-- Dynamic model-viewer inserted here -->
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
            <span class="small text-muted" id="modal3DPrice"></span>
            <button type="button" class="btn-solid-dark" onclick="close3DModal()">Done</button>
        </div>
    </div>
</div>

<!-- Add/Edit Product Modal (Admin Only) -->
<?php if ($isAdmin): ?>
<div id="productModal" class="se-modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="prodModalTitle">
    <div class="se-modal my-4" style="max-width: 620px;">
        <div class="se-modal-header">
            <h3 class="se-modal-title" id="prodModalTitle">Add New Product</h3>
            <button type="button" class="se-modal-close" onclick="closeProductModal()" aria-label="Close product modal">&#x2715;</button>
        </div>

        <form method="POST" enctype="multipart/form-data" id="productForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="prodAction" value="create">
            <input type="hidden" name="id" id="prodId" value="">

            <div class="row g-3">
                <div class="col-md-8">
                    <label for="prodName" class="form-label">Product Title <span class="req" aria-hidden="true">*</span></label>
                    <input type="text" name="name" id="prodName" class="se-input" placeholder="e.g. AeroSound Pro Headphones" required>
                </div>
                <div class="col-md-4">
                    <label for="prodSku" class="form-label">SKU Code <span class="req" aria-hidden="true">*</span></label>
                    <input type="text" name="sku_code" id="prodSku" class="se-input" placeholder="SKU-XXX-001" required>
                </div>
                <div class="col-md-6">
                    <label for="prodCat" class="form-label">Category <span class="req" aria-hidden="true">*</span></label>
                    <select name="category_id" id="prodCat" class="se-input" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="prodSup" class="form-label">Supplier</label>
                    <select name="supplier_id" id="prodSup" class="se-input">
                        <option value="">No Supplier</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="prodCost" class="form-label">Cost Price (<?= CURRENCY_SYMBOL ?>) <span class="req" aria-hidden="true">*</span></label>
                    <input type="number" step="0.01" name="cost_price" id="prodCost" class="se-input" value="0.00" required>
                </div>
                <div class="col-md-6">
                    <label for="prodPrice" class="form-label">Selling Price (<?= CURRENCY_SYMBOL ?>) <span class="req" aria-hidden="true">*</span></label>
                    <input type="number" step="0.01" name="selling_price" id="prodPrice" class="se-input" value="0.00" required>
                </div>
                <div class="col-md-4">
                    <label for="prodStock" class="form-label">Stock Quantity <span class="req" aria-hidden="true">*</span></label>
                    <input type="number" name="stock_quantity" id="prodStock" class="se-input" value="10" required>
                </div>
                <div class="col-md-4">
                    <label for="prodLow" class="form-label">Low Stock Alert <span class="req" aria-hidden="true">*</span></label>
                    <input type="number" name="low_stock_level" id="prodLow" class="se-input" value="5" required>
                </div>
                <div class="col-md-4">
                    <label for="prodExpiry" class="form-label">Expiry Date</label>
                    <input type="date" name="expiry_date" id="prodExpiry" class="se-input">
                </div>
                <div class="col-md-6">
                    <label for="prodImage" class="form-label">2D Product Image</label>
                    <input type="file" name="image" id="prodImage" class="se-input" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-md-6">
                    <label for="prodModel3d" class="form-label">3D Model File (.glb / .usdz)</label>
                    <input type="file" name="model_3d" id="prodModel3d" class="se-input" accept=".glb,.gltf,.usdz">
                </div>
            </div>

            <div class="form-actions mt-4">
                <button type="button" class="btn-ghost" onclick="closeProductModal()">Cancel</button>
                <button type="submit" class="btn-primary-grad">Save to Inventory</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function escapeDetail(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

function moneyLabel(amount) {
    const sym = window.SHOPEASE_CURRENCY || '৳';
    const value = parseFloat(amount || 0);
    return sym + (Number.isFinite(value) ? value.toFixed(2) : '0.00');
}

function detailRow(label, value) {
    return '<div class="d-flex justify-content-between gap-3 py-1 border-bottom"><span class="text-muted small">' + escapeDetail(label) + '</span><span class="small fw-semibold text-end">' + escapeDetail(value) + '</span></div>';
}

function openProductDetail(product) {
    if (!product) return;
    const modal = document.getElementById('productDetailModal');
    if (!modal) return;

    document.getElementById('productDetailName').textContent = product.name || 'Product';
    document.getElementById('productDetailSku').textContent = 'SKU: ' + (product.sku_code || '--');
    document.getElementById('productDetailCategory').textContent = product.category_name || 'General';

    const stock = parseInt(product.stock_quantity || 0, 10);
    const low = parseInt(product.low_stock_level || 0, 10);
    const stockEl = document.getElementById('productDetailStock');
    if (stock <= 0) {
        stockEl.textContent = 'Out of stock';
        stockEl.className = 'status-pill danger';
    } else if (stock <= low) {
        stockEl.textContent = 'Low: ' + stock + ' left';
        stockEl.className = 'status-pill warning';
    } else {
        stockEl.textContent = stock + ' in stock';
        stockEl.className = 'status-pill success';
    }

    const imageBox = document.getElementById('productDetailImage');
    imageBox.replaceChildren();
    if (product.image) {
        const img = document.createElement('img');
        img.src = '<?= url('') ?>/' + product.image;
        img.alt = product.name || 'Product';
        img.style.width = '100%';
        img.style.height = '100%';
        img.style.objectFit = 'cover';
        imageBox.appendChild(img);
    } else {
        const empty = document.createElement('span');
        empty.className = 'text-muted small';
        empty.textContent = 'No image';
        imageBox.appendChild(empty);
    }

    const rows = [
        detailRow('Selling price', moneyLabel(product.selling_price)),
        <?php if ($isAdmin): ?>
        detailRow('Cost price', moneyLabel(product.cost_price)),
        <?php endif; ?>
        detailRow('Stock', String(stock)),
        detailRow('Low stock alert', String(low)),
        detailRow('Supplier', product.supplier_name || '—'),
        detailRow('Expiry', product.expiry_date || '—')
    ];
    document.getElementById('productDetailRows').innerHTML = rows.join('');
    modal.style.display = 'flex';
}

function closeProductDetail() {
    const modal = document.getElementById('productDetailModal');
    if (modal) modal.style.display = 'none';
}

document.getElementById('productDetailModal')?.addEventListener('click', (e) => {
    if (e.target.id === 'productDetailModal') closeProductDetail();
});

function open3DModal(product) {
    document.getElementById('modal3DTitle').textContent = product.name;
    document.getElementById('modal3DSKU').textContent = product.sku_code + ' • ' + product.category_name;
    document.getElementById('modal3DPrice').textContent = 'Selling Price: ' + (window.SHOPEASE_CURRENCY || '৳') + parseFloat(product.selling_price).toFixed(2);

    const wrapper = document.getElementById('modelViewerWrapper');
    wrapper.innerHTML = '';

    if (product.model_3d_path) {
        const mv = document.createElement('model-viewer');
        mv.setAttribute('src', '<?= url('') ?>/' + product.model_3d_path);
        mv.setAttribute('alt', product.name);
        mv.setAttribute('auto-rotate', '');
        mv.setAttribute('camera-controls', '');
        mv.setAttribute('ar', '');
        mv.setAttribute('loading', 'lazy');
        mv.style.width = '100%';
        mv.style.height = '100%';
        wrapper.appendChild(mv);
    } else {
        wrapper.innerHTML = `
            <div class="text-center p-4">
                <p class="text-muted small mb-0">No .glb 3D model uploaded for this product yet.<br>Showing standard 2D view.</p>
            </div>
        `;
    }

    document.getElementById('product3DModal').style.display = 'flex';
}

function close3DModal() {
    document.getElementById('product3DModal').style.display = 'none';
    document.getElementById('modelViewerWrapper').innerHTML = '';
}

function openProductModal() {
    document.getElementById('prodModalTitle').textContent = 'Add New Product';
    document.getElementById('prodAction').value = 'create';
    document.getElementById('prodId').value = '';
    document.getElementById('prodName').value = '';
    document.getElementById('prodSku').value = '';
    document.getElementById('prodCat').value = '';
    document.getElementById('prodSup').value = '';
    document.getElementById('prodCost').value = '0.00';
    document.getElementById('prodPrice').value = '0.00';
    document.getElementById('prodStock').value = '10';
    document.getElementById('prodLow').value = '5';
    document.getElementById('prodExpiry').value = '';
    document.getElementById('productModal').style.display = 'flex';
}

function editProduct(p) {
    document.getElementById('prodModalTitle').textContent = 'Edit Product';
    document.getElementById('prodAction').value = 'update';
    document.getElementById('prodId').value = p.id;
    document.getElementById('prodName').value = p.name;
    document.getElementById('prodSku').value = p.sku_code;
    document.getElementById('prodCat').value = p.category_id;
    document.getElementById('prodSup').value = p.supplier_id || '';
    document.getElementById('prodCost').value = p.cost_price;
    document.getElementById('prodPrice').value = p.selling_price;
    document.getElementById('prodStock').value = p.stock_quantity;
    document.getElementById('prodLow').value = p.low_stock_level;
    document.getElementById('prodExpiry').value = p.expiry_date || '';
    document.getElementById('productModal').style.display = 'flex';
}

function closeProductModal() {
    document.getElementById('productModal').style.display = 'none';
}
</script>
