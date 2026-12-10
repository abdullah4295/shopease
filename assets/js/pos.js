/**
 * ShopEase - POS Terminal Client Engine
 * Handles debounced product search, 3D card thumbnails, cart calculations,
 * payment selector, atomic checkout, F8 hotkey, and suspended bill management.
 */

(function () {
    'use strict';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    function formatMoney(val) {
        const configuredSymbol = String(window.SHOPEASE_CURRENCY || '\u09F3');
        const sym = /\d/.test(configuredSymbol) ? '\u09F3' : configuredSymbol;
        return sym + parseFloat(val || 0).toFixed(2);
    }

    let cart = {};
    let selectedPayment = 'Cash';
    let activeCategory = '';
    let searchDebounceTimer = null;
    let pendingCheckout = null;

    function createIdempotencyKey() {
        if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
            throw new Error('Secure checkout retries are unavailable in this browser.');
        }
        const bytes = new Uint8Array(32);
        window.crypto.getRandomValues(bytes);
        return Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (Array.isArray(window.__POS_INITIAL_PRODUCTS)) {
            renderProducts(window.__POS_INITIAL_PRODUCTS);
            window.__POS_INITIAL_PRODUCTS = null;
        } else {
            loadProducts();
        }

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'held_bills') {
            openHeldBillsModal();
        }

        // Category Filter Handling
        document.querySelectorAll('.cat-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.cat-filter-btn').forEach(b => {
                    b.classList.remove('success');
                    b.classList.add('neutral');
                });
                btn.classList.remove('neutral');
                btn.classList.add('success');
                activeCategory = btn.dataset.cat;
                loadProducts();
            });
        });

        // Search Debounce (300ms) + Hardware Barcode Scanner Enter-to-Add
        const searchInput = document.getElementById('posSearchInput');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchDebounceTimer);
                searchDebounceTimer = setTimeout(() => {
                    loadProducts(e.target.value);
                }, 300);
            });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && searchInput.value.trim() !== '') {
                    e.preventDefault();
                    if (typeof window.handleScannedCode === 'function') {
                        window.handleScannedCode(searchInput.value.trim());
                        searchInput.value = '';
                        loadProducts('');
                    }
                }
            });
        }

        // F8 Shortcut Key Listener
        window.addEventListener('keydown', (e) => {
            if (e.key === 'F8') {
                e.preventDefault();
                openHoldModal();
            }
        });
    });

    function renderProducts(items) {
        const grid = document.getElementById('posProductGrid');
        if (!grid) return;

        if (!Array.isArray(items) || !items.length) {
            grid.innerHTML = '<div class="col-12 text-center py-5 text-muted">No available products found.</div>';
            return;
        }

        const frag = document.createDocumentFragment();
        items.forEach(p => {
            frag.appendChild(createProductCard(p));
        });
        grid.replaceChildren(frag);

        if (window.reinitTiltCards) window.reinitTiltCards();
    }

    async function loadProducts(keyword = '') {
        const grid = document.getElementById('posProductGrid');
        if (!grid) return;

        grid.innerHTML = '<div class="col-12 text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading inventory...</div>';

        try {
            let apiUrl = `${window.SHOPEASE_BASE_URL || ''}/api/products.php?limit=30`;
            if (keyword) apiUrl += `&search=${encodeURIComponent(keyword)}`;
            if (activeCategory) apiUrl += `&category_id=${encodeURIComponent(activeCategory)}`;

            const res = await fetch(apiUrl);
            const json = await res.json();

            if (!json.success || !json.data.items.length) {
                grid.innerHTML = '<div class="col-12 text-center py-5 text-muted">No available products found.</div>';
                return;
            }

            renderProducts(json.data.items);
        } catch (err) {
            grid.innerHTML = '<div class="col-12 text-center py-5 text-danger">Failed to load inventory items.</div>';
        }
    }

    let detailProduct = null;

    function productMedia(p, safeName, baseUrl) {
        if (p.model_3d_path) {
            return `<model-viewer src="${baseUrl}/${p.model_3d_path}" alt="${safeName}" loading="lazy" auto-rotate rotation-per-second="15deg" interaction-prompt="none" class="pos-product-model"></model-viewer>`;
        }
        if (p.image) {
            return `<img src="${baseUrl}/${p.image}" alt="${safeName}" loading="lazy" decoding="async" class="pos-product-image" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                <svg class="pos-product-fallback" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>`;
        }
        return `<svg class="pos-product-fallback pos-product-fallback--visible" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>`;
    }

    function createProductCard(p) {
        const card = document.createElement('article');
        const isOutOfStock = p.stock_quantity <= 0;
        const baseUrl = window.SHOPEASE_BASE_URL || '';
        const safeName = escapeHtml(p.name);
        const stock = parseInt(p.stock_quantity, 10);

        card.className = 'se-card pos-product-card';
        card.dataset.productId = String(p.id);
        card.innerHTML = `
            <button type="button" class="pos-product-open">
                <div class="pos-product-media">${productMedia(p, safeName, baseUrl)}</div>
                <div class="pos-product-copy">
                    <div class="pos-product-name text-truncate fw-semibold" title="${safeName}">${safeName}</div>
                    <div class="pos-product-meta">
                        <span class="pos-product-price fw-semibold">${formatMoney(p.selling_price)}</span>
                        <span class="pos-product-stock small ${isOutOfStock ? 'text-danger' : 'text-muted'}">${isOutOfStock ? 'Out' : stock + ' left'}</span>
                    </div>
                </div>
            </button>
            <div class="pos-product-foot">
                <span class="pos-product-sku">${escapeHtml(p.sku_code || '')}</span>
                <button type="button" class="btn-solid-dark btn-sm pos-product-add" ${isOutOfStock ? 'disabled' : ''}>+ Add</button>
            </div>
        `;

        card.querySelector('.pos-product-open').addEventListener('click', () => openPosDetail(p));
        card.querySelector('.pos-product-add').addEventListener('click', () => {
            if (!isOutOfStock) {
                addToCart(p);
                window.ShopEaseUI?.flashCardAdded(card);
            }
        });
        return card;
    }

    function detailFact(label, value) {
        return `<div class="d-flex justify-content-between gap-3"><span class="text-muted small">${escapeHtml(label)}</span><span class="small fw-semibold">${escapeHtml(value)}</span></div>`;
    }

    function openPosDetail(p) {
        const modal = document.getElementById('posProductDetail');
        if (!modal) return;
        detailProduct = p;
        document.getElementById('posDetailName').textContent = p.name || 'Product';
        document.getElementById('posDetailSku').textContent = p.sku_code ? 'SKU ' + p.sku_code : '';
        const imageBox = document.getElementById('posDetailImage');
        imageBox.replaceChildren();
        if (p.image) {
            const img = document.createElement('img');
            img.src = (window.SHOPEASE_BASE_URL || '') + '/' + p.image;
            img.alt = p.name || 'Product';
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
        const stock = parseInt(p.stock_quantity, 10) || 0;
        const facts = [
            detailFact('Category', p.category_name || 'General'),
            detailFact('Price', formatMoney(p.selling_price)),
            detailFact('Stock', stock <= 0 ? 'Out of stock' : String(stock))
        ];
        if (p.cost_price !== undefined) facts.push(detailFact('Cost', formatMoney(p.cost_price)));
        if (p.expiry_date) facts.push(detailFact('Expiry', p.expiry_date));
        document.getElementById('posDetailFacts').innerHTML = facts.join('');
        const addBtn = document.getElementById('posDetailAdd');
        if (addBtn) addBtn.disabled = stock <= 0;
        modal.style.display = 'flex';
    }

    function closePosDetail() {
        const modal = document.getElementById('posProductDetail');
        if (modal) modal.style.display = 'none';
        detailProduct = null;
    }

    function addPosDetailToCart() {
        if (!detailProduct || detailProduct.stock_quantity <= 0) return;
        addToCart(detailProduct);
        closePosDetail();
    }

    function addToCart(product) {
        if (cart[product.id]) {
            if (cart[product.id].quantity >= product.stock_quantity) {
                if (window.showToast) window.showToast(`Cannot add more: only ${product.stock_quantity} left in stock.`, 'warning');
                return;
            }
            cart[product.id].quantity++;
        } else {
            cart[product.id] = {
                product_id: product.id,
                name: product.name,
                selling_price: parseFloat(product.selling_price),
                stock_quantity: product.stock_quantity,
                quantity: 1
            };
        }
        renderCart();
    }

    function updateQty(id, delta) {
        if (!cart[id]) return;
        const newQty = cart[id].quantity + delta;
        if (newQty <= 0) {
            delete cart[id];
        } else if (newQty > cart[id].stock_quantity) {
            if (window.showToast) window.showToast(`Stock limit reached (${cart[id].stock_quantity} max).`, 'warning');
        } else {
            cart[id].quantity = newQty;
        }
        renderCart();
    }

    function clearCart() {
        cart = {};
        const custName = document.getElementById('custName');
        const custPhone = document.getElementById('custPhone');
        const discountInput = document.getElementById('discountInput');
        if (custName) custName.value = '';
        if (custPhone) custPhone.value = '';
        if (discountInput) discountInput.value = '0.00';
        renderCart();
    }

    function renderCart() {
        const list = document.getElementById('cartItemsList');
        if (!list) return;
        list.innerHTML = '';
        const keys = Object.keys(cart);

        if (!keys.length) {
            list.innerHTML = `
                <div class="text-center py-5 text-muted small" id="emptyCartNotice">
                    <svg style="width: 32px; height: 32px; opacity: 0.4; margin-bottom: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <div>Bill is empty. Open a product, then add it.</div>
                </div>
            `;
        } else {
            keys.forEach(k => {
                const item = cart[k];
                const div = document.createElement('div');
                div.className = 'pos-line';
                const safeName = escapeHtml(item.name);
                div.innerHTML = `
                    <div class="pos-line-main">
                        <div class="pos-line-name" title="${safeName}">${safeName}</div>
                        <div class="pos-line-meta">${formatMoney(item.selling_price)} each</div>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="stepper-btn" onclick="window.posUpdateQty(${parseInt(item.product_id, 10)}, -1)">−</button>
                        <span class="fw-bold px-1" style="font-size: 13px;">${parseInt(item.quantity, 10)}</span>
                        <button type="button" class="stepper-btn" onclick="window.posUpdateQty(${parseInt(item.product_id, 10)}, 1)">+</button>
                    </div>
                    <div class="pos-line-total">${formatMoney(item.selling_price * item.quantity)}</div>
                `;
                list.appendChild(div);
            });
        }

        recalcCart();
    }

    let currentCustomerPts = 0;

    async function lookupCustomerByPhone() {
        const phoneEl = document.getElementById('custPhone');
        const nameEl = document.getElementById('custName');
        const badgeEl = document.getElementById('customerLoyaltyBadge');
        if (!phoneEl || !badgeEl) return;

        const phone = phoneEl.value.trim();
        if (!phone) {
            currentCustomerPts = 0;
            badgeEl.classList.add('d-none');
            recalcCart();
            return;
        }
        try {
            const res = await fetch(`${window.SHOPEASE_BASE_URL || ''}/api/customers.php?phone=${encodeURIComponent(phone)}`);
            const json = await res.json();
            const cust = json?.data?.customer;
            if (cust) {
                currentCustomerPts = parseInt(cust.loyalty_points || 0, 10);
                if (nameEl && !nameEl.value.trim()) nameEl.value = cust.name || '';
                badgeEl.innerHTML = `<strong>${cust.name}</strong> &bull; Points: <span class="text-primary fw-bold">${currentCustomerPts}</span> &bull; Due: <span class="text-danger fw-bold">${formatMoney(parseFloat(cust.due_balance || 0))}</span>`;
                badgeEl.classList.remove('d-none');
            } else {
                currentCustomerPts = 0;
                badgeEl.textContent = 'New customer — will be saved on checkout.';
                badgeEl.classList.remove('d-none');
            }
            recalcCart();
        } catch (e) {
            // ignore lookup error
        }
    }

    function recalcCart() {
        let subtotal = 0;
        Object.values(cart).forEach(it => {
            subtotal += it.selling_price * it.quantity;
        });

        const discountElem = document.getElementById('discountInput');
        const discountInput = discountElem ? (parseFloat(discountElem.value) || 0) : 0;
        const discount = Math.min(Math.max(0, discountInput), subtotal);
        const afterDiscount = Math.max(0, subtotal - discount);

        const redeemEl = document.getElementById('redeemPointsInput');
        let redeemPts = redeemEl ? Math.max(0, parseInt(redeemEl.value || 0, 10) || 0) : 0;
        if (currentCustomerPts > 0) {
            redeemPts = Math.min(redeemPts, currentCustomerPts, Math.floor(afterDiscount));
        } else if (redeemPts > Math.floor(afterDiscount)) {
            redeemPts = Math.floor(afterDiscount);
        }
        const taxable = Math.max(0, afterDiscount - redeemPts);

        const taxEl = document.getElementById('taxRateInput');
        const taxRate = taxEl ? Math.min(50, Math.max(0, parseFloat(taxEl.value) || 0)) : 0;
        const taxAmt = taxable * (taxRate / 100);
        const total = Math.max(0, Math.round((taxable + taxAmt) * 100) / 100);

        const totalVal = document.getElementById('cartTotalVal');
        const btnText = document.getElementById('checkoutBtnText');
        const btn = document.getElementById('btnCheckout');

        if (totalVal) totalVal.textContent = formatMoney(total);
        if (btnText) btnText.textContent = `Charge ${formatMoney(total)}`;
        if (btn) btn.disabled = (Object.keys(cart).length === 0);

        const qty = Object.values(cart).reduce((sum, item) => sum + item.quantity, 0);
        const dockCount = document.getElementById('posBillCount');
        const dockTotal = document.getElementById('posBillTotal');
        if (dockCount) dockCount.textContent = qty + (qty === 1 ? ' item' : ' items');
        if (dockTotal) dockTotal.textContent = formatMoney(total);

        const paidEl = document.getElementById('paidAmountInput');
        const dueEl = document.getElementById('dueAmountDisplay');
        if (selectedPayment === 'Credit' && paidEl && dueEl) {
            const paid = Math.min(total, Math.max(0, parseFloat(paidEl.value) || 0));
            dueEl.textContent = formatMoney(Math.max(0, total - paid));
        }
    }

    function syncSplitPaid() {
        const cash = parseFloat(document.getElementById('splitCashInput')?.value || 0) || 0;
        const bkash = parseFloat(document.getElementById('splitBkashInput')?.value || 0) || 0;
        const card = parseFloat(document.getElementById('splitCardInput')?.value || 0) || 0;
        const paidEl = document.getElementById('paidAmountInput');
        if (paidEl) paidEl.value = (cash + bkash + card).toFixed(2);
    }

    function selectPayment(type) {
        selectedPayment = type;
        document.querySelectorAll('.payment-segment').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.type === type);
        });
        const splitBox = document.getElementById('splitPaymentBox');
        const creditBox = document.getElementById('creditDueBox');
        if (splitBox) splitBox.classList.toggle('d-none', type !== 'Split');
        if (creditBox) creditBox.classList.toggle('d-none', type !== 'Credit');
        recalcCart();
    }

    async function confirmSale() {
        const items = Object.values(cart).map(i => ({ product_id: i.product_id, quantity: i.quantity }));
        if (!items.length) {
            if (window.showToast) window.showToast('Cart is empty.', 'warning');
            return;
        }

        const btn = document.getElementById('btnCheckout');
        const spinner = document.getElementById('checkoutSpinner');
        if (window.ShopEaseUI && btn) {
            window.ShopEaseUI.setButtonLoading(btn, true, 'Processing...');
        } else {
            if (btn) btn.disabled = true;
            if (spinner) spinner.classList.remove('d-none');
        }

        try {
            const discountElem = document.getElementById('discountInput');
            const custNameElem = document.getElementById('custName');
            const custPhoneElem = document.getElementById('custPhone');
            const taxEl = document.getElementById('taxRateInput');
            const redeemEl = document.getElementById('redeemPointsInput');
            const paidEl = document.getElementById('paidAmountInput');

            let paymentSplit = null;
            let paidAmount = null;
            if (selectedPayment === 'Split') {
                const cash = parseFloat(document.getElementById('splitCashInput')?.value || 0) || 0;
                const bkash = parseFloat(document.getElementById('splitBkashInput')?.value || 0) || 0;
                const card = parseFloat(document.getElementById('splitCardInput')?.value || 0) || 0;
                paymentSplit = { Cash: cash, bKash: bkash, Card: card };
                paidAmount = cash + bkash + card;
            } else if (selectedPayment === 'Credit' && paidEl) {
                paidAmount = parseFloat(paidEl.value) || 0;
            }

            const payload = {
                items: items,
                discount: discountElem ? (parseFloat(discountElem.value) || 0) : 0,
                tax_rate: taxEl ? (parseFloat(taxEl.value) || 0) : 0,
                redeem_points: redeemEl ? (parseInt(redeemEl.value, 10) || 0) : 0,
                payment_type: selectedPayment,
                payment_split: paymentSplit,
                paid_amount: paidAmount,
                customer_name: custNameElem ? custNameElem.value : '',
                customer_phone: custPhoneElem ? custPhoneElem.value : ''
            };
            const requestFingerprint = JSON.stringify(payload);
            if (!pendingCheckout || pendingCheckout.fingerprint !== requestFingerprint) {
                pendingCheckout = {
                    fingerprint: requestFingerprint,
                    key: createIdempotencyKey()
                };
            }
            payload.idempotency_key = pendingCheckout.key;

            if (!navigator.onLine) {
                throw new TypeError('Offline');
            }

            const res = await window.fetchWithCsrf(`${window.SHOPEASE_BASE_URL || ''}/api/checkout.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const json = await res.json();

            if (json.success) {
                if (window.ShopEaseUI && btn) {
                    window.ShopEaseUI.setButtonSuccess(btn, 'Completed', 0);
                }
                if (window.showToast) window.showToast('Sale successful! Redirecting to invoice...', 'success');
                pendingCheckout = null;
                clearCart();
                setTimeout(() => {
                    window.location.href = json.data.invoice_url;
                }, 750);
            } else {
                if (window.ShopEaseUI && btn) window.ShopEaseUI.setButtonLoading(btn, false);
                else if (btn) btn.disabled = false;
                if (window.showToast) window.showToast(json.message, 'danger');
            }
        } catch (e) {
            if (!navigator.onLine || e instanceof TypeError) {
                // Queue offline order in localStorage for automatic sync when back online
                const queue = JSON.parse(localStorage.getItem('shopease_offline_orders') || '[]');
                const discountElem = document.getElementById('discountInput');
                const custNameElem = document.getElementById('custName');
                const custPhoneElem = document.getElementById('custPhone');
                const taxEl = document.getElementById('taxRateInput');
                const redeemEl = document.getElementById('redeemPointsInput');
                queue.push({
                    items: items,
                    discount: discountElem ? (parseFloat(discountElem.value) || 0) : 0,
                    tax_rate: taxEl ? (parseFloat(taxEl.value) || 0) : 0,
                    redeem_points: redeemEl ? (parseInt(redeemEl.value, 10) || 0) : 0,
                    payment_type: selectedPayment,
                    customer_name: custNameElem ? custNameElem.value : '',
                    customer_phone: custPhoneElem ? custPhoneElem.value : '',
                    idempotency_key: createIdempotencyKey(),
                    queued_at: new Date().toISOString()
                });
                localStorage.setItem('shopease_offline_orders', JSON.stringify(queue));
                updateOfflineBadge();
                pendingCheckout = null;
                if (window.ShopEaseUI && btn) window.ShopEaseUI.setButtonLoading(btn, false);
                clearCart();
                if (window.showToast) window.showToast('Offline Mode: Order queued locally! Will auto-sync when online.', 'warning');
            } else {
                if (window.ShopEaseUI && btn) window.ShopEaseUI.setButtonLoading(btn, false);
                else if (btn) btn.disabled = false;
                if (window.showToast) window.showToast('Checkout transaction failed. Check connection.', 'danger');
            }
        } finally {
            if (spinner) spinner.classList.add('d-none');
        }
    }

    function updateOfflineBadge() {
        const badge = document.getElementById('offlineSyncBadge');
        const cntEl = document.getElementById('offlineQueueCount');
        const queue = JSON.parse(localStorage.getItem('shopease_offline_orders') || '[]');
        if (badge && cntEl) {
            cntEl.textContent = queue.length;
            badge.classList.toggle('d-none', queue.length === 0);
        }
    }

    async function syncOfflineOrders() {
        if (!navigator.onLine) return;
        const queue = JSON.parse(localStorage.getItem('shopease_offline_orders') || '[]');
        if (!queue.length) return;

        const remaining = [];
        let synced = 0;
        for (const order of queue) {
            try {
                const res = await window.fetchWithCsrf(`${window.SHOPEASE_BASE_URL || ''}/api/checkout.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(order)
                });
                const json = await res.json();
                if (json.success) {
                    synced++;
                } else {
                    remaining.push(order);
                }
            } catch (err) {
                remaining.push(order);
            }
        }
        localStorage.setItem('shopease_offline_orders', JSON.stringify(remaining));
        updateOfflineBadge();
        if (synced > 0 && window.showToast) {
            window.showToast(`Synced ${synced} offline POS order(s) to database!`, 'success');
        }
    }

    window.addEventListener('online', syncOfflineOrders);
    document.addEventListener('DOMContentLoaded', () => {
        updateOfflineBadge();
        if (navigator.onLine) syncOfflineOrders();
    });

    function openHoldModal() {
        if (!Object.keys(cart).length) {
            if (window.showToast) window.showToast('Cart is empty. Add products before holding.', 'warning');
            return;
        }
        document.getElementById('holdModal').style.display = 'flex';
    }

    function closeHoldModal() {
        document.getElementById('holdModal').style.display = 'none';
    }

    async function saveHoldBill() {
        const items = Object.values(cart).map(i => ({ product_id: i.product_id, quantity: i.quantity }));
        const labelElem = document.getElementById('holdLabelInput');
        const custNameElem = document.getElementById('custName');
        const discountElem = document.getElementById('discountInput');
        const holdBtn = document.getElementById('holdModalSubmitBtn');

        window.ShopEaseUI?.setButtonLoading(holdBtn, true, 'Saving...');

        try {
            const res = await window.fetchWithCsrf(`${window.SHOPEASE_BASE_URL || ''}/api/hold_bill.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'hold',
                    items: items,
                    discount: discountElem ? (parseFloat(discountElem.value) || 0) : 0,
                    label: labelElem ? labelElem.value : '',
                    customer_name: custNameElem ? custNameElem.value : ''
                })
            });

            const json = await res.json();
            if (json.success) {
                window.ShopEaseUI?.setButtonSuccess(holdBtn, 'Held', 900);
                if (window.showToast) window.showToast(json.message, 'success');
                setTimeout(() => {
                    closeHoldModal();
                    clearCart();
                }, 450);
            } else {
                window.ShopEaseUI?.setButtonLoading(holdBtn, false);
                if (window.showToast) window.showToast(json.message, 'danger');
            }
        } catch (e) {
            window.ShopEaseUI?.setButtonLoading(holdBtn, false);
            if (window.showToast) window.showToast('Failed to suspend bill.', 'danger');
        }
    }

    async function openHeldBillsModal() {
        const modal = document.getElementById('heldBillsModal');
        const list = document.getElementById('heldBillsList');
        if (!modal || !list) return;

        list.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading held bills...</div>';
        modal.style.display = 'flex';

        try {
            const res = await fetch(`${window.SHOPEASE_BASE_URL || ''}/api/hold_bill.php?action=list`);
            const json = await res.json();

            if (!json.success || !json.data.length) {
                list.innerHTML = '<div class="text-center py-4 text-muted">No suspended bills on hold.</div>';
                return;
            }

            list.innerHTML = '';
            json.data.forEach(b => {
                const div = document.createElement('div');
                div.className = 'se-card p-3 d-flex justify-content-between align-items-center';
                const safeLabel = escapeHtml(b.label || 'Held Bill');
                const safeCustomer = escapeHtml(b.customer_name || 'Walk-in Customer');
                div.innerHTML = `
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <strong>${safeLabel}</strong>
                            ${b.is_old ? '<span class="status-pill danger" style="padding: 2px 6px; font-size: 10px;">Old >24h</span>' : ''}
                        </div>
                        <div class="small text-muted">${safeCustomer} • ${parseInt(b.item_count, 10)} items • ${formatMoney(b.total_amount)}</div>
                        <div class="text-muted" style="font-size: 11px;">Held on: ${escapeHtml(b.created_at)}</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn-primary-grad btn-sm" onclick="window.posResumeHeld(${parseInt(b.id, 10)})">Resume</button>
                        <button type="button" class="btn-danger btn-sm" onclick="window.posDeleteHeld(${parseInt(b.id, 10)})">Delete</button>
                    </div>
                `;
                list.appendChild(div);
            });
        } catch (e) {
            list.innerHTML = '<div class="text-center py-4 text-danger">Failed to fetch held bills.</div>';
        }
    }

    function closeHeldBillsModal() {
        const modal = document.getElementById('heldBillsModal');
        if (modal) modal.style.display = 'none';
    }

    async function resumeHeldBill(id) {
        try {
            const res = await window.fetchWithCsrf(`${window.SHOPEASE_BASE_URL || ''}/api/hold_bill.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'resume', id: id })
            });

            const json = await res.json();
            if (json.success) {
                cart = {};
                json.data.cart.items.forEach(it => {
                    cart[it.product_id] = {
                        product_id: it.product_id,
                        name: it.name,
                        selling_price: it.unit_price,
                        stock_quantity: it.stock_quantity,
                        quantity: it.quantity
                    };
                });

                const custNameElem = document.getElementById('custName');
                const discountElem = document.getElementById('discountInput');
                if (custNameElem) custNameElem.value = json.data.customer_name || '';
                if (discountElem) discountElem.value = json.data.cart.discount_amount.toFixed(2);

                renderCart();
                closeHeldBillsModal();

                if (json.data.warnings && json.data.warnings.length) {
                    json.data.warnings.forEach(w => window.showToast && window.showToast(w, 'warning'));
                } else {
                    if (window.showToast) window.showToast('Bill resumed successfully into cart.', 'success');
                }
            } else {
                if (window.showToast) window.showToast(json.message, 'danger');
            }
        } catch (e) {
            if (window.showToast) window.showToast('Error resuming held bill.', 'danger');
        }
    }

    async function deleteHeldBill(id) {
        if (!confirm('Remove this held bill?')) return;
        try {
            const res = await window.fetchWithCsrf(`${window.SHOPEASE_BASE_URL || ''}/api/hold_bill.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: id })
            });
            const json = await res.json();
            if (json.success) {
                if (window.showToast) window.showToast('Held bill deleted.', 'info');
                openHeldBillsModal();
            } else {
                if (window.showToast) window.showToast(json.message, 'danger');
            }
        } catch (e) {
            if (window.showToast) window.showToast('Error deleting held bill.', 'danger');
        }
    }

    // Expose helpers globally
    window.posUpdateQty = updateQty;
    window.clearCart = clearCart;
    window.recalcCart = recalcCart;
    window.selectPayment = selectPayment;
    window.confirmSale = confirmSale;
    window.openHoldModal = openHoldModal;
    window.closeHoldModal = closeHoldModal;
    window.saveHoldBill = saveHoldBill;
    window.openHeldBillsModal = openHeldBillsModal;
    window.closeHeldBillsModal = closeHeldBillsModal;
    window.posResumeHeld = resumeHeldBill;
    window.posDeleteHeld = deleteHeldBill;
    window.posAddToCart = addToCart;
    window.closePosDetail = closePosDetail;
    window.addPosDetailToCart = addPosDetailToCart;
    window.lookupCustomerByPhone = lookupCustomerByPhone;
    window.syncSplitPaid = syncSplitPaid;
    window.syncOfflineOrders = syncOfflineOrders;
})();
