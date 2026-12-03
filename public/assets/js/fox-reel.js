/* ==========================================================================
   FOX REEL — the three garment drums of the Style Studio.
   Presentation and physics only: it positions existing <img> elements.

   Each row is an endless drum seen in perspective. Distance from the centre
   drives scale, turn, opacity and blur; speed adds motion blur. Values were
   matched against the reference interaction.
   ========================================================================== */
(function () {
    'use strict';

    var ROWS = ['top', 'bottom', 'footwear'];
    var ANGLE = 0.3401;      // radians between neighbouring pieces
    var SIDE_BLUR = 2.4;     // px of blur per step away from centre

    function clamp(v, lo, hi) { return Math.min(hi, Math.max(lo, v)); }
    function wrap(v, n) { var r = (v % n + n) % n; return r >= n / 2 ? r - n : r; }
    function mod(v, n) { return (v % n + n) % n; }
    function easeOut(t) { return 1 - Math.pow(1 - t, 3); }
    function easeBack(t) { var s = 0.7; return 1 + (s + 1) * Math.pow(t - 1, 3) + s * Math.pow(t - 1, 2); }

    /**
     * Box and spacing for one row. `inset` is the room the controls above and below
     * the garments take, measured from the page, so the pieces use all that is left.
     */
    function rowLayout(row, W, H, inset, full) {
        var phone = W < 640;
        var top = inset.top;
        var s = Math.max(120, H - top - inset.bottom);
        var h, w;
        var g = full ? 1.1 : 1;      // the standalone page lets pieces grow wider; heights already fill it

        if (row === 'top') {
            h = s * 0.425; w = Math.min(h * 0.94 * g, W * (phone ? 0.58 : 0.32) * g);
            return { cy: top + h / 2, w: w, h: h, step: w * (phone ? 0.94 : 1.18) };
        }
        if (row === 'bottom') {
            h = s * 0.47; w = Math.min(h * 0.72 * g, W * (phone ? 0.42 : 0.27) * g);
            return { cy: top + s * 0.385 + h / 2, w: w, h: h, step: w * (phone ? 1.12 : 1.4) };
        }
        h = s * 0.142; w = Math.min(h * 2.4 * g, W * (phone ? 0.52 : 0.23) * g);
        return { cy: top + s * 0.855 + h / 2, w: w, h: h, step: w * (phone ? 0.88 : 1.08) };
    }

    /** Where a piece sits when it is `offset` steps from the centre. */
    function project(offset, layout, velocity) {
        var a = offset * ANGLE;
        var radius = layout.step / ANGLE;
        var c = clamp(a, -1.5, 1.5);
        var x = radius * Math.sin(c);
        var z = radius * (Math.cos(c) - 1);
        var lens = radius * 2.6 + 400;
        var depth = lens / (lens - z);
        var d = Math.abs(offset);
        var front = Math.abs(a) < 1.45;

        return {
            x: x,
            scale: depth * (d < 1 ? 1 - 0.3 * d : 0.7 - 0.06 * (d - 1)),
            opacity: front ? clamp(1.25 - d * 0.22, 0, 1) * clamp((1.45 - Math.abs(a)) / 0.25, 0, 1) : 0,
            blur: clamp(d, 0, 2.5) * SIDE_BLUR + clamp(Math.abs(velocity) * 0.32, 0, 5.5),
            turn: -a * 22,
            z: Math.round(100 - d * 10)
        };
    }

    /**
     * @param {HTMLElement} stage
     * @param {{onChange: Function, onRest: Function, onActivity: Function, onInteract: Function}} hooks
     */
    window.FoxReel = function (stage, hooks) {
        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var width = stage.clientWidth;
        var height = stage.clientHeight;
        var inset = { top: 128, bottom: 76 };
        var full = !!stage.closest('.studio[data-context="full"]');
        var frame = 0;
        var last = 0;
        var busy = false;
        var rows = {};

        ROWS.forEach(function (name) {
            rows[name] = {
                items: [], off: 0, vel: 0, tween: null, spring: null, drag: false,
                shown: -1, settled: false, locked: false, hit: stage.querySelector('.reel-hit[data-row="' + name + '"]')
            };
        });

        function kick() {
            if (!frame) {
                last = performance.now();
                frame = requestAnimationFrame(tick);
            }
        }

        function load(el) {
            var img = el.firstElementChild;
            if (img && img.dataset.src) {
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
            }
        }

        function paint(name, velocity) {
            var row = rows[name];
            var n = row.items.length;
            if (!n) return;
            var layout = rowLayout(name, width, height, inset, full);
            var base = name === 'top' ? 200 : (name === 'footwear' ? 100 : 0);

            for (var i = 0; i < n; i++) {
                var el = row.items[i];
                var offset = wrap(i - row.off, n);
                var p = project(offset, layout, velocity);

                // Fetch a piece only when it is on, or about to enter, the visible arc.
                if (Math.abs(offset) < 4.5 && stage.dataset.armed) load(el);

                if (p.opacity <= 0.001) {
                    if (el.style.visibility !== 'hidden') el.style.visibility = 'hidden';
                    continue;
                }
                el.style.visibility = 'visible';
                el.style.width = layout.w + 'px';
                el.style.height = layout.h + 'px';
                el.style.transform = 'translate3d(' + (width / 2 + p.x - layout.w / 2).toFixed(2) + 'px,' + (layout.cy - layout.h / 2).toFixed(2) +
                    'px,0) perspective(900px) rotateY(' + p.turn.toFixed(2) + 'deg) scale(' + p.scale.toFixed(4) + ')';
                el.style.opacity = p.opacity.toFixed(3);
                var blur = Math.round(p.blur * 2) / 2;
                var filter = blur > 0.25 ? 'blur(' + blur + 'px)' : '';
                if (el.style.filter !== filter) el.style.filter = filter;
                el.style.zIndex = base + p.z;
                el.classList.toggle('is-active', Math.abs(offset) < 0.5);
                el.setAttribute('aria-hidden', Math.abs(offset) < 0.5 ? 'false' : 'true');
            }
        }

        function tick(now) {
            frame = 0;
            var dt = Math.max(0.001, Math.min(0.05, (now - last) / 1000));
            last = now;
            var anyBusy = false;

            ROWS.forEach(function (name) {
                var row = rows[name];
                var n = row.items.length;
                if (!n) return;
                var before = row.off;

                if (row.tween) {
                    var t = (now - row.tween.start) / row.tween.duration;
                    if (t >= 0) {
                        var eased = row.tween.back ? easeBack(clamp(t, 0, 1)) : easeOut(clamp(t, 0, 1));
                        row.off = row.tween.from + (row.tween.to - row.tween.from) * eased;
                        if (t >= 1) { row.off = row.tween.to; row.tween = null; }
                    }
                } else if (row.spring !== null && !row.drag) {
                    row.vel += (-90 * (row.off - row.spring) - 17 * row.vel) * dt;
                    row.off += row.vel * dt;
                    if (Math.abs(row.off - row.spring) < 0.001 && Math.abs(row.vel) < 0.01) {
                        row.off = row.spring; row.vel = 0; row.spring = null;
                    }
                }

                var moving = row.drag || !!row.tween || row.spring !== null;
                var speed = row.drag ? row.vel : (row.off - before) / dt;
                if (!moving) row.vel = 0;
                anyBusy = anyBusy || moving;

                paint(name, moving ? speed : 0);

                var current = mod(Math.round(row.off), n);
                if (current !== row.shown) {
                    row.shown = current;
                    hooks.onChange(name, current);
                }
                if (row.settled === moving) {
                    row.settled = !moving;
                    hooks.onRest(name, row.settled, current);
                }
            });

            if (anyBusy !== busy) {
                busy = anyBusy;
                hooks.onActivity(busy);
            }
            if (anyBusy) frame = requestAnimationFrame(tick);
        }

        function tween(name, target, duration, back, delay) {
            var row = rows[name];
            row.spring = null;
            row.tween = { from: row.off, to: target, start: performance.now() + (delay || 0), duration: reduced ? 1 : duration, back: back && !reduced };
            kick();
        }

        // ---------- pointer: drag, fling, tap-to-centre ----------
        var pointer = null;

        function onDown(e) {
            if (e.button > 0) return;
            var target = e.target.closest('[data-row]');
            if (!target || !stage.contains(target)) return;
            var name = target.dataset.row;
            var row = rows[name];
            if (!row.items.length) return;
            hooks.onInteract(name);
            if (row.locked) return;

            row.drag = true; row.tween = null; row.spring = null; row.vel = 0;
            pointer = { id: e.pointerId, row: name, x: e.clientX, t: performance.now(), travelled: 0, target: target };
            stage.classList.add('is-dragging');
            kick();
        }

        function onMove(e) {
            if (!pointer || e.pointerId !== pointer.id) return;
            var row = rows[pointer.row];
            var layout = rowLayout(pointer.row, width, height, inset, full);
            var dx = e.clientX - pointer.x;
            var now = performance.now();
            var delta = -dx / layout.step;
            row.off += delta;
            row.vel = row.vel * 0.6 + (delta / (Math.max(1, now - pointer.t) / 1000)) * 0.4;
            pointer.x = e.clientX;
            pointer.t = now;
            pointer.travelled += Math.abs(dx);
            if (pointer.travelled > 6 && e.cancelable) e.preventDefault();
        }

        function onUp(e) {
            if (!pointer || e.pointerId !== pointer.id) return;
            var name = pointer.row;
            var row = rows[name];
            var tapped = e.type === 'pointerup' && pointer.travelled < 6;
            var idx = pointer.target.dataset.idx;
            var paused = performance.now() - pointer.t > 90;
            pointer = null;
            row.drag = false;
            stage.classList.remove('is-dragging');

            if (tapped && idx !== undefined) {
                for (var i = 0; i < row.items.length; i++) {
                    if (row.items[i].dataset.idx === idx) {
                        var steps = Math.round(wrap(i - row.off, row.items.length));
                        if (steps !== 0) { api.step(name, steps); return; }
                        break;
                    }
                }
            }
            // Holding still before release means no fling.
            if (paused) row.vel = 0;
            row.spring = Math.round(row.off + clamp(row.vel, -30, 30) * 0.22);
            kick();
        }

        stage.addEventListener('pointerdown', onDown);
        window.addEventListener('pointermove', onMove, { passive: false });
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onUp);

        // Horizontal trackpad swipes move a row; vertical scrolling is left to the page.
        var wheelSum = 0, wheelAt = 0;
        stage.addEventListener('wheel', function (e) {
            var target = e.target.closest('[data-row]');
            if (!target || Math.abs(e.deltaX) <= Math.abs(e.deltaY)) return;
            e.preventDefault();
            var now = performance.now();
            if (now - wheelAt > 220) wheelSum = 0;
            wheelAt = now;
            wheelSum += e.deltaX;
            if (Math.abs(wheelSum) >= 60) {
                hooks.onInteract(target.dataset.row);
                api.step(target.dataset.row, wheelSum > 0 ? 1 : -1);
                wheelSum = 0;
            }
        }, { passive: false });

        stage.addEventListener('keydown', function (e) {
            var target = e.target.closest('.reel-hit');
            if (!target || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) return;
            e.preventDefault();
            hooks.onInteract(target.dataset.row);
            api.step(target.dataset.row, e.key === 'ArrowRight' ? 1 : -1);
        });

        function resize() {
            width = stage.clientWidth;
            height = stage.clientHeight;
            var above = stage.querySelector('.studio-top');
            var below = stage.querySelector('.studio-dock');
            if (above && above.offsetHeight) inset.top = above.offsetTop + above.offsetHeight + 8;
            if (below && below.offsetHeight) inset.bottom = height - below.offsetTop + 8;
            ROWS.forEach(function (name) {
                var layout = rowLayout(name, width, height, inset, full);
                var hit = rows[name].hit;
                if (hit) {
                    hit.style.top = (layout.cy - layout.h / 2) + 'px';
                    hit.style.height = layout.h + 'px';
                }
                stage.style.setProperty('--' + name + '-cy', layout.cy + 'px');
                stage.style.setProperty('--' + name + '-w', layout.w + 'px');
                stage.style.setProperty('--' + name + '-h', layout.h + 'px');
                paint(name, 0);
            });
        }

        var api = {
            /** Replace the pieces in a row, centring `position`. */
            setItems: function (name, elements, position) {
                var row = rows[name];
                stage.querySelectorAll('.garment[data-row="' + name + '"]').forEach(function (el) {
                    if (elements.indexOf(el) === -1) el.style.visibility = 'hidden';
                });
                row.items = elements;
                row.off = position || 0;
                row.vel = 0; row.tween = null; row.spring = null;
                row.shown = -1; row.settled = false;
                kick();
            },
            position: function (name) {
                var row = rows[name];
                return row.items.length ? mod(Math.round(row.off), row.items.length) : 0;
            },
            setLocked: function (name, locked) { rows[name].locked = locked; },
            step: function (name, steps) {
                var row = rows[name];
                if (!row.items.length || row.locked) return;
                var from = row.tween ? row.tween.to : (row.spring !== null ? row.spring : row.off);
                tween(name, Math.round(from) + steps, 650 + Math.abs(steps) * 90, false, 0);
            },
            /** Spin a row through at least one revolution and land on `position`. */
            spinTo: function (name, position, order) {
                var row = rows[name];
                var n = row.items.length;
                if (!n) return;
                var direction = name === 'bottom' ? -1 : 1;
                var from = Math.round(row.off);
                var gap = direction > 0 ? mod(position - from, n) : mod(from - position, n);
                var turns = Math.max(1, Math.ceil(6 / n)) * n;
                tween(name, from + direction * (turns + gap), 1500 + order * 260, true, order * 140);
            },
            /** Move to a piece by the shortest route, without the showy spin. */
            moveTo: function (name, position) {
                var row = rows[name];
                var n = row.items.length;
                if (!n) return;
                var steps = Math.round(wrap(position - row.off, n));
                tween(name, Math.round(row.off) + steps, 650 + Math.abs(steps) * 90, false, 0);
            },
            /** Opening spin, run once when the studio first comes into view. */
            intro: function () {
                if (reduced) { resize(); return; }
                ROWS.forEach(function (name, order) {
                    var row = rows[name];
                    var n = row.items.length;
                    if (!n) return;
                    var target = Math.round(row.off);
                    var direction = name === 'bottom' ? -1 : 1;
                    row.off = target - direction * (Math.max(8, n) + 3);
                    tween(name, target, 1500 + order * 260, true, order * 140);
                });
            },
            /** Resolve once the piece at `position` is fetched and decoded. */
            preload: function (name, position) {
                var el = rows[name].items[position];
                if (!el) return Promise.resolve();
                load(el);
                var img = el.firstElementChild;
                return img.decode ? img.decode().catch(function () {}) : Promise.resolve();
            },
            arm: function () {
                stage.dataset.armed = '1';
                resize();
            },
            isBusy: function () { return busy; }
        };

        if ('ResizeObserver' in window) {
            new ResizeObserver(resize).observe(stage);
        } else {
            window.addEventListener('resize', resize);
        }
        resize();
        return api;
    };
})();
