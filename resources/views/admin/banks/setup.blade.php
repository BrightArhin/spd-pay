@extends('layouts.app')

@php
    $fy = \App\Models\Admin\FinancialYear::latest('id')->value('end');
    $form = function (string $title, string $action, string $method, array $fields, string $submit = 'Save') {
        return json_encode(compact('title', 'action', 'method', 'fields', 'submit'));
    };
    $confirm = function (string $title, string $message, string $action, string $submit = 'Remove') {
        return json_encode(compact('title', 'message', 'action', 'submit') + ['method' => 'DELETE', 'danger' => true]);
    };
    $fieldsFor = [
        'accounts' => function ($i = null) {
            return [
                ['name' => 'account_number', 'label' => 'Account number', 'value' => $i->account_number ?? '', 'required' => true, 'mono' => true, 'inputmode' => 'numeric'],
                ['name' => 'current_cheque_no', 'label' => 'Last cheque number used', 'value' => $i->current_cheque_no ?? '', 'mono' => true, 'inputmode' => 'numeric',
                 'hint' => 'The next cheque continues from here. Leave blank for a new cheque book.'],
            ];
        },
        'contacts' => function ($i = null) {
            return [['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $i->email ?? '', 'required' => true,
                     'hint' => 'Bank advice for this branch is emailed to every contact listed.']];
        },
        'references' => function ($i = null) {
            return [
                ['name' => 'code', 'label' => 'Reference format', 'value' => $i->code ?? '', 'required' => true, 'mono' => true, 'hint' => 'Advice references read format/year/number, e.g. GCB/KSI/2026/14.'],
                ['name' => 'increment', 'label' => 'Last number used', 'type' => 'number', 'value' => $i->increment ?? 0, 'min' => 0],
            ];
        },
        'pvs' => function ($i = null) {
            return [
                ['name' => 'code', 'label' => 'PV format', 'value' => $i->code ?? '', 'required' => true, 'mono' => true],
                ['name' => 'increment', 'label' => 'Last number used', 'type' => 'number', 'value' => $i->increment ?? 0, 'min' => 0],
            ];
        },
    ];
    $panels = [
        'accounts' => ['Accounts', 'credit_card', 'account', 'No accounts yet.'],
        'contacts' => ['Contacts', 'alternate_email', 'contact', 'No contacts yet. Advice can\'t be emailed to this branch.'],
        'references' => ['Reference formats', 'tag', 'reference format', 'No reference formats yet.'],
        'pvs' => ['PV formats', 'receipt', 'PV format', 'No PV formats yet.'],
    ];
    $data = ['accounts' => $accounts, 'contacts' => $contacts, 'references' => $references, 'pvs' => $pvs];
    $accountTotal = $accounts->flatten()->count();
@endphp

