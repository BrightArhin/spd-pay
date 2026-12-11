/*
 * Keeps every page's CSRF token current, so saves are not refused with "CSRF token mismatch".
 *
 * The token a page was built with stops matching when the sign-in runs out while the page is open,
 * or when the user signs in again in another tab. This script:
 *  - sends the page's current token with every request that changes data (jQuery), and puts it in
 *    each form's _token field as the form is submitted;
 *  - while someone is working, fetches the token every few minutes, which also keeps the sign-in
 *    alive; an idle page still signs out as before;
 *  - fetches it again when the user comes back to the tab;
 *  - if a save is refused for an old token anyway, fetches the current one and sends the save once
 *    more. If the sign-in has ended, it says so and keeps what was typed.
 * Loaded straight after jQuery by layouts/app.blade.php.
 */
(function ($) {
    'use strict';

    var script = document.currentScript;
    var tokenUrl = script && script.getAttribute('data-token-url');
    var loginUrl = (script && script.getAttribute('data-login-url')) || '/login';
    if (!$ || !tokenUrl) { return; }

    var EXPIRED = 'Your sign-in has ended. Sign in again in a new tab, then come back here and save again. What you typed is kept.';
    var KEEP_ALIVE_MS = 5 * 60 * 1000;
    var lastActivity = Date.now();
    var lastRefresh = Date.now();
    var pending = null;

    function meta() {
        var m = document.querySelector('meta[name="csrf-token"]');
        if (!m) {
            m = document.createElement('meta');
            m.setAttribute('name', 'csrf-token');
            document.head.appendChild(m);
        }
        return m;
    }

    function current() { return meta().getAttribute('content') || ''; }

    function use(token) {
        meta().setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach(function (input) { input.value = token; });
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });
    }

    // Resolves with the current token; rejects with 'expired' when the sign-in has ended.
    function refresh() {
        if (pending) { return pending; }
        lastRefresh = Date.now();
        pending = new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', tokenUrl, true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.onload = function () {
                var body = null;
                try { body = JSON.parse(xhr.responseText); } catch (e) { /* not JSON: signed out */ }
                if (xhr.status === 200 && body && body.token) {
                    use(body.token);
                    resolve(body.token);
                } else {
                    reject(xhr.status === 401 || xhr.status === 419 || !body ? 'expired' : 'failed');
                }
            };
            xhr.onerror = function () { reject('failed'); };
            xhr.send();
        });
        pending.then(function () { pending = null; }, function () { pending = null; });
        return pending;
    }

    function sameOrigin(url) {
        var a = document.createElement('a');
        a.href = url || location.href;
        return a.host === location.host;
    }

    function changesData(method) { return !/^(GET|HEAD|OPTIONS|TRACE)$/i.test(method || 'GET'); }

    var toldAt = 0;
    function tell(message) {
        // Once, not for every keystroke of a search while signed out.
        if (Date.now() - toldAt < 30 * 1000) { return; }
        toldAt = Date.now();
        if (window.alertify && alertify.alert) { alertify.alert('Signed out', message); } else { window.alert(message); }
    }

    // Every jQuery request that changes data carries the current token (this wins over a token read
    // into a page's own ajaxSetup when it loaded). A refused one is retried once with a fresh token.
    $.ajaxPrefilter(function (options, original, jqXHR) {
        if (!changesData(options.type) || !sameOrigin(options.url)) { return; }
        options.headers = options.headers || {};
        options.headers['X-CSRF-TOKEN'] = current();
        if (typeof options.data === 'string' && options.data.indexOf('_token=') !== -1) {
            options.data = options.data.replace(/(^|&)_token=[^&]*/, '$1_token=' + encodeURIComponent(current()));
        }
        if (original.spdCsrfRetry) { return; }

        var outcome = $.Deferred();
        jqXHR.done(outcome.resolve);
        jqXHR.fail(function (xhr) {
            var args = arguments;
            if (xhr.status !== 419) { outcome.rejectWith(this, args); return; }
            var context = this;
            refresh().then(function () {
                var again = $.extend(true, {}, original, { spdCsrfRetry: true });
                if (again.data && typeof again.data === 'object' && !(again.data instanceof FormData) && '_token' in again.data) {
                    again.data._token = current();
                }
                $.ajax(again).then(outcome.resolve, outcome.reject);
            }, function (why) {
                if (why === 'expired') {
                    xhr.responseJSON = { message: EXPIRED };
                    tell(EXPIRED);
                }
                outcome.rejectWith(context, args);
            });
        });
        return outcome.promise(jqXHR);
    });

    // Ordinary forms: send the current token, whatever the page held when it loaded.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.querySelector || !changesData(form.getAttribute('method'))) { return; }
        var input = form.querySelector('input[name="_token"]');
        if (input && current()) { input.value = current(); }
    }, true);

    // While someone is working, keep the token (and the sign-in) fresh; an idle page is left alone.
    ['keydown', 'mousedown', 'input', 'touchstart', 'change'].forEach(function (type) {
        document.addEventListener(type, function () { lastActivity = Date.now(); }, true);
    });
    setInterval(function () {
        if (lastActivity > lastRefresh) { refresh().catch(function () {}); }
    }, KEEP_ALIVE_MS);

    // Coming back to the tab: the user may have signed in again elsewhere, or the computer slept.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && Date.now() - lastRefresh > 60 * 1000) {
            refresh().catch(function () {});
        }
    });

    window.SpdCsrf = { token: current, refresh: refresh, loginUrl: loginUrl };
}(window.jQuery));
