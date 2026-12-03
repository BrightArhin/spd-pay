/*
 * Adds a single "Filters" button to a server-side DataTable and opens a filter panel under the
 * toolbar. Every table request (and so Excel/CSV/Print) carries the values as filter[...], the
 * URL keeps them so a reload or shared link shows the same list, and "Reset" clears them too.
 *
 * Markup: <div data-spd-dt-filters="#tableId" hidden> containing .spd-dtf__panel with named inputs.
 */
(function ($) {
    'use strict';

    function debounce(fn, ms) {
        var t;
        return function () { clearTimeout(t); t = setTimeout(fn, ms); };
    }

    function fmtDate(v) {
        var d = new Date(v + 'T00:00:00');
        return isNaN(d) ? v : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    function fmtMoney(v) {
        return Number(v).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setup(root) {
        var $root = $(root);
        var $table = $(root.getAttribute('data-spd-dt-filters'));
        if (!$table.length) return;
        var panel = root.querySelector('.spd-dtf__panel');
        var summary = root.querySelector('.spd-dtf__summary');
        var fields = Array.prototype.slice.call(panel.querySelectorAll('input[name], select[name]'));
        var $button = null;

        function values() {
            var f = {};
            fields.forEach(function (el) {
                if (el.type === 'checkbox') {
                    if (el.checked) (f[el.name] = f[el.name] || []).push(el.value);
                } else if (el.value !== '' && !el.disabled) {
                    f[el.name] = el.value;
                }
            });
            return f;
        }

        // Read filter[...] from the address bar on first load.
        function fromUrl() {
            var params = new URLSearchParams(window.location.search);
            params.forEach(function (value, key) {
                // "filter[status][]" and "filter[status][0]" (how Laravel writes it) both work.
                var m = key.match(/^filter\[(\w+)\](\[\d*\])?$/);
                if (!m) return;
                fields.forEach(function (el) {
                    if (el.name !== m[1]) return;
                    if (el.type === 'checkbox') { if (el.value === value) el.checked = true; }
                    else el.value = value;
                });
            });
        }

        function toUrl(f) {
            var params = new URLSearchParams(window.location.search);
            Array.from(params.keys()).forEach(function (k) { if (/^filter\[/.test(k)) params.delete(k); });
            Object.keys(f).forEach(function (k) {
                if (Array.isArray(f[k])) f[k].forEach(function (v) { params.append('filter[' + k + '][]', v); });
                else params.set('filter[' + k + ']', f[k]);
            });
            var qs = params.toString();
            history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
        }

        // Dependent lists: only accounts at the chosen bank, only sub-categories of the chosen type.
        function syncDependents() {
            [['bank_id', 'bank_account_id'], ['account_type_id', 'account_sub_id']].forEach(function (pair) {
                var parent = panel.querySelector('[name="' + pair[0] + '"]');
                var child = panel.querySelector('[name="' + pair[1] + '"]');
                if (!parent || !child) return;
                Array.prototype.forEach.call(child.options, function (o) {
                    if (!o.value) return;
                    var show = !parent.value || o.getAttribute('data-parent') === parent.value;
                    o.hidden = !show;
                    o.disabled = !show;
                });
                if (child.selectedOptions[0] && child.selectedOptions[0].disabled) child.value = '';
            });
        }

        function describe(f) {
            var parts = [];
            if (f.status) {
                var labels = f.status.map(function (v) { return panel.querySelector('[name="status"][value="' + v + '"]').getAttribute('data-label'); });
                parts.push('Status: ' + labels.join(', '));
            }
            panel.querySelectorAll('select[name]').forEach(function (el) {
                if (el.value) parts.push(el.getAttribute('data-label') + ': ' + el.selectedOptions[0].text.split(' · ')[0]);
            });
            panel.querySelectorAll('.spd-dtf__range').forEach(function (range) {
                var inputs = range.querySelectorAll('input');
                var lo = inputs[0].value, hi = inputs[1].value;
                if (!lo && !hi) return;
                var fmt = range.hasAttribute('data-money') ? function (v) { return 'GH¢' + fmtMoney(v); } : fmtDate;
                var text = lo && hi ? fmt(lo) + ' – ' + fmt(hi) : (lo ? 'from ' + fmt(lo) : 'up to ' + fmt(hi));
                parts.push(range.getAttribute('data-label') + ' ' + text);
            });
            return parts;
        }

        function refreshUi() {
            var f = values();
            var parts = describe(f);
            var count = parts.length;
            if ($button) {
                $button.toggleClass('is-active', count > 0);
                $button.find('.spd-dtf-toggle__count').text(count).prop('hidden', count === 0);
            }
            summary.hidden = count === 0;
            root.querySelector('[data-dtf-summary]').textContent = parts.join(' · ');
            panel.querySelectorAll('.spd-dtf__chip input').forEach(function (c) { c.parentNode.classList.toggle('is-on', c.checked); });
        }

        function apply() {
            syncDependents();
            toUrl(values());
            refreshUi();
            if ($.fn.dataTable.isDataTable($table)) $table.DataTable().draw();
        }
        var applySoon = debounce(apply, 350);

        function clearAll(redraw) {
            fields.forEach(function (el) { if (el.type === 'checkbox') el.checked = false; else el.value = ''; });
            if (redraw === false) { syncDependents(); toUrl({}); refreshUi(); } else apply();
        }

        function toggle(open) {
            open = open === undefined ? panel.hidden : open;
            panel.hidden = !open;
            if ($button) $button.attr('aria-expanded', open ? 'true' : 'false');
            if (open) (panel.querySelector('.spd-dtf__chip input') || fields[0]).focus({ preventScroll: true });
        }

        // Send the filters with every request, including the first one. The page URL (which Yajra
        // uses as the ajax URL) also holds filter[...], so strip those or cleared filters would linger.
        $table.on('preXhr.dt', function (e, settings, data) {
            if (settings.ajax && typeof settings.ajax === 'object' && settings.ajax.url) {
                var u = new URL(settings.ajax.url, window.location.href);
                Array.from(u.searchParams.keys()).forEach(function (k) { if (/^filter\[/.test(k)) u.searchParams.delete(k); });
                settings.ajax.url = u.pathname + (u.search || '');
            }
            data.filter = values();
        });
        $table.on('xhr.dt', function (e, settings, json) {
            if (!json) return;
            var n = json.recordsFiltered;
            root.querySelector('.spd-dtf__count').textContent = (Object.keys(values()).length ? n.toLocaleString() + (n === 1 ? ' transaction matches' : ' transactions match') : n.toLocaleString() + ' transactions');
        });

        fromUrl();
        syncDependents();
        fields.forEach(function (el) {
            el.addEventListener('change', apply);
            if (el.type === 'number') el.addEventListener('input', applySoon);
        });
        root.querySelectorAll('[data-dtf-clear]').forEach(function (b) {
            b.addEventListener('click', function (e) { e.preventDefault(); clearAll(); });
        });
        root.querySelector('[data-dtf-close]').addEventListener('click', function () { toggle(false); $button && $button.focus(); });
        panel.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); toggle(false); $button && $button.focus(); }
        });

        function mount() {
            var $wrapper = $table.closest('.dataTables_wrapper');
            var $buttons = $wrapper.find('.dt-buttons').first();
            $button = $('<button type="button" class="btn btn-default btn-sm spd-dtf-toggle" aria-expanded="false"></button>')
                .attr('aria-controls', panel.id)
                .html('<i class="material-icons" aria-hidden="true">tune</i> Filters <span class="spd-dtf-toggle__count" hidden></span>')
                .on('click', function () { toggle(); });
            $buttons.length ? $buttons.prepend($button) : $wrapper.prepend($button);
            $root.insertAfter($buttons.length ? $buttons : $button).prop('hidden', false);
            // "Reset" clears the table search; clear the filters with it.
            $wrapper.on('click', '.buttons-reset', function () { clearAll(); });
            refreshUi();
        }

        if ($.fn.dataTable && $.fn.dataTable.isDataTable($table)) mount();
        else $table.one('init.dt', mount);
    }

    document.querySelectorAll('[data-spd-dt-filters]').forEach(setup);
})(jQuery);
