/*
 * Opens "New …" pages in a modal so the user stays on the list.
 * Any link with data-spd-modal="Title" is loaded into an iframe; the layout renders it without
 * sidebar or header (embed mode, see layouts/app.blade.php), so every create form keeps its own scripts.
 * After a successful save the page redirects back to this list; the modal then closes, the list's
 * tables and metric cards refresh, and the saved message is shown here.
 */
(function ($) {
    'use strict';

    var $modal, $frame, $title, $loading, state = {}, phase = 'closed';

    function build() {
        $modal = $(
            '<div class="modal fade spd-modal spd-modal--frame" id="spd_frame_modal" tabindex="-1" role="dialog" aria-labelledby="spd_frame_title" aria-hidden="true">' +
                '<div class="modal-dialog modal-dialog-centered" role="document">' +
                    '<div class="modal-content">' +
                        '<div class="modal-header">' +
                            '<span class="spd-modal__icon" aria-hidden="true"><i class="material-icons">add</i></span>' +
                            '<div class="spd-modal__titles">' +
                                '<h5 class="modal-title" id="spd_frame_title"></h5>' +
                                '<p class="spd-modal__sub">Fill in the details, then save.</p>' +
                            '</div>' +
                            '<a class="spd-modal__expand" target="_top" title="Open as a full page" aria-label="Open as a full page"><i class="material-icons" aria-hidden="true">open_in_full</i></a>' +
                            '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><i class="material-icons" aria-hidden="true">close</i></button>' +
                        '</div>' +
                        '<div class="spd-frame">' +
                            '<iframe class="spd-frame__iframe" title="Form"></iframe>' +
                            '<div class="spd-frame__loading" aria-live="polite"><span class="spd-spinner" aria-hidden="true"></span><span>Loading…</span></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        ).appendTo(document.body);

        $frame = $modal.find('iframe');
        $title = $modal.find('.modal-title');
        $loading = $modal.find('.spd-frame__loading');

        $frame.on('load', onFrameLoad);
        $modal.on('show.bs.modal', function () { phase = 'open'; });
        $modal.on('hide.bs.modal', function () { phase = 'closing'; });
        $modal.on('hidden.bs.modal', function () {
            phase = 'closed';
            $frame.attr('src', 'about:blank');
            if (state.saved || state.touched) refreshList();
            state = {};
        });
        window.addEventListener('message', onMessage);
    }

    function withModalParam(url) {
        var u = new URL(url, window.location.href);
        u.searchParams.set('modal', '1');
        return u.toString();
    }

    function open(url, label) {
        if (!$modal) build();
        if (phase !== 'closed') {
            // Still open or closing: finish that first, then open the new form.
            $modal.one('hidden.bs.modal', function () { open(url, label); });
            if (phase === 'open') $modal.modal('hide');
            return;
        }
        state = { url: new URL(url, window.location.href), listPath: window.location.pathname, loads: 0 };
        $title.text(label);
        $modal.find('.spd-modal__icon .material-icons').text(/^edit\b/i.test(label) ? 'edit' : 'add');
        $frame.attr('title', label);
        $modal.find('.spd-modal__expand').attr('href', state.url.toString());
        $modal.find('.modal-dialog').removeClass('spd-modal--wide');
        $frame.css('height', '');
        setLoading(true);
        $frame.attr('src', withModalParam(url));
        $modal.modal({ backdrop: 'static', keyboard: true, show: true });
    }

    function setLoading(on) {
        $loading.toggleClass('is-active', on);
    }

    function frameWindow() {
        try {
            var w = $frame[0].contentWindow;
            return w && w.location.href !== 'about:blank' ? w : null;
        } catch (e) {
            return null;
        }
    }

    function onFrameLoad() {
        var w = frameWindow();
        if (!w || !state.url) return;
        state.loads++;
        // Show the spinner as soon as the form submits and the frame starts navigating.
        w.addEventListener('pagehide', function () { setLoading(true); });

        var path = w.location.pathname;
        if (path === state.url.pathname) {
            setLoading(false);
            return;
        }
        if (path === state.listPath) {
            var alert = w.document.querySelector('.alert-success, .alert-info, .alert');
            state.saved = true;
            showFlash(alert ? alert.textContent.replace(/[×\s]+/g, ' ').trim() : 'Saved successfully.', alert && /danger|warning/.test(alert.className));
            $modal.modal('hide');
            return;
        }
        // The form went somewhere else (e.g. a detail page): follow it with the whole window,
        // carrying over the saved message the frame has already consumed.
        var carried = w.document.querySelector('.alert-success, .alert-info');
        if (carried) {
            try { sessionStorage.setItem('spdFlash', carried.textContent.replace(/[×\s]+/g, ' ').trim()); } catch (e) {}
        }
        var target = new URL(w.location.href);
        target.searchParams.delete('modal');
        window.location.href = target.toString();
    }

    function onMessage(event) {
        if (event.origin !== window.location.origin || !$modal || event.source !== $frame[0].contentWindow) return;
        var data = event.data || {};
        if (data.spd === 'size') {
            // The page inside reports its size once its form is ready: no need to wait for every font and image.
            if (state.url && frameWindow() && frameWindow().location.pathname === state.url.pathname) setLoading(false);
            var max = window.innerHeight - 150;
            $frame.css('height', Math.min(Math.max(data.height, 120), max) + 'px');
            $modal.find('.modal-dialog').toggleClass('spd-modal--wide', !!data.wide);
            $modal.modal('handleUpdate');
        } else if (data.spd === 'close') {
            $modal.modal('hide');
        } else if (data.spd === 'navigate' && data.url) {
            var target = new URL(data.url, window.location.href);
            if (target.pathname === state.listPath) {
                $modal.modal('hide');
            } else {
                target.searchParams.delete('modal');
                window.location.href = target.toString();
            }
        } else if (data.spd === 'touched') {
            state.touched = true;
        }
    }

    function showFlash(message, isError) {
        var $page = $('.spd-page').first();
        $page.children('.alert.spd-flash').remove();
        var $alert = $('<div class="alert spd-flash alert-dismissible fade show" role="alert">')
            .addClass(isError ? 'alert-danger' : 'alert-success')
            .append($('<span>').text(message))
            .append('<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>');
        var $after = $page.children('.spd-page__head').first();
        $after.length ? $alert.insertAfter($after) : $alert.prependTo($page);
    }

    function refreshList() {
        var dataTables = $.fn.dataTable ? $.fn.dataTable.tables() : [];
        dataTables.forEach(function (table) {
            var api = $(table).DataTable();
            if (api.ajax && api.ajax.url()) api.ajax.reload(null, false);
        });

        // Metric cards and plain (non-DataTables) lists are rendered server-side; swap in fresh copies.
        var isPlain = function () { return $(this).find('table[data-spd-search]').length > 0; };
        var $metrics = $('.spd-metrics');
        var $plain = $('.spd-table-card').filter(isPlain);
        // Anything else derived from the list (status banners, counts) opts in with data-spd-refresh="key".
        var $regions = $('[data-spd-refresh]');
        if (!$metrics.length && !$plain.length && !$regions.length) return;

        fetch(window.location.href, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : ''; })
            .then(function (html) {
                if (!html) return;
                var $fresh = $('<div>').append($.parseHTML(html));
                var freshMetrics = $fresh.find('.spd-metrics').first();
                if ($metrics.length && freshMetrics.length) $metrics.first().replaceWith(freshMetrics);

                $regions.each(function () {
                    var key = $(this).attr('data-spd-refresh');
                    var next = $fresh.find('[data-spd-refresh]').filter(function () { return $(this).attr('data-spd-refresh') === key; }).first();
                    if (next.length) $(this).replaceWith(next);
                });
                if ($regions.length) document.dispatchEvent(new CustomEvent('spd:list-updated'));

                var freshCards = $fresh.find('.spd-table-card').filter(isPlain);
                $plain.each(function (i) {
                    var next = freshCards.eq(i);
                    if (!next.length) return;
                    $(this).replaceWith(next);
                    if (window.SpdTableSearch) window.SpdTableSearch.init(next);
                });
            });
    }

    $(document).on('click', 'a[data-spd-modal]', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        open(this.href, $(this).attr('data-spd-modal') || $(this).text().trim());
    });

    $(function () {
        var flash = null;
        try { flash = sessionStorage.getItem('spdFlash'); sessionStorage.removeItem('spdFlash'); } catch (e) {}
        if (flash && !document.querySelector('.spd-page > .alert')) showFlash(flash, false);
    });

    window.SpdModal = { open: open };
})(jQuery);
