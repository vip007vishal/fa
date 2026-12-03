/* ==========================================================================
   FOX APPARELS — administration: confirmations, variant matrix, image
   previews and product saving. The server validates everything again.
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (selector, root) { return (root || document).querySelector(selector); };
    var $$ = function (selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); };

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') node.textContent = attrs[key];
            else node.setAttribute(key, attrs[key]);
        });
        (children || []).forEach(function (child) { node.appendChild(child); });
        return node;
    }

    // business-critical actions ask first
    document.addEventListener('submit', function (e) {
        var message = e.target.getAttribute('data-confirm');
        if (message && !window.confirm(message)) e.preventDefault();
    });

    // one "more actions" menu open at a time
    document.addEventListener('click', function (e) {
        $$('details.adm-more[open]').forEach(function (menu) {
            if (!menu.contains(e.target)) menu.removeAttribute('open');
        });
    });

    function closeMenus() {
        $$('details.adm-more[open]').forEach(function (menu) { menu.removeAttribute('open'); });
    }
    document.addEventListener('toggle', function (e) {
        var menu = e.target;
        if (!menu.matches('details.adm-more') || !menu.open) return;
        var anchor = $('summary', menu).getBoundingClientRect();
        var panel = $('summary + div', menu);
        var below = anchor.bottom + 4;
        panel.style.left = Math.max(8, anchor.right - panel.offsetWidth) + 'px';
        panel.style.top = (below + panel.offsetHeight > window.innerHeight ? Math.max(8, anchor.top - panel.offsetHeight - 4) : below) + 'px';
    }, true);
    window.addEventListener('scroll', closeMenus, true);
    window.addEventListener('resize', closeMenus);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenus(); });

    // ---------- restock helpers ----------
    var restock = $('#adm-restock');
    if (restock) {
        $('[data-check-all]', restock).addEventListener('change', function () {
            var on = this.checked;
            $$('[data-row-check]', restock).forEach(function (box) { box.checked = on; });
        });
        $('[data-fill]', restock).addEventListener('click', function () {
            var value = $('[data-fill-value]', restock).value;
            $$('[data-row-check]', restock).forEach(function (box) {
                if (box.checked) $('.adm-qty', box.closest('tr')).value = value;
            });
        });
    }

    // ---------- product form ----------
    var form = $('#adm-product');
    if (!form) return;

    var data = JSON.parse($('#adm-data').textContent);
    var tbody = $('#variant-rows');
    var category = form.elements.category_id;
    var GROUPS = { top: 'tops', bottom: 'bottoms', footwear: 'footwear' };

    function cellInput(name, value, attrs) {
        var input = el('input', Object.assign({ 'class': 'adm-input', 'data-field': name, 'aria-label': name.replace(/_/g, ' ') }, attrs || {}));
        input.value = value === null || value === undefined ? '' : value;
        return el('td', {}, [input]);
    }

    function addRow(row) {
        var label = (data.colours[row.colour_id] || '?') + ' / ' + (data.sizes[row.size_id] || '?');
        var active = el('input', { type: 'checkbox', 'data-field': 'is_active', 'aria-label': label + ' active' });
        active.checked = !!Number(row.is_active);

        var stock = row.id
            ? el('td', { text: row.on_hand + (row.reserved ? ' (' + row.reserved + ' reserved)' : '') })
            : cellInput('stock', row.stock, { type: 'number', min: '0', step: '1' });

        var last = el('td', {});
        if (!row.id) {
            var remove = el('button', { type: 'button', 'class': 'adm-btn adm-btn-sm', text: 'Remove' });
            remove.addEventListener('click', function () { tr.remove(); });
            last.appendChild(remove);
        }

        var tr = el('tr', {}, [
            el('td', { text: label }),
            cellInput('sku', row.sku, { maxlength: '100', placeholder: 'Automatic' }),
            cellInput('regular_price_override', row.regular_price_override, { type: 'number', min: '0', step: '0.01' }),
            cellInput('sale_price_override', row.sale_price_override, { type: 'number', min: '0', step: '0.01' }),
            stock,
            cellInput('low_stock_threshold', row.low_stock_threshold, { type: 'number', min: '0', step: '1' }),
            el('td', {}, [active]),
            last
        ]);
        tr.dataset.id = row.id || '';
        tr.dataset.colour = row.colour_id;
        tr.dataset.size = row.size_id;
        tbody.appendChild(tr);
    }
    data.rows.forEach(addRow);

    // the Studio row follows the category until the administrator picks one
    var slotChosen = form.elements.studio_slot.value !== 'none';
    form.elements.studio_slot.addEventListener('change', function () { slotChosen = true; });
    category.addEventListener('change', function () { slotChosen = false; });

    function showSizeGroup() {
        var slot = category.options[category.selectedIndex].dataset.slot;
        var group = GROUPS[slot];
        $$('[data-group]', form).forEach(function (chip) {
            var visible = !group || chip.dataset.group === group;
            chip.hidden = !visible;
            if (!visible) $('input', chip).checked = false;
        });
        if (!slotChosen) form.elements.studio_slot.value = GROUPS[slot] ? slot : 'none';
    }
    category.addEventListener('change', showSizeGroup);
    showSizeGroup();

    $('#matrix-add').addEventListener('click', function () {
        var colours = $$('[data-colour]:checked', form);
        var sizes = $$('[data-size]:checked', form);
        var note = $('#matrix-note');
        if (!colours.length || !sizes.length) {
            note.textContent = 'Tick at least one colour and one size.';
            return;
        }
        var added = 0, skipped = 0;
        colours.forEach(function (c) {
            sizes.forEach(function (s) {
                if ($('tr[data-colour="' + c.value + '"][data-size="' + s.value + '"]', tbody)) { skipped++; return; }
                addRow({ colour_id: c.value, size_id: s.value, sku: '', stock: $('#matrix-stock').value, low_stock_threshold: $('#matrix-low').value, is_active: 1 });
                added++;
            });
        });
        note.textContent = added + ' added' + (skipped ? ', ' + skipped + ' already listed' : '') + '.';
    });

    function variantRows() {
        return $$('tr', tbody).map(function (tr) {
            var row = { id: tr.dataset.id, colour_id: tr.dataset.colour, size_id: tr.dataset.size };
            $$('[data-field]', tr).forEach(function (input) {
                row[input.dataset.field] = input.type === 'checkbox' ? (input.checked ? 1 : 0) : input.value;
            });
            return row;
        });
    }

    // ---------- new images ----------
    var files = $('#adm-files');
    var previews = [];

    files.addEventListener('change', function () {
        previews.forEach(function (p) { URL.revokeObjectURL(p.url); p.node.remove(); });
        previews = Array.prototype.map.call(files.files, function (file, i) {
            var url = URL.createObjectURL(file);
            var type = el('select', { 'class': 'adm-select', 'data-meta': 'image_type', 'aria-label': 'Image type' },
                Object.keys(data.types).map(function (key) { return el('option', { value: key, text: data.types[key] }); }));
            type.value = i === 0 && !$('input[name="primary_image"]', form) ? 'main' : 'alternate';
            var order = el('input', { type: 'number', 'class': 'adm-input adm-qty', 'data-meta': 'sort_order', min: '0', max: '999' });
            order.value = i + 10;
            var primary = el('input', { type: 'radio', name: 'primary_image', value: 'new:' + i });
            var tooBig = file.size > data.maxKb * 1024;
            var node = el('figure', { 'class': 'adm-image is-new' + (tooBig ? ' is-invalid' : '') }, [
                el('img', { src: url, alt: '' }),
                el('label', { 'class': 'adm-check' }, [primary, document.createTextNode(' Primary')]),
                type,
                el('input', { type: 'text', 'class': 'adm-input', 'data-meta': 'alt_text', maxlength: '200', placeholder: 'Alt text', 'aria-label': 'Alt text' }),
                el('label', { 'class': 'adm-order' }, [document.createTextNode('Order '), order]),
                el('small', { text: file.name + (tooBig ? ' is over ' + (data.maxKb / 1024) + ' MB' : '') })
            ]);
            $('#adm-images').appendChild(node);
            return { url: url, node: node };
        });
    });

    function imageMeta() {
        return previews.map(function (p) {
            var meta = {};
            $$('[data-meta]', p.node).forEach(function (input) { meta[input.dataset.meta] = input.value; });
            return meta;
        });
    }

    // ---------- saving ----------
    function showErrors(list) {
        var box = $('#adm-errors');
        box.textContent = '';
        box.appendChild(el('strong', { text: 'Not saved. Please fix the following:' }));
        box.appendChild(el('ul', {}, list.map(function (text) { return el('li', { text: text }); })));
        box.hidden = false;
        box.focus();
    }

    var saving = false;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (saving) return;

        $('#variants-json').value = JSON.stringify(variantRows());
        $('#images-meta').value = JSON.stringify(imageMeta());

        var total = Array.prototype.reduce.call(files.files, function (sum, f) { return sum + f.size; }, 0);
        if (total > 30 * 1024 * 1024) {
            showErrors(['The new images total more than 30 MB. Upload them in smaller batches.']);
            return;
        }

        saving = true;
        var button = $('.adm-savebar button', form);
        button.disabled = true;
        $('#adm-saving').textContent = 'Saving…';
        $('#adm-errors').hidden = true;
        var headers = { 'X-Requested-With': 'XMLHttpRequest' };

        fetch('/admin/csrf-token', { headers: headers, credentials: 'same-origin' })
            .then(function (r) {
                if (r.status === 401) throw new Error('Your session has ended. Sign in again in another tab, then press save here.');
                return r.json();
            })
            .then(function (token) {
                form.elements.csrf_test_name.value = token.csrf_hash;
                return fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: Object.assign({ 'X-CSRF-TOKEN': token.csrf_hash }, headers)
                });
            })
            .then(function (r) {
                return r.json().catch(function () { throw new Error('The server could not process the request (' + r.status + '). Nothing was saved.'); });
            })
            .then(function (res) {
                if (res.success) {
                    window.location.assign(res.data.redirect);
                    return;
                }
                var errors = res.errors && Object.keys(res.errors).length ? Object.values(res.errors) : [res.message || 'The product could not be saved.'];
                throw errors;
            })
            .catch(function (problem) {
                showErrors(Array.isArray(problem) ? problem : [problem.message || 'The request failed. Check your connection.']);
                saving = false;
                button.disabled = false;
                $('#adm-saving').textContent = '';
            });
    });
})();
