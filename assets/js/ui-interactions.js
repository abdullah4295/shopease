/**
 * ShopEase UI Interactions Engine
 * Orbit-grade tactile spring press (.is-pressed), halo rings, logo spin-pop (.is-logo-pressed),
 * async loading/success/error button states, and POST form double-submit guard.
 */
(function (global) {
    'use strict';

    const prefersReducedMotion = () =>
        typeof global.matchMedia === 'function' &&
        global.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const LOGO_TRIGGER_SELECTOR = '.sidebar-brand, .coffee-brand-row, .brand-badge-orbit';
    const PRESS_SELECTOR = [
        'button:not(.pos-product-open):not(:disabled)',
        'a.btn-orbit-google',
        'a.coffee-btn-google',
        'a.btn-primary-grad',
        'a.btn-primary',
        'a.btn-secondary',
        'a.btn-outline',
        'a.btn-success',
        'a.btn-danger',
        'a.btn-ghost',
        'a.btn-solid-dark',
        'a.btn-icon',
        'a.btn-icon-topbar',
        'a.sidebar-dock-icon-btn',
        '.demo-chip',
        '.cat-filter-btn',
        '.payment-segment',
        '.se-page-btn:not([disabled])',
        '.pos-key:not(:disabled)',
        '.stepper-btn:not(:disabled)',
        'a.sidebar-item[href*="profile.php"]'
    ].join(', ');

    function triggerLogoPress(logoTrigger) {
        if (!logoTrigger || prefersReducedMotion()) return;
        const badge = logoTrigger.querySelector('.sidebar-brand-logo-wrap, .brand-badge-orbit') || logoTrigger;
        if (badge.dataset.seLogoTimer) {
            clearTimeout(Number(badge.dataset.seLogoTimer));
            delete badge.dataset.seLogoTimer;
        }
        badge.classList.remove('is-logo-pressed');
        void badge.offsetWidth;
        badge.classList.add('is-logo-pressed');
        const timerId = setTimeout(() => {
            badge.classList.remove('is-logo-pressed');
            delete badge.dataset.seLogoTimer;
        }, 540);
        badge.dataset.seLogoTimer = String(timerId);
    }

    function triggerButtonPress(btn) {
        if (!btn || prefersReducedMotion()) return;
        if (btn.disabled || btn.getAttribute('aria-disabled') === 'true' || btn.classList.contains('is-loading')) {
            return;
        }
        if (btn.dataset.sePressTimer) {
            clearTimeout(Number(btn.dataset.sePressTimer));
            delete btn.dataset.sePressTimer;
        }
        btn.classList.remove('is-pressed');
        void btn.offsetWidth;
        btn.classList.add('is-pressed');
        const timerId = setTimeout(() => {
            btn.classList.remove('is-pressed');
            delete btn.dataset.sePressTimer;
        }, 480);
        btn.dataset.sePressTimer = String(timerId);
    }

    // Capture-phase click listener ensures widgets that call stopPropagation() still animate
    document.addEventListener('click', (e) => {
        const logoTrigger = e.target.closest(LOGO_TRIGGER_SELECTOR);
        if (logoTrigger) {
            triggerLogoPress(logoTrigger);
            if (
                logoTrigger.matches('a.sidebar-brand') &&
                logoTrigger.href &&
                e.button === 0 &&
                !e.metaKey &&
                !e.ctrlKey &&
                !e.shiftKey &&
                !e.altKey &&
                !e.defaultPrevented &&
                !prefersReducedMotion()
            ) {
                const targetHref = logoTrigger.href;
                e.preventDefault();
                setTimeout(() => {
                    global.location.href = targetHref;
                }, 200);
            }
            return;
        }

        const btn = e.target.closest(PRESS_SELECTOR);
        if (btn) {
            triggerButtonPress(btn);
        }
    }, true);

    // Keyboard activation (Enter / Space) for role="button" brand logo emblems
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const logoBtn = e.target.closest('.coffee-brand-row[role="button"], .brand-badge-orbit[role="button"]');
        if (!logoBtn) return;
        if (e.key === ' ') {
            e.preventDefault();
        }
        triggerLogoPress(logoBtn);
    });

    function makeSpinnerSvg() {
        return `<svg class="se-btn-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.28" stroke-width="2.6"></circle>
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"></path>
        </svg>`;
    }

    function makeCheckSvg() {
        return `<svg class="se-btn-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M5 13l4 4L19 7"></path>
        </svg>`;
    }

    function escapeText(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    const ShopEaseUI = {
        triggerLogoPress,
        triggerButtonPress,

        setButtonLoading(btn, isLoading, loadingText = 'Processing...') {
            if (!btn) return;
            if (isLoading) {
                if (btn.dataset.seRestoreTimer) {
                    clearTimeout(Number(btn.dataset.seRestoreTimer));
                    delete btn.dataset.seRestoreTimer;
                }
                if (!btn.dataset.seOrigHtml) {
                    btn.dataset.seOrigHtml = btn.innerHTML;
                    btn.dataset.seOrigMinWidth = btn.style.minWidth || '';
                }
                const rect = btn.getBoundingClientRect();
                if (rect.width > 0) {
                    btn.style.minWidth = `${Math.ceil(rect.width)}px`;
                }
                btn.classList.remove('is-success-state', 'is-error-state');
                btn.classList.add('is-loading');
                btn.setAttribute('aria-busy', 'true');
                btn.disabled = true;
                btn.innerHTML = `${makeSpinnerSvg()}<span>${escapeText(loadingText)}</span>`;
            } else {
                btn.classList.remove('is-loading');
                btn.removeAttribute('aria-busy');
                btn.disabled = false;
                if (btn.dataset.seOrigHtml !== undefined) {
                    btn.innerHTML = btn.dataset.seOrigHtml;
                    btn.style.minWidth = btn.dataset.seOrigMinWidth || '';
                    delete btn.dataset.seOrigHtml;
                    delete btn.dataset.seOrigMinWidth;
                }
            }
        },

        setButtonSuccess(btn, successText = 'Saved', durationMs = 1500) {
            if (!btn) return;
            if (!btn.dataset.seOrigHtml) {
                btn.dataset.seOrigHtml = btn.innerHTML;
                btn.dataset.seOrigMinWidth = btn.style.minWidth || '';
            }
            const rect = btn.getBoundingClientRect();
            if (rect.width > 0 && !btn.style.minWidth) {
                btn.style.minWidth = `${Math.ceil(rect.width)}px`;
            }
            btn.classList.remove('is-loading', 'is-error-state');
            btn.classList.add('is-success-state');
            btn.removeAttribute('aria-busy');
            btn.disabled = true;
            btn.innerHTML = `${makeCheckSvg()}<span>${escapeText(successText)}</span>`;

            if (durationMs > 0) {
                const timerId = setTimeout(() => {
                    btn.classList.remove('is-success-state');
                    btn.disabled = false;
                    if (btn.dataset.seOrigHtml !== undefined) {
                        btn.innerHTML = btn.dataset.seOrigHtml;
                        btn.style.minWidth = btn.dataset.seOrigMinWidth || '';
                        delete btn.dataset.seOrigHtml;
                        delete btn.dataset.seOrigMinWidth;
                    }
                    delete btn.dataset.seRestoreTimer;
                }, durationMs);
                btn.dataset.seRestoreTimer = String(timerId);
            }
        },

        setButtonError(btn, errorText = 'Try again', durationMs = 1500) {
            if (!btn) return;
            if (!btn.dataset.seOrigHtml) {
                btn.dataset.seOrigHtml = btn.innerHTML;
                btn.dataset.seOrigMinWidth = btn.style.minWidth || '';
            }
            btn.classList.remove('is-loading', 'is-success-state');
            btn.classList.add('is-error-state');
            btn.removeAttribute('aria-busy');
            btn.disabled = false;
            btn.innerHTML = `<span>${escapeText(errorText)}</span>`;

            if (durationMs > 0) {
                const timerId = setTimeout(() => {
                    btn.classList.remove('is-error-state');
                    if (btn.dataset.seOrigHtml !== undefined) {
                        btn.innerHTML = btn.dataset.seOrigHtml;
                        btn.style.minWidth = btn.dataset.seOrigMinWidth || '';
                        delete btn.dataset.seOrigHtml;
                        delete btn.dataset.seOrigMinWidth;
                    }
                    delete btn.dataset.seRestoreTimer;
                }, durationMs);
                btn.dataset.seRestoreTimer = String(timerId);
            }
        },

        flashCardAdded(cardEl) {
            if (!cardEl || prefersReducedMotion()) return;
            cardEl.classList.remove('pos-card-added');
            void cardEl.offsetWidth;
            cardEl.classList.add('pos-card-added');
            setTimeout(() => cardEl.classList.remove('pos-card-added'), 520);
        }
    };

    global.ShopEaseUI = ShopEaseUI;

    // Prevent double submission on standard POST forms unless opted out
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.dataset.noLoading === 'true' || (form.target && form.target !== '_self')) return;
        if (String(form.method || 'GET').toUpperCase() !== 'POST') return;

        const submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitter || submitter.tagName !== 'BUTTON' || submitter.dataset.noLoading === 'true') return;
        if (submitter.classList.contains('sidebar-logout-btn')) return;

        const label = submitter.dataset.loadingText || 'Processing...';
        ShopEaseUI.setButtonLoading(submitter, true, label);
    });
})(window);
