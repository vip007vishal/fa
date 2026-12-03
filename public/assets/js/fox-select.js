/* ==========================================================================
   FOX SELECT — one accessible dropdown for the storefront.
   Enhances <select data-fox-select>. The select stays in the page and remains
   the value that forms and scripts read; this draws the button and the list.
   Pattern: combobox button + listbox, focus stays on the button.
   ========================================================================== */
(function () {
    'use strict';

    var uid = 0;
    var open = null;     // the one list currently showing

    function el(tag, className, attrs) {
        var node = document.createElement(tag);
        node.className = className;
        Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, attrs[key]); });
        return node;
    }

    function enhance(select) {
        if (select.foxSelect) return;
        var id = 'fox-select-' + (++uid);
        var name = select.getAttribute('aria-label') || select.dataset.label || 'Choose';

        var box = el('span', 'fox-select');
        var button = el('button', 'fox-select-button', {
            type: 'button', role: 'combobox', 'aria-haspopup': 'listbox', 'aria-expanded': 'false',
            'aria-controls': id, 'aria-label': name
        });
        var value = el('span', 'fox-select-value');
        var list = el('ul', 'fox-select-list', { id: id, role: 'listbox', 'aria-label': name });
        list.hidden = true;
        button.appendChild(value);
        box.appendChild(button);
        box.appendChild(list);

        select.parentNode.insertBefore(box, select.nextSibling);
        box.insertBefore(select, button);
        if (select.classList.length) box.className += ' ' + select.className;
        select.classList.add('fox-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        var active = -1;
        var typed = '';
        var typedTimer = null;

        function options() { return Array.prototype.slice.call(list.children); }

        function build() {
            list.textContent = '';
            Array.prototype.forEach.call(select.options, function (option, i) {
                var item = el('li', 'fox-select-option', { role: 'option', id: id + '-' + i });
                item.textContent = option.textContent;
                if (option.disabled) item.setAttribute('aria-disabled', 'true');
                list.appendChild(item);
            });
            sync();
        }

        function sync() {
            var chosen = select.options[select.selectedIndex];
            value.textContent = chosen ? chosen.textContent : '';
            button.disabled = select.disabled;
            options().forEach(function (item, i) {
                item.setAttribute('aria-selected', i === select.selectedIndex ? 'true' : 'false');
            });
        }

        function highlight(index) {
            active = index;
            options().forEach(function (item, i) { item.classList.toggle('is-active', i === index); });
            var item = list.children[index];
            if (!item) return;
            button.setAttribute('aria-activedescendant', item.id);
            if (item.offsetTop < list.scrollTop) list.scrollTop = item.offsetTop;
            else if (item.offsetTop + item.offsetHeight > list.scrollTop + list.clientHeight) {
                list.scrollTop = item.offsetTop + item.offsetHeight - list.clientHeight;
            }
        }

        // next enabled option from `from`, moving by `step`; stays put at either end
        function step(from, delta) {
            for (var i = from + delta; i >= 0 && i < select.options.length; i += delta) {
                if (!select.options[i].disabled) return i;
            }
            return from < 0 || from >= select.options.length ? -1 : from;
        }

        function show() {
            if (open && open !== api) open.hide();
            list.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            box.classList.add('is-open');
            // flip or shift so the list stays inside the window
            box.classList.remove('is-up', 'is-end');
            var rect = list.getBoundingClientRect();
            if (rect.bottom > window.innerHeight - 8 && button.getBoundingClientRect().top > rect.height + 8) box.classList.add('is-up');
            if (rect.right > window.innerWidth - 8) box.classList.add('is-end');
            highlight(select.selectedIndex);
            open = api;
        }

        function hide() {
            list.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            button.removeAttribute('aria-activedescendant');
            box.classList.remove('is-open');
            if (open === api) open = null;
        }

        function choose(index) {
            if (index < 0 || select.options[index].disabled) return;
            var changed = index !== select.selectedIndex;
            select.selectedIndex = index;
            sync();
            hide();
            if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function type(character) {
            clearTimeout(typedTimer);
            typed += character.toLowerCase();
            typedTimer = setTimeout(function () { typed = ''; }, 600);
            for (var i = 0; i < select.options.length; i++) {
                if (!select.options[i].disabled && select.options[i].textContent.trim().toLowerCase().indexOf(typed) === 0) {
                    if (list.hidden) choose(i); else highlight(i);
                    return;
                }
            }
        }

        button.addEventListener('click', function () {
            if (list.hidden) { button.focus(); show(); } else hide();
        });

        button.addEventListener('keydown', function (e) {
            var key = e.key;
            if (list.hidden) {
                if (key === 'ArrowDown' || key === 'ArrowUp' || key === 'Enter' || key === ' ') { e.preventDefault(); show(); }
                else if (key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) type(key);
                return;
            }
            if (key === 'ArrowDown') { e.preventDefault(); highlight(step(active, 1)); }
            else if (key === 'ArrowUp') { e.preventDefault(); highlight(step(active, -1)); }
            else if (key === 'Home') { e.preventDefault(); highlight(step(-1, 1)); }
            else if (key === 'End') { e.preventDefault(); highlight(step(select.options.length, -1)); }
            else if (key === 'Enter' || key === ' ') { e.preventDefault(); choose(active); }
            else if (key === 'Escape') { e.preventDefault(); e.stopPropagation(); hide(); }
            else if (key === 'Tab') hide();
            else if (key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) type(key);
        });
        // Space on a button also fires click on release, which would reopen the list
        button.addEventListener('keyup', function (e) { if (e.key === ' ') e.preventDefault(); });

        list.addEventListener('mousedown', function (e) { e.preventDefault(); });   // keep focus on the button
        list.addEventListener('click', function (e) {
            e.preventDefault();
            var item = e.target.closest('.fox-select-option');
            if (item) choose(options().indexOf(item));
        });
        list.addEventListener('mousemove', function (e) {
            var item = e.target.closest('.fox-select-option');
            if (item && item.getAttribute('aria-disabled') !== 'true') highlight(options().indexOf(item));
        });

        button.addEventListener('blur', hide);
        select.addEventListener('change', sync);
        select.addEventListener('focus', function () { button.focus(); });
        // for scripts that set .value directly, which raises no event
        select.addEventListener('fox:sync', sync);
        if (select.form) select.form.addEventListener('reset', function () { setTimeout(sync, 0); });
        new MutationObserver(build).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        var api = { hide: hide, sync: sync };
        select.foxSelect = api;
        build();
    }

    document.addEventListener('pointerdown', function (e) {
        if (open && !(e.target.closest && e.target.closest('.fox-select.is-open'))) open.hide();
    });

    Array.prototype.forEach.call(document.querySelectorAll('select[data-fox-select]'), enhance);
})();
