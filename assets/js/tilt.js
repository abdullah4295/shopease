/**
 * ShopEase - Vanilla 3D Card Tilt Helper
 * High-performance 3D perspective tilt on hover (max ~6 deg) without external libraries.
 * Respects 'prefers-reduced-motion' for accessibility.
 */

(function () {
    'use strict';

    // Disable if user prefers reduced motion
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const MAX_TILT = 6; // Max rotation degrees
    const PERSPECTIVE = 800; // Perspective depth in pixels

    function initTiltCards() {
        const tiltCards = document.querySelectorAll('[data-tilt]');

        tiltCards.forEach((card) => {
            // Ensure card has 3D parent perspective
            card.style.transformStyle = 'preserve-3d';
            card.style.transition = 'transform 180ms cubic-bezier(0.23, 1, 0.32, 1)';

            let bounds = null;

            function onMouseEnter() {
                bounds = card.getBoundingClientRect();
            }

            function onMouseMove(e) {
                if (!bounds) bounds = card.getBoundingClientRect();

                const mouseX = e.clientX - bounds.left;
                const mouseY = e.clientY - bounds.top;

                const xPercent = (mouseX / bounds.width - 0.5) * 2; // -1 to +1
                const yPercent = (mouseY / bounds.height - 0.5) * 2; // -1 to +1

                // Invert X rotation so card tilts towards cursor
                const rotateX = (-yPercent * MAX_TILT).toFixed(2);
                const rotateY = (xPercent * MAX_TILT).toFixed(2);

                card.style.transform = `perspective(${PERSPECTIVE}px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
            }

            function onMouseLeave() {
                bounds = null;
                card.style.transform = `perspective(${PERSPECTIVE}px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
            }

            card.addEventListener('mouseenter', onMouseEnter, { passive: true });
            card.addEventListener('mousemove', onMouseMove, { passive: true });
            card.addEventListener('mouseleave', onMouseLeave, { passive: true });
        });
    }

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTiltCards);
    } else {
        initTiltCards();
    }

    // Expose re-initialization helper for dynamically loaded items
    window.reinitTiltCards = initTiltCards;
})();
