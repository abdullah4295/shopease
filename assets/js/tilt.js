/**
 * ShopEase - Vanilla Card Elevation Helper
 * Replaces 3D perspective/scale transforms with integer-pixel translation to keep card text razor sharp.
 * Respects 'prefers-reduced-motion' for accessibility.
 */
(function () {
    'use strict';

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    function initTiltCards() {
        const tiltCards = document.querySelectorAll('[data-tilt]');

        tiltCards.forEach((card) => {
            if (card.dataset.seCrispHoverBound) return;
            card.dataset.seCrispHoverBound = '1';
            card.style.transition = 'transform 180ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 180ms ease';

            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-2px)';
            }, { passive: true });

            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
            }, { passive: true });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTiltCards);
    } else {
        initTiltCards();
    }

    window.reinitTiltCards = initTiltCards;
})();
