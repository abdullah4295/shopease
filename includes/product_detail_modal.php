<?php
/**
 * Product Detail 3D & AR Modal Partial
 * Features Google <model-viewer> with zoom, studio lighting toggle, auto-rotate, and WebXR AR.
 */
?>
<div id="product3dDetailModal" class="se-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="m3dName">
    <div class="se-modal" style="max-width: 780px; width: 95%;">
        <!-- Modal Header -->
        <div class="se-modal-header pb-3 mb-3 border-bottom">
            <div>
                <h3 class="se-modal-title" id="m3dName">Product 3D Inspection</h3>
                <span class="text-muted small" id="m3dSku">SKU: --</span>
            </div>
            <button type="button" class="se-modal-close" onclick="closeProduct3DModal()" aria-label="Close product 3D modal">✕</button>
        </div>

        <!-- Modal Body (2-Column Grid: 3D Stage on Left, Specs on Right) -->
        <div class="row g-4 align-items-center">
            <!-- Left: <model-viewer> Stage -->
            <div class="col-md-7">
                <div style="position: relative; border-radius: var(--radius-card); overflow: hidden; border: 1px solid var(--border);">
                    <model-viewer id="m3dViewer"
                        src=""
                        poster=""
                        alt="ShopEase 3D Interactive Viewer"
                        camera-controls
                        auto-rotate
                        ar
                        ar-modes="webxr scene-viewer quick-look"
                        loading="lazy"
                        shadow-intensity="1.2"
                        exposure="1.0"
                        camera-orbit="0deg 75deg 105%"
                        style="width: 100%; height: 350px; background: var(--bg); transition: background 250ms ease;">

                        <!-- Custom AR Trigger Button -->
                        <button slot="ar-button" id="m3dArBtn" class="btn-primary-grad" style="position: absolute; bottom: 12px; right: 12px; padding: 6px 14px; font-size: 12px; display: none;">
                            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                            <span>View in My Room (AR)</span>
                        </button>
                    </model-viewer>

                    <!-- Interactive Controls Toolbar -->
                    <div style="position: absolute; top: 12px; right: 12px; display: flex; gap: 6px; z-index: 10;">
                        <!-- Auto Rotate Toggle -->
                        <button type="button" class="btn-icon-topbar" id="m3dRotateToggle" title="Toggle Auto-Rotation" aria-label="Toggle 3D model auto-rotation" style="width: 32px; height: 32px; background: var(--surface); border: 1px solid var(--border);">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </button>

                        <!-- Studio Environment Toggle -->
                        <button type="button" class="btn-icon-topbar" id="m3dStudioToggle" title="Toggle Studio Background (Light/Dark)" aria-label="Toggle studio background lighting" style="width: 32px; height: 32px; background: var(--surface); border: 1px solid var(--border);">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path></svg>
                        </button>
                    </div>

                    <!-- 2D Fallback Image Slot -->
                    <div id="m3dFallbackImageSlot" style="display: none; position: absolute; inset: 0; background: var(--bg); align-items: center; justify-content: center;">
                        <img id="m3dFallbackImg" src="" alt="2D Preview" style="max-width: 80%; max-height: 80%; object-fit: contain;">
                    </div>
                </div>
                <div class="text-center mt-2">
                    <small class="text-muted" style="font-size: 11px;">Drag to rotate • Scroll to zoom • Pinch on mobile</small>
                </div>
            </div>

            <!-- Right: Product Specifications -->
            <div class="col-md-5">
                <div class="mb-3">
                    <span class="status-pill success" id="m3dCategory">Category</span>
                    <span class="status-pill info ms-1" id="m3dStock">In Stock</span>
                </div>

                <div class="mb-3">
                    <div class="text-muted small">Selling Price</div>
                    <div class="font-heading" style="font-size: 28px; color: var(--primary);" id="m3dPrice"><?= formatCurrency(0) ?></div>
                </div>

                <div class="p-3 mb-3 rounded" style="background: var(--bg); border: 1px solid var(--border);">
                    <div class="small fw-semibold mb-1">3D Model Assets</div>
                    <div class="small text-muted" id="m3dAssetInfo">Standard GLB model loaded</div>
                </div>

                <div class="d-grid gap-2">
                    <button type="button" class="btn-primary-grad" onclick="closeProduct3DModal()">
                        <span>Close Inspection</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('product3dDetailModal');
    const viewer = document.getElementById('m3dViewer');
    const rotateBtn = document.getElementById('m3dRotateToggle');
    const studioBtn = document.getElementById('m3dStudioToggle');
    const arBtn = document.getElementById('m3dArBtn');
    let isStudioDark = false;

    // Open 3D Inspection Modal
    window.openProduct3DModal = function(product) {
        if (!modal || !viewer) return;

        document.getElementById('m3dName').textContent = product.name || 'Product 3D View';
        document.getElementById('m3dSku').textContent = 'SKU: ' + (product.sku_code || '--');
        document.getElementById('m3dPrice').textContent = (window.SHOPEASE_CURRENCY || '৳') + parseFloat(product.selling_price || 0).toFixed(2);
        document.getElementById('m3dCategory').textContent = product.category_name || 'General';

        const stock = parseInt(product.stock_quantity || 0, 10);
        const stockEl = document.getElementById('m3dStock');
        if (stockEl) {
            stockEl.textContent = stock + ' in stock';
            stockEl.className = 'status-pill ' + (stock <= 5 ? 'danger' : 'success');
        }

        const modelPath = product.model_3d_path ? '<?= url('') ?>/' + product.model_3d_path : '';
        const posterPath = product.image ? '<?= url('') ?>/' + product.image : '';

        const fallbackSlot = document.getElementById('m3dFallbackImageSlot');
        const fallbackImg = document.getElementById('m3dFallbackImg');
        const assetInfo = document.getElementById('m3dAssetInfo');

        if (modelPath && modelPath.trim() !== '') {
            viewer.style.display = 'block';
            if (fallbackSlot) fallbackSlot.style.display = 'none';
            viewer.src = modelPath;
            viewer.poster = posterPath;
            if (product.model_3d_usdz_path) {
                viewer.setAttribute('ios-src', '<?= url('') ?>/' + product.model_3d_usdz_path);
            }
            if (assetInfo) assetInfo.textContent = 'High-fidelity GLB 3D interactive mesh';
        } else {
            // Graceful 2D Fallback
            viewer.style.display = 'none';
            if (fallbackSlot && fallbackImg) {
                fallbackSlot.style.display = 'flex';
                fallbackImg.src = posterPath || '<?= asset('images/placeholder.png') ?>';
            }
            if (assetInfo) assetInfo.textContent = '2D raster image (No 3D model uploaded)';
        }

        modal.style.display = 'flex';
    };

    window.closeProduct3DModal = function() {
        if (modal) modal.style.display = 'none';
        if (viewer) {
            viewer.src = ''; // Release memory/WebGL context
        }
    };

    // Auto-Rotate Toggle
    rotateBtn?.addEventListener('click', () => {
        if (!viewer) return;
        const current = viewer.hasAttribute('auto-rotate');
        if (current) {
            viewer.removeAttribute('auto-rotate');
            rotateBtn.style.opacity = '0.5';
        } else {
            viewer.setAttribute('auto-rotate', '');
            rotateBtn.style.opacity = '1';
        }
    });

    // Studio Background Toggle (Light Studio vs Dark Slate)
    studioBtn?.addEventListener('click', () => {
        if (!viewer) return;
        isStudioDark = !isStudioDark;
        viewer.style.background = isStudioDark ? '#14121F' : '#F6F5FB';
        viewer.exposure = isStudioDark ? '1.3' : '1.0';
    });

    // Check AR Support
    viewer?.addEventListener('load', () => {
        if (viewer.canActivateAR && arBtn) {
            arBtn.style.display = 'inline-flex';
        }
    });

    // Close on backdrop click
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeProduct3DModal();
    });
})();
</script>
