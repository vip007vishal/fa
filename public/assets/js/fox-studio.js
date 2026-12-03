/* ==========================================================================
   FOX STYLE STUDIO — INTERACTIVE 3-TRACK OUTFIT BUILDER
   ========================================================================== */
(function ($) {
    'use strict';

    $(function () {
        var $studio = $('#fox-style-studio');
        if (!$studio.length || !window.FOX_STUDIO_DATA) return;

        var data = window.FOX_STUDIO_DATA;
        var themes = data.themes || [];
        var slots = data.slots || { top: [], bottom: [], footwear: [] };

        var state = {
            indices: { top: 0, bottom: 0, footwear: 0 },
            locks: { top: false, bottom: false, footwear: false },
            selectedVariants: { top: null, bottom: null, footwear: null },
            moodId: null,
            manualThemeId: null,
            recentCombos: []
        };

        // Handle pre-locked product from /product/{slug} or /category/{slug}
        if (data.locked_initial && data.locked_initial.slot) {
            var ls = data.locked_initial.slot;
            state.indices[ls] = data.locked_initial.index;
            state.locks[ls] = true;
            $studio.find('.fox-lock-btn[data-slot="' + ls + '"]').addClass('is-locked').attr('aria-pressed', 'true').find('span').text('Locked');
        }

        function getThemeById(id) {
            for (var i = 0; i < themes.length; i++) {
                if (Number(themes[i].id) === Number(id)) return themes[i];
            }
            return themes[0] || null;
        }

        function applyTheme(theme) {
            if (!theme) return;
            var el = $studio[0];
            el.style.setProperty('--studio-bg', theme.bg_hex);
            el.style.setProperty('--studio-surface', theme.surface_hex);
            el.style.setProperty('--studio-text-primary', theme.text_primary_hex);
            el.style.setProperty('--studio-text-secondary', theme.text_secondary_hex);
            el.style.setProperty('--studio-accent', theme.accent_hex);
            el.style.setProperty('--studio-border', theme.border_hex);
            if (theme.lighting_css) {
                el.style.setProperty('--studio-lighting', theme.lighting_css);
            }
            $studio.find('.fox-theme-swatch').removeClass('is-active');
            $studio.find('.fox-theme-swatch[data-theme-id="' + theme.id + '"]').addClass('is-active');
            $studio.find('#fox-studio-active-theme-name').text(theme.name);
        }

        function evaluateAutoTheme() {
            if (state.manualThemeId) {
                applyTheme(getThemeById(state.manualThemeId));
                return;
            }
            var dark = 0, light = 0, warm = 0;
            ['top', 'bottom', 'footwear'].forEach(function (s) {
                var item = slots[s][state.indices[s]];
                if (!item) return;
                if (item.lightness === 'dark') dark++;
                else if (item.lightness === 'light') light++;
                if (['brown', 'tan', 'beige', 'olive', 'gold'].indexOf(item.colour_family) !== -1) warm++;
            });

            var slug = 'graphite-studio';
            if (dark >= 2 && light === 0) slug = 'warm-ivory';
            else if (light >= 2 && dark === 0) slug = 'obsidian-studio';
            else if (dark >= 1 && light >= 1) slug = warm >= 1 ? 'smoked-espresso' : 'graphite-studio';
            else if (warm >= 2) slug = 'charcoal-studio';

            var found = themes.find(function (t) { return t.slug === slug; }) || themes[0];
            applyTheme(found);
        }

        function scrollTrackToIndex(slot, idx, instant) {
            var $scroller = $studio.find('.fox-track-scroller[data-slot="' + slot + '"]');
            var $slide = $scroller.find('.fox-garment-slide').eq(idx);
            if (!$slide.length) return;
            var left = $slide[0].offsetLeft - ($scroller.width() / 2) + ($slide.outerWidth() / 2);
            if (instant) {
                $scroller.scrollLeft(left);
            } else {
                $scroller.animate({ scrollLeft: left }, 380);
            }
        }

        function syncSelectionUI() {
            var total = 0;
            ['top', 'bottom', 'footwear'].forEach(function (slot) {
                var idx = state.indices[slot];
                var item = slots[slot][idx];
                var $scroller = $studio.find('.fox-track-scroller[data-slot="' + slot + '"]');
                $scroller.find('.fox-garment-slide').removeClass('is-selected').eq(idx).addClass('is-selected');

                var $panelItem = $studio.find('.fox-selected-piece[data-slot="' + slot + '"]');
                if (!item) {
                    $panelItem.find('.fox-selected-name').text('Unavailable');
                    return;
                }

                total += Number(item.effective_price || 0);
                $panelItem.find('.fox-selected-name').text(item.product_name);
                $panelItem.find('.fox-selected-price').text(window.FoxApp.formatPrice(item.effective_price));
                $panelItem.find('.fox-selected-link').attr('href', '/product/' + item.product_slug);

                // Render sizes
                var $sizes = $panelItem.find('.fox-selected-sizes');
                var currentVar = state.selectedVariants[slot];
                var validVarExists = item.variants.some(function (v) { return Number(v.id) === Number(currentVar) && v.available_stock > 0; });
                if (!validVarExists) {
                    var firstInStock = item.variants.find(function (v) { return v.available_stock > 0; });
                    state.selectedVariants[slot] = firstInStock ? Number(firstInStock.id) : null;
                }

                var sizeHtml = '';
                item.variants.forEach(function (v) {
                    var dis = v.available_stock <= 0 ? ' disabled' : '';
                    var sel = Number(v.id) === Number(state.selectedVariants[slot]) ? ' is-selected' : '';
                    sizeHtml += '<button type="button" class="fox-studio-size-btn' + sel + '" data-slot="' + slot + '" data-variant-id="' + v.id + '"' + dis + '>' + v.size_name + '</button>';
                });
                $sizes.html(sizeHtml);
            });

            $studio.find('#fox-studio-total-price').text(window.FoxApp.formatPrice(total));
            evaluateAutoTheme();
        }

        // Slide click
        $studio.on('click', '.fox-garment-slide', function () {
            var $slide = $(this);
            var slot = $slide.closest('.fox-track-scroller').data('slot');
            var idx = Number($slide.data('index'));
            state.indices[slot] = idx;
            scrollTrackToIndex(slot, idx, false);
            syncSelectionUI();
        });

        // Prev / Next arrow buttons
        $studio.on('click', '.fox-track-arrow', function () {
            var $btn = $(this);
            var slot = $btn.data('slot');
            var dir = $btn.hasClass('next') ? 1 : -1;
            var len = slots[slot].length;
            if (!len) return;
            state.indices[slot] = (state.indices[slot] + dir + len) % len;
            scrollTrackToIndex(slot, state.indices[slot], false);
            syncSelectionUI();
        });

        // Drag-to-scroll on each independent track
        $studio.find('.fox-track-scroller').each(function () {
            var el = this;
            var isDown = false, startX = 0, scrollStart = 0, moved = false;
            $(el).on('mousedown', function (e) {
                isDown = true;
                moved = false;
                startX = e.pageX - el.offsetLeft;
                scrollStart = el.scrollLeft;
                $(el).addClass('is-dragging');
            });
            $(window).on('mousemove', function (e) {
                if (!isDown) return;
                var x = e.pageX - el.offsetLeft;
                if (Math.abs(x - startX) > 6) moved = true;
                el.scrollLeft = scrollStart - (x - startX);
            });
            $(window).on('mouseup', function () {
                if (!isDown) return;
                isDown = false;
                $(el).removeClass('is-dragging');
                if (moved) {
                    // Snap to nearest centered slide
                    var slot = $(el).data('slot');
                    var center = el.scrollLeft + $(el).width() / 2;
                    var bestIdx = 0, bestDist = Infinity;
                    $(el).find('.fox-garment-slide').each(function (i) {
                        var slideCenter = this.offsetLeft + $(this).outerWidth() / 2;
                        var dist = Math.abs(center - slideCenter);
                        if (dist < bestDist) { bestDist = dist; bestIdx = i; }
                    });
                    state.indices[slot] = bestIdx;
                    scrollTrackToIndex(slot, bestIdx, false);
                    syncSelectionUI();
                }
            });
        });

        // Size button click
        $studio.on('click', '.fox-studio-size-btn', function () {
            var $b = $(this);
            if ($b.is(':disabled')) return;
            var slot = $b.data('slot');
            state.selectedVariants[slot] = Number($b.data('variant-id'));
            $b.closest('.fox-selected-sizes').find('.fox-studio-size-btn').removeClass('is-selected');
            $b.addClass('is-selected');
        });

        // Lock toggle
        $studio.on('click', '.fox-lock-btn', function () {
            var $b = $(this);
            var slot = $b.data('slot');
            state.locks[slot] = !state.locks[slot];
            $b.toggleClass('is-locked', state.locks[slot]);
            $b.attr('aria-pressed', state.locks[slot] ? 'true' : 'false');
            $b.find('span').text(state.locks[slot] ? 'Locked' : 'Lock');
        });

        // Mood selector
        $studio.on('click', '.fox-mood-pill', function () {
            var $b = $(this);
            $studio.find('.fox-mood-pill').removeClass('is-active');
            $b.addClass('is-active');
            state.moodId = $b.data('mood-id') || null;
            triggerShuffle(null);
        });

        // Manual & Auto Theme selector
        $studio.on('click', '.fox-theme-swatch', function () {
            state.manualThemeId = Number($(this).data('theme-id'));
            $studio.find('.fox-theme-auto-btn').removeClass('is-active');
            applyTheme(getThemeById(state.manualThemeId));
        });
        $studio.on('click', '.fox-theme-auto-btn', function () {
            state.manualThemeId = null;
            $(this).addClass('is-active');
            evaluateAutoTheme();
        });

        // Shuffle (Full or Single Slot)
        function triggerShuffle(targetSlot) {
            $.ajax({
                url: '/api/studio/shuffle',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    indices: state.indices,
                    locks: state.locks,
                    mood_id: state.moodId,
                    target_slot: targetSlot,
                    recent_combos: state.recentCombos
                })
            }).done(function (res) {
                if (res.success && res.data) {
                    state.indices = res.data.indices;
                    if (res.data.combo_key) {
                        state.recentCombos.unshift(res.data.combo_key);
                        state.recentCombos = state.recentCombos.slice(0, 6);
                    }
                    ['top', 'bottom', 'footwear'].forEach(function (s) {
                        scrollTrackToIndex(s, state.indices[s], false);
                    });
                    syncSelectionUI();
                } else {
                    window.FoxApp.toast(res.message || 'Could not shuffle.', true);
                }
            });
        }

        $studio.on('click', '#fox-shuffle-all-btn', function () { triggerShuffle(null); });
        $studio.on('click', '.fox-shuffle-slot-btn', function () { triggerShuffle($(this).data('slot')); });

        // Add the Look to Bag (Transactional 3-piece)
        $studio.on('click', '#fox-add-look-btn', function () {
            var $btn = $(this);
            var vids = [state.selectedVariants.top, state.selectedVariants.bottom, state.selectedVariants.footwear];
            if (!vids[0] || !vids[1] || !vids[2]) {
                window.FoxApp.toast('Please ensure all 3 garments have an available size selected.', true);
                return;
            }
            $btn.prop('disabled', true).text('Adding Look...');
            $.ajax({
                url: '/api/studio/add-look',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ variant_ids: vids })
            }).done(function (res) {
                if (res.success) {
                    if (window.FoxApp.renderMiniCart) window.FoxApp.renderMiniCart(res.data.cart);
                    window.FoxApp.openCartDrawer();
                    window.FoxApp.toast('Complete 3-piece look added to your bag.');
                } else {
                    window.FoxApp.toast(res.message || 'Could not add look.', true);
                }
            }).fail(function (xhr) {
                window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Error adding look.', true);
            }).always(function () {
                $btn.prop('disabled', false).text('Add the Look to Bag');
            });
        });

        // Save Look
        $studio.on('click', '#fox-save-look-btn', function () {
            var top = slots.top[state.indices.top];
            var bot = slots.bottom[state.indices.bottom];
            var foot = slots.footwear[state.indices.footwear];
            if (!top || !bot || !foot) return;

            $.ajax({
                url: '/api/studio/save-look',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    top_item_id: top.studio_item_id,
                    top_variant_id: state.selectedVariants.top,
                    bottom_item_id: bot.studio_item_id,
                    bottom_variant_id: state.selectedVariants.bottom,
                    footwear_item_id: foot.studio_item_id,
                    footwear_variant_id: state.selectedVariants.footwear,
                    theme_id: state.manualThemeId,
                    mood_id: state.moodId
                })
            }).done(function (res) {
                if (res.success) {
                    window.FoxApp.toast('Look saved! Share code: ' + res.data.share_code);
                } else {
                    window.FoxApp.toast(res.message || 'Unable to save look.', true);
                }
            });
        });

        // Initial render
        ['top', 'bottom', 'footwear'].forEach(function (s) {
            scrollTrackToIndex(s, state.indices[s], true);
        });
        syncSelectionUI();
    });
})(jQuery);
