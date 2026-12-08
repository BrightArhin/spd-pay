@extends('verify.layout')

@section('title', 'Advice ' . $code)

@section('content')
    @if(!$advice)
        <section class="vf-card vf-card--narrow">
            <div class="vf-status vf-status--bad">
                <strong>No bank advice or receipt has this code</strong>
                <span>We couldn't find <b>{{ $code }}</b>. Check you typed it exactly as printed. If it still isn't found, do not rely on the document and contact the SPD Cash Office.</span>
            </div>
            <a class="vf-link" href="{{ route('advice.verify') }}">Check another code</a>
        </section>
    @else
        <section class="vf-card">
            @if($approved)
                <div class="vf-status vf-status--good">
                    <strong>Genuine bank advice from the Seed Production Division</strong>
                    <span>Compare every line below with the letter you received. If anything is different, do not act on it.</span>
                </div>
            @else
                <div class="vf-status vf-status--warn">
                    <strong>This advice has not been fully approved</strong>
                    <span>It is missing a required signature. Do not act on it.</span>
                </div>
            @endif

            <dl class="vf-facts">
                <div><dt>Reference</dt><dd>{{ $advice->reference }}</dd></div>
                <div><dt>Verification code</dt><dd class="vf-mono">{{ $code }}</dd></div>
                <div><dt>Advice date</dt><dd>{{ \Illuminate\Support\Carbon::parse($advice->advice_date ?? $advice->created_at)->format('j F Y') }}</dd></div>
                <div><dt>Bank</dt><dd>{{ optional($advice->bank)->name }} · {{ optional($advice->branch)->name }}</dd></div>
                <div><dt>Account number</dt><dd class="vf-mono">{{ optional($advice->bank_account)->account_number }}</dd></div>
                <div><dt>Cheques</dt><dd>{{ $summary['count'] }}@if($summary['first']) ({{ $summary['first'] }}@if($summary['last'] !== $summary['first']) to {{ $summary['last'] }}@endif)@endif</dd></div>
                <div class="vf-facts__total"><dt>Total</dt><dd>GH¢ {{ number_format($summary['total'] / 100, 2) }}<small>{{ \App\Services\AdviceDocument::amountInWords($summary['total']) }}</small></dd></div>
            </dl>

            <div class="vf-table-wrap">
                <table class="vf-table">
                    <thead><tr><th>Cheque no.</th><th>Payee</th><th>Cheque date</th><th class="num">Amount (GH¢)</th></tr></thead>
                    <tbody>
                    @foreach($records as $record)
                        <tr>
                            <td class="vf-mono">{{ $record->cheque_no }}</td>
                            <td>{{ strtoupper($record->payee_name) }}</td>
                            <td>{{ $record->date ? \Illuminate\Support\Carbon::parse($record->date)->format('d M Y') : '' }}</td>
                            <td class="num">{{ number_format($record->pesewas / 100, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="vf-signers">
                @foreach([['Prepared by', $cashier], ['Certified by', $finance]] as [$label, $s])
                    <div>
                        <span>{{ $label }}</span>
                        @if($s['signed'])
                            <strong>{{ $s['name'] ?: 'Signed' }}</strong>
                            <small>{{ str_replace("\n", ' ', $s['title']) }}@if($s['at']) · signed {{ $s['at'] }}@endif</small>
                        @else
                            <strong class="vf-missing">Not signed</strong>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($advice->sends->count())
                <p class="vf-sent">Emailed to the bank by SPD on
                    {{ $advice->sends->sortBy('id')->map(function ($s) { return $s->created_at->format('j F Y \a\t H:i'); })->implode(', and again on ') }}.</p>
            @endif
        </section>

        @if($advice->sends->count())
            <section class="vf-card">
                <h2>Check the file you received</h2>
                <p class="vf-lead">Upload the PDF attached to SPD's email. We'll tell you whether it is exactly the file we sent, with nothing changed.</p>
                @if(!empty($fileCheck))
                    <div class="vf-status {{ $fileCheck['ok'] ? 'vf-status--good' : 'vf-status--bad' }}" role="status">
                        <strong>{{ $fileCheck['ok'] ? 'File confirmed' : 'File does not match' }}</strong>
                        <span>{{ $fileCheck['text'] }}</span>
                    </div>
                @endif
                <form method="POST" action="{{ route('advice.verify.file', $code) }}" enctype="multipart/form-data" class="vf-form vf-form--file" data-loader="button">
                    @csrf
                    <input type="file" name="file" accept="application/pdf" required aria-label="PDF file">
                    @error('file')<p class="vf-error" role="alert">{{ $message }}</p>@enderror
                    <button type="submit">Check file</button>
                </form>
            </section>
        @endif

        <a class="vf-link" href="{{ route('advice.verify') }}">Check another code</a>
    @endif
@endsection
