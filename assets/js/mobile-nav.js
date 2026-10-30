/**
 * ShopEase - Mobile sidebar toggle
 * Pairs with the `.sidebar`/`.sidebar-overlay`/`.btn-hamburger` rules
 * added to theme.css. Include this once, after the sidebar/topbar markup.
 */
(function () {
    'use strict';

    function openSidebar(sidebar, overlay) {
        sidebar.classList.add('open');
        overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
        const hamburger = document.getElementById('btnHamburger');
        if (hamburger) {
            hamburger.setAttribute('aria-expanded', 'true');
            hamburger.setAttribute('aria-label', 'Close navigation menu');
        }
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
        const sidebar = document.querySelector('.sidebar');
        const hamburger = document.getElementById('btnHamburger');
        if (!sidebar || !hamburger) return;

        // Overlay is created once here so no template has to add markup for it.
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        hamburger.addEventListener('click', () => {
            sidebar.classList.contains('open')
                ? closeSidebar(sidebar, overlay)
                : openSidebar(sidebar, overlay);
        });

        overlay.addEventListener('click', () => closeSidebar(sidebar, overlay));

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeSidebar(sidebar, overlay);
        });

        // Tapping a nav link on mobile should close the drawer, not leave it open
        // behind the page you just navigated to.
        sidebar.querySelectorAll('.sidebar-item').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) closeSidebar(sidebar, overlay);
            });
        });

        // If the viewport is resized back to desktop width, clear any open state.
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) closeSidebar(sidebar, overlay);
        });
    });
})();
