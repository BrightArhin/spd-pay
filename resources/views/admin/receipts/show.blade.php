@extends('layouts.app')

@php
    $receipt->loadMissing(['receipt_code', 'banks', 'branches', 'bank_accounts', 'issuer']);
    $fmtDate = function ($value, $time = false) {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format($time ? 'j M Y, H:i' : 'j M Y') : null;
    };
    $printed = (int) $receipt->print_count;
@endphp

@section('content')
    <div class="spd-page spd-txn">
        <a href="{{ route('admin.receipts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipts
        </a>
        @include('flash::message')

        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>Receipt {{ $receipt->receipt_number }}</h1>
                <p>Money received, as recorded on the official receipt.</p>
            </div>
            <div class="spd-page__actions">
                <a href="{{ route('admin.receipts.edit', $receipt->id) }}" class="btn btn-light spd-page__action" data-spd-modal="Edit receipt">
                    <i class="material-icons" aria-hidden="true">edit</i><span>Edit</span>
                </a>
                <a href="{{ route('admin.receipts.print', $receipt->id) }}" target="_blank" rel="noopener" class="btn btn-primary spd-page__action">
                    <i class="material-icons" aria-hidden="true">print</i><span>Print receipt</span>
                </a>
            </div>
        </header>

        <section class="spd-txn__summary spd-txn__summary--wide" aria-label="Receipt">
            <div class="spd-txn__top">
                <span class="spd-pill spd-pill--green">Received</span>
                <span class="spd-txn__code">
                    @if($printed > 0)
                        Printed {{ $printed }} {{ \Illuminate\Support\Str::plural('time', $printed) }}@if($receipt->last_printed_at), last on {{ $fmtDate($receipt->last_printed_at, true) }}@endif
                    @else
                        Not printed yet
                    @endif
                </span>
            </div>

            <div class="spd-txn__amount"><span>GH¢</span>{{ number_format((float) $receipt->amount, 2) }}</div>
            <div class="spd-txn__payee">
                <i class="material-icons" aria-hidden="true">person</i>
                {{ strtoupper($receipt->payee) }}
            </div>
            @if($receipt->narration)
                <p class="spd-txn__narration">{{ $receipt->narration }}</p>
            @endif

            @include('layouts.details', ['items' => [
                'Receipt number' => $receipt->receipt_number,
                'Receipt date' => $fmtDate($receipt->receipt_date),
                'Receipt code' => $receipt->receipt_code ? trim($receipt->receipt_code->account_code . ' ' . $receipt->receipt_code->name) : null,
                'Paid by' => $receipt->payment_mode === 'CHEQUE' ? 'Cheque' . ($receipt->cheque_no ? ' no. ' . $receipt->cheque_no : '') : 'Cash',
                'Paid into' => collect([optional($receipt->banks)->name, optional($receipt->branches)->name])->filter()->implode(', ') ?: null,
                'Account number' => optional($receipt->bank_accounts)->account_number,
                'Estate department' => (int) $receipt->isEstate === 1 ? 'Yes' : null,
                'Amount in words' => $receipt->amount_in_words,
                'Issued by' => optional($receipt->issuer)->name,
                'Issued on' => $fmtDate($receipt->created_at, true),
            ]])
        </section>
    </div>
@endsection
