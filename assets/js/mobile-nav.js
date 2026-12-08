/**
 * ShopEase - Executive Frosted-Glass Sidebar & Mobile Drawer Controller
 * Handles mobile drawer open/close with backdrop blur, touch swipe-to-dismiss,
 * ESC close, active-link auto-scroll, rail collapse persistence, and branch switcher.
 */
(function () {
    'use strict';

    function scrollActiveNavIntoView(sidebar) {
        const activeLink = sidebar && sidebar.querySelector('.sidebar-item.active');
        if (activeLink && typeof activeLink.scrollIntoView === 'function') {
            activeLink.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    }

    function openSidebar(sidebar, overlay) {
        sidebar.classList.add('open');
        overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
        const hamburger = document.getElementById('btnHamburger');
        if (hamburger) {
            hamburger.setAttribute('aria-expanded', 'true');
            hamburger.setAttribute('aria-label', 'Close navigation menu');
        }
        requestAnimationFrame(() => scrollActiveNavIntoView(sidebar));
    }

    function closeSidebar(sidebar, overlay) {
        sidebar.classList.remove('open');
        overlay.classList.remove('visible');
        document.body.style.overflow = '';
        const hamburger = document.getElementById('btnHamburger');
        if (hamburger) {
            hamburger.setAttribute('aria-expanded', 'false');
            hamburger.setAttribute('aria-label', 'Open navigation menu');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('appSidebar') || document.querySelector('.sidebar');
        const hamburger = document.getElementById('btnHamburger');
        if (!sidebar) return;

        scrollActiveNavIntoView(sidebar);

        let overlay = document.querySelector('.sidebar-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
        }

        if (hamburger) {
            hamburger.addEventListener('click', () => {
                sidebar.classList.contains('open')
                    ? closeSidebar(sidebar, overlay)
                    : openSidebar(sidebar, overlay);
            });
        }

        overlay.addEventListener('click', () => closeSidebar(sidebar, overlay));

        // Touch swipe-left dismiss on mobile glass drawer
        let touchStartX = 0;
        let touchStartY = 0;
        sidebar.addEventListener('touchstart', (e) => {
            if (e.touches && e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
            }
        }, { passive: true });

        sidebar.addEventListener('touchend', (e) => {
            if (!sidebar.classList.contains('open') || !e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            if (dx < -45 && Math.abs(dx) > Math.abs(dy)) {
                closeSidebar(sidebar, overlay);
            }
        }, { passive: true });

        // Desktop Rail Collapse / Expand (215px <-> 68px) persisted in localStorage
        const collapseBtn = document.getElementById('sidebarCollapseBtn');
        if (collapseBtn) {
            const syncCollapseState = () => {
                const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
                collapseBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                collapseBtn.title = isCollapsed ? 'Expand sidebar' : 'Collapse sidebar';
            };
            syncCollapseState();
            collapseBtn.addEventListener('click', () => {
                const nextCollapsed = !document.documentElement.classList.contains('sidebar-collapsed');
                document.documentElement.classList.toggle('sidebar-collapsed', nextCollapsed);
                localStorage.setItem('shopease_sidebar_collapsed', nextCollapsed ? '1' : '0');
                syncCollapseState();
            });
        }

        // Branch Switcher Dropdown
        const branchBtn = document.getElementById('branchSwitcherBtn');
        const branchMenu = document.getElementById('branchSwitcherMenu');
        if (branchBtn && branchMenu) {
            branchBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const nextOpen = !branchMenu.classList.contains('open');
                branchMenu.classList.toggle('open', nextOpen);
                branchBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!branchMenu.contains(e.target) && e.target !== branchBtn) {
                    branchMenu.classList.remove('open');
                    branchBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeSidebar(sidebar, overlay);
                if (branchMenu && branchMenu.classList.contains('open')) {
                    branchMenu.classList.remove('open');
                    branchBtn?.setAttribute('aria-expanded', 'false');
                }
            }
        });

        sidebar.querySelectorAll('.sidebar-item').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) closeSidebar(sidebar, overlay);
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) closeSidebar(sidebar, overlay);
        });
    });
})();
