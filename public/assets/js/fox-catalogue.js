/* ==========================================================================
   FOX CATALOGUE — category, search and filters without reloading the page.
   Enhances ordinary links and a GET form; results come from /api/products/filter.
   ========================================================================== */
(function ($) {
    'use strict';

    $(function () {
        var root = document.getElementById('catalogue');
        if (!root) return;

        var $form = $('#fox-filter-form');
        var $grid = $('#fox-catalogue-grid');
        var $results = $('#fox-catalogue-results');
        var $tabs = $(root).find('.cat-tabs a');
        var heading = document.getElementById('fox-catalogue-heading');
        var initialMode = root.dataset.mode;
        var initialHeading = heading.textContent;

        // Filters the form has no control for, kept from the address as it was opened.
        var extras = {};
        var query = new URLSearchParams(location.search);
        ['max_price', 'on_sale'].forEach(function (key) {
            if (query.get(key)) extras[key] = query.get(key);
        });

        function readForm(base) {
            return {
                mode: base.mode,
                category: base.category,
                q: $.trim($form.find('[name="q"]').val()),
                size: $form.find('[name="size"]').val(),
                colour: $form.find('[name="colour"]').val(),
                in_stock: $form.find('[name="in_stock"]').prop('checked') ? '1' : '',
                sort: $form.find('[name="sort"]').val()
            };
        }

        var category = root.dataset.category || '';
        var state = readForm({
            mode: category && initialMode === 'shop' ? 'category' : initialMode,
            category: category
        });

        function filterParams(s) {
            var params = $.extend({}, extras);
            ['q', 'size', 'colour', 'in_stock'].forEach(function (key) {
                if (s[key]) params[key] = s[key];
            });
            if (s.sort && s.sort !== 'featured') params.sort = s.sort;
            return params;
        }

        function apiQuery(s) {
            var params = $.extend({ mode: s.mode }, filterParams(s));
            if (s.category) params.category = s.category;
            return $.param(params);
        }

        function urlFor(s) {
            var path = s.mode === 'category' ? '/category/' + encodeURIComponent(s.category)
                : (s.mode === 'shop' ? '/shop' : '/' + s.mode);
            var search = $.param(filterParams(s));
            return path + (search ? '?' + search : '');
        }

        // ---------- presentation ----------
        function titleFor(s) {
            if (s.mode === 'shop') return 'Every piece';
            if (s.mode === 'category') {
                return $tabs.filter('[data-cat="' + s.category + '"]').text() || initialHeading;
            }
            return initialHeading;
        }

        function paintControls(s) {
            $form.find('[name="q"]').val(s.q);
            $form.find('[name="size"]').val(s.size);
            $form.find('[name="colour"]').val(s.colour);
            $form.find('[name="in_stock"]').prop('checked', !!s.in_stock);
            $form.find('[name="sort"]').val(s.sort || 'featured');
            $form.find('select').each(function () { this.dispatchEvent(new Event('fox:sync')); });
        }

        function paintTabs(s) {
            $tabs.removeClass('is-active').removeAttr('aria-current');
            var $active = s.category ? $tabs.filter('[data-cat="' + s.category + '"]')
                : (s.mode === 'shop' ? $tabs.filter('[data-cat=""]') : $());
            $active.addClass('is-active').attr('aria-current', 'page');

            // keep the chosen tab visible in the scrolling strip, without moving the page
            if ($active.length) {
                var strip = $active[0].parentElement;
                var el = $active[0];
                if (el.offsetLeft < strip.scrollLeft || el.offsetLeft + el.offsetWidth > strip.scrollLeft + strip.clientWidth) {
                    strip.scrollTo({ left: el.offsetLeft - 16, behavior: 'smooth' });
                }
            }
            heading.textContent = titleFor(s);
            // the campaign opening belongs to the new-arrivals address only
            $('#arrivals-hero').prop('hidden', s.mode !== 'new-arrivals');
            document.title = (s.mode === 'shop' ? 'FOX Style Studio & Shop' : titleFor(s)) + ' — FOX APPARELS';
        }

        // ---------- loading ----------
        var request = null;
        var sequence = 0;
        var wanted = apiQuery(state);   // what is on screen, or being fetched

        function setLoading(loading) {
            $results.toggleClass('is-loading', loading).attr('aria-busy', loading ? 'true' : 'false');
        }

        function load(force) {
            var params = apiQuery(state);
            if (!force && params === wanted) return;
            wanted = params;

            if (request) request.abort();
            var mine = ++sequence;
            setLoading(true);
            $('#fox-catalogue-error').prop('hidden', true);

            request = $.ajax({ url: '/api/products/filter?' + params, dataType: 'json' })
                .done(function (res) {
                    if (mine !== sequence) return;
                    if (!res.success) { failed(); return; }
                    $grid.html(res.data.html);
                    $('#fox-catalogue-count').text(res.data.total);
                    $('#fox-catalogue-noun').text(res.data.total === 1 ? 'piece' : 'pieces');
                    $('#fox-catalogue-empty').prop('hidden', res.data.total > 0);
                    $grid.removeClass('is-fresh');
                    void $grid[0].offsetWidth;
                    $grid.addClass('is-fresh');
                    setLoading(false);
                })
                .fail(function (xhr) {
                    if (mine !== sequence || xhr.statusText === 'abort') return;
                    failed();
                });
        }

        function failed() {
            wanted = null;              // let the same choice be tried again
            setLoading(false);
            $('#fox-catalogue-error').prop('hidden', false);
        }

        // `how`: 'push' adds a history entry, 'replace' rewrites the current one
        function apply(next, how) {
            if (apiQuery(next) === apiQuery(state)) {
                state = next;
                load();
                return;
            }
            state = next;
            history[how === 'replace' ? 'replaceState' : 'pushState']({ catalogue: state }, '', urlFor(state));
            paintTabs(state);
            load();
        }

        // ---------- events ----------
        $tabs.on('click', function (e) {
            if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            e.preventDefault();
            clearTimeout(timer);
            var slug = this.dataset.cat;
            apply(readForm({ mode: slug ? 'category' : 'shop', category: slug }), 'push');
        });

        var timer = null;
        $form.on('change', 'select, input[type="checkbox"]', function () {
            clearTimeout(timer);
            apply(readForm(state), 'push');
        });
        $form.on('input search', '[name="q"]', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { apply(readForm(state), 'replace'); }, 280);
        });
        $form.on('submit', function (e) {
            e.preventDefault();
            clearTimeout(timer);
            apply(readForm(state), 'replace');
        });
        $('#fox-catalogue-error button').on('click', function () { load(true); });

        // Anchor jumps share the history; only react to entries that carry filters.
        history.replaceState({ catalogue: state }, '', location.href);
        window.addEventListener('popstate', function (e) {
            if (!e.state || !e.state.catalogue) return;
            clearTimeout(timer);
            state = e.state.catalogue;
            paintControls(state);
            paintTabs(state);
            load();
        });
    });
})(jQuery);
