/*
 * SPD loading feedback, for every page and every endpoint.
 *
 *  - The button (or link) that started a request shows a spinner in place of its label until the request finishes.
 *    This covers normal form posts, jQuery AJAX and fetch(). Labels keep their width, so nothing jumps.
 *  - A slim gold bar at the top of the window shows while any request is running (after a short delay,
 *    so instant responses don't flicker).
 *  - While a form saves (or a button sends data), a full-page cover blocks the page so nothing can be clicked or typed
 *    until the reply arrives. Searches, paging and filters don't block: only requests that send or change data.
 *  - A form that is already submitting can't be submitted again (no double payments or duplicate records).
 *
 * Opt out with data-no-loader on a button, link or form.
 * data-loader="button" on a form or button: spin the button only, no full-page cover (sign in, look-ups, searches).
 * data-loader-text="Sending…" on a form or button: the words shown on the cover.
 */
(function () {
    'use strict';
    if (window.spdLoading) return;

    var TRIGGER_WINDOW = 1500;   // ms between a click and the request it causes
    var BAR_DELAY = 250;
    var SAFETY = 30000;          // never leave something spinning forever (downloads, popups, lost requests)

    var bar = null, barTimer = null, pending = 0;
    var lastTrigger = null;      // { el, at }
    var busyCount = typeof WeakMap === 'function' ? new WeakMap() : null;

    /* ---------- top progress bar ---------- */
    function ensureBar() {
        if (bar || !document.body) return bar;
        bar = document.createElement('div');
        bar.className = 'spd-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);
        return bar;
    }
    function startBar() {
        pending++;
        if (pending === 1) {
            clearTimeout(barTimer);
            barTimer = setTimeout(function () { if (pending > 0 && ensureBar()) bar.classList.add('is-active'); }, BAR_DELAY);
        }
    }
    function stopBar() {
        pending = Math.max(0, pending - 1);
        if (pending === 0) {
            clearTimeout(barTimer);
            if (bar && bar.classList.contains('is-active')) {
                bar.classList.add('is-done');
                setTimeout(function () { if (pending === 0 && bar) bar.classList.remove('is-active', 'is-done'); }, 260);
            }
        }
    }

    /* ---------- full-page block ---------- */
    var blocker = null, blockCount = 0, blockShowTimer = null;
    function ensureBlocker() {
        if (blocker || !document.body) return blocker;
        blocker = document.createElement('div');
        blocker.className = 'spd-block';
        blocker.setAttribute('role', 'status');
        blocker.setAttribute('aria-live', 'polite');
        blocker.innerHTML = '<div class="spd-block__card"><span class="spd-block__spin" aria-hidden="true"></span><strong class="spd-block__text"></strong><span class="spd-block__sub">Please don\'t close or refresh the page.</span></div>';
        document.body.appendChild(blocker);
        return blocker;
    }
    function block(text, timeout) {
        if (!ensureBlocker()) return function () {};
        blockCount++;
        blocker.querySelector('.spd-block__text').textContent = text || 'Please wait…';
        blocker.classList.add('is-blocking');
        document.body.classList.add('spd-blocking');
        document.body.setAttribute('aria-busy', 'true');
        if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
        // Block clicks at once, but only fade the cover in if the wait is noticeable.
        clearTimeout(blockShowTimer);
        blockShowTimer = setTimeout(function () { if (blockCount > 0) blocker.classList.add('is-visible'); }, 120);
        var released = false;
        var safety = setTimeout(function () { done(); }, timeout || SAFETY);
        function done() {
            if (released) return;
            released = true;
            clearTimeout(safety);
            unblock();
        }
        return done;
    }
    function unblock(all) {
        blockCount = all ? 0 : Math.max(0, blockCount - 1);
        if (blockCount > 0 || !blocker) return;
        clearTimeout(blockShowTimer);
        blocker.classList.remove('is-blocking', 'is-visible');
        document.body.classList.remove('spd-blocking');
        document.body.removeAttribute('aria-busy');
    }
    // Keys can't reach the page underneath while it is blocked.
    document.addEventListener('keydown', function (e) {
        if (blockCount > 0) { e.preventDefault(); e.stopPropagation(); }
    }, true);

    function methodOf(form, submitter) {
        var m = (submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'GET';
        var spoof = form.querySelector('input[name=_method]');
        return (spoof && spoof.value ? spoof.value : m).toUpperCase();
    }
    function formText(method) {
        return method === 'DELETE' ? 'Deleting…' : 'Saving…';
    }

    /** The nearest data-loader / data-loader-text setting for a button or form (a button's own form counts too). */
    function setting(el, attr) {
        while (el && el.nodeType === 1) {
            var holder = el.closest('[' + attr + ']');
            if (holder) return holder.getAttribute(attr);
            el = el.form && el.form !== el ? el.form : null;
        }
        return null;
    }
    function buttonOnly(form, submitter) {
        return setting(submitter, 'data-loader') === 'button' || setting(form, 'data-loader') === 'button';
    }
    function coverText(form, submitter, fallback) {
        return setting(submitter, 'data-loader-text') || setting(form, 'data-loader-text') || fallback;
    }

    /* ---------- busy buttons ---------- */
    function spinnerFor(color) {
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="' + color
            + '" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" fill="none" stroke="' + color
            + '" stroke-width="3" stroke-linecap="round"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur=".7s" repeatCount="indefinite"/></path></svg>';
        return 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")';
    }

    function loaderTarget(el) {
        if (!el || el.nodeType !== 1) return null;
        var t = el.closest('button, input[type=submit], input[type=button], a.btn, a[role=button], .btn');
        if (!t || t.closest('[data-no-loader]')) return null;
        if (t.matches('.dropdown-toggle, [data-toggle=dropdown], [data-dismiss], .close, [data-pin-open]')) return null;
        return t;
    }

    function busy(el, timeout) {
        if (!el) return;
        var n = busyCount ? (busyCount.get(el) || 0) : (el.__spdBusy || 0);
        if (n === 0) {
            var cs = window.getComputedStyle(el);
            var color = cs.color && cs.color !== 'rgba(0, 0, 0, 0)' ? cs.color : '#1a683d';
            el.__spdPrev = { bg: el.style.backgroundImage, w: el.style.minWidth };
            el.style.minWidth = el.offsetWidth + 'px';
            el.style.backgroundImage = spinnerFor(color) + (cs.backgroundImage && cs.backgroundImage !== 'none' ? ', ' + cs.backgroundImage : '');
            el.classList.add('is-busy');
            el.setAttribute('aria-busy', 'true');
            el.__spdSafety = setTimeout(function () { release(el, true); }, timeout || SAFETY);
        }
        if (busyCount) busyCount.set(el, n + 1); else el.__spdBusy = n + 1;
    }

    function release(el, all) {
        if (!el) return;
        var n = busyCount ? (busyCount.get(el) || 0) : (el.__spdBusy || 0);
        n = all ? 0 : Math.max(0, n - 1);
        if (busyCount) busyCount.set(el, n); else el.__spdBusy = n;
        if (n > 0) return;
        clearTimeout(el.__spdSafety);
        el.classList.remove('is-busy');
        el.removeAttribute('aria-busy');
        if (el.__spdPrev) {
            el.style.backgroundImage = el.__spdPrev.bg;
            el.style.minWidth = el.__spdPrev.w;
            el.__spdPrev = null;
        }
    }

    function releaseAll() {
        Array.prototype.forEach.call(document.querySelectorAll('.is-busy'), function (el) { release(el, true); });
        Array.prototype.forEach.call(document.querySelectorAll('form[data-spd-submitting]'), function (f) { f.removeAttribute('data-spd-submitting'); });
        pending = 0; stopBar();
        unblock(true);
    }

    /** The element the user just used, if the request starts soon after. */
    function takeTrigger() {
        if (!lastTrigger) return null;
        var t = lastTrigger;
        if (Date.now() - t.at > TRIGGER_WINDOW || !document.contains(t.el)) { lastTrigger = null; return null; }
        return t.el;
    }

    document.addEventListener('click', function (e) {
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var t = loaderTarget(e.target);
        if (!t) return;
        lastTrigger = { el: t, at: Date.now() };

        // Plain links styled as buttons ("Approve", "Open"): spin until the next page arrives.
        if (t.tagName === 'A') {
            var href = t.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href) || t.target === '_blank' || t.hasAttribute('download')) return;
            // A link that turns out to be a download leaves the page in place, so don't spin for long.
            setTimeout(function () { if (!e.defaultPrevented) { busy(t, 8000); startBar(); setTimeout(stopBar, 8000); } }, 0);
        }
    }, true);

    /* ---------- ordinary form posts ---------- */
    function submitterFor(form, ev) {
        var s = ev && ev.submitter;
        if (s && s.form === form) return s;
        var recent = lastTrigger && Date.now() - lastTrigger.at < TRIGGER_WINDOW && lastTrigger.el;
        if (recent && (recent.form === form || form.contains(recent))) return recent;
        return form.querySelector('button[type=submit], button:not([type]), input[type=submit]')
            || (form.id ? document.querySelector('[form="' + form.id + '"][type=submit]') : null);
    }

    function onSubmit(form, ev, isDefaultPrevented) {
        if (!form || form.hasAttribute('data-no-loader')) return;
        if (form.hasAttribute('data-spd-submitting')) {
            // Second click while the first is still on its way.
            if (ev && ev.preventDefault) ev.preventDefault();
            if (ev && ev.stopImmediatePropagation) ev.stopImmediatePropagation();
            return;
        }
        var submitter = loaderTarget(submitterFor(form, ev));
        if (submitter) lastTrigger = { el: submitter, at: Date.now() };
        // Page scripts decide after us whether this is an AJAX save; check once they've run.
        setTimeout(function () {
            if (isDefaultPrevented()) return; // AJAX save: the request hooks below handle the button
            form.setAttribute('data-spd-submitting', '');
            busy(submitter, 15000);
            startBar();
            var newTab = form.target === '_blank' || (submitter && submitter.getAttribute('formtarget') === '_blank');
            var method = methodOf(form, submitter);
            var unblockForm = method !== 'GET' && !newTab && !buttonOnly(form, submitter)
                ? block(coverText(form, submitter, formText(method)), 15000) : function () {};
            // If the page is still here later (e.g. the reply was a file download), let the form be used again.
            setTimeout(function () { if (document.contains(form)) { form.removeAttribute('data-spd-submitting'); stopBar(); unblockForm(); } }, 15000);
            if (newTab) {
                setTimeout(function () { form.removeAttribute('data-spd-submitting'); release(submitter, true); stopBar(); }, 1500);
            }
        }, 0);
    }

    // Enter key or a click: note which button submitted before any page script can stop the event.
    document.addEventListener('submit', function (e) {
        var t = loaderTarget(e.submitter);
        if (t) lastTrigger = { el: t, at: Date.now() };
    }, true);

    if (window.jQuery) {
        // jQuery's .submit()/.trigger('submit') reaches this; plain DOM listeners would miss it.
        jQuery(document).on('submit', 'form', function (e) {
            var native = e.originalEvent;
            onSubmit(this, native || e, function () { return e.isDefaultPrevented() || (native && native.defaultPrevented); });
        });
    } else {
        document.addEventListener('submit', function (e) {
            onSubmit(e.target, e, function () { return e.defaultPrevented; });
        });
    }

    // form.submit() skips the submit event entirely.
    var nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        if (!this.hasAttribute('data-no-loader') && this.target !== '_blank') {
            this.setAttribute('data-spd-submitting', '');
            var submitter = loaderTarget(submitterFor(this, null));
            busy(submitter, 15000);
            startBar();
            var method = methodOf(this, submitter);
            if (method !== 'GET' && !buttonOnly(this, submitter)) block(coverText(this, submitter, formText(method)), 15000);
        }
        return nativeSubmit.apply(this, arguments);
    };

    /*
     * ---------- AJAX: every XMLHttpRequest (jQuery, DataTables, ...) ----------
     * A request started by a button that sends data (POST/PUT/PATCH/DELETE) blocks the page; anything else
     * (searches, paging, dropdowns filling in) only shows the top bar.
     */
    function typing() {
        var a = document.activeElement;
        return !!a && (a.tagName === 'TEXTAREA' || a.isContentEditable
            || (a.tagName === 'INPUT' && !/^(button|submit|reset|checkbox|radio|file|image|hidden)$/i.test(a.type)));
    }

    function startRequest(method, url) {
        // Look-ups fired while someone types (payee or code search) never block the page or steal focus.
        var el = typing() ? null : takeTrigger();
        var ignored = el && el.closest('[data-no-loader]');
        if (ignored) el = null;
        busy(el);
        startBar();
        var unblockReq = el && method !== 'GET' && method !== 'HEAD' && !buttonOnly(null, el)
            ? block(coverText(null, el, 'Please wait…')) : null;
        return function () { release(el); stopBar(); if (unblockReq) unblockReq(); };
    }

    var xhrOpen = XMLHttpRequest.prototype.open, xhrSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method) {
        this.__spdMethod = String(method || 'GET').toUpperCase();
        return xhrOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        var xhr = this;
        var finish = startRequest(xhr.__spdMethod || 'GET');
        var finished = false;
        // Run after the page's own success/error handlers, so the cover lifts once they've updated the page.
        var end = function () { if (!finished) { finished = true; setTimeout(finish, 0); } };
        xhr.addEventListener('loadend', end);
        try { return xhrSend.apply(xhr, arguments); } catch (err) { end(); throw err; }
    };

    /* ---------- AJAX: fetch ---------- */
    if (window.fetch) {
        var nativeFetch = window.fetch;
        window.fetch = function (input, init) {
            var quiet = init && init.keepalive; // background beacons (e.g. "receipt printed")
            var method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
            var done = quiet ? function () {} : startRequest(method);
            return nativeFetch.apply(this, arguments).then(function (r) { done(); return r; }, function (err) { done(); throw err; });
        };
    }

    // Coming back with the Back button shows the page as it was left: clear any spinners.
    window.addEventListener('pageshow', function (e) { if (e.persisted) releaseAll(); });

    window.spdLoading = { busy: busy, release: release, block: block, reset: releaseAll };
})();
