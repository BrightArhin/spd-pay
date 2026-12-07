/*
 * SPD date pickers (flatpickr).
 *  - [data-spd-range]: one field showing "1 Dec 2026 – 3 Dec 2026" that fills two hidden inputs
 *    ([data-range-from], [data-range-to]) with YYYY-MM-DD. Picking one day means just that day.
 *  - input[data-spd-date]: a single date, shown as "3 Dec 2026", posted as YYYY-MM-DD.
 * Hidden inputs fire "change" when a full choice is made, so existing auto-submit handlers keep working.
 */
(function () {
    'use strict';
    if (!window.flatpickr) return;

    var SHOW = 'j M Y';
    var ISO = 'Y-m-d';
    var locale = { firstDayOfWeek: 1, rangeSeparator: ' – ' };

    function iso(date) { return flatpickr.formatDate(date, ISO); }
    function parse(value) { return value ? flatpickr.parseDate(value, ISO) : null; }
    function fire(el) { el.dispatchEvent(new Event('change', { bubbles: true })); }
    function startOfDay(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }

    function presets() {
        var today = startOfDay(new Date());
        var day = 86400000;
        var monday = new Date(today.getTime() - ((today.getDay() + 6) % 7) * day);
        var monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastMonthStart = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        var lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
        return [
            ['Today', today, today],
            ['Yesterday', new Date(today.getTime() - day), new Date(today.getTime() - day)],
            ['This week', monday, today],
            ['Last 7 days', new Date(today.getTime() - 6 * day), today],
            ['This month', monthStart, today],
            ['Last month', lastMonthStart, lastMonthEnd]
        ];
    }

    function initRange(box) {
        var text = box.querySelector('.spd-range__input');
        var from = box.querySelector('[data-range-from]');
        var to = box.querySelector('[data-range-to]');
        var clear = box.querySelector('.spd-range__clear');
        if (!text || !from || !to || text._flatpickr) return;

        function show(a, b) {
            if (!a) { text.value = ''; }
            else if (!b || iso(a) === iso(b)) { text.value = flatpickr.formatDate(a, SHOW); }
            else { text.value = flatpickr.formatDate(a, SHOW) + ' – ' + flatpickr.formatDate(b, SHOW); }
            if (clear) clear.hidden = !a;
            box.classList.toggle('has-value', !!a);
        }

        function commit(a, b) {
            var f = a ? iso(a) : '';
            var t = a ? iso(b || a) : '';
            var changed = from.value !== f || to.value !== t;
            from.value = f;
            to.value = t;
            show(a, b);
            if (changed) { fire(from); fire(to); }
        }

        var start = parse(from.value);
        var end = parse(to.value) || start;
        var fp = flatpickr(text, {
            mode: 'range',
            dateFormat: ISO,
            defaultDate: start ? [start, end] : null,
            maxDate: box.getAttribute('data-max') || null,
            locale: locale,
            disableMobile: true,
            clickOpens: true,
            onReady: function (sel, str, instance) {
                show(start, end);
                var bar = document.createElement('div');
                bar.className = 'spd-range__presets';
                presets().forEach(function (p) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = p[0];
                    b.addEventListener('click', function () {
                        instance.setDate([p[1], p[2]], false);
                        commit(p[1], p[2]);
                        instance.close();
                    });
                    bar.appendChild(b);
                });
                instance.calendarContainer.classList.add('spd-flatpickr');
                instance.calendarContainer.appendChild(bar);
            },
            onChange: function (sel) {
                if (sel.length === 2) commit(sel[0], sel[1]);
            },
            onValueUpdate: function (sel) { show(sel[0], sel[1]); },
            onClose: function (sel, str, instance) {
                // One click then away = just that day.
                if (sel.length === 1) {
                    instance.setDate([sel[0], sel[0]], false);
                    commit(sel[0], sel[0]);
                } else if (!sel.length) {
                    show(parse(from.value), parse(to.value));
                }
            }
        });

        box.addEventListener('click', function (e) {
            if (e.target === clear || (clear && clear.contains(e.target))) return;
            if (e.target !== text) fp.open();
        });
        if (clear) {
            clear.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                fp.clear(false);
                commit(null, null);
            });
        }
        // Lets page scripts set the period, e.g. after "Reset".
        box.spdSetRange = function (a, b) {
            var x = parse(a), y = parse(b) || x;
            if (x) fp.setDate([x, y], false); else fp.clear(false);
            commit(x, y);
        };
    }

    function initSingle(input) {
        if (input._flatpickr) return;
        flatpickr(input, {
            dateFormat: ISO,
            altInput: true,
            altFormat: SHOW,
            altInputClass: (input.className || '') + ' spd-date__input',
            maxDate: input.getAttribute('max') || null,
            minDate: input.getAttribute('min') || null,
            locale: locale,
            disableMobile: true,
            onReady: function (sel, str, instance) {
                instance.calendarContainer.classList.add('spd-flatpickr');
                if (input.getAttribute('aria-label')) instance.altInput.setAttribute('aria-label', input.getAttribute('aria-label'));
                if (input.required) instance.altInput.required = true;
            }
        });
    }

    function init(root) {
        (root || document).querySelectorAll('[data-spd-range]').forEach(initRange);
        (root || document).querySelectorAll('input[data-spd-date]').forEach(initSingle);
    }

    window.spdDatePickers = init;
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); });
    else init();
})();
