/* ==========================================================================
   FOX STYLE STUDIO — selection, sizes, locks, shuffle, backdrop, bag, saved looks.
   Garment movement lives in fox-reel.js. Product data comes from MySQL.
   ========================================================================== */
(function ($) {
    'use strict';

    var SLOTS = ['top', 'bottom', 'footwear'];
    var IDLE_SHUFFLE_MS = 8000;

    $(function () {
        var studio = document.getElementById('fox-style-studio');
        if (!studio || !window.FoxReel) return;

        var $studio = $(studio);
        var stage = studio.querySelector('[data-stage]');
        var data = JSON.parse(studio.querySelector('[data-studio-json]').textContent);
        var themes = data.themes || [];
        var slots = data.slots;
        var loggedIn = studio.dataset.loggedIn === '1';
        var money = window.FoxApp.formatPrice;

        if (SLOTS.some(function (s) { return !slots[s] || !slots[s].length; })) {
            $studio.addClass('is-empty');
            return;
        }

        var state = {
            audience: 'women',
            index: { top: 0, bottom: 0, footwear: 0 },
            forced: { top: null, bottom: null, footwear: null }, // shown even if outside the audience
            visible: {},
            variant: { top: null, bottom: null, footwear: null },
            sizePref: {},
            locks: { top: false, bottom: false, footwear: false },
            resting: { top: false, bottom: false, footwear: false },
            moodId: null,
            manualTheme: null,
            recent: [],
            title: null,
            touched: false,
            pending: false,
            adding: false,
            inView: false,
            idleSince: Date.now()
        };

        var reel = window.FoxReel(stage, {
            onChange: function (slot, position) {
                var idx = state.visible[slot][position];
                if (idx === undefined) return;
                state.index[slot] = idx;
                renderSlot(slot);
                renderTotals();
            },
            onRest: function (slot, resting) {
                state.resting[slot] = resting;
                renderTag(slot);
                if (SLOTS.every(function (s) { return state.resting[s]; })) {
                    applyAutoTheme();
                }
            },
            onActivity: function (busy) {
                $studio.toggleClass('is-spinning', busy);
                state.idleSince = Date.now();
            },
            onInteract: function (slot) {
                touch();
                if (state.locks[slot]) {
                    window.FoxApp.toast('Unlock the ' + slot + ' to browse it.');
                }
            }
        });

        // ---------- helpers ----------
        function item(slot) { return slots[slot][state.index[slot]]; }

        function indexById(slot, studioItemId) {
            for (var i = 0; i < slots[slot].length; i++) {
                if (Number(slots[slot][i].studio_item_id) === Number(studioItemId)) return i;
            }
            return -1;
        }

        function variantOf(slot) {
            return item(slot).variants.find(function (v) { return Number(v.id) === Number(state.variant[slot]); }) || null;
        }

        // Same rule as the server-side cart: a variant may override the product price.
        function priceOf(slot) {
            var it = item(slot);
            var v = variantOf(slot);
            if (!v || (v.regular_price_override === null && v.sale_price_override === null)) {
                return Number(it.effective_price);
            }
            var regular = Number(v.regular_price_override !== null ? v.regular_price_override : it.regular_price);
            var sale = v.sale_price_override !== null ? Number(v.sale_price_override) : (it.effective_price < it.regular_price ? Number(it.effective_price) : 0);
            return sale > 0 && sale < regular ? sale : regular;
        }

        function pickVariant(slot) {
            var it = item(slot);
            var inStock = it.variants.filter(function (v) { return v.available_stock > 0; });
            if (inStock.some(function (v) { return Number(v.id) === Number(state.variant[slot]); })) return;

            var wanted = state.sizePref[slot] || { top: 'M', bottom: '30', footwear: state.audience === 'men' ? 'UK 8' : 'UK 5' }[slot];
            var match = inStock.find(function (v) { return v.size_name === wanted; }) || inStock[0];
            state.variant[slot] = match ? Number(match.id) : null;
        }

        function touch() {
            state.touched = true;
            state.title = null;
        }

        // ---------- rendering ----------
        function renderSlot(slot) {
            var it = item(slot);
            pickVariant(slot);

            var $piece = $studio.find('[data-piece="' + slot + '"]');
            var variant = variantOf(slot);
            var stock = !it.in_stock ? 'Sold out' : (variant && variant.available_stock <= 3 ? 'Only ' + variant.available_stock + ' left' : 'In stock');
            $piece.find('[data-piece-name]').text(it.product_name).attr('href', '/product/' + it.product_slug);
            $piece.find('[data-piece-price]').text(money(priceOf(slot)));
            $piece.find('[data-piece-stock]').text(stock).toggleClass('is-out', !it.in_stock);

            var $sizes = $piece.find('.piece-sizes').empty();
            it.variants.forEach(function (v) {
                var selected = Number(v.id) === Number(state.variant[slot]);
                $('<button type="button"></button>')
                    .text(v.size_name)
                    .attr({ 'data-variant': v.id, 'aria-pressed': selected ? 'true' : 'false', title: v.colour_name + ' · ' + v.size_name })
                    .prop('disabled', v.available_stock <= 0)
                    .appendTo($sizes);
            });
        }

        function renderTotals() {
            var total = SLOTS.reduce(function (sum, s) { return sum + priceOf(s); }, 0);
            $studio.find('[data-total]').text(money(total));
            $studio.find('[data-sizes-line]').text(SLOTS.map(function (s) {
                var v = variantOf(s);
                return v ? v.size_name : '—';
            }).join(' · '));

            var ids = SLOTS.map(function (s) { return Number(item(s).studio_item_id); });
            var curated = (data.curated || []).find(function (c) {
                return Number(c.top_item_id) === ids[0] && Number(c.bottom_item_id) === ids[1] && Number(c.footwear_item_id) === ids[2];
            });
            var number = ('00' + ((ids[0] * 97 + ids[1] * 13 + ids[2]) % 1000)).slice(-3);
            $studio.find('[data-look-name]').text(state.title || (curated ? curated.title : 'Look Nº ' + number));
        }

        function renderTag(slot) {
            var tag = studio.querySelector('[data-tag="' + slot + '"]');
            if (!tag) return;
            if (!state.resting[slot]) {
                tag.classList.remove('is-on');
                return;
            }
            var it = item(slot);
            tag.querySelector('[data-tag-name]').textContent = it.product_name;
            tag.querySelector('[data-tag-price]').textContent = it.in_stock ? money(priceOf(slot)) : 'Sold out';
            tag.classList.toggle('is-locked', state.locks[slot]);

            // Beside the centred piece; pinned to the right edge on phones.
            var width = stage.clientWidth;
            if (window.innerWidth > 640) {
                var boxW = parseFloat(stage.style.getPropertyValue('--' + slot + '-w')) || 160;
                var left = Math.min(width / 2 + boxW * (slot === 'footwear' ? 0.5 : 0.52) + 8, width - tag.offsetWidth - 70);
                tag.style.left = left + 'px';
                tag.style.right = 'auto';
            } else {
                tag.style.left = 'auto';
                tag.style.right = '6px';
            }
            tag.classList.add('is-on');
        }

        // ---------- backdrop ----------
        // Mirrors StyleStudioService::evaluateTheme() across all active DB themes.
        function hexLuminance(hex) {
            var h = String(hex || '').replace('#', '');
            if (h.length !== 6) return 0.5;
            var rgb = [0, 2, 4].map(function (i) {
                var v = parseInt(h.slice(i, i + 2), 16) / 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
        }
        function isWarmHex(hex) {
            var h = String(hex || '').replace('#', '');
            if (h.length !== 6) return false;
            return (parseInt(h.slice(0, 2), 16) - parseInt(h.slice(4, 6), 16)) >= 12;
        }
        function autoTheme(indices) {
            if (!themes.length) return null;
            var dark = 0, light = 0, warm = 0, hash = 0;
            SLOTS.forEach(function (s, idx) {
                var it = slots[s][indices[s]];
                if (!it) return;
                if (it.lightness === 'dark') dark++;
                if (it.lightness === 'light') light++;
                if (['brown', 'beige', 'ivory', 'cream', 'gold', 'yellow', 'burgundy', 'camel', 'taupe'].indexOf((it.colour_family || '').toLowerCase()) > -1) warm++;
                hash += Number(it.studio_item_id || it.id || (idx + 1)) * (idx + 7);
            });

            var targetLum = (light >= 2 && dark === 0) ? 0.02 : ((dark >= 2 && light === 0) ? 0.90 : 0.76);
            var preferWarm = warm >= 1;
            var scored = [];

            themes.forEach(function (theme) {
                var bgLum = hexLuminance(theme.bg_hex);
                var txtLum = hexLuminance(theme.text_primary_hex);
                var contrast = (Math.max(bgLum, txtLum) + 0.05) / (Math.min(bgLum, txtLum) + 0.05);
                if (contrast < 3.0) return;

                var score = 100 - Math.abs(bgLum - targetLum) * 90;
                var tWarm = isWarmHex(theme.bg_hex);
                if (preferWarm && tWarm) score += 8;
                else if (!preferWarm && !tWarm) score += 6;
                scored.push({ theme: theme, score: score });
            });

            if (!scored.length) return themes[0];
            scored.sort(function (a, b) { return b.score - a.score; });
            var top = scored[0].score;
            var candidates = scored.filter(function (s) { return s.score >= top - 16; });
            return candidates[hash % candidates.length].theme;
        }

        var appliedTheme = null;
        function applyTheme(theme) {
            if (!theme || theme.id === appliedTheme) return;
            appliedTheme = theme.id;
            var vars = {
                '--st-bg': theme.bg_hex, '--st-surface': theme.surface_hex, '--st-text': theme.text_primary_hex,
                '--st-text-2': theme.text_secondary_hex, '--st-accent': theme.accent_hex, '--st-line': theme.border_hex,
                '--st-btn': theme.button_bg_hex, '--st-btn-text': theme.button_text_hex
            };
            Object.keys(vars).forEach(function (k) { studio.style.setProperty(k, vars[k]); });
            studio.dataset.mode = theme.contrast_mode;
            $studio.find('[data-word]').removeClass('is-on').filter('[data-word="' + theme.id + '"]').addClass('is-on');
        }

        // A manually chosen backdrop always wins over the outfit.
        function applyAutoTheme(indices) {
            var manual = themes.find(function (t) { return Number(t.id) === state.manualTheme; });
            applyTheme(manual || autoTheme(indices || state.index));
        }

        // ---------- audience ----------
        function buildVisible(slot) {
            var list = [];
            slots[slot].forEach(function (it, i) {
                if (it.audience === 'unisex' || it.audience === state.audience || state.forced[slot] === i) list.push(i);
            });
            return list;
        }

        function mountRows() {
            SLOTS.forEach(function (slot) {
                if (state.locks[slot]) state.forced[slot] = state.index[slot];
                state.visible[slot] = buildVisible(slot);
                if (state.visible[slot].indexOf(state.index[slot]) === -1) state.index[slot] = state.visible[slot][0];
                var elements = state.visible[slot].map(function (i) {
                    return stage.querySelector('.garment[data-row="' + slot + '"][data-idx="' + i + '"]');
                });
                reel.setItems(slot, elements, state.visible[slot].indexOf(state.index[slot]));
            });
            $studio.find('[data-audience]').each(function () {
                this.setAttribute('aria-checked', this.dataset.audience === state.audience ? 'true' : 'false');
            });
            studio.querySelector('.studio-audience').dataset.value = state.audience;
        }

        // Put a specific piece in a row, widening the row if the audience would hide it.
        function show(slot, idx) {
            state.index[slot] = idx;
            if (state.visible[slot] && state.visible[slot].indexOf(idx) === -1) {
                state.forced[slot] = idx;
                mountRows();
            } else if (state.visible[slot]) {
                reel.moveTo(slot, state.visible[slot].indexOf(idx));
            }
        }

        function setLock(slot, locked) {
            var verb = (locked ? 'Unlock ' : 'Lock ') + slot;
            state.locks[slot] = locked;
            reel.setLocked(slot, locked);
            $studio.find('[data-lock="' + slot + '"]').attr({ 'aria-pressed': locked ? 'true' : 'false', 'aria-label': verb, title: verb });
            $studio.find('[data-ctl="' + slot + '"]').toggleClass('is-locked', locked);
            $studio.find('[data-ctl="' + slot + '"] [data-shuffle]').prop('disabled', locked);
            renderTag(slot);
        }

        // ---------- shuffle ----------
        // Backdrop and reels start in the same frame. The destination images are decoded
        // first, but never waited on for long.
        function spinRows(indices, targets) {
            var moves = [];
            var outfit = { top: state.index.top, bottom: state.index.bottom, footwear: state.index.footwear };
            targets.forEach(function (slot) {
                var position = state.visible[slot].indexOf(indices[slot]);
                if (position === -1) return;
                outfit[slot] = indices[slot];
                moves.push({ slot: slot, position: position });
            });

            var ready = Promise.all(moves.map(function (m) { return reel.preload(m.slot, m.position); }));
            var patience = new Promise(function (resolve) { setTimeout(resolve, 220); });

            return Promise.race([ready, patience]).then(function () {
                applyAutoTheme(outfit);
                moves.forEach(function (m, order) { reel.spinTo(m.slot, m.position, order); });
            });
        }

        function shuffle(targetSlot) {
            if (state.pending) return;
            if (targetSlot ? state.locks[targetSlot] : SLOTS.every(function (s) { return state.locks[s]; })) {
                window.FoxApp.toast('Unlock a piece to shuffle it.');
                return;
            }
            state.pending = true;
            $studio.addClass('is-shuffling');
            function done() {
                state.pending = false;
                $studio.removeClass('is-shuffling');
            }

            $.ajax({
                url: '/api/studio/shuffle',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    indices: state.index,
                    locks: state.locks,
                    mood_id: state.moodId,
                    target_slot: targetSlot,
                    recent_combos: state.recent,
                    audience: state.audience
                })
            }).done(function (res) {
                if (!res.success) {
                    window.FoxApp.toast(res.message || 'Could not shuffle.', true);
                    done();
                    return;
                }
                state.recent.unshift(res.data.combo_key);
                state.recent = state.recent.slice(0, 6);
                // locks may have changed while the request was in flight
                spinRows(res.data.indices, SLOTS.filter(function (s) {
                    return !state.locks[s] && (!targetSlot || targetSlot === s);
                })).then(done, done);
            }).fail(function (xhr) {
                window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Could not shuffle. Please reload the page.', true);
                done();
            });
        }

        // Until the visitor takes over, an idle studio restyles itself.
        function idleShuffle() {
            if (state.touched || !state.inView || document.hidden || reel.isBusy()) return;
            if (Date.now() - state.idleSince < IDLE_SHUFFLE_MS) return;
            var indices = {};
            SLOTS.forEach(function (s) {
                var pool = state.visible[s].filter(function (i) { return slots[s][i].in_stock && i !== state.index[s]; });
                indices[s] = pool.length ? pool[Math.floor(Math.random() * pool.length)] : state.index[s];
            });
            spinRows(indices, SLOTS.filter(function (s) { return !state.locks[s]; }));
            state.idleSince = Date.now();
        }

        // ---------- bag & saved looks ----------
        function setAdding(adding) {
            state.adding = adding;
            $studio.find('[data-add-look]').prop('disabled', adding).attr('aria-busy', adding ? 'true' : 'false');
            $studio.find('.studio-cart').toggleClass('is-loading', adding).removeClass('is-done');
            $studio.find('.studio-add').text(adding ? 'Adding…' : 'Add the look');
        }

        function addLook() {
            if (state.adding) return;
            var missing = SLOTS.filter(function (s) { return !state.variant[s]; });
            if (missing.length) {
                window.FoxApp.toast(item(missing[0]).product_name + ' is sold out. Choose another ' + missing[0] + '.', true);
                return;
            }
            var sizes = SLOTS.map(function (s) { return variantOf(s).size_name; }).join(' · ');
            setAdding(true);
            $.ajax({
                url: '/api/studio/add-look',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ variant_ids: SLOTS.map(function (s) { return state.variant[s]; }) })
            }).done(function (res) {
                setAdding(false);
                if (!res.success) {
                    window.FoxApp.toast(res.message || 'Could not add the look.', true);
                    return;
                }
                $studio.find('.studio-cart').addClass('is-done');
                closeSummary();
                window.FoxApp.renderMiniCart(res.data.cart);
                window.FoxApp.openCartDrawer();
                window.FoxApp.toast('Three pieces added, sizes ' + sizes + '.');
            }).fail(function (xhr) {
                setAdding(false);
                window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Could not add the look.', true);
            });
        }

        function askToSignIn() {
            window.FoxApp.toast('Sign in to save this look.', false, { text: 'Sign in', href: '/account/login' });
        }

        function saveLook() {
            if (!loggedIn) { askToSignIn(); return; }
            var payload = {
                title: $studio.find('[data-look-name]').first().text(),
                theme_id: state.manualTheme,
                mood_id: state.moodId
            };
            SLOTS.forEach(function (s) {
                payload[s + '_item_id'] = item(s).studio_item_id;
                payload[s + '_variant_id'] = state.variant[s];
            });
            $.ajax({ url: '/api/studio/save-look', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload) })
                .done(function (res) {
                    if (res.success) {
                        window.FoxApp.toast('Look saved to your account.', false, { text: 'View', href: '/account/looks' });
                    } else {
                        window.FoxApp.toast(res.message || 'Could not save the look.', true);
                    }
                })
                .fail(function (xhr) {
                    if (xhr.status === 401) askToSignIn();
                    else window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Could not save the look.', true);
                });
        }

        // ---------- summary sheet (tablet & phone) ----------
        function openSummary() {
            $studio.addClass('is-summary-open').find('[data-open-summary]').attr('aria-expanded', 'true');
        }
        function closeSummary() {
            $studio.removeClass('is-summary-open').find('[data-open-summary]').attr('aria-expanded', 'false');
        }

        // ---------- events ----------
        $studio.on('click', '[data-shuffle]', function () {
            touch();
            shuffle(this.dataset.shuffle || null);
        });
        $studio.on('click', '[data-lock]', function () {
            touch();
            var slot = this.dataset.lock;
            setLock(slot, !state.locks[slot]);
        });
        $studio.on('click', '.piece-sizes button', function () {
            touch();
            var slot = $(this).closest('[data-piece]').data('piece');
            state.variant[slot] = Number(this.dataset.variant);
            state.sizePref[slot] = this.textContent;
            renderSlot(slot);
            renderTotals();
            renderTag(slot);
        });
        $studio.on('click', '[data-audience]', function () {
            if (this.dataset.audience === state.audience) return;
            touch();
            state.audience = this.dataset.audience;
            SLOTS.forEach(function (s) { state.forced[s] = null; });
            state.sizePref.footwear = null;
            state.variant.footwear = null;
            mountRows();
            applyAutoTheme();
            reel.intro();
        });
        $studio.on('change', '[data-mood]', function () {
            touch();
            state.moodId = this.value ? Number(this.value) : null;
            shuffle(null);
        });
        $studio.on('click', '[data-theme]', function () {
            state.manualTheme = this.dataset.theme ? Number(this.dataset.theme) : null;
            $studio.find('[data-theme]').removeClass('is-active').attr('aria-pressed', 'false');
            $(this).addClass('is-active').attr('aria-pressed', 'true');
            applyAutoTheme();
        });
        $studio.on('click', '[data-add-look]', function () { touch(); addLook(); });
        $studio.on('click', '[data-save-look]', function () { touch(); saveLook(); });
        $studio.on('click', '[data-open-summary]', function () { touch(); openSummary(); });
        $studio.on('click', '[data-close-summary]', closeSummary);
        $(document).on('keydown', function (e) { if (e.key === 'Escape') closeSummary(); });

        // "Open in the Studio" buttons elsewhere on the page.
        $(document).on('click', '[data-open-look]', function () {
            var ids = String(this.dataset.openLook).split(',');
            touch();
            SLOTS.forEach(function (slot, i) {
                var idx = indexById(slot, ids[i]);
                if (idx > -1) {
                    setLock(slot, false);
                    show(slot, idx);
                }
            });
            applyAutoTheme();
            studio.scrollIntoView({ behavior: 'smooth' });
        });

        // leaving the standalone page returns to wherever the visitor came from
        $studio.on('click', '[data-studio-back]', function (e) {
            if (document.referrer.indexOf(location.origin + '/') === 0 && history.length > 1) {
                e.preventDefault();
                history.back();
            }
        });

        // ---------- first state ----------
        var featured = (data.curated || [])[0];
        var start = data.restore || featured;
        if (start) {
            SLOTS.forEach(function (slot) {
                var idx = indexById(slot, start[slot + '_item_id']);
                if (idx > -1) state.index[slot] = idx;
            });
        }
        if (data.restore) {
            state.touched = true;
            state.title = data.restore.title;
            SLOTS.forEach(function (slot) {
                state.forced[slot] = state.index[slot];
                state.variant[slot] = Number(data.restore[slot + '_variant_id']) || null;
                if (item(slot).audience === 'men') state.audience = 'men';
            });
            if (data.restore.theme_id) {
                state.manualTheme = Number(data.restore.theme_id);
                $studio.find('[data-theme]').removeClass('is-active').filter('[data-theme="' + state.manualTheme + '"]').addClass('is-active').attr('aria-pressed', 'true');
            }
        }
        var pinned = data.locked_initial;
        if (pinned && pinned.slot) {
            state.index[pinned.slot] = pinned.index;
            state.forced[pinned.slot] = pinned.index;
            state.touched = true;
            if (slots[pinned.slot][pinned.index].audience === 'men') state.audience = 'men';
        } else if (data.initial_slot) {
            var row = studio.querySelector('.reel-hit[data-row="' + data.initial_slot + '"]');
            if (row) row.classList.add('is-focus-row');
        }

        mountRows();
        SLOTS.forEach(renderSlot);
        renderTotals();
        applyAutoTheme();
        if (pinned && pinned.slot) setLock(pinned.slot, true);

        // Load garments as the studio approaches; spin them in once it is on screen.
        if ('IntersectionObserver' in window) {
            var armer = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { reel.arm(); armer.disconnect(); }
            }, { rootMargin: '500px 0px' });
            armer.observe(stage);

            var played = false;
            new IntersectionObserver(function (entries) {
                var e = entries[0];
                state.inView = e.intersectionRatio > 0.4;
                state.idleSince = Date.now();
                if (state.inView && !played) {
                    played = true;
                    reel.arm();
                    if (!data.restore) reel.intro();
                }
            }, { threshold: [0, 0.45] }).observe(stage);

            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                setInterval(idleShuffle, 1000);
            }
        } else {
            reel.arm();
        }
    });
})(jQuery);
