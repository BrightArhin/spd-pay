@extends('layouts.app')

@php
    $statusLabels = [
        'PENDING' => ['Pending', 'gold'], 'BANK_DETAILS_ADDED' => ['Details added', 'neutral'],
        'READY_FOR_ADVICE' => ['Ready for advice', 'neutral'], 'ADVICE_GENERATED' => ['Advice generated', 'neutral'],
        'AWAITING' => ['Awaiting', 'gold'], 'ADVICE_SENT' => ['Advice sent', 'green'],
        'COMPLETED' => ['Completed', 'green'], 'CANCELLED' => ['Cancelled', 'red'],
    ];
    [$statusText, $statusTone] = $statusLabels[$transaction->status] ?? [ucwords(strtolower(str_replace('_', ' ', $transaction->status))), 'neutral'];
    $fmtDate = function ($value) {
        return $value ? \Illuminate\Support\Carbon::parse($value)->isoFormat('DD MMM YYYY') : null;
    };
    $details = array_filter([
        'Voucher received' => $fmtDate($transaction->v_date),
        'Cheque date' => $fmtDate($transaction->date),
        'Account type' => optional($transaction->account_type)->name,
        'Account sub' => optional($transaction->account_sub)->name,
        'Recorded by' => optional($transaction->user)->name,
        'Recorded on' => $fmtDate($transaction->created_at),
    ]);
@endphp

@section('content')
    <div class="spd-page spd-txn">
        <a href="{{ route('admin.transactions.pending') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Pending transactions
        </a>

        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>Allocate bank account</h1>
                <p>Choose the account this payment will be made from. It then moves to the front desk for completion.</p>
            </div>
        </header>

        <div class="spd-txn__grid">
            <section class="spd-txn__summary" aria-label="Transaction">
                <div class="spd-txn__top">
                    <span class="spd-pill spd-pill--{{ $statusTone }}">{{ $statusText }}</span>
                    @if($transaction->transcode)
                        <span class="spd-txn__code">{{ $transaction->transcode }}</span>
                    @endif
                </div>

                <div class="spd-txn__amount"><span>GH¢</span>{{ number_format($transaction->amount, 2) }}</div>
                <div class="spd-txn__payee">
                    <i class="material-icons" aria-hidden="true">person</i>
                    {{ $transaction->payee ? $transaction->payee->name : 'Payee not allocated' }}
                </div>
                @if($transaction->narration)
                    <p class="spd-txn__narration">{{ $transaction->narration }}</p>
                @endif

                <dl class="spd-txn__details">
                    @foreach($details as $label => $value)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="spd-txn__form" aria-labelledby="allocate-title">
                <h2 id="allocate-title">Bank details</h2>

                <form method="POST" action="save_cashier_info">
                    @csrf
                    <input type="hidden" name="id" value="{{ $transaction->id }}">

                    <div class="spd-form-field">
                        {!! Form::label('bank_id', 'Bank') !!}
                        {!! Form::select('bank_id', $banks, '', ['class' => 'form-control', 'placeholder' => 'Select a bank', 'required']) !!}
                    </div>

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

                    <label class="spd-switch" for="is_online">
                        <input type="checkbox" name="is_online" id="is_online">
                        <span class="spd-switch__track" aria-hidden="true"></span>
                        <span class="spd-switch__text">
                            <strong>Online payment</strong>
                            <small>Bank transfer instead of cheque</small>
                        </span>
                    </label>

                    <div class="spd-form-actions">
                        <a href="{{ route('admin.transactions.pending') }}" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="material-icons" aria-hidden="true">check</i> Save bank details
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('#bank_id').change(function(){
                $('#branch_id').html('<option value="">Select a bank first</option>').prop('disabled', true)
                $('#bank_code').html('<option value="">Select a branch first</option>').prop('disabled', true)
                const bank_id = $('#bank_id').val()
                if (!bank_id) return
                $.ajax({
                    type: "POST",
                    url: '/admin/getBankBranches',
                    data: {bank_id},
                    success: (response) => {
                        if(response.hasOwnProperty('success')){
                            $('#branch_id').html('').prop('disabled', false).append($('<option>', {
                                value: "",
                                text: "Select a branch"
                            }))
                            const {branches} = response.success
                           // branches.forEach(branch => {
                               // $('#branch_id').append($('<option>', {
                                 //   value: branch.id,
                               //     text: branch.name
                             //   }))
                           // })

                        branches.forEach(branch => {
                                if(!branch.name.toLowerCase().includes('CALL'.toLowerCase())){
                                    $('#branch_id').append($('<option>', {
                                        value: branch.id,
                                        text: branch.name
                                    }))
                                }

                            })
                        }

                    }
                })
            })


            $('#branch_id').change(() => {
                $('#bank_code').html('<option value="">Select a branch first</option>').prop('disabled', true)
                let branch_id = $('#branch_id').val()
                if (!branch_id) return

                $.ajax({
                    type: "POST",
                    url: '/admin/getBankAccounts',
                    data: {branch_id, bank_id: $('#bank_id').val()},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#bank_code').html('').prop('disabled', false).append($('<option>', {
                                value: "",
                                text: "Select an account"
                            }))

                            const {bank_accounts} = response.success

                            bank_accounts.forEach(account => {
                                $('#bank_code').append($('<option>', {
                                    value: account.id,
                                    text: account.account_number
                                }))
                            })
                        }

                    }
                })
            })


        })
    </script>

@endpush
