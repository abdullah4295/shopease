<?php
/**
 * POS Cart & Modals Partial - ShopEase
 * Locked UI: 20px rounded card, line item steppers, 3-segment payment, and Hold Bill modals.
 */
?>
<!-- Cart Panel -->
<div class="se-card se-card-lg p-3 d-flex flex-column pos-cart-panel">
    <div class="pos-ticket-scroll">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Bill</h2>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn-ghost pos-sheet-close" style="padding: 3px 8px; font-size: 11px;" onclick="togglePosBill(false)">Close</button>
                <button type="button" class="btn-ghost" style="padding: 3px 8px; font-size: 11px;" onclick="clearCart()">Clear</button>
            </div>
        </div>

        <!-- Customer Info Inputs + Loyalty Lookup -->
        <div class="row g-2 mb-2">
            <div class="col-7">
                <input type="text" id="custName" class="se-input" placeholder="Customer Name (optional)" aria-label="Customer name, optional" style="padding: 6px 10px; font-size: 12.5px;">
            </div>
            <div class="col-5">
                <input type="text" id="custPhone" class="se-input" placeholder="Phone (CRM)" aria-label="Customer phone, optional" style="padding: 6px 10px; font-size: 12.5px;" onblur="lookupCustomerByPhone()">
            </div>
        </div>
        <div id="customerLoyaltyBadge" class="small mb-2 p-2 rounded d-none" style="background: var(--bg); border: 1px solid var(--border); font-size: 11.5px;">
            <!-- Populated dynamically when customer found -->
        </div>

        <!-- Line Items List -->
        <div id="cartItemsList" style="display: flex; flex-direction: column; gap: 8px;" class="mb-3">
            <div class="text-center py-5 text-muted small" id="emptyCartNotice">
                <svg style="width: 32px; height: 32px; opacity: 0.4; margin-bottom: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <div>Bill is empty. Open a product, then add it.</div>
            </div>
        </div>
    </div>

    <!-- Cart Summary & Checkout -->
    <div class="pos-ticket-pay">
        <!-- Discount, VAT & Loyalty Row -->
        <div class="row g-2 mb-2">
            <div class="col-4">
                <div class="p-2 rounded" style="background: var(--bg); border: 1px solid var(--border);">
                    <label for="discountInput" class="d-block text-muted" style="font-size: 10px; font-weight: 700;">DISCOUNT (<?= CURRENCY_SYMBOL ?>)</label>
                    <input type="number" id="discountInput" class="fw-semibold w-100" value="0.00" min="0" step="0.5" style="background: transparent; border: none; outline: none; font-size: 13px;" oninput="recalcCart()">
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 rounded" style="background: var(--bg); border: 1px solid var(--border);">
                    <label for="taxRateInput" class="d-block text-muted" style="font-size: 10px; font-weight: 700;">VAT / TAX (%)</label>
                    <input type="number" id="taxRateInput" class="fw-semibold w-100" value="0" min="0" max="50" step="0.5" style="background: transparent; border: none; outline: none; font-size: 13px;" oninput="recalcCart()">
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 rounded" style="background: var(--bg); border: 1px solid var(--border);">
                    <label for="redeemPointsInput" class="d-block text-muted" style="font-size: 10px; font-weight: 700;">REDEEM PTS</label>
                    <input type="number" id="redeemPointsInput" class="fw-semibold w-100" value="0" min="0" step="1" style="background: transparent; border: none; outline: none; font-size: 13px;" oninput="recalcCart()">
                </div>
            </div>
        </div>

        <!-- 5-Segment Payment Selector (Cash, Card, bKash, Split, Credit/Due) -->
        <div class="d-flex gap-1 p-1 mb-2 rounded-pill flex-wrap" style="background: var(--bg); border: 1px solid var(--border);" role="group" aria-label="Payment method">
            <button type="button" class="btn flex-fill payment-segment active" data-type="Cash" onclick="selectPayment('Cash')" style="font-size:11.5px; padding:5px 8px;">Cash</button>
            <button type="button" class="btn flex-fill payment-segment" data-type="Card" onclick="selectPayment('Card')" style="font-size:11.5px; padding:5px 8px;">Card</button>
            <button type="button" class="btn flex-fill payment-segment" data-type="bKash" onclick="selectPayment('bKash')" style="font-size:11.5px; padding:5px 8px;">bKash</button>
            <button type="button" class="btn flex-fill payment-segment" data-type="Split" onclick="selectPayment('Split')" style="font-size:11.5px; padding:5px 8px;">Split</button>
            <button type="button" class="btn flex-fill payment-segment" data-type="Credit" onclick="selectPayment('Credit')" style="font-size:11.5px; padding:5px 8px;">Due</button>
        </div>

        <!-- Split Payment Breakdown Box -->
        <div id="splitPaymentBox" class="p-2 mb-2 rounded d-none" style="background: var(--bg); border: 1px solid var(--border);">
            <div class="small fw-semibold text-muted mb-1" style="font-size: 11px;">Split Payment Amounts</div>
            <div class="row g-1">
                <div class="col-4">
                    <input type="number" id="splitCashInput" class="se-input" placeholder="Cash" min="0" step="0.01" style="padding:4px 6px; font-size:12px;" oninput="syncSplitPaid()">
                </div>
                <div class="col-4">
                    <input type="number" id="splitBkashInput" class="se-input" placeholder="bKash" min="0" step="0.01" style="padding:4px 6px; font-size:12px;" oninput="syncSplitPaid()">
                </div>
                <div class="col-4">
                    <input type="number" id="splitCardInput" class="se-input" placeholder="Card" min="0" step="0.01" style="padding:4px 6px; font-size:12px;" oninput="syncSplitPaid()">
                </div>
            </div>
        </div>

        <!-- Partial / Credit Due Box -->
        <div id="creditDueBox" class="p-2 mb-2 rounded d-none" style="background: var(--bg); border: 1px solid var(--border);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-muted" style="font-size: 11px;">Paid Now (<?= CURRENCY_SYMBOL ?>):</span>
                <input type="number" id="paidAmountInput" class="text-end fw-semibold" value="0.00" min="0" step="0.5" style="width: 90px; background: var(--surface); border: 1px solid var(--border); border-radius: 6px; padding: 2px 6px; font-size: 12.5px;" oninput="recalcCart()">
            </div>
            <div class="d-flex justify-content-between align-items-center small">
                <span class="text-danger fw-semibold" style="font-size: 11px;">Due Balance:</span>
                <span id="dueAmountDisplay" class="fw-bold text-danger" style="font-size: 12px;"><?= formatCurrency(0) ?></span>
            </div>
        </div>

        <!-- Dashed Total Row -->
        <div class="d-flex justify-content-between align-items-baseline pt-3 mb-3" style="border-top: 1.5px dashed var(--border);">
            <span class="fw-bold" style="font-size: 15px;">Total Payable:</span>
            <span class="total-val grad-text" id="cartTotalVal" style="font-size: 26px;"><?= formatCurrency(0) ?></span>
        </div>

        <!-- Action Buttons -->
        <div class="d-flex flex-column gap-2">
            <button type="button" id="btnCheckout" class="btn-primary-grad w-100 py-2" onclick="confirmSale()" aria-label="Confirm sale and process payment">
                <span id="checkoutSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                <span id="checkoutBtnText">Confirm Sale (<?= formatCurrency(0) ?>)</span>
            </button>

            <button type="button" class="btn-ghost w-100 py-2 d-flex align-items-center justify-content-center gap-2" onclick="openHoldModal()">
                <span>Hold Bill</span>
                <kbd style="background: var(--bg); border: 1px solid var(--border); border-radius: 4px; padding: 2px 6px; font-size: 10px; color: var(--muted); font-family: inherit;">F8</kbd>
            </button>
        </div>
    </div>