@section('content')
    <div class="spd-page spd-bank-setup">
        <a href="{{ route('admin.banks.index') }}" class="spd-back"><i class="material-icons" aria-hidden="true">arrow_back</i> Banks</a>

        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>{{ $bank->name }}</h1>
                <p>
                    {{ $branches->count() }} {{ \Illuminate\Support\Str::plural('branch', $branches->count()) }} ·
                    {{ $accountTotal }} {{ \Illuminate\Support\Str::plural('account', $accountTotal) }} ·
                    {{ $contacts->flatten()->count() }} {{ \Illuminate\Support\Str::plural('contact', $contacts->flatten()->count()) }}
                </p>
            </div>
            <div class="spd-setup-actions">
                <button type="button" class="btn btn-light" data-setup-form="{{ $form('Rename bank', route('admin.banks.update', $bank->id), 'PUT', [['name' => 'name', 'label' => 'Bank name', 'value' => $bank->name, 'required' => true]], 'Rename') }}">
                    <i class="material-icons" aria-hidden="true">edit</i> Rename
                </button>
                @if($accountTotal === 0)
                    <button type="button" class="btn btn-light spd-setup-danger" data-setup-form="{{ $confirm('Delete ' . $bank->name . '?', 'The bank, its branches (unless another bank uses them), contacts and formats will be removed.', route('admin.banks.destroy', $bank->id), 'Delete bank') }}">
                        <i class="material-icons" aria-hidden="true">delete_outline</i> Delete
                    </button>
                @endif
                <button type="button" class="btn btn-primary" data-setup-form="{{ $form('Add a branch', route('admin.banks.branches.store', $bank->id), 'POST', [['name' => 'name', 'label' => 'Branch name', 'required' => true, 'hint' => 'If another bank already has a branch with this name, it is shared, not duplicated.']], 'Add branch') }}">
                    <i class="material-icons" aria-hidden="true">add</i> Add branch
                </button>
            </div>
        </header>

        @include('flash::message')

        @forelse($branches as $branch)
            @php $scope = ['bank' => $bank->id, 'branch' => $branch->id]; @endphp
            <section class="spd-branch" id="branch-{{ $branch->id }}">
                <header class="spd-branch__head">
                    <span class="spd-branch__icon" aria-hidden="true"><i class="material-icons">location_on</i></span>
                    <div class="spd-branch__titles">
                        <h2>{{ $branch->name }}</h2>
                        @if($n = $sharedWith[$branch->id] ?? 0)
                            <p>Branch name also used by {{ $n }} other {{ \Illuminate\Support\Str::plural('bank', $n) }}. Renaming here only affects {{ $bank->name }}.</p>
                        @endif
                    </div>
                    <div class="spd-branch__actions">
                        <button type="button" class="spd-icon-btn" title="Rename branch" aria-label="Rename {{ $branch->name }}"
                                data-setup-form="{{ $form('Rename branch', route('admin.banks.branches.update', $scope), 'PUT', [['name' => 'name', 'label' => 'Branch name', 'value' => $branch->name, 'required' => true]], 'Rename') }}">
                            <i class="material-icons" aria-hidden="true">edit</i>
                        </button>
                        <button type="button" class="spd-icon-btn spd-icon-btn--danger" title="Remove branch" aria-label="Remove {{ $branch->name }}"
                                data-setup-form="{{ $confirm('Remove ' . $branch->name . '?', 'The branch and its contacts are removed from ' . $bank->name . '. Branches with accounts, formats or transactions can\'t be removed.', route('admin.banks.branches.destroy', $scope)) }}">
                            <i class="material-icons" aria-hidden="true">delete_outline</i>
                        </button>
                    </div>
                </header>

                <div class="spd-branch__grid">
                    @foreach($panels as $kind => [$title, $icon, $label, $empty])
                        @php $items = $data[$kind][$branch->id] ?? collect(); @endphp
                        <div class="spd-branch__panel">
                            <div class="spd-branch__panel-head">
                                <h3><i class="material-icons" aria-hidden="true">{{ $icon }}</i>{{ $title }} <span>{{ $items->count() }}</span></h3>
                                <button type="button" class="spd-link-btn"
                                        data-setup-form="{{ $form('Add ' . $label . ' · ' . $branch->name, route('admin.banks.items.store', $scope + ['kind' => $kind]), 'POST', $fieldsFor[$kind]()) }}">
                                    <i class="material-icons" aria-hidden="true">add</i> Add
                                </button>
                            </div>
                            @if($items->isEmpty())
                                <p class="spd-branch__empty">{{ $empty }}</p>
                            @else
                                <ul class="spd-branch__list">
                                    @foreach($items as $item)
                                        @php
                                            $routeArgs = $scope + ['kind' => $kind, 'id' => $item->id];
                                            [$main, $meta, $mono] = [
                                                'accounts' => [$item->account_number, ($item->current_cheque_no ? 'Last cheque ' . $item->current_cheque_no : 'No cheques yet') . (($usage[$item->id] ?? 0) ? ' · ' . $usage[$item->id] . ' ' . \Illuminate\Support\Str::plural('payment', $usage[$item->id]) : ''), true],
                                                'contacts' => [$item->email, null, false],
                                                'references' => [$item->code, $fy ? 'Next ' . $item->code . '/' . $fy . '/' . ($item->increment + 1) : 'Last used ' . (int) $item->increment, true],
                                                'pvs' => [$item->code, 'Last used ' . (int) $item->increment, true],
                                            ][$kind];
                                        @endphp
                                        <li>
                                            <div class="spd-branch__item">
                                                <span class="spd-branch__main {{ $mono ? 'is-mono' : '' }}" title="{{ $main }}">{{ $main }}</span>
                                                @if($meta)<span class="spd-branch__meta" title="{{ $meta }}">{{ $meta }}</span>@endif
                                            </div>
                                            <button type="button" class="spd-icon-btn" title="Edit" aria-label="Edit {{ $main }}"
                                                    data-setup-form="{{ $form('Edit ' . $label, route('admin.banks.items.update', $routeArgs), 'PUT', $fieldsFor[$kind]($item)) }}">
                                                <i class="material-icons" aria-hidden="true">edit</i>
                                            </button>
                                            <button type="button" class="spd-icon-btn spd-icon-btn--danger" title="Remove" aria-label="Remove {{ $main }}"
                                                    data-setup-form="{{ $confirm('Remove ' . $label . '?', $main . ' will be removed from ' . $branch->name . '.', route('admin.banks.items.destroy', $routeArgs)) }}">
                                                <i class="material-icons" aria-hidden="true">delete_outline</i>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <section class="spd-table-card">
                <p class="spd-empty">
                    <i class="material-icons" aria-hidden="true">location_on</i>
                    No branches yet. Add the first branch, then record its accounts and contacts.
                </p>
            </section>
        @endforelse
    </div>

    <div class="modal fade spd-modal" id="setup_modal" tabindex="-1" role="dialog" aria-labelledby="setup_modal_title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="setup_form" novalidate>
                    <div class="modal-header">
                        <span class="spd-modal__icon" aria-hidden="true"><i class="material-icons">account_balance</i></span>
                        <div class="spd-modal__titles">
                            <h5 class="modal-title" id="setup_modal_title"></h5>
                            <p class="spd-modal__sub">{{ $bank->name }}</p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><i class="material-icons" aria-hidden="true">close</i></button>
                    </div>
                    <div class="modal-body">
                        <p class="spd-modal__error" id="setup_error" role="alert" hidden></p>
                        <p class="spd-setup-message" id="setup_message" hidden></p>
                        <div id="setup_fields"></div>
                    </div>
                    <div class="modal-footer spd-form-actions">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="setup_submit"><i class="material-icons" aria-hidden="true">check</i> <span>Save</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var $modal = $('#setup_modal'), form = document.getElementById('setup_form');
            var fields = document.getElementById('setup_fields'), error = document.getElementById('setup_error');
            var message = document.getElementById('setup_message'), submit = document.getElementById('setup_submit');
            var current = null;
            var token = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '{{ csrf_token() }}';

            function el(tag, attrs, text) {
                var e = document.createElement(tag);
                Object.keys(attrs || {}).forEach(function (k) { if (attrs[k] !== undefined && attrs[k] !== null && attrs[k] !== false) e.setAttribute(k, attrs[k] === true ? '' : attrs[k]); });
                if (text) e.textContent = text;
                return e;
            }

            function open(def) {
                current = def;
                document.getElementById('setup_modal_title').textContent = def.title;
                submit.querySelector('span').textContent = def.submit || 'Save';
                submit.classList.toggle('btn-danger', !!def.danger);
                submit.classList.toggle('btn-primary', !def.danger);
                submit.disabled = false;
                error.hidden = true;
                fields.innerHTML = '';
                message.hidden = !def.message;
                message.textContent = def.message || '';
                (def.fields || []).forEach(function (f, i) {
                    var id = 'setup_f_' + f.name;
                    var wrap = el('div', { 'class': 'spd-form-field' });
                    wrap.appendChild(el('label', { 'for': id }, f.label));
                    var input = el('input', {
                        id: id, name: f.name, type: f.type || 'text', 'class': 'form-control' + (f.mono ? ' is-mono' : ''),
                        required: !!f.required, min: f.min, inputmode: f.inputmode, autocomplete: 'off'
                    });
                    input.value = f.value === undefined || f.value === null ? '' : f.value;
                    wrap.appendChild(input);
                    if (f.hint) wrap.appendChild(el('small', { 'class': 'spd-form-hint' }, f.hint));
                    wrap.appendChild(el('small', { 'class': 'spd-form-error', 'data-error-for': f.name, hidden: true }));
                    fields.appendChild(wrap);
                });
                $modal.modal('show');
            }

            $modal.on('shown.bs.modal', function () {
                var first = fields.querySelector('input');
                if (first) { first.focus(); first.select(); } else { submit.focus(); }
            });

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-setup-form]');
                if (!btn) return;
                e.preventDefault();
                open(JSON.parse(btn.getAttribute('data-setup-form')));
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!current) return;
                var body = new FormData(form);
                body.append('_method', current.method);
                error.hidden = true;
                fields.querySelectorAll('.spd-form-error').forEach(function (n) { n.hidden = true; });
                fields.querySelectorAll('.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });
                submit.disabled = true;

                fetch(current.action, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (data) { return { status: r.status, data: data }; }); })
                    .then(function (res) {
                        if (res.status >= 200 && res.status < 300) {
                            if (res.data.redirect) { window.location.href = res.data.redirect; return; }
                            if (res.data.branch && current.method === 'POST' && /\/branches$/.test(current.action)) {
                                window.location.hash = 'branch-' + res.data.branch;
                            }
                            window.location.reload();
                            return;
                        }
                        submit.disabled = false;
                        if (res.status === 422 && res.data.errors) {
                            Object.keys(res.data.errors).forEach(function (name) {
                                var slot = fields.querySelector('[data-error-for="' + name + '"]');
                                var input = fields.querySelector('[name="' + name + '"]');
                                if (slot) { slot.textContent = res.data.errors[name][0]; slot.hidden = false; }
                                if (input) input.classList.add('is-invalid');
                            });
                            var bad = fields.querySelector('.is-invalid');
                            if (bad) bad.focus();
                            return;
                        }
                        error.textContent = res.data.message || 'Something went wrong. Please try again.';
                        error.hidden = false;
                    })
                    .catch(function () {
                        submit.disabled = false;
                        error.textContent = 'Could not reach the server. Please try again.';
                        error.hidden = false;
                    });
            });
        })();
    </script>
@endpush
