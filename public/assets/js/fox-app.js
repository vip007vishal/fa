/* ==========================================================================
   FOX APPARELS — CORE STOREFRONT JS (jQuery + AJAX)
   ========================================================================== */
(function ($) {
    'use strict';

    window.FoxApp = {
        getCsrf: function () {
            return $('meta[name="csrf-token"]').attr('content') || '';
        },
        updateCsrf: function (newHash) {
            if (!newHash) return;
            $('meta[name="csrf-token"]').attr('content', newHash);
            $('input[name="csrf_test_name"]').val(newHash);
        },
        formatPrice: function (amount) {
            var n = Math.round(Number(amount) || 0).toString();
            if (n.length > 3) {
                var last3 = n.slice(-3);
                var rest = n.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
                return '₹' + rest + ',' + last3;
            }
            return '₹' + n;
        },
        toast: function (message, isError) {
            var $container = $('#fox-toast-container');
            if (!$container.length) {
                $container = $('<div id="fox-toast-container" class="fox-toast-container" aria-live="polite"></div>').appendTo('body');
            }
            var $t = $('<div class="fox-toast"></div>').text(message);
            if (isError) $t.addClass('is-error');
            $container.append($t);
            setTimeout(function () {
                $t.fadeOut(260, function () { $(this).remove(); });
            }, 3400);
        }
    };

    // Global AJAX CSRF setup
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

    $(function () {
        // 1. Cinematic Intro (once per session)
        var $intro = $('#fox-intro-overlay');
        if ($intro.length) {
            if (sessionStorage.getItem('fox_intro_seen') || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                $intro.remove();
            } else {
                sessionStorage.setItem('fox_intro_seen', '1');
                setTimeout(function () {
                    $intro.addClass('is-hidden');
                    setTimeout(function () { $intro.remove(); }, 700);
                }, 1250);
            }
        }

        // 2. Sticky Header on Hero
        var $header = $('#fox-header');
        if ($header.hasClass('is-hero-transparent')) {
            $(window).on('scroll', function () {
                if ($(this).scrollTop() > 60) {
                    $header.addClass('is-scrolled');
                } else {
                    $header.removeClass('is-scrolled');
                }
            });
        }

        // 3. Mega Menu
        var megaTimer = null;
        $('.has-mega-menu, #fox-mega-menu').on('mouseenter', function () {
            clearTimeout(megaTimer);
            $('#fox-mega-menu').addClass('is-open');
        }).on('mouseleave', function () {
            megaTimer = setTimeout(function () {
                $('#fox-mega-menu').removeClass('is-open');
            }, 160);
        });

        // 4. Drawers (Mobile Nav & Mini Cart)
        function closeDrawers() {
            $('.fox-drawer, .fox-drawer-backdrop, #fox-search-overlay').removeClass('is-open');
            $('body').css('overflow', '');
        }
        window.FoxApp.openCartDrawer = function () {
            closeDrawers();
            $('#fox-drawer-backdrop, #fox-cart-drawer').addClass('is-open');
            $('body').css('overflow', 'hidden');
            refreshMiniCart();
        };

        $(document).on('click', '[data-open-cart]', function (e) {
            e.preventDefault();
            window.FoxApp.openCartDrawer();
        });
        $(document).on('click', '[data-open-mobile-nav]', function () {
            closeDrawers();
            $('#fox-drawer-backdrop, #fox-mobile-drawer').addClass('is-open');
            $('body').css('overflow', 'hidden');
        });
        $(document).on('click', '[data-open-search]', function (e) {
            e.preventDefault();
            closeDrawers();
            $('#fox-search-overlay').addClass('is-open');
            $('body').css('overflow', 'hidden');
            setTimeout(function () { $('#fox-search-input').focus(); }, 100);
        });
        $(document).on('click', '[data-close-drawers], #fox-drawer-backdrop', closeDrawers);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDrawers();
                $('#fox-mega-menu').removeClass('is-open');
            }
        });

        // 5. Paper-Unfolding Scroll Reveal
        var cards = document.querySelectorAll('.fox-card.will-unfold');
        if ('IntersectionObserver' in window && cards.length) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry, idx) {
                    if (entry.isIntersecting) {
                        setTimeout(function () {
                            entry.target.classList.add('is-unfolded');
                            entry.target.classList.remove('will-unfold');
                        }, (idx % 4) * 75);
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            cards.forEach(function (c) { io.observe(c); });
        } else {
            $('.fox-card.will-unfold').removeClass('will-unfold').addClass('is-unfolded');
        }

        // 6. Product Card Size Selection & Quick Add
        $(document).on('click', '.fox-card .fox-size-chip', function () {
            var $btn = $(this);
            if ($btn.is(':disabled')) return;
            var $card = $btn.closest('.fox-card');
            $card.find('.fox-size-chip').removeClass('is-selected');
            $btn.addClass('is-selected');
            $card.data('selected-variant', $btn.data('variant-id'));
        });

        $(document).on('click', '.fox-card-quick-add', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $card = $btn.closest('.fox-card');
            var variantId = $card.data('selected-variant') || $card.find('.fox-size-chip.is-selected').data('variant-id');
            if (!variantId) {
                window.FoxApp.toast('Please select a size first.', true);
                return;
            }
            $btn.prop('disabled', true);
            $.post('/api/cart/add', { variant_id: variantId, quantity: 1 })
                .done(function (res) {
                    if (res.success) {
                        renderMiniCart(res.data.cart);
                        window.FoxApp.openCartDrawer();
                        window.FoxApp.toast(res.message || 'Added to bag.');
                    } else {
                        window.FoxApp.toast(res.message || 'Unable to add item.', true);
                    }
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not add item.';
                    window.FoxApp.toast(msg, true);
                })
                .always(function () { $btn.prop('disabled', false); });
        });

        // 7. Wishlist Toggle
        $(document).on('click', '[data-wishlist-toggle]', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var productId = $btn.data('product-id');
            $.post('/api/wishlist/toggle', { product_id: productId })
                .done(function (res) {
                    if (res.success) {
                        $btn.toggleClass('is-active', !!res.data.in_wishlist);
                        $('#fox-wishlist-count').text(res.data.count || 0);
                        window.FoxApp.toast(res.message);
                    }
                });
        });

        // 8. Mini Cart Render & Actions
        function refreshMiniCart() {
            $.get('/api/cart').done(function (res) {
                if (res.success && res.data) {
                    renderMiniCart(res.data);
                }
            });
        }

        function renderMiniCart(cart) {
            if (!cart) return;
            $('#fox-cart-count, #fox-drawer-cart-count').text(cart.item_count || 0);
            $('#fox-mini-cart-subtotal').text(window.FoxApp.formatPrice(cart.subtotal || 0));

            var $body = $('#fox-mini-cart-items');
            if (!$body.length) return;

            if (!cart.items || !cart.items.length) {
                $body.html('<div style="padding:3rem 1.5rem;text-align:center;color:var(--fox-grey);">Your shopping bag is currently empty.</div>');
                return;
            }

            var html = '';
            cart.items.forEach(function (it) {
                html += '<div class="fox-mini-item" style="display:flex;gap:1rem;padding:1rem 0;border-bottom:1px solid var(--fox-border-dark);">'
                    + '<img src="' + it.image_path + '" alt="" style="width:72px;height:90px;object-fit:cover;background:#24221E;flex-shrink:0;">'
                    + '<div style="flex:1;min-width:0;">'
                    + '<a href="/product/' + it.product_slug + '" style="font-size:0.9rem;font-weight:500;display:block;">' + $('<div>').text(it.product_name).html() + '</a>'
                    + '<div style="font-size:0.75rem;color:var(--fox-grey);margin:0.2rem 0;">' + it.colour_name + ' · Size ' + it.size_name + '</div>'
                    + '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:0.5rem;">'
                    + '<div style="display:inline-flex;align-items:center;border:1px solid var(--fox-border-dark);">'
                    + '<button type="button" class="fox-mini-qty" data-item-id="' + it.item_id + '" data-qty="' + (it.quantity - 1) + '" style="background:none;border:none;color:var(--fox-ivory);padding:0.2rem 0.55rem;">-</button>'
                    + '<span style="padding:0 0.45rem;font-size:0.8rem;">' + it.quantity + '</span>'
                    + '<button type="button" class="fox-mini-qty" data-item-id="' + it.item_id + '" data-qty="' + (it.quantity + 1) + '" style="background:none;border:none;color:var(--fox-ivory);padding:0.2rem 0.55rem;">+</button>'
                    + '</div>'
                    + '<span style="font-size:0.88rem;font-weight:600;color:var(--fox-gold-light);">' + window.FoxApp.formatPrice(it.line_total) + '</span>'
                    + '</div></div></div>';
            });
            $body.html(html);
        }
        window.FoxApp.renderMiniCart = renderMiniCart;

        $(document).on('click', '.fox-mini-qty', function () {
            var $b = $(this);
            $.post('/api/cart/update', { item_id: $b.data('item-id'), quantity: $b.data('qty') })
                .done(function (res) {
                    if (res.success) renderMiniCart(res.data.cart);
                    else window.FoxApp.toast(res.message, true);
                });
        });

        // 9. Debounced Live Search
        var searchTimer = null;
        $('#fox-search-input').on('input', function () {
            var q = $.trim($(this).val());
            clearTimeout(searchTimer);
            if (q.length < 2) {
                $('#fox-search-results').html('<p style="color:var(--fox-grey);">Type at least 2 characters to search shirts, trousers, footwear, or SKU...</p>');
                return;
            }
            searchTimer = setTimeout(function () {
                $.get('/api/search', { q: q }).done(function (res) {
                    var $res = $('#fox-search-results');
                    if (!res.success || !res.data.products.length) {
                        $res.html('<p style="color:var(--fox-grey);">No pieces found matching "' + $('<div>').text(q).html() + '".</p>');
                        return;
                    }
                    var html = '<div class="fox-product-grid">';
                    res.data.products.forEach(function (p) {
                        html += '<a href="/product/' + p.slug + '" class="fox-card">'
                            + '<div class="fox-card-media"><img src="' + (p.image_path || '/assets/images/branding/placeholder-garment.png') + '" alt=""></div>'
                            + '<div class="fox-card-meta">' + p.category_name + '</div>'
                            + '<div class="fox-card-title">' + $('<div>').text(p.name).html() + '</div>'
                            + '<div class="fox-card-price">' + window.FoxApp.formatPrice(p.effective_price) + '</div>'
                            + '</a>';
                    });
                    html += '</div>';
                    $res.html(html);
                });
            }, 260);
        });

        // 10. Newsletter Form
        $('#fox-newsletter-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var email = $form.find('input[name="email"]').val();
            $.post('/api/newsletter', { email: email })
                .done(function (res) {
                    window.FoxApp.toast(res.message, !res.success);
                    if (res.success) $form[0].reset();
                })
                .fail(function (xhr) {
                    window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Subscription failed.', true);
                });
        });
    });
})(jQuery);
