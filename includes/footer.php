<?php
/**
 * Footer Partial - ShopEase
 * Closes page wrapper, injects toast container, notification poller (every 60s), theme sync & utility helpers.
 */
?>
<?php if (Auth::check()): ?>
        </main>
    </div>
</div>

<!-- Notification Dropdown / Drawer Modal -->
<div id="notifModal" role="dialog" aria-modal="true" aria-labelledby="notifModalTitle" style="display:none; position:fixed; inset:0; background:rgba(20,19,31,0.4); backdrop-filter:blur(3px); z-index:1080; align-items:flex-start; justify-content:flex-end; padding:68px 24px;">
    <div class="se-card se-card-lg p-3" style="width: 100%; max-width: 360px; background: var(--surface); max-height: 480px; display: flex; flex-direction: column;">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
            <h3 class="h6 mb-0" id="notifModalTitle">System Alerts</h3>
            <div class="d-flex gap-2">
                <button type="button" class="btn-ghost" style="padding: 2px 8px; font-size: 11px;" onclick="markAllNotifsRead()">Clear All</button>
                <button type="button" class="btn-ghost" style="padding: 2px 8px; font-size: 11px;" onclick="closeNotifModal()">✕</button>
            </div>
        </div>
        <div id="notifModalList" style="overflow-y: auto; flex: 1;" class="d-flex flex-column gap-2"></div>
    </div>
</div>
<?php endif; ?>

<!-- Toast Notification Container -->
<div id="toastContainer" role="status" aria-live="polite" aria-atomic="false" style="position: fixed; bottom: 24px; right: 24px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; max-width: 360px;"></div>

<!-- Core Vanilla JavaScript Utility Layer -->
<script>
document.getElementById('mobileMenuToggle')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('show');
});

// Theme Switcher Sync & Persistence (Topbar + Sidebar Quick Dock)
(function() {
    const themeBtn = document.getElementById('themeToggleBtn');
    const sidebarThemeBtn = document.getElementById('sidebarThemeToggleBtn');
    if (!themeBtn && !sidebarThemeBtn) return;

    const sunIcon = document.getElementById('themeIconSun');
    const moonIcon = document.getElementById('themeIconMoon');

    function syncIcons(theme) {
        if (theme === 'dark') {
            if (sunIcon) sunIcon.style.display = 'block';
            if (moonIcon) moonIcon.style.display = 'none';
        } else {
            if (sunIcon) sunIcon.style.display = 'none';
            if (moonIcon) moonIcon.style.display = 'block';
        }
        if (sidebarThemeBtn) {
            const nextLabel = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
            sidebarThemeBtn.title = nextLabel;
            sidebarThemeBtn.setAttribute('aria-label', nextLabel);
            sidebarThemeBtn.setAttribute('data-tooltip', theme === 'dark' ? 'Light Mode' : 'Dark Mode');
            const label = sidebarThemeBtn.querySelector('.sidebar-quick-label');
            if (label) label.textContent = theme === 'dark' ? 'Light' : 'Dark';
        }
    }

    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    syncIcons(currentTheme);

    async function toggleThemeMode() {
        const active = document.documentElement.getAttribute('data-theme') || 'light';
        const next = active === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('shopease_theme', next);
        syncIcons(next);

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            await fetch('<?= url('api/theme.php') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': csrf
                },
                body: 'theme=' + encodeURIComponent(next) + '&csrf_token=' + encodeURIComponent(csrf)
            });
        } catch (e) {}
    }

    themeBtn?.addEventListener('click', toggleThemeMode);
    sidebarThemeBtn?.addEventListener('click', toggleThemeMode);
})();

window.showToast = function(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'se-card';
    toast.style.cssText = `
        padding: 12px 18px;
        font-size: 13.5px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 8px 24px rgba(20, 19, 31, 0.12);
        animation: toastIn 200ms ease;
    `;

    const colors = {
        success: 'var(--success)',
        warning: 'var(--warning)',
        danger: 'var(--danger)',
        info: 'var(--primary)'
    };

    const dot = document.createElement('span');
    dot.style.cssText = `
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: ${colors[type] || colors.info};
        flex-shrink: 0;
    `;

    const text = document.createElement('span');
    text.textContent = message;

    toast.appendChild(dot);
    toast.appendChild(text);
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';
        toast.style.transition = 'all 200ms ease';
        setTimeout(() => toast.remove(), 200);
    }, 3800);
};

