@extends('verify.layout')

@section('title', 'Receipt ' . $receipt->receipt_number)

@section('content')
    <section class="vf-card vf-card--narrow">
        <div class="vf-status vf-status--good">
            <strong>Genuine receipt from the Seed Production Division</strong>
            <span>Compare every line below with the printed receipt. If anything is different, the receipt may have been changed. Do not rely on it, and contact the SPD Cash Office.</span>
        </div>

        <dl class="vf-facts">
            <div><dt>Receipt number</dt><dd class="vf-mono">{{ $receipt->receipt_number }}</dd></div>
            <div><dt>Verification code</dt><dd class="vf-mono">{{ $code }}</dd></div>
            <div><dt>Date</dt><dd>{{ \Illuminate\Support\Carbon::parse($receipt->receipt_date ?? $receipt->created_at)->format('j F Y') }}</dd></div>
            <div><dt>Received from</dt><dd>{{ strtoupper($receipt->payee) }}</dd></div>
            @if(trim((string) $receipt->narration) !== '')
                <div><dt>Being payment for</dt><dd>{{ $receipt->narration }}</dd></div>
            @endif
            <div><dt>Paid by</dt><dd>{{ $receipt->payment_mode === 'CHEQUE' ? 'Cheque' . ($receipt->cheque_no ? ' no. ' . $receipt->cheque_no : '') : 'Cash' }}</dd></div>
            @if($receipt->issuer)
                <div><dt>Issued by</dt><dd>{{ $receipt->issuer->name }}</dd></div>
            @endif
            <div class="vf-facts__total"><dt>Amount</dt><dd>GH¢ {{ $amount }}<small>{{ $words }}</small></dd></div>
        </dl>

        @if($receipt->updated_at && $receipt->created_at && $receipt->updated_at->gt($receipt->created_at->copy()->addMinute()))
            <p class="vf-sent">SPD corrected this receipt on {{ $receipt->updated_at->format('j F Y \a\t H:i') }}. Copies printed before then may show different details.</p>
        @endif
    </section>

    <a class="vf-link" href="{{ route('advice.verify') }}">Check another code</a>
@endsection