</div>

<!-- Hold Bill Modal (F8) -->
<div id="holdModal" class="se-modal-backdrop" style="display:none; z-index:1070;" role="dialog" aria-modal="true" aria-labelledby="holdModalTitle">
    <div class="se-modal" style="max-width: 420px;">
        <div class="se-modal-header mb-2">
            <h3 class="se-modal-title" id="holdModalTitle">Suspend Current Bill</h3>
            <button type="button" class="se-modal-close" onclick="closeHoldModal()" aria-label="Close hold modal">&#x2715;</button>
        </div>
        <p class="text-muted small mb-3">Save current items without deducting stock. Resume anytime from topbar.</p>
        <div class="form-group mb-3">
            <label for="holdLabelInput" class="form-label">Bill Reference Tag</label>
            <input type="text" id="holdLabelInput" class="se-input" placeholder="e.g. Table 4 / Waiting for cash">
        </div>
        <div class="form-actions">
            <button type="button" class="btn-ghost" onclick="closeHoldModal()">Cancel</button>
            <button type="button" class="btn-primary-grad" onclick="saveHoldBill()">Save to Held</button>
        </div>
    </div>
</div>

<!-- Held Bills Drawer / Modal -->
<div id="heldBillsModal" class="se-modal-backdrop" style="display:none; z-index:1070;" role="dialog" aria-modal="true" aria-labelledby="heldBillsModalTitle">
    <div class="se-modal" style="max-width: 580px; max-height: 80vh; display:flex; flex-direction:column;">
        <div class="se-modal-header pb-2 mb-3 border-bottom">
            <h3 class="se-modal-title" id="heldBillsModalTitle">Suspended Held Bills</h3>
            <button type="button" class="se-modal-close" onclick="closeHeldBillsModal()" aria-label="Close held bills modal">&#x2715;</button>
        </div>
        <div id="heldBillsList" style="overflow-y:auto; flex:1;" class="d-flex flex-column gap-2">
            <!-- Dynamic list -->
        </div>
    </div>
</div>

<style>
.payment-segment {
    border-radius: var(--radius-pill);
    border: none;
    background: transparent;
    color: var(--muted);
    font-weight: 600;
    font-size: 13px;
    padding: 6px 12px;
    transition: all 180ms ease;
}
.payment-segment.active {
    background: var(--ink);
    color: #FFFFFF;
}
.stepper-btn {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: 1px solid var(--border);
    background: var(--surface);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-weight: 700;
    font-size: 12px;
    color: var(--ink);
}
.stepper-btn:hover {
    background: var(--bg);
}
</style>
