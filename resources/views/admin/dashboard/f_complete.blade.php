@extends('layouts.app')

@php
    $online = $transaction->is_online !== 'NO';
    $fmtDate = function ($value) {
        return $value ? \Illuminate\Support\Carbon::parse($value)->isoFormat('DD MMM YYYY') : null;
    };
    $account = $transaction->bank_account;
    $details = array_filter([
        'Bank' => optional($transaction->bank)->name,
        'Branch' => optional($transaction->branch)->name,
        'Account number' => optional($account)->account_number,
        'Payment mode' => $online ? 'Online transfer' : 'Cheque',
        'Voucher received' => $fmtDate($transaction->v_date),
        'Account type' => optional($transaction->account_type)->name,
        'Recorded by' => optional($transaction->user)->name,
        'Recorded on' => $fmtDate($transaction->created_at),
    ]);

    // The last cheque number used on this account, and the one after it (keeping leading zeros: 000123 -> 000124).
    $lastCheque = $online ? null : optional($account)->current_cheque_no;
    $nextCheque = null;
    if ($lastCheque !== null && $lastCheque !== '' && ctype_digit((string) $lastCheque)) {
        $nextCheque = str_pad((string) ((int) $lastCheque + 1), strlen((string) $lastCheque), '0', STR_PAD_LEFT);
    }

    $numberLabel = $online ? 'Transfer reference' : 'Cheque number';
    $dateLabel = $online ? 'Payment date' : 'Cheque date';
    $pvGenerated = old('pv_id') && old('transaction_pv');
@endphp

