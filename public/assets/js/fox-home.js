/* ==========================================================================
   FOX APPARELS — homepage motion: hero parallax and product rail controls.
   ========================================================================== */
(function () {
    'use strict';

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.addEventListener('click', function (e) {
        var button = e.target.closest('[data-rail-prev], [data-rail-next]');
        if (!button) return;
        var next = button.hasAttribute('data-rail-next');
        var rail = document.querySelector(button.getAttribute(next ? 'data-rail-next' : 'data-rail-prev'));
        if (rail) {
            rail.scrollBy({ left: (next ? 1 : -1) * rail.clientWidth * 0.8, behavior: reduced ? 'auto' : 'smooth' });
        }
    });

    var hero = document.querySelector('.hero');
    if (!hero || reduced) return;

    var layers = hero.querySelectorAll('[data-parallax]');
    var queued = false;

    function update() {
        queued = false;
        var y = window.scrollY;
        if (y > hero.offsetHeight * 1.2) return;
        layers.forEach(function (el) {
            el.style.setProperty('--shift', (y * parseFloat(el.dataset.parallax)).toFixed(1) + 'px');
        });
    }

    window.addEventListener('scroll', function () {
        if (!queued) {
            queued = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
})();
