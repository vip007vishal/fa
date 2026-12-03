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

    // Gentle parallax: each layer drifts relative to how far its block is through the viewport.
    var layers = document.querySelectorAll('[data-parallax]');
    if (reduced || !layers.length) return;
    var queued = false;

    function update() {
        queued = false;
        var view = window.innerHeight;
        layers.forEach(function (el) {
            var box = el.parentElement.getBoundingClientRect();
            if (box.bottom < 0 || box.top > view) return;
            var inHero = el.closest('.hero');
            var travelled = inHero ? window.scrollY : (box.top + box.height / 2 - view / 2);
            el.style.setProperty('--shift', (travelled * parseFloat(el.dataset.parallax)).toFixed(1) + 'px');
        });
    }

    window.addEventListener('scroll', function () {
        if (!queued) {
            queued = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
})();
