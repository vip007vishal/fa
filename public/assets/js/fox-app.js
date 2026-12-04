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
        var count = Number(cart.item_count) || 0;
        var badge = document.getElementById('fox-cart-count');
        if (badge && Number(badge.textContent) !== count) {
            badge.classList.remove('is-bumped');
            void badge.offsetWidth;                  // restart the animation
            badge.classList.add('is-bumped');
        }
        $('#fox-cart-count, #fox-drawer-cart-count').text(count);
        $('.fox-header [data-open-cart]').attr('aria-label', 'Shopping bag, ' + count + (count === 1 ? ' item' : ' items'));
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
                + '<button type="button" class="fox-mini-remove" data-remove-item="' + it.item_id + '" aria-label="Remove ' + esc(it.product_name) + '">Remove</button>'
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
        $('.fox-drawer, .fox-drawer-backdrop').removeClass('is-open');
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
        if (header) {                       // the standalone Studio has no header
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }

        // Mega menu: hover and keyboard focus.
        var megaTimer = null;
        var $mega = $('#fox-mega-menu');
        var $megaTrigger = $('[data-mega]');
        function openMega() {
            clearTimeout(megaTimer);
            $mega.addClass('is-open');
            $megaTrigger.attr('aria-expanded', 'true');
        }
        function closeMega() {
            $mega.removeClass('is-open');
            $megaTrigger.attr('aria-expanded', 'false');
        }
        $('[data-mega], #fox-mega-menu')
            .on('mouseenter focusin', openMega)
            .on('mouseleave', function () {
                megaTimer = setTimeout(closeMega, 180);
            })
            .on('focusout', function (e) {
                var next = e.relatedTarget;
                if (!next || (!$(next).closest('#fox-mega-menu').length && !$(next).is('[data-mega]'))) {
                    megaTimer = setTimeout(closeMega, 120);
                }
            });

        // Magnetic mountain float for desktop navigation
        var desktopNav = document.querySelector('.fox-nav');
        if (desktopNav) {
            var navLinks = Array.prototype.slice.call(desktopNav.querySelectorAll('.fox-nav-link'));
            var motionReduce = window.matchMedia('(prefers-reduced-motion: reduce)');
            var hoverFine = window.matchMedia('(hover: hover) and (pointer: fine)');
            var desktopWidth = window.matchMedia('(min-width: 901px)');

            function resetMountain() {
                navLinks.forEach(function (link) {
                    link.style.removeProperty('--nav-y');
                    link.style.removeProperty('--nav-rot');
                    link.style.removeProperty('--nav-scale');
                    link.classList.remove('is-mountain-peak');
                });
            }

            function applyMountain(activeIdx) {
                if (motionReduce.matches || !desktopWidth.matches || activeIdx < 0) {
                    resetMountain();
                    return;
                }
                navLinks.forEach(function (link, idx) {
                    var delta = idx - activeIdx;
                    var dist = Math.abs(delta);
                    var isShop = link.classList.contains('is-shop');
                    if (dist === 0) {
                        link.style.setProperty('--nav-y', isShop ? '-5.5px' : '-4px');
                        link.style.setProperty('--nav-rot', '0deg');
                        link.style.setProperty('--nav-scale', isShop ? '1.038' : '1.022');
                        link.classList.add('is-mountain-peak');
                    } else {
                        link.classList.remove('is-mountain-peak');
                        var dir = delta < 0 ? -1 : 1;
                        if (dist === 1) {
                            link.style.setProperty('--nav-y', '-1px');
                            link.style.setProperty('--nav-rot', (dir * 0.38) + 'deg');
                            link.style.setProperty('--nav-scale', '1.004');
                        } else if (dist === 2) {
                            link.style.setProperty('--nav-y', '-0.3px');
                            link.style.setProperty('--nav-rot', (dir * 0.18) + 'deg');
                            link.style.setProperty('--nav-scale', '1');
                        } else {
                            link.style.setProperty('--nav-y', '0px');
                            link.style.setProperty('--nav-rot', (dir * 0.08) + 'deg');
                            link.style.setProperty('--nav-scale', '1');
                        }
                    }
                });
            }

            navLinks.forEach(function (link, idx) {
                link.addEventListener('mouseenter', function () {
                    if (hoverFine.matches) applyMountain(idx);
                });
                link.addEventListener('focus', function () {
                    applyMountain(idx);
                });
            });

            desktopNav.addEventListener('mouseleave', resetMountain);
            desktopNav.addEventListener('focusout', function (e) {
                if (!e.relatedTarget || !desktopNav.contains(e.relatedTarget)) {
                    resetMountain();
                }
            });
            window.addEventListener('resize', function () {
                if (!desktopWidth.matches) resetMountain();
            });
        }

        $(document).on('click', '[data-open-cart]', function (e) { e.preventDefault(); window.FoxApp.openCartDrawer(); });
        $(document).on('click', '[data-open-mobile-nav]', function () { openLayer('#fox-drawer-backdrop, #fox-mobile-drawer'); });
        // The search icon leads to the catalogue's own search field.
        var searchField = document.getElementById('catalogue-search');
        var catalogue = document.getElementById('catalogue');
        var onShop = !!(searchField && catalogue && catalogue.dataset.mode === 'shop');   // the page opened as /shop
        function goToSearch(smooth) {
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            searchField.focus({ preventScroll: true });
            searchField.scrollIntoView({ behavior: smooth && !reduced ? 'smooth' : 'auto', block: 'start' });
        }
        $(document).on('click', '[data-search-link]', function (e) {
            if (!onShop || e.metaKey || e.ctrlKey || e.shiftKey) return;   // elsewhere: follow the link
            e.preventDefault();
            closeDrawers();
            goToSearch(true);
        });
        if (searchField) {
            var arrive = function () { if (location.hash === '#catalogue-search') goToSearch(false); };
            window.addEventListener('hashchange', arrive);
            arrive();
            // images and fonts can move things after DOM ready
            window.addEventListener('load', arrive);
        }

        $(document).on('click', '[data-close-drawers], #fox-drawer-backdrop', closeDrawers);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDrawers();
                closeMega();
            }
        });

        // Wishlist (toggle or explicit remove on /wishlist)
        $(document).on('click', '[data-wishlist-toggle]', function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop('disabled')) return;
            $btn.prop('disabled', true);

            var productId   = $btn.data('product-id');
            var productName = $btn.attr('data-product-name') || $btn.closest('.fox-card').attr('data-name') || 'item';
            var $wishlistGrid = $('#fox-wishlist-grid');
            var onWishlistPage = $wishlistGrid.length > 0 && $btn.closest('#fox-wishlist-grid').length > 0;
            var endpoint = onWishlistPage ? '/api/wishlist/remove' : '/api/wishlist/toggle';

            $.post(endpoint, { product_id: productId })
                .done(function (res) {
                    if (!res.success) return;
                    var inWl = !!res.data.in_wishlist;
                    $btn.toggleClass('is-active', inWl)
                        .attr('aria-pressed', inWl ? 'true' : 'false')
                        .attr('aria-label', (inWl ? 'Remove ' : 'Save ') + productName + ' ' + (inWl ? 'from' : 'to') + ' wishlist');
                    $('#fox-wishlist-count').text(res.data.count || 0);
                    window.FoxApp.toast(res.message);

                    if (onWishlistPage && !inWl) {
                        var $card = $btn.closest('.fox-card');
                        $card.css({ opacity: 0, transform: 'scale(0.96)', transition: 'opacity .25s ease, transform .25s ease' });
                        setTimeout(function () {
                            $card.remove();
                            if ($wishlistGrid.children('.fox-card').length === 0) {
                                $wishlistGrid.remove();
                                $('#fox-wishlist-empty').removeAttr('hidden');
                            }
                        }, 240);
                    }
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not update your wishlist.'), true); })
                .always(function () { $btn.prop('disabled', false); });
        });

        // Mini cart quantities and removal
        $(document).on('click', '#fox-mini-cart-items [data-item-id]', function () {
            var $b = $(this);
            if ($b.prop('disabled')) return;
            $b.prop('disabled', true);
            $.post('/api/cart/update', { item_id: $b.data('item-id'), quantity: $b.data('qty') })
                .done(function (res) {
                    if (res.success) renderMiniCart(res.data.cart);
                    else window.FoxApp.toast(res.message, true);
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not update your bag.'), true); })
                .always(function () { $b.prop('disabled', false); });
        });

        $(document).on('click', '#fox-mini-cart-items [data-remove-item]', function () {
            var $b = $(this);
            if ($b.prop('disabled')) return;
            $b.prop('disabled', true).text('…');
            $.post('/api/cart/remove', { item_id: $b.data('remove-item') })
                .done(function (res) {
                    if (res.success) {
                        renderMiniCart(res.data.cart);
                        window.FoxApp.toast(res.message);
                    } else {
                        window.FoxApp.toast(res.message, true);
                    }
                })
                .fail(function (xhr) { window.FoxApp.toast(errorText(xhr, 'Could not remove item.'), true); })
                .always(function () { $b.prop('disabled', false); });
        });

        // Quick view
        $(document).on('click', '[data-quickview]', function () { openQuickView($(this).closest('.fox-card')); });
        var quick = document.getElementById('fox-quickview');
        if (quick) quick.addEventListener('click', function (e) {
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

        // Revalidate cart/session state if restored from browser back/forward cache
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    });
})(jQuery);
