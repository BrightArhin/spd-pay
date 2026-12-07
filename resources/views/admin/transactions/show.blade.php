@extends('layouts.app')

@php
    $tones = [
        'PENDING' => 'gold', 'AWAITING' => 'gold', 'ADVICE_SENT' => 'green', 'COMPLETED' => 'green', 'CANCELLED' => 'red',
    ];
    $statusText = \App\Support\TransactionFilters::STATUSES[$transaction->status] ?? ucwords(strtolower(str_replace('_', ' ', $transaction->status)));
    $statusTone = $tones[$transaction->status] ?? 'neutral';
    $online = $transaction->is_online === 'YES';
    $fmtDate = function ($value) {
        return $value ? \Illuminate\Support\Carbon::parse($value)->isoFormat('DD MMM YYYY') : null;
    };
    $details = [
        'Bank' => optional($transaction->bank)->name,
        'Branch' => optional($transaction->branch)->name,
        'Account number' => optional($transaction->bank_account)->account_number,
        'Payment mode' => $transaction->bank_id ? ($online ? 'Online transfer' : 'Cheque') : null,
        ($online ? 'Transfer reference' : 'Cheque number') => $transaction->cheque_no,
        ($online ? 'Payment date' : 'Cheque date') => $fmtDate($transaction->date),
        'PV number' => $transaction->transcode,
        'Account type' => optional($transaction->account_type)->name,
        'Account sub' => optional($transaction->account_sub)->name,
        'Voucher received' => $fmtDate($transaction->v_date),
        'Recorded by' => optional($transaction->user)->name,
        'Recorded on' => $fmtDate($transaction->created_at),
    ];
    if ($cheque_recieval) {
        $details['Cheque collected by'] = $cheque_recieval->recipient_name;
        $details['Collected on'] = $fmtDate($cheque_recieval->date_received);
    }
    $file = $transaction->file_path ? asset('storage/uploads/' . $transaction->file_path) : null;
    $isPdf = $file && strtolower(pathinfo($transaction->file_path, PATHINFO_EXTENSION)) === 'pdf';
@endphp

@section('content')
    <div class="spd-page spd-txn">
        <a href="{{ route('admin.transactions.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Transactions
        </a>
        @include('flash::message')

        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>Transaction details</h1>
                <p>Everything recorded for this payment, from request to collection.</p>
            </div>
        </header>

        <section class="spd-txn__summary spd-txn__summary--wide" aria-label="Transaction">
            <div class="spd-txn__top">
                <span class="spd-pill spd-pill--{{ $statusTone }}">{{ $statusText }}</span>
                @if($transaction->transcode)
                    <span class="spd-txn__code">{{ $transaction->transcode }}</span>
                @endif
            </div>

            <div class="spd-txn__amount"><span>GH¢</span>{{ number_format($transaction->amount, 2) }}</div>
            <div class="spd-txn__payee">
                <i class="material-icons" aria-hidden="true">person</i>
                {{ $transaction->payee ? strtoupper($transaction->payee->name) : 'Payee not allocated' }}
            </div>
            @if($transaction->narration)
                <p class="spd-txn__narration">{{ $transaction->narration }}</p>
            @endif

            @include('layouts.details', ['items' => $details])

            @if($file)
                <div class="spd-attachment">
                    <div class="spd-attachment__head">
                        <span><i class="material-icons" aria-hidden="true">attach_file</i> Attached document</span>
                        <a href="{{ $file }}" target="_blank" rel="noopener">Open in a new tab</a>
                    </div>
                    @if($isPdf)
                        <embed src="{{ $file }}" type="application/pdf" class="spd-attachment__pdf">
                    @else
                        <a href="{{ $file }}" target="_blank" rel="noopener"><img src="{{ $file }}" alt="Attached document" class="spd-attachment__img"></a>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
