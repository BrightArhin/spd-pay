/*
 * Server-side search and paging for plain list pages without full page reloads.
 * Markup: [data-spd-list] containing a form[data-spd-list-search] (input name="q") and one
 * [data-spd-list-body][id] holding the table and its pager. Results come from the server
 * (paginated), and the address bar keeps ?q= and ?page= so reloads and links work.
 * Fires "spd:list-updated" on document after each swap.
 */
(function () {
    'use strict';

    function setup(root) {
        var form = root.querySelector('[data-spd-list-search]');
        var input = form && form.querySelector('input[name="q"]');
        var body = function () { return root.querySelector('[data-spd-list-body]'); };
        var timer = null, pending = null, last = input ? input.value.trim() : '';

        function load(url, scroll) {
            if (pending && pending.abort) pending.abort();
            pending = window.AbortController ? new AbortController() : null;
            root.classList.add('is-loading');
            fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' }, signal: pending ? pending.signal : undefined })
                .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
                .then(function (html) {
                    var current = body();
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById(current.id);
                    if (!fresh) { window.location = url; return; }
                    current.replaceWith(fresh);
                    history.replaceState(null, '', url);
                    root.classList.remove('is-loading');
                    if (scroll) root.scrollIntoView({ block: 'start', behavior: 'smooth' });
                    document.dispatchEvent(new CustomEvent('spd:list-updated', { detail: { root: root } }));
                })
                .catch(function (e) {
                    if (e && e.name === 'AbortError') return;
                    window.location = url;
                });
        }

        function searchUrl() {
            var params = new URLSearchParams(window.location.search);
            params.delete('page');
            var q = input.value.trim();
            if (q) params.set('q', q); else params.delete('q');
            var qs = params.toString();
            return form.getAttribute('action').split('?')[0] + (qs ? '?' + qs : '');
        }

        function run() {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q === last) return;
            last = q;
            load(searchUrl(), false);
        }

        if (input) {
            input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 300); });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && input.value) { e.preventDefault(); input.value = ''; run(); }
            });
            form.addEventListener('submit', function (e) { e.preventDefault(); last = null; run(); });
            // "/" jumps to the search box, as on the other lists.
            document.addEventListener('keydown', function (e) {
                var tag = (e.target.tagName || '').toLowerCase();
                if (e.key === '/' && !/input|select|textarea/.test(tag) && !e.target.isContentEditable && !document.querySelector('.modal.show')) {
                    e.preventDefault();
                    input.focus();
                }
            });
        }

        root.addEventListener('click', function (e) {
            var link = e.target.closest && e.target.closest('.spd-pager a[href]');
            if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            e.preventDefault();
            load(link.href, true);
        });
    }

    document.querySelectorAll('[data-spd-list]').forEach(setup);
})();
