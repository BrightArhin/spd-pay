/*
 * Runs inside a page shown in the SPD modal (layout embed mode).
 * Reports its height to the parent, turns the form's Save/Cancel row into a sticky footer,
 * and hands navigation away from the form (Cancel links, Esc) back to the parent window.
 */
(function ($) {
    'use strict';

    if (window.parent === window) return;
    var origin = window.location.origin;
    var post = function (msg) { window.parent.postMessage(msg, origin); };

    $(function () {
        var forms = document.querySelectorAll('.main form');
        forms.forEach(function (form) {
            var submit = form.querySelector('[type=submit]');
            var row = submit && submit.closest('.form-group, .spd-form-actions, div');
            if (row && row !== form && form.contains(row)) row.classList.add('spd-embed__actions');
        });

        var controls = document.querySelectorAll('.main form input:not([type=hidden]), .main form select, .main form textarea');
        var visible = Array.prototype.filter.call(controls, function (c) { return c.offsetParent !== null; }).length;

        function report() {
            var main = document.querySelector('.main') || document.body;
            post({ spd: 'size', height: Math.ceil(main.getBoundingClientRect().height), wide: visible > 8 });
        }
        report();
        if (window.ResizeObserver) new ResizeObserver(report).observe(document.querySelector('.main') || document.body);

        var first = Array.prototype.find.call(controls, function (c) {
            return c.offsetParent !== null && !c.disabled && !c.readOnly && c.type !== 'date' && !/date/i.test(c.className + c.id);
        });
        if (first) first.focus({ preventScroll: true });
    });

    $(document).on('input change', 'form', function () { post({ spd: 'touched' }); });

    $(document).on('click', 'a[href]', function (e) {
        var a = this, href = a.getAttribute('href') || '';
        if (e.isDefaultPrevented() || a.target || a.hasAttribute('data-toggle') || a.hasAttribute('data-dismiss')) return;
        if (!href || href.charAt(0) === '#' || /^javascript:/i.test(href)) return;
        var url = new URL(href, window.location.href);
        if (url.origin !== origin) return;
        e.preventDefault();
        post({ spd: 'navigate', url: url.toString() });
    });

    $(document).on('keydown', function (e) {
        if (e.key !== 'Escape' || e.isDefaultPrevented()) return;
        if (document.querySelector('.modal.show, .ajs-modal:not(.ajs-hidden), .popup.active, #popup.active')) return;
        post({ spd: 'close' });
    });
})(jQuery);
