@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Pending transactions', 'subtitle' => 'Newly recorded transactions waiting for the Chief Cashier.'])
        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card" data-spd-list>
            <div class="spd-table-toolbar spd-table-toolbar--search">
                @include('layouts.list_search', ['placeholder' => 'Search payee, amount, narration…'])
                <button type="button" class="btn btn-success" id="allocate_all" style="display:none">
                    <i class="material-icons" aria-hidden="true">account_balance</i>
                    Allocate selected <span class="spd-count" id="allocate_count">0</span>
                </button>
            </div>
            <div id="pending_list" data-spd-list-body data-spd-refresh="pending-list">
                @if($transactions->count())
                    <table class="table spd-queue-table">
                        <thead>
                        <tr>
                            <th><input type="checkbox" id="select_page" aria-label="Select every transaction on this page"></th>
                            <th>Date</th>
                            <th>Payee</th>
                            <th>Amount</th>
                            <th>Narration</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($transactions as $transaction)
                            @php $payeeName = $transaction->payee ? strtoupper($transaction->payee->name) : 'Payee Not Allocated'; @endphp
                            <tr>
                                <td><input type="checkbox" class="multi" id="{{ $transaction->id }}" value="{{ $transaction->id }}"
                                           data-amount="{{ $transaction->amount }}" data-payee="{{ $payeeName }}"
                                           aria-label="Select {{ $payeeName }}"></td>
                                <td>{{ \Carbon\Carbon::parse($transaction->created_at)->isoFormat('MMMM, DD YYYY') }}</td>
                                <td style="font-weight:bold;">{{ $payeeName }}</td>
                                <td>GH¢ {{ number_format($transaction->amount, 2) }}</td>
                                <td>{{ $transaction->narration }}</td>
                                <td><a href="{{ route('admin.transactions.transDetails', ['id' => $transaction->id]) }}" class="link"><button class="btn btn-info">View</button></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @elseif($term !== '')
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">search_off</i>No pending transactions match “{{ $term }}”.</p>
                @else
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No transactions are waiting for you.</p>
                @endif
                {{ $transactions->links('layouts.pagination') }}
            </div>
        </section>
    </div>

    <div class="modal fade spd-modal" id="bank_modal" tabindex="-1" role="dialog" aria-labelledby="bank_modal_title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('approve_all') }}" id="all_form">
                    @csrf
                    <div class="modal-header">
                        <span class="spd-modal__icon" aria-hidden="true"><i class="material-icons">account_balance</i></span>
                        <div class="spd-modal__titles">
                            <h5 class="modal-title" id="bank_modal_title">Allocate bank account</h5>
                            <p class="spd-modal__sub">Applied to every selected transaction.</p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <i class="material-icons" aria-hidden="true">close</i>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="spd-alloc-summary">
                            <div>
                                <span class="spd-alloc-summary__label">Selected</span>
                                <strong id="alloc_count">0 transactions</strong>
                            </div>
                            <div class="spd-alloc-summary__total">
                                <span class="spd-alloc-summary__label">Total</span>
                                <strong id="alloc_total">GH¢ 0.00</strong>
                            </div>
                        </div>
                        <ul class="spd-alloc-list" id="alloc_list"></ul>

                        <div class="spd-form-field">
                            {!! Form::label('bank_id', 'Bank') !!}
                            {!! Form::select('bank_id', $banks, '', ['class' => 'form-control', 'placeholder' => 'Select a bank', 'required']) !!}
                        </div>
                        <div class="spd-form-row">
                            <div class="spd-form-field">
                                {!! Form::label('branch_id', 'Branch') !!}
                                <select name="branch_id" id="branch_id" class="form-control" required disabled>
                                    <option value="">Select a bank first</option>
                                </select>
                            </div>
                            <div class="spd-form-field">
                                {!! Form::label('bank_code', 'Bank account') !!}
                                <select name="bank_account_id" id="bank_code" class="form-control" required disabled>
                                    <option value="">Select a branch first</option>
                                </select>
                            </div>
                        </div>

                        <label class="spd-switch" for="is_online">
                            <input type="checkbox" name="is_online" id="is_online">
                            <span class="spd-switch__track" aria-hidden="true"></span>
                            <span class="spd-switch__text">
                                <strong>Online payment</strong>
                                <small>Bank transfer instead of cheque</small>
                            </span>
                        </label>

                        <p class="spd-modal__error" id="alloc_error" role="alert" hidden></p>
                    </div>

                    <div class="modal-footer spd-form-actions">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="alloc_submit">
                            <i class="material-icons" aria-hidden="true">check</i> <span>Allocate</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        $(function () {
            $.ajaxSetup({
                headers: {'X-CSRF-TOKEN': $('#all_form input[name="_token"]').val()}
            })

            const money = n => 'GH¢ ' + Number(n).toLocaleString('en-GH', {minimumFractionDigits: 2, maximumFractionDigits: 2})
            const selected = () => $('.multi:checked').toArray()

            function refreshSelection() {
                const count = selected().length
                const boxes = $('.multi')
                $('#allocate_count').text(count)
                $('#allocate_all').toggle(count > 0)
                $('#select_page').prop('checked', boxes.length > 0 && count === boxes.length).prop('indeterminate', count > 0 && count < boxes.length)
            }

            function fillSummary() {
                const rows = selected()
                const total = rows.reduce((sum, box) => sum + parseFloat(box.dataset.amount || 0), 0)
                $('#alloc_count').text(rows.length + (rows.length === 1 ? ' transaction' : ' transactions'))
                $('#alloc_total').text(money(total))
                $('#alloc_list').empty().append(rows.map(box =>
                    $('<li>').append(
                        $('<span>').text(box.dataset.payee).attr('title', box.dataset.payee),
                        $('<b>').text(money(box.dataset.amount))
                    )
                ))
            }

            function resetSelect($select, text) {
                $select.empty().append($('<option>', {value: '', text})).prop('disabled', true)
            }

            function showError(message) {
                $('#alloc_error').text(message).prop('hidden', !message)
            }

            // Delegated, so selection keeps working after the list is re-rendered (search, paging).
            $(document).on('change', '.multi', refreshSelection)
            $(document).on('change', '#select_page', function () { $('.multi').prop('checked', this.checked); refreshSelection() })
            document.addEventListener('spd:list-updated', refreshSelection)
            refreshSelection()

            $('#allocate_all').on('click', () => {
                $('#all_form').trigger('reset')
                resetSelect($('#branch_id'), 'Select a bank first')
                resetSelect($('#bank_code'), 'Select a branch first')
                showError('')
                fillSummary()
                $('#bank_modal').modal('show')
            })

            $('#bank_id').on('change', function () {
                const bank_id = $(this).val()
                resetSelect($('#branch_id'), bank_id ? 'Loading branches…' : 'Select a bank first')
                resetSelect($('#bank_code'), 'Select a branch first')
                if (!bank_id) return

                $.post('/admin/getBankBranches', {bank_id}, response => {
                    const branches = (response.success && response.success.branches || [])
                        .filter(branch => !branch.name.toLowerCase().includes('call'))
                    $('#branch_id').empty()
                        .append($('<option>', {value: '', text: branches.length ? 'Select a branch' : 'No branches for this bank'}))
                        .append(branches.map(branch => $('<option>', {value: branch.id, text: branch.name})))
                        .prop('disabled', branches.length === 0)
                })
            })

            $('#branch_id').on('change', function () {
                const branch_id = $(this).val()
                resetSelect($('#bank_code'), branch_id ? 'Loading accounts…' : 'Select a branch first')
                if (!branch_id) return

                $.post('/admin/getBankAccounts', {branch_id}, response => {
                    const bank_id = String($('#bank_id').val())
                    const accounts = (response.success && response.success.bank_accounts || [])
                        .filter(account => String(account.bank_id) === bank_id)
                    $('#bank_code').empty()
                        .append($('<option>', {value: '', text: accounts.length ? 'Select an account' : 'No accounts at this branch'}))
                        .append(accounts.map(account => $('<option>', {value: account.id, text: account.account_number})))
                        .prop('disabled', accounts.length === 0)
                })
            })

            $('#all_form').on('submit', function (event) {
                event.preventDefault()
                const $submit = $('#alloc_submit')
                showError('')
                $submit.prop('disabled', true).find('span').text('Allocating…')

                $.ajax({
                    type: 'POST',
                    url: this.action,
                    data: {
                        trans: selected().map(box => box.value),
                        bank_id: $('#bank_id').val(),
                        branch_id: $('#branch_id').val(),
                        bank_account_id: $('#bank_code').val(),
                        is_online: $('#is_online').is(':checked') ? 'on' : 'off',
                    },
                })
                    .done(() => window.location.reload())
                    .fail(xhr => {
                        const body = xhr.responseJSON || {}
                        const firstError = body.errors ? Object.values(body.errors)[0][0] : null
                        showError(firstError || body.message || 'The transactions could not be allocated. Please try again.')
                        $submit.prop('disabled', false).find('span').text('Allocate')
                    })
            })
        })
    </script>
@endpush
