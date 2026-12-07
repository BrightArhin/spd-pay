/*
 * Welcome tour (configured by App\Support\Tour, injected as window.SPD_TOUR on the dashboard).
 * Dims the page, highlights one thing at a time and explains it. Next / Back / Skip tour;
 * arrow keys and Esc work too. Finishing or skipping is remembered, so it only starts once.
 */
(function () {
    'use strict';

    var cfg = window.SPD_TOUR;
    if (!cfg || !cfg.steps || !cfg.steps.length) return;

    var steps, index = 0, root, spot, card, lastFocus;

    function el(tag, cls, html) {
        var node = document.createElement(tag);
        if (cls) node.className = cls;
        if (html != null) node.innerHTML = html;
        return node;
    }

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }

    function visible(node) {
        if (!node) return false;
        var r = node.getBoundingClientRect();
        var style = getComputedStyle(node);
        return r.width > 0 && r.height > 0 && style.visibility !== 'hidden' && style.display !== 'none' && r.right > 0 && r.left < window.innerWidth;
    }

    function find(step) {
        if (!step.target) return null;
        var nodes = document.querySelectorAll(step.target);
        for (var i = 0; i < nodes.length; i++) if (visible(nodes[i])) return nodes[i];
        return null;
    }

    function build() {
        root = el('div', 'spd-tour');
        spot = el('div', 'spd-tour__spot');
        card = el('div', 'spd-tour__card');
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-labelledby', 'spd_tour_title');
        card.setAttribute('aria-describedby', 'spd_tour_text');
        root.appendChild(spot);
        root.appendChild(card);
        document.body.appendChild(root);
        document.addEventListener('keydown', onKey, true);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
    }

    function render() {
        var step = steps[index];
        var last = index === steps.length - 1;
        var dots = steps.map(function (s, i) { return '<i class="' + (i === index ? 'is-on' : i < index ? 'is-done' : '') + '"></i>'; }).join('');
        card.innerHTML =
            '<p class="spd-tour__count">' + (index + 1) + ' of ' + steps.length + '</p>' +
            '<h2 class="spd-tour__title" id="spd_tour_title">' + esc(step.title) + '</h2>' +
            '<p class="spd-tour__text" id="spd_tour_text">' + esc(step.text) + '</p>' +
            (step.guide ? '<a class="spd-tour__more" href="' + cfg.guideUrl + '#' + encodeURIComponent(step.guide) + '" target="_blank" rel="noopener">Read the step-by-step guide</a>' : '') +
            '<div class="spd-tour__dots" aria-hidden="true">' + dots + '</div>' +
            '<div class="spd-tour__actions">' +
            '<button type="button" class="spd-tour__skip" data-tour="skip">' + (last ? 'Close' : 'Skip tour') + '</button>' +
            (index > 0 ? '<button type="button" class="btn btn-light" data-tour="back">Back</button>' : '') +
            '<button type="button" class="btn btn-primary" data-tour="next">' + (last ? 'Finish' : index === 0 ? 'Show me around' : 'Next') + '</button>' +
            '</div>';
        card.querySelector('[data-tour="next"]').addEventListener('click', next);
        card.querySelector('[data-tour="skip"]').addEventListener('click', finish);
        var back = card.querySelector('[data-tour="back"]');
        if (back) back.addEventListener('click', prev);

        var target = find(step);
        var hiddenMenu = !target && step.target && step.target.indexOf('.sidebar') === 0 && !step.optional;
        if (hiddenMenu) {
            card.querySelector('.spd-tour__text').insertAdjacentHTML('afterend',
                '<p class="spd-tour__hint">Find it in the menu: tap <b>☰</b> at the top left of the screen.</p>');
        }
        if (target) target.scrollIntoView({ block: 'center', inline: 'nearest' });
        // Let any scrolling settle before measuring.
        requestAnimationFrame(function () { requestAnimationFrame(place); });
        card.querySelector('[data-tour="next"]').focus({ preventScroll: true });
    }

    function place() {
        if (!root) return;
        var target = find(steps[index]);
        var pad = 8, gap = 14;
        var vw = window.innerWidth, vh = window.innerHeight;
        var cw = card.offsetWidth, ch = card.offsetHeight;

        if (!target) {
            root.classList.add('is-centred');
            spot.style.cssText = 'left:' + vw / 2 + 'px;top:' + vh / 2 + 'px;width:0;height:0;';
            card.style.left = Math.max(12, (vw - cw) / 2) + 'px';
            card.style.top = Math.max(12, (vh - ch) / 2) + 'px';
            return;
        }
        root.classList.remove('is-centred');
        var r = target.getBoundingClientRect();
        var box = { left: r.left - pad, top: r.top - pad, width: r.width + pad * 2, height: r.height + pad * 2 };
        spot.style.cssText = 'left:' + box.left + 'px;top:' + box.top + 'px;width:' + box.width + 'px;height:' + box.height + 'px;';

        // Prefer the right of the target (menu items), then below, then above, then the left.
        var left, top;
        if (box.left + box.width + gap + cw <= vw - 12) {
            left = box.left + box.width + gap;
            top = box.top + box.height / 2 - ch / 2;
        } else if (box.top + box.height + gap + ch <= vh - 12) {
            top = box.top + box.height + gap;
            left = box.left + box.width / 2 - cw / 2;
        } else if (box.top - gap - ch >= 12) {
            top = box.top - gap - ch;
            left = box.left + box.width / 2 - cw / 2;
        } else {
            left = box.left - gap - cw;
            top = box.top + box.height / 2 - ch / 2;
        }
        card.style.left = Math.min(Math.max(12, left), vw - cw - 12) + 'px';
        card.style.top = Math.min(Math.max(12, top), vh - ch - 12) + 'px';
    }

    function next() {
        if (index < steps.length - 1) { index++; render(); } else { finish(); }
    }

    function prev() {
        if (index > 0) { index--; render(); }
    }

    function onKey(e) {
        if (!root) return;
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(); }
        else if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
        else if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); }
        else if (e.key === 'Tab') {
            // Keep keyboard focus inside the tour card.
            var focusable = card.querySelectorAll('a[href], button');
            var first = focusable[0], lastEl = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); lastEl.focus(); }
            else if (!e.shiftKey && document.activeElement === lastEl) { e.preventDefault(); first.focus(); }
        }
    }

    function finish() {
        if (!root) return;
        document.removeEventListener('keydown', onKey, true);
        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
        root.remove();
        root = null;
        try {
            fetch(cfg.seenUrl, { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'X-CSRF-TOKEN': cfg.token, 'X-Requested-With': 'XMLHttpRequest' } });
        } catch (e) {}
        if (/[?&]tour=/.test(window.location.search)) {
            var params = new URLSearchParams(window.location.search);
            params.delete('tour');
            history.replaceState(null, '', window.location.pathname + (params.toString() ? '?' + params : '') + window.location.hash);
        }
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function start() {
        if (root) return;
        // Skip optional steps whose target isn't on this page or screen size.
        steps = cfg.steps.filter(function (s) { return !s.optional || find(s); });
        index = 0;
        lastFocus = document.activeElement;
        build();
        render();
    }

    window.SpdTour = { start: start };
    if (document.readyState === 'complete') setTimeout(start, 300);
    else window.addEventListener('load', function () { setTimeout(start, 300); });
})();
