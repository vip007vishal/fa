/* ==========================================================================
   FOX APPARELS — storefront behaviour (jQuery + AJAX)
   ========================================================================== */
(function ($) {
    'use strict';

    function esc(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html().replace(/"/g, '&quot;');
    }

    window.FoxApp = {
        getCsrf: function () {
            return $('meta[name="csrf-token"]').attr('content') || '';
        },
        updateCsrf: function (hash) {
            if (!hash) return;
            $('meta[name="csrf-token"]').attr('content', hash);
            $('input[name="csrf_test_name"]').val(hash);
        },
        formatPrice: function (amount) {
            var n = Math.round(Number(amount) || 0).toString();
            if (n.length > 3) {
                n = n.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + n.slice(-3);
            }
            return '₹' + n;
        },
        toast: function (message, isError, link) {
            var $container = $('#fox-toast-container');
            if (!$container.length) {
                $container = $('<div id="fox-toast-container" class="fox-toast-container" aria-live="polite"></div>').appendTo('body');
            }
            if ($container.children().filter(function () { return $(this).data('message') === message; }).length) return;
            var $t = $('<div class="fox-toast"></div>').data('message', message).text(message);
            if (isError) $t.addClass('is-error');
            if (link) $('<a></a>').attr('href', link.href).text(link.text).appendTo($t);
            $container.append($t);
            setTimeout(function () {
                $t.fadeOut(260, function () { $(this).remove(); });
            }, link ? 6000 : 3400);
        }
    };

    function errorText(xhr, fallback) {
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    $.ajaxSetup({
        beforeSend: function (xhr, settings) {
            if (settings.type && settings.type.toUpperCase() !== 'GET') {
                xhr.setRequestHeader('X-CSRF-TOKEN', window.FoxApp.getCsrf());
            }
        }
    });

    $(document).ajaxComplete(function (_e, xhr) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.csrf_hash) {
            window.FoxApp.updateCsrf(xhr.responseJSON.csrf_hash);
        }
    });

    function renderMiniCart(cart) {
        if (!cart) return;
        $('#fox-cart-count, #fox-drawer-cart-count').text(cart.item_count || 0);
        $('#fox-mini-cart-subtotal').text(window.FoxApp.formatPrice(cart.subtotal || 0));

        var $body = $('#fox-mini-cart-items');
        if (!cart.items || !cart.items.length) {
            $body.html('<p class="fox-empty">Your bag is empty.</p>');
            return;
        }

        $body.html(cart.items.map(function (it) {
            return '<div class="fox-mini-item">'
                + '<img src="' + esc(it.image_path) + '" alt="">'
                + '<div>'
                + '<a href="/product/' + esc(it.product_slug) + '">' + esc(it.product_name) + '</a>'
                + '<small>' + esc(it.colour_name) + ' · Size ' + esc(it.size_name) + '</small>'
                + (it.in_stock ? '' : '<small class="is-error">Stock has changed — please review</small>')
                + '<div class="fox-line">'
                + '<span class="fox-qty">'
                + '<button type="button" data-item-id="' + it.item_id + '" data-qty="' + (it.quantity - 1) + '" aria-label="Decrease quantity">−</button>'
                + '<b>' + it.quantity + '</b>'
                + '<button type="button" data-item-id="' + it.item_id + '" data-qty="' + (it.quantity + 1) + '" aria-label="Increase quantity">+</button>'
                + '</span>'
                + '<strong>' + window.FoxApp.formatPrice(it.line_total) + '</strong>'
                + '</div></div></div>';
        }).join(''));
    }
    window.FoxApp.renderMiniCart = renderMiniCart;

    function refreshMiniCart() {
        $.get('/api/cart').done(function (res) {
            if (res.success) renderMiniCart(res.data);
        });
    }

    function closeDrawers() {
        $('.fox-drawer, .fox-drawer-backdrop, #fox-search-overlay').removeClass('is-open');
        $('body').css('overflow', '');
    }
    function openLayer(selector) {
        closeDrawers();
        $(selector).addClass('is-open');
        $('body').css('overflow', 'hidden');
    }
    window.FoxApp.openCartDrawer = function () {
        openLayer('#fox-drawer-backdrop, #fox-cart-drawer');
        refreshMiniCart();
    };

    window.FoxApp.addToBag = function (variantId, $button) {
        if ($button) $button.prop('disabled', true);
        return $.post('/api/cart/add', { variant_id: variantId, quantity: 1 })
            .done(function (res) {
                if (!res.success) {
                    window.FoxApp.toast(res.message || 'Unable to add this piece.', true);
                    return;
                }
                var quick = document.getElementById('fox-quickview');
                if (quick && quick.open) quick.close();
                renderMiniCart(res.data.cart);
                window.FoxApp.openCartDrawer();
                window.FoxApp.toast(res.message);
            })
            .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not add this piece.'), true); })
            .always(function () { if ($button) $button.prop('disabled', false); });
    };

    function openQuickView($card) {
        var dialog = document.getElementById('fox-quickview');
        var sizes = JSON.parse($card.attr('data-sizes') || '[]');
        var first = sizes.find(function (s) { return s.stock > 0; });
        var buttons = sizes.map(function (s) {
            return '<button type="button" data-variant="' + s.id + '"' + (s.stock > 0 ? '' : ' disabled') +
                ' aria-pressed="' + (first && first.id === s.id ? 'true' : 'false') + '" title="' + esc(s.colour) + '">' + esc(s.name) + '</button>';
        }).join('');

        dialog.innerHTML = '<button type="button" class="fox-close" data-quick-close aria-label="Close">&times;</button>'
            + '<div class="fox-quick-media' + ($card.hasClass('is-cutout') ? ' is-cutout' : '') + '"><img src="' + esc($card.attr('data-image')) + '" alt="' + esc($card.attr('data-name')) + '"></div>'
            + '<div class="fox-quick-body">'
            + '<p class="fox-label">' + esc($card.attr('data-category')) + '</p>'
            + '<h2>' + esc($card.attr('data-name')) + '</h2>'
            + '<p class="fox-quick-price">' + esc($card.attr('data-price')) + '</p>'
            + '<div class="fox-sizes" role="group" aria-label="Size">' + buttons + '</div>'
            + '<button type="button" class="fox-btn" data-quick-add' + (first ? '' : ' disabled') + '>' + (first ? 'Add to bag' : 'Sold out') + '</button>'
            + '<a class="fox-link" href="' + esc($card.attr('data-url')) + '">Full details</a>'
            + '</div>';
        dialog.showModal();
    }

    function initReveal() {
        var targets = document.querySelectorAll('[data-reveal]:not(.is-seen)');
        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-seen');
                entry.target.classList.remove('will-reveal');
                io.unobserve(entry.target);
            });
        }, { threshold: 0.08 });
        targets.forEach(function (el) {
            if (el.getBoundingClientRect().top > window.innerHeight) {
                el.classList.add('will-reveal');
                io.observe(el);
            }
        });
    }
    window.FoxApp.initReveal = initReveal;

    $(function () {
        // Header shadow once the page moves.
        var header = document.getElementById('fox-header');
        function onScroll() { header.classList.toggle('is-scrolled', window.scrollY > 24); }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Mega menu: hover and keyboard focus.
        var megaTimer = null;
        var $mega = $('#fox-mega-menu');
        $('[data-mega], #fox-mega-menu')
            .on('mouseenter focusin', function () { clearTimeout(megaTimer); $mega.addClass('is-open'); })
            .on('mouseleave focusout', function () {
                megaTimer = setTimeout(function () { $mega.removeClass('is-open'); }, 180);
            });

        $(document).on('click', '[data-open-cart]', function (e) { e.preventDefault(); window.FoxApp.openCartDrawer(); });
        $(document).on('click', '[data-open-mobile-nav]', function () { openLayer('#fox-drawer-backdrop, #fox-mobile-drawer'); });
        $(document).on('click', '[data-open-search]', function (e) {
            e.preventDefault();
            openLayer('#fox-search-overlay');
            setTimeout(function () { $('#fox-search-input').trigger('focus'); }, 120);
        });
        $(document).on('click', '[data-close-drawers], #fox-drawer-backdrop', closeDrawers);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDrawers();
                $mega.removeClass('is-open');
            }
        });

        // Wishlist
        $(document).on('click', '[data-wishlist-toggle]', function (e) {
            e.preventDefault();
            var $btn = $(this);
            $.post('/api/wishlist/toggle', { product_id: $btn.data('product-id') })
                .done(function (res) {
                    if (!res.success) return;
                    $btn.toggleClass('is-active', !!res.data.in_wishlist).attr('aria-pressed', res.data.in_wishlist ? 'true' : 'false');
                    $('#fox-wishlist-count').text(res.data.count || 0);
                    window.FoxApp.toast(res.message);
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not update your wishlist.'), true); });
        });

        // Mini cart quantities
        $(document).on('click', '#fox-mini-cart-items [data-item-id]', function () {
            var $b = $(this);
            $.post('/api/cart/update', { item_id: $b.data('item-id'), quantity: $b.data('qty') })
                .done(function (res) {
                    if (res.success) renderMiniCart(res.data.cart);
                    else window.FoxApp.toast(res.message, true);
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not update your bag.'), true); });
        });

        // Quick view
        $(document).on('click', '[data-quickview]', function () { openQuickView($(this).closest('.fox-card')); });
        var quick = document.getElementById('fox-quickview');
        quick.addEventListener('click', function (e) {
            if (e.target === quick || e.target.closest('[data-quick-close]')) quick.close();
        });
        $(quick).on('click', '.fox-sizes button', function () {
            $(this).attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
        });
        $(quick).on('click', '[data-quick-add]', function () {
            var variant = $(quick).find('.fox-sizes button[aria-pressed="true"]').data('variant');
            if (!variant) {
                window.FoxApp.toast('Please choose a size.', true);
                return;
            }
            window.FoxApp.addToBag(variant, $(this));
        });

        // Live search
        var searchTimer = null;
        $('#fox-search-input').on('input', function () {
            var q = $.trim($(this).val());
            clearTimeout(searchTimer);
            var $res = $('#fox-search-results');
            if (q.length < 2) {
                $res.empty();
                return;
            }
            searchTimer = setTimeout(function () {
                $.get('/api/search', { q: q }).done(function (res) {
                    if (!res.success || !res.data.products.length) {
                        $res.html('<p class="fox-empty">Nothing found for “' + esc(q) + '”.</p>');
                        return;
                    }
                    $res.html('<div class="fox-search-grid">' + res.data.products.map(function (p) {
                        return '<a href="/product/' + esc(p.slug) + '"><img src="' + esc(p.image_path) + '" alt="">'
                            + '<span>' + esc(p.name) + '</span><small>' + window.FoxApp.formatPrice(p.effective_price) + '</small></a>';
                    }).join('') + '</div>');
                });
            }, 260);
        });

        // Newsletter (footer + homepage)
        $(document).on('submit', '.fox-newsletter', function (e) {
            e.preventDefault();
            var form = this;
            $.post('/api/newsletter', { email: $(form).find('input[name="email"]').val() })
                .done(function (res) {
                    window.FoxApp.toast(res.message, !res.success);
                    if (res.success) form.reset();
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Subscription failed.'), true); });
        });

        initReveal();
    });
})(jQuery);