@section('content')
    <div class="spd-page spd-txn">
        <a href="{{ route('admin.transactions.complete') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Awaiting completion
        </a>

        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>{{ $online ? 'Add payment details' : 'Add cheque details' }}</h1>
                <p>Enter the {{ $online ? 'transfer reference and payment date' : 'cheque number and date' }}, then generate the PV number. The payment is then ready for bank advice.</p>
            </div>
        </header>

        <div class="spd-txn__grid">
            <section class="spd-txn__summary" aria-label="Payment">
                <div class="spd-txn__top">
                    <span class="spd-pill">Bank allocated</span>
                    <span class="spd-txn__code">{{ $online ? 'Online' : 'Cheque' }}</span>
                </div>

                <div class="spd-txn__amount"><span>GH¢</span>{{ number_format($transaction->amount, 2) }}</div>
                <div class="spd-txn__payee">
                    <i class="material-icons" aria-hidden="true">person</i>
                    {{ $transaction->payee ? strtoupper($transaction->payee->name) : 'Payee not allocated' }}
                </div>
                @if($transaction->narration)
                    <p class="spd-txn__narration">{{ $transaction->narration }}</p>
                @endif

                <dl class="spd-txn__details">
                    @foreach($details as $label => $value)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd title="{{ $value }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="spd-txn__form" aria-labelledby="complete-title">
                <h2 id="complete-title">{{ $online ? 'Payment details' : 'Cheque details' }}</h2>

                @if($errors->any())
                    <div class="spd-form-alert" role="alert">
                        <i class="material-icons" aria-hidden="true">error_outline</i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ url('/admin/save_f_complete') }}" id="complete_form">
                    @csrf
                    <input type="hidden" name="id" id="id" value="{{ $transaction->id }}">
                    <input type="hidden" name="bank_account_id" value="{{ $transaction->bank_account_id }}">
                    <input type="hidden" name="pv_id" id="pv_id" value="{{ old('pv_id') }}">
                    <input type="hidden" name="transaction_pv" id="transaction_pv" value="{{ old('transaction_pv') }}">

                    <div class="spd-form-field">
                        <label for="cheque_no">{{ $numberLabel }}</label>
                        <input type="text" name="cheque_no" id="cheque_no" value="{{ old('cheque_no') }}" required autocomplete="off"
                               class="form-control spd-input--mono @error('cheque_no') is-invalid @enderror"
                               placeholder="{{ $online ? 'e.g. FT2634100123' : ($nextCheque ?: 'e.g. 000124') }}">
                        @unless($online)
                            <p class="spd-field-hint">
                                @if($lastCheque !== null && $lastCheque !== '')
                                    Last cheque used on this account: <b>{{ $lastCheque }}</b>
                                    @if($nextCheque)
                                        <button type="button" class="spd-hint-btn" data-fill-cheque="{{ $nextCheque }}" data-no-loader>Use {{ $nextCheque }}</button>
                                    @endif
                                @else
                                    No cheques have been used on this account yet.
                                @endif
                            </p>
                        @endunless
                    </div>

                    <div class="spd-form-field">
                        <label for="date">{{ $dateLabel }}</label>
                        <input type="text" name="date" id="date" value="{{ old('date', now()->toDateString()) }}" required data-spd-date
                               aria-label="{{ $dateLabel }}" class="form-control @error('date') is-invalid @enderror">
                        <p class="spd-field-hint">Use the date written on the {{ $online ? 'transfer' : 'cheque' }}. Bank advice finds payments by this date.</p>
                    </div>

                    <div class="spd-form-field">
                        <label for="pv">PV number</label>
                        @if($pvs->isEmpty())
                            <p class="spd-form-alert spd-form-alert--inline">
                                <i class="material-icons" aria-hidden="true">info</i>
                                <span>No PV formats are set up for {{ optional($transaction->branch)->name ?: 'this branch' }}. Ask the administrator to add one under PV numbers.</span>
                            </p>
                        @else
                            <div class="spd-pv" id="pv_choose" @if($pvGenerated) hidden @endif>
                                <select name="pv" id="pv" class="form-control" aria-label="PV format">
                                    @foreach($pvs as $id => $code)
                                        <option value="{{ $id }}">{{ $code }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline-primary spd-pv__btn" id="generate_pv" data-loader-text="Generating PV number…">
                                    <i class="material-icons" aria-hidden="true">tag</i> Generate PV
                                </button>
                            </div>
                            <div class="spd-pv__result" id="pv_result" @unless($pvGenerated) hidden @endunless>
                                <i class="material-icons" aria-hidden="true">check_circle</i>
                                <span><small>Generated</small><b id="pv_number">{{ old('transaction_pv') }}</b></span>
                                <button type="button" class="spd-hint-btn" id="pv_change" data-no-loader>Change</button>
                            </div>
                            <p class="spd-field-hint spd-field-hint--error" id="pv_error" role="alert" hidden></p>
                        @endif
                    </div>

                    <div class="spd-form-actions">
                        <span class="spd-form-actions__note" id="save_note" @if($pvGenerated) hidden @endif>Generate the PV number to save.</span>
                        <a href="{{ route('admin.transactions.complete') }}" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="save_complete" @unless($pvGenerated) disabled @endunless>
                            <i class="material-icons" aria-hidden="true">check</i> Save
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var token = $('#complete_form input[name="_token"]').val();

            $('[data-fill-cheque]').on('click', function () {
                $('#cheque_no').val(this.getAttribute('data-fill-cheque')).trigger('focus');
            });

            function pvReady(code, id) {
                $('#pv_id').val(id || '');
                $('#transaction_pv').val(code || '');
                $('#pv_number').text(code || '');
                $('#pv_choose').prop('hidden', !!code);
                $('#pv_result').prop('hidden', !code);
                $('#save_complete').prop('disabled', !code);
                $('#save_note').prop('hidden', !!code);
            }

            $('#generate_pv').on('click', function () {
                $('#pv_error').prop('hidden', true).text('');
                $.ajax({
                    type: 'POST',
                    url: '/admin/generatePV',
                    headers: { 'X-CSRF-TOKEN': token },
                    data: {
                        pv: $('#pv option:selected').text(),
                        branch_id: @json($transaction->branch_id),
                        id: $('#id').val()
                    }
                }).done(function (response) {
                    var s = response && response.success;
                    if (s) pvReady(s.transaction_pv, s.pv.id);
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'The PV number could not be generated. Please try again.';
                    $('#pv_error').text(msg).prop('hidden', false);
                });
            });

            $('#pv_change').on('click', function () { pvReady('', ''); $('#pv').trigger('focus'); });
        })();
    </script>
@endpush