// Global Fetch helper with CSRF injection + auto-refresh on token expiry
window.fetchWithCsrf = async function(url, options = {}, _retry = false) {
    options.headers = options.headers || {};
    const meta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = meta?.content;
    if (csrfToken) {
        options.headers['X-CSRF-Token'] = csrfToken;
    }
    const res = await fetch(url, options);

    // On 403, attempt one token refresh then retry
    if (res.status === 403 && !_retry) {
        try {
            const refreshRes = await fetch('<?= url('api/csrf.php') ?>');
            const refreshData = await refreshRes.json();
            if (refreshData.success && refreshData.csrf_token) {
                if (meta) meta.content = refreshData.csrf_token;
                // Clone options to avoid mutating the original
                const retryOptions = Object.assign({}, options, {
                    headers: Object.assign({}, options.headers, { 'X-CSRF-Token': refreshData.csrf_token })
                });
                return window.fetchWithCsrf(url, retryOptions, true);
            }
        } catch (_) { /* fall through — return original 403 */ }
    }

    return res;
};

// Polling for system notifications lazily (bell click + 12s initial delay + 60s recurrence)
(function() {
    let latestNotifs = [];
    let notifsLoaded = false;

    async function pollNotifications() {
        try {
            const res = await fetch('<?= url('api/notifications.php?action=poll') ?>');
            const data = await res.json();
            if (data.success && data.data) {
                latestNotifs = data.data.notifications || [];
                notifsLoaded = true;
                const unread = data.data.unread_count || 0;
                const bell = document.getElementById('notifBellBtn');
                if (!bell) return;

                let badge = bell.querySelector('.badge-counter');
                if (unread > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'badge-counter';
                        bell.appendChild(badge);
                    }
                    badge.textContent = unread;
                } else if (badge) {
                    badge.remove();
                }
            }
        } catch (e) {}
    }

    document.getElementById('notifBellBtn')?.addEventListener('click', async () => {
        const modal = document.getElementById('notifModal');
        const list = document.getElementById('notifModalList');
        if (!modal || !list) return;

        if (!notifsLoaded) {
            list.innerHTML = '<div class="text-center text-muted small py-4">Loading alerts...</div>';
            modal.style.display = 'flex';
            await pollNotifications();
        }

        list.innerHTML = '';
        if (!latestNotifs.length) {
            const emptyDiv = document.createElement('div');
            emptyDiv.className = 'text-center text-muted small py-4';
            emptyDiv.textContent = 'No unread alerts.';
            list.appendChild(emptyDiv);
        } else {
            const allowedTypes = ['info', 'success', 'warning', 'danger'];
            latestNotifs.forEach(n => {
                const item = document.createElement('div');
                item.className = 'p-2 rounded border-bottom';

                const headerDiv = document.createElement('div');
                headerDiv.className = 'd-flex justify-content-between align-items-start';

                const safeType = (n.type && allowedTypes.includes(String(n.type).toLowerCase()))
                    ? String(n.type).toLowerCase()
                    : 'info';

                const pill = document.createElement('span');
                pill.className = `status-pill ${safeType}`;
                pill.style.cssText = 'padding: 1px 6px; font-size: 10px;';
                pill.textContent = safeType;

                const timeEl = document.createElement('small');
                timeEl.className = 'text-muted';
                timeEl.style.fontSize = '10px';
                timeEl.textContent = n.created_at || '';

                headerDiv.appendChild(pill);
                headerDiv.appendChild(timeEl);

                const msgDiv = document.createElement('div');
                msgDiv.className = 'small mt-1 text-truncate';
                msgDiv.textContent = n.message || '';

                item.appendChild(headerDiv);
                item.appendChild(msgDiv);
                list.appendChild(item);
            });
        }
        modal.style.display = 'flex';
    });

    window.closeNotifModal = function() {
        const modal = document.getElementById('notifModal');
        if (modal) modal.style.display = 'none';
    };

    window.markAllNotifsRead = async function() {
        try {
            await fetchWithCsrf('<?= url('api/notifications.php') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all'
            });
            latestNotifs = [];
            const badge = document.querySelector('#notifBellBtn .badge-counter');
            if (badge) badge.remove();
            closeNotifModal();
            showToast('All notifications cleared.', 'info');
        } catch (e) {}
    };

    // Initial background sync after page settles + 60s recurrence
    setTimeout(pollNotifications, 12000);
    setInterval(pollNotifications, 60000);
})();
</script>

<style>
@keyframes toastIn {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
/* Visually hidden utility for screen readers */
.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0,0,0,0);
    border: 0;
}
</style>
</body>
</html>
