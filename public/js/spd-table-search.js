/*
 * Instant search for plain list tables (the DataTables lists have their own).
 * Opt in with <table data-spd-search="Search payees, narration…">.
 * Matches every typed word against a row's text; "/" focuses the box, Esc clears it.
 */
(function ($) {
    'use strict';

    function rowsOf(table) {
        // Direct body rows only, so tables nested inside cells are never filtered on their own.
        return table.tBodies.length ? Array.prototype.slice.call(table.tBodies[0].rows) : [];
    }

    function setup(table) {
        var $table = $(table);
        if (table._spdSearchReady) return;
        table._spdSearchReady = true;
        var rows = rowsOf(table).filter(function (row) { return !row.classList.contains('spd-search-empty'); });
        if (!rows.length) {
            return;
        }

        rows.forEach(function (row) {
            row._spdText = (row.textContent || '').replace(/\s+/g, ' ').toLowerCase();
        });

        var placeholder = $table.attr('data-spd-search') || 'Search…';
        var label = $table.attr('aria-label') || placeholder.replace(/…$/, '');
        var $box = $(
            '<div class="spd-search">' +
                '<input type="search" class="spd-search__input" autocomplete="off">' +
                '<span class="spd-search__count" aria-live="polite"></span>' +
            '</div>'
        );
        var $input = $box.find('input').attr({ placeholder: placeholder, 'aria-label': label });
        var $count = $box.find('.spd-search__count');

        var $toolbar = $table.closest('.spd-table-card').find('.spd-table-toolbar').first();
        if (!$toolbar.length) {
            $toolbar = $('<div class="spd-table-toolbar"></div>').insertBefore($table);
        }
        $toolbar.addClass('spd-table-toolbar--search').prepend($box);

        var columns = (table.tHead && table.tHead.rows[0]) ? table.tHead.rows[0].cells.length : 1;
        var $empty = $('<tr class="spd-search-empty" hidden><td colspan="' + columns + '"></td></tr>').appendTo(table.tBodies[0]);

        function apply() {
            var terms = $input.val().toLowerCase().split(/\s+/).filter(Boolean);
            var shown = 0;
            rows.forEach(function (row) {
                var match = terms.every(function (t) { return row._spdText.indexOf(t) !== -1; });
                row.hidden = !match;
                if (match) shown++;
            });
            $count.text(terms.length ? shown + ' of ' + rows.length : rows.length + (rows.length === 1 ? ' item' : ' items'));
            $empty.prop('hidden', shown > 0);
            $empty.find('td').text('No matches for “' + $input.val().trim() + '”');
        }

        $input.on('input', apply).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $input.val('');
                apply();
            }
        });
        apply();
    }

    window.SpdTableSearch = {
        init: function (root) {
            $(root).find('table[data-spd-search]').addBack('table[data-spd-search]').each(function () { setup(this); });
        }
    };

    $(function () {
        window.SpdTableSearch.init(document);

        $(document).on('keydown', function (e) {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
            var tag = (document.activeElement && document.activeElement.tagName) || '';
            if (/^(INPUT|TEXTAREA|SELECT)$/.test(tag) || document.activeElement.isContentEditable) return;
            var first = document.querySelector('.spd-search__input');
            if (first) {
                e.preventDefault();
                first.focus();
            }
        });
    });
})(jQuery);
