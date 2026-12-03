/*
 * Payee picker for transaction forms, plus the "similar payees" warning used when creating a payee.
 *
 * Picker contract (kept for the forms' existing save code): #payee_id displays the payee's name and
 * its value *attribute* holds the payee id. Typing clears the id until a payee is picked again.
 * "New payee" opens an inline panel; Cancel only closes the panel, the transaction is untouched.
 */
(function ($) {
    'use strict';

    function csrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var input = document.querySelector('input[name="_token"]');
        return meta ? meta.getAttribute('content') : (input ? input.value : '');
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function titleCase(s) { return s ? s.charAt(0) + s.slice(1).toLowerCase() : ''; }

    function initials(name) {
        var parts = String(name || '').split(/\s+/).filter(Boolean);
        return ((parts[0] || '').charAt(0) + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : '')).toUpperCase() || '?';
    }

    /** Wraps each typed word found in the text in <mark>. */
    function highlight(text, query) {
        var safe = esc(text);
        var words = String(query || '').trim().split(/\s+/).filter(function (w) { return w.length > 0 && !/^\d+$/.test(w); });
        words.forEach(function (w) {
            var re = new RegExp('(' + esc(w).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
            safe = safe.replace(re, '<mark>$1</mark>');
        });
        return safe.replace(/<mark>(<mark>)+/g, '<mark>').replace(/(<\/mark>)+/g, '</mark>');
    }

    function debounce(fn, ms) {
        var t;
        return function () { var args = arguments, self = this; clearTimeout(t); t = setTimeout(function () { fn.apply(self, args); }, ms); };
    }

    // ------------------------------------------------------------------ Similar payees warning

    var Similar = {
        /** Renders matches into container; options.onUse(match) adds a "Use this payee" button. */
        render: function (container, matches, options) {
            options = options || {};
            if (!matches || !matches.length) {
                container.hidden = true;
                container.innerHTML = '';
                return;
            }
            var html = '<p class="spd-similar__title"><i class="material-icons" aria-hidden="true">warning_amber</i>' +
                (matches.length === 1 ? 'A similar payee already exists' : matches.length + ' similar payees already exist') +
                '</p><p class="spd-similar__help">Check this isn\'t one of them before creating a new payee.</p><ul class="spd-similar__list">';
            matches.forEach(function (m, i) {
                html += '<li class="spd-similar__item">' +
                    '<span class="spd-similar__avatar" aria-hidden="true">' + esc(initials(m.name)) + '</span>' +
                    '<span class="spd-similar__body"><strong>' + esc(m.name) + '</strong>' +
                    '<small>' + esc([titleCase(m.type)].concat(m.phones || []).filter(Boolean).join(' · ')) + '</small>' +
                    '<span class="spd-similar__why">' + m.reasons.map(function (r) { return '<em>' + esc(r) + '</em>'; }).join('') + '</span></span>' +
                    (options.onUse ? '<button type="button" class="btn btn-sm btn-outline-primary" data-use="' + i + '">Use this payee</button>' : '') +
                    '</li>';
            });
            container.innerHTML = html + '</ul>';
            container.hidden = false;
            if (options.onUse) {
                $(container).find('[data-use]').on('click', function () { options.onUse(matches[+this.getAttribute('data-use')]); });
            }
        },

        /** Re-checks for similar payees whenever the name or a phone changes; calls onResult(matches). */
        watch: function (url, nameInput, phoneInputs, onResult, exceptId) {
            var last = null, pending = null;
            var check = debounce(function () {
                var params = new URLSearchParams({ name: nameInput.value.trim() });
                ['phone_number', 'phone_number_2', 'phone_number_3'].forEach(function (key, i) {
                    if (phoneInputs[i]) params.set(key, phoneInputs[i].value.trim());
                });
                if (exceptId) params.set('except', exceptId);
                var query = params.toString();
                if (query === last) return;
                last = query;
                if (nameInput.value.trim().length < 2 && !phoneInputs.some(function (p) { return p && p.value.replace(/\D/g, '').length >= 9; })) {
                    onResult([]);
                    return;
                }
                if (pending && pending.abort) pending.abort();
                pending = window.AbortController ? new AbortController() : null;
                fetch(url + '?' + query, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: pending ? pending.signal : undefined })
                    .then(function (r) { return r.ok ? r.json() : { matches: [] }; })
                    .then(function (body) { onResult(body.matches || []); })
                    .catch(function () {});
            }, 350);
            [nameInput].concat(phoneInputs).forEach(function (el) { if (el) el.addEventListener('input', check); });
            return { check: check, reset: function () { last = null; } };
        }
    };

    // ------------------------------------------------------------------ Picker

    function Picker(root) {
        var input = root.querySelector('.spd-payee__input');
        var menu = root.querySelector('.spd-payee__menu');
        var status = root.querySelector('.spd-payee__status');
        var panel = root.querySelector('.spd-payee-new');
        var form = input.form;
        var findUrl = root.getAttribute('data-find-url');
        var storeUrl = root.getAttribute('data-store-url');
        var similarUrl = root.getAttribute('data-similar-url');

        var selected = null;   // {id, name, type, phone}
        var results = [];
        var active = -1;
        var request = 0;

        // ---- selection state
        function setStatus(text, tone) {
            status.textContent = text || '';
            status.className = 'spd-payee__status' + (tone ? ' is-' + tone : '');
        }

        function describe(p) {
            return [titleCase(p.type), p.phone || (p.phones || [])[0]].filter(Boolean).join(' · ');
        }

        function select(p, note) {
            selected = { id: String(p.id), name: p.name, type: p.type, phone: p.phone || (p.phones || [])[0] || '' };
            input.value = p.name;
            input.setAttribute('value', selected.id);
            root.classList.add('has-payee');
            root.classList.remove('is-invalid');
            setStatus(note || describe(selected), note ? 'ok' : '');
            closeMenu();
            $(input).trigger('change');
        }

        function clearSelection() {
            if (!selected && !input.getAttribute('value')) return;
            selected = null;
            input.setAttribute('value', '');
            root.classList.remove('has-payee');
            setStatus('');
        }

        // ---- menu
        function openMenu() { menu.hidden = false; input.setAttribute('aria-expanded', 'true'); }
        function closeMenu() {
            menu.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }

        function renderMenu(query, loading) {
            var html = '';
            if (loading) {
                html = '<div class="spd-payee__note"><span class="spd-payee__spin" aria-hidden="true"></span>Searching…</div>';
            } else if (!results.length) {
                html = '<div class="spd-payee__note"><i class="material-icons" aria-hidden="true">search_off</i>No payee matches “' + esc(query) + '”.</div>';
            } else {
                results.forEach(function (p, i) {
                    html += '<div class="spd-payee__option" role="option" id="payee_opt_' + i + '" data-index="' + i + '" aria-selected="false">' +
                        '<span class="spd-payee__avatar" aria-hidden="true">' + esc(initials(p.name)) + '</span>' +
                        '<span class="spd-payee__text"><strong>' + highlight(p.name, query) + '</strong><small>' + esc(describe(p)) + '</small></span>' +
                        '</div>';
                });
            }
            html += '<button type="button" class="spd-payee__create" data-index="' + results.length + '" id="payee_opt_' + results.length + '">' +
                '<i class="material-icons" aria-hidden="true">person_add</i><span>Create new payee <b>“' + esc(query) + '”</b></span></button>';
            menu.innerHTML = html;
            openMenu();
            setActive(loading ? -1 : (results.length ? 0 : results.length));
        }

        function setActive(i) {
            var items = menu.querySelectorAll('[data-index]');
            if (!items.length) return;
            active = i < 0 ? -1 : (i + items.length) % items.length;
            items.forEach(function (el, n) {
                el.classList.toggle('is-active', n === active);
                if (el.getAttribute('role') === 'option') el.setAttribute('aria-selected', n === active ? 'true' : 'false');
            });
            if (active >= 0) {
                input.setAttribute('aria-activedescendant', 'payee_opt_' + active);
                items[active].scrollIntoView({ block: 'nearest' });
            }
        }

        function choose(i) {
            if (i < results.length) select(results[i]);
            else openPanel(input.value.trim());
        }

        var search = debounce(function () {
            var query = input.value.trim();
            if (!query) { closeMenu(); return; }
            var ticket = ++request;
            $.ajax({ type: 'POST', url: findUrl, data: { searchTerm: query }, headers: { 'X-CSRF-TOKEN': csrf() } })
                .done(function (response) {
                    if (ticket !== request || input.readOnly || input.value.trim() !== query) return;
                    results = response && response.payee ? response.payee : [];
                    renderMenu(query, false);
                })
                .fail(function () {
                    if (ticket !== request || input.readOnly) return;
                    results = [];
                    renderMenu(query, false);
                });
        }, 220);

        input.value = input.getAttribute('data-name') || '';
        if (input.value && input.getAttribute('value')) {
            selected = { id: input.getAttribute('value'), name: input.value };
            root.classList.add('has-payee');
        } else {
            input.setAttribute('value', '');
        }

        input.addEventListener('input', function () {
            if (input.readOnly) return;
            if (!selected || input.value !== selected.name) clearSelection();
            root.classList.remove('is-invalid');
            var query = input.value.trim();
            if (!query) { closeMenu(); return; }
            renderMenu(query, true);
            search();
        });

        input.addEventListener('focus', function () {
            if (!input.readOnly && !selected && input.value.trim()) { renderMenu(input.value.trim(), true); search(); }
        });

        input.addEventListener('keydown', function (e) {
            if (input.readOnly) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (menu.hidden && input.value.trim()) { renderMenu(input.value.trim(), true); search(); return; }
                setActive(active + (e.key === 'ArrowDown' ? 1 : -1));
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (!menu.hidden && active >= 0) choose(active);
            } else if (e.key === 'Escape' && !menu.hidden) {
                e.preventDefault();
                closeMenu();
            }
        });

        input.addEventListener('blur', function () {
            setTimeout(function () {
                if (root.contains(document.activeElement) && document.activeElement !== input) return;
                closeMenu();
                if (!selected && input.value.trim() && panel.hidden) setStatus('Pick a payee from the list, or create a new one.', 'warn');
            }, 150);
        });

        // mousedown keeps focus in the input so blur doesn't close the menu first
        menu.addEventListener('mousedown', function (e) { e.preventDefault(); });
        menu.addEventListener('click', function (e) {
            var item = e.target.closest('[data-index]');
            if (item) choose(+item.getAttribute('data-index'));
        });
        menu.addEventListener('mousemove', function (e) {
            var item = e.target.closest('[data-index]');
            if (item && +item.getAttribute('data-index') !== active) setActive(+item.getAttribute('data-index'));
        });

        // A transaction can't be saved without a picked payee (runs before the form's own handlers).
        if (form) {
            form.addEventListener('submit', function (e) {
                if (input.getAttribute('value')) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                root.classList.add('is-invalid');
                setStatus(panel.hidden ? 'Pick a payee from the list, or create a new one.' : 'Save the new payee first.', 'error');
                (panel.hidden ? input : panel.querySelector('#payee_new_name')).focus();
            }, true);
            form.addEventListener('reset', function () {
                setTimeout(function () { selected = null; input.value = ''; input.setAttribute('value', ''); root.classList.remove('has-payee'); setStatus(''); closePanel(); }, 0);
            });
        }

        // ---- new payee panel
        var nameInput = panel.querySelector('#payee_new_name');
        var typeInput = panel.querySelector('#payee_new_type');
        var phones = Array.prototype.slice.call(panel.querySelectorAll('[data-phone]'));
        var similarBox = panel.querySelector('[data-payee-similar]');
        var confirmRow = panel.querySelector('[data-payee-confirm]');
        var confirmBox = panel.querySelector('#payee_new_confirm');
        var errorBox = panel.querySelector('.spd-payee-new__error');
        var saveBtn = panel.querySelector('[data-payee-save]');
        var moreBtn = panel.querySelector('[data-payee-more]');
        var matches = [];
        var beforeText = '';

        function showError(text) { errorBox.textContent = text || ''; errorBox.hidden = !text; }

        function showSimilar(list) {
            matches = list || [];
            Similar.render(similarBox, matches, {
                onUse: function (m) {
                    closePanel();
                    select({ id: m.id, name: m.name, type: m.type, phones: m.phones }, 'Using the existing payee ' + m.name + '.');
                    input.focus();
                }
            });
            confirmRow.hidden = !matches.length;
            if (!matches.length) confirmBox.checked = false;
            saveBtn.lastChild.textContent = matches.length ? ' Create anyway' : ' Save payee';
            saveBtn.disabled = matches.length > 0 && !confirmBox.checked;
        }
        confirmBox.addEventListener('change', function () { saveBtn.disabled = matches.length > 0 && !confirmBox.checked; });

        var watcher = Similar.watch(similarUrl, nameInput, phones, showSimilar);

        function openPanel(name) {
            request++;
            closeMenu();
            clearSelection();
            beforeText = input.value;
            panel.hidden = false;
            root.classList.add('is-creating');
            // The transaction's own Save/Cancel would cover the panel's buttons and save a half-done form.
            if (form) form.classList.add('spd-payee-creating');
            input.readOnly = true;
            nameInput.value = name || '';
            showError('');
            setStatus('');
            watcher.reset();
            watcher.check();
            (name ? phones[0] : nameInput).focus();
            setTimeout(function () { panel.querySelector('.spd-payee-new__actions').scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }, 50);
        }

        function closePanel() {
            if (panel.hidden) return;
            panel.hidden = true;
            root.classList.remove('is-creating');
            if (form) form.classList.remove('spd-payee-creating');
            input.readOnly = false;
            [nameInput].concat(phones).forEach(function (el) { el.value = ''; });
            typeInput.value = 'INDIVIDUAL';
            panel.querySelectorAll('[data-extra-phone]').forEach(function (el) { el.hidden = true; });
            moreBtn.hidden = false;
            showSimilar([]);
            showError('');
        }

        moreBtn.addEventListener('click', function () {
            var next = panel.querySelector('[data-extra-phone][hidden]');
            if (next) { next.hidden = false; next.querySelector('input').focus(); }
            if (!panel.querySelector('[data-extra-phone][hidden]')) moreBtn.hidden = true;
        });

        panel.querySelector('[data-payee-cancel]').addEventListener('click', function () {
            closePanel();
            input.value = beforeText;
            input.focus();
        });

        panel.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); panel.querySelector('[data-payee-cancel]').click(); }
            if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') { e.preventDefault(); if (!saveBtn.disabled) saveBtn.click(); }
        });

        saveBtn.addEventListener('click', function () {
            var name = nameInput.value.trim();
            if (!name) { showError('Enter the payee\'s name.'); nameInput.focus(); return; }
            showError('');
            saveBtn.disabled = true;
            $.ajax({
                type: 'POST',
                url: storeUrl,
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                data: {
                    name: name,
                    type: typeInput.value,
                    phone_number: phones[0].value.trim(),
                    phone_number_2: phones[1].value.trim(),
                    phone_number_3: phones[2].value.trim(),
                    confirm_similar: confirmBox.checked ? 1 : 0
                }
            }).done(function (response) {
                var payee = response.inserted_payee;
                closePanel();
                select(payee, 'New payee ' + payee.name + ' created and selected.');
                input.focus();
            }).fail(function (xhr) {
                var body = xhr.responseJSON || {};
                saveBtn.disabled = false;
                if (xhr.status === 409 && body.similar) {
                    showSimilar(body.similar);
                    showError(body.message);
                } else if (body.errors) {
                    showError(Object.values(body.errors)[0][0]);
                } else {
                    showError(body.error || body.message || 'The payee could not be saved. Try again.');
                }
            });
        });
    }

    $(function () {
        document.querySelectorAll('[data-spd-payee]').forEach(function (root) { new Picker(root); });
    });

    window.SpdPayeeSimilar = Similar;
})(jQuery);
