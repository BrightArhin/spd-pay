{{--
    One "Filters" button for the transactions table (added by js/spd-dt-filters.js), opening this panel.
    Filters are sent as filter[...] with every table request (see App\Support\TransactionFilters).
--}}
@php $o = $filterOptions; @endphp
<div class="spd-dtf" id="tx_filters" data-spd-dt-filters="#transactionsTable" hidden>
    <div class="spd-dtf__panel" id="tx_filters_panel" role="region" aria-label="Filter transactions" hidden>
        <fieldset class="spd-dtf__status">
            <legend>Status</legend>
            <div class="spd-dtf__chips">
                @foreach($o['statuses'] as $value => $label)
                    <label class="spd-dtf__chip">
                        <input type="checkbox" name="status" value="{{ $value }}" data-label="{{ $label }}">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="spd-dtf__grid">
            <label class="spd-dtf__field">
                <span>Bank</span>
                <select name="bank_id" class="form-control" data-label="Bank">
                    <option value="">Any bank</option>
                    @foreach($o['banks'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Bank account</span>
                <select name="bank_account_id" class="form-control" data-label="Account">
                    <option value="">Any account</option>
                    @foreach($o['accounts'] as $account)
                        <option value="{{ $account->id }}" data-parent="{{ $account->bank_id }}">{{ $account->account_number }} · {{ $account->bank }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Account type</span>
                <select name="account_type_id" class="form-control" data-label="Type">
                    <option value="">Any type</option>
                    @foreach($o['accountTypes'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Sub-category</span>
                <select name="account_sub_id" class="form-control" data-label="Sub-category">
                    <option value="">Any sub-category</option>
                    @foreach($o['accountSubs'] as $sub)
                        <option value="{{ $sub->id }}" data-parent="{{ $sub->account_type_id }}">{{ $sub->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Payee type</span>
                <select name="payee_type" class="form-control" data-label="Payee">
                    <option value="">Any payee</option>
                    @foreach($o['payeeTypes'] as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Payment</span>
                <select name="payment" class="form-control" data-label="Payment">
                    <option value="">Cheque or online</option>
                    @foreach($o['payment'] as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Estate</span>
                <select name="estate" class="form-control" data-label="Estate">
                    <option value="">All payments</option>
                    @foreach($o['estate'] as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-dtf__field">
                <span>Recorded by</span>
                <select name="user_id" class="form-control" data-label="Recorded by">
                    <option value="">Anyone</option>
                    @foreach($o['users'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>

            <div class="spd-dtf__field spd-dtf__range" data-label="Cheque date">
                <span>Cheque date</span>
                <div><input type="date" name="cheque_from" class="form-control" aria-label="Cheque date from"><i aria-hidden="true">–</i><input type="date" name="cheque_to" class="form-control" aria-label="Cheque date to"></div>
            </div>
            <div class="spd-dtf__field spd-dtf__range" data-label="Voucher received">
                <span>Voucher received</span>
                <div><input type="date" name="voucher_from" class="form-control" aria-label="Voucher received from"><i aria-hidden="true">–</i><input type="date" name="voucher_to" class="form-control" aria-label="Voucher received to"></div>
            </div>
            <div class="spd-dtf__field spd-dtf__range" data-label="Recorded">
                <span>Recorded on</span>
                <div><input type="date" name="recorded_from" class="form-control" aria-label="Recorded from"><i aria-hidden="true">–</i><input type="date" name="recorded_to" class="form-control" aria-label="Recorded to"></div>
            </div>
            <div class="spd-dtf__field spd-dtf__range" data-label="Amount" data-money>
                <span>Amount (GH¢)</span>
                <div><input type="number" name="amount_min" class="form-control" min="0" step="0.01" placeholder="Min" aria-label="Minimum amount"><i aria-hidden="true">–</i><input type="number" name="amount_max" class="form-control" min="0" step="0.01" placeholder="Max" aria-label="Maximum amount"></div>
            </div>
        </div>

        <footer class="spd-dtf__foot">
            <span class="spd-dtf__count" aria-live="polite"></span>
            <button type="button" class="btn btn-link" data-dtf-clear>Clear all</button>
            <button type="button" class="btn btn-primary" data-dtf-close>Done</button>
        </footer>
    </div>

    <p class="spd-dtf__summary" hidden>
        <i class="material-icons" aria-hidden="true">filter_alt</i>
        <span data-dtf-summary></span>
        <a href="#" data-dtf-clear>Clear filters</a>
    </p>
</div>

@push('scripts')
    <script src="{{ asset('js/spd-dt-filters.js') }}?v={{ @filemtime(public_path('js/spd-dt-filters.js')) }}"></script>
@endpush
