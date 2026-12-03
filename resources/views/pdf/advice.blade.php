<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank advice {{ $advice->reference }}</title>
    <style>
        @page { margin: 34px 40px 58px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: top; }
        .logo { width: 70px; }
        .label { font-family: "Times New Roman", serif; font-style: italic; font-size: 9px; }
        .org { margin: 18px 0 2px; font-family: "Times New Roman", serif; font-size: 17px; white-space: nowrap; font-weight: bold; color: #4a2c0a; text-align: center; letter-spacing: .5px; }
        .parent { margin: 0; font-family: "Times New Roman", serif; font-size: 15px; font-weight: bold; color: #4a2c0a; text-align: center; }
        .address p { margin: 0 0 2px; font-family: "Times New Roman", serif; font-size: 10.5px; }
        .rule { margin: 10px 0 14px; border-top: 1.5px solid #6b4a1e; border-bottom: .5px solid #6b4a1e; height: 2px; }
        .to p { margin: 0 0 2px; font-weight: bold; }
        .intro { margin: 14px 0 12px; font-weight: bold; line-height: 1.5; }
        .cheques th { padding: 6px 7px; border: 1px solid #555; background: #f1ede2; font-size: 9.5px; text-align: left; }
        .cheques td { padding: 5px 7px; border: 1px solid #777; }
        .cheques .num { text-align: right; white-space: nowrap; }
        .cheques tfoot td { font-weight: bold; background: #f7f5ee; }
        .check { margin-top: 10px; padding: 8px 10px; border: 1px solid #c9b98f; background: #fbf8ef; line-height: 1.55; }
        .sign { margin-top: 26px; }
        .sign td { width: 50%; vertical-align: top; font-weight: bold; }
        .sign .title { margin-bottom: 8px; }
        .sign img { height: 52px; }
        .sign .blank { height: 52px; border-bottom: 1px dotted #111; width: 190px; }
        .sign .when { font-weight: normal; font-size: 8.5px; color: #555; }
        .verify { margin-top: 24px; border: 1.5px solid #1a683d; page-break-inside: avoid; }
        .verify td { vertical-align: middle; padding: 8px 10px; }
        .verify .qr { width: 96px; }
        .verify .qr img { width: 92px; height: 92px; }
        .verify h3 { margin: 0 0 4px; font-size: 11.5px; color: #1a683d; }
        .verify p { margin: 0 0 3px; line-height: 1.45; }
        .code { font-family: "Courier New", monospace; font-size: 15px; font-weight: bold; letter-spacing: 2px; color: #111; }
        .draft { margin-bottom: 10px; padding: 6px 10px; border: 1.5px solid #b3261e; color: #b3261e; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
    @unless($approved)
        <p class="draft">DRAFT: NOT YET APPROVED. THE BANK MUST NOT ACT ON THIS COPY.</p>
    @endunless

    <table class="head">
        <tr>
            <td style="width: 27%">
                @if($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
                <span class="label">IN YOUR REPLY</span><br>
                <span class="label">PLEASE QUOTE:</span> <b>{{ $advice->reference }}</b>
            </td>
            <td style="width: 46%">
                <p class="org">SEED PRODUCTION DIVISION</p>
                <p class="parent">(COCOBOD)</p>
            </td>
            <td style="width: 27%" class="address">
                <p>P.O.Box 3197</p>
                <p>Accra - Ghana</p>
                <p>Tel: 233-302-661236</p>
                <p>Fax: 233-32-668698</p>
                <p>Email: info.spd@cocobod.gh</p>
                <p style="margin-top: 6px"><span class="label">DATE</span> <b>{{ \Illuminate\Support\Carbon::parse($advice->advice_date ?? $advice->created_at)->isoFormat('DD-MMMM-YYYY') }}</b></p>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <div class="to">
        <p>THE BANK MANAGER</p>
        <p>{{ strtoupper(optional($advice->bank)->name) }}</p>
        <p>{{ strtoupper(optional($advice->branch)->name) }}</p>
    </div>

    <p class="intro">
        WE ADVISE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR<br>
        ACCOUNT NO. {{ optional($advice->bank_account)->account_number }} TO THE PAYEES LISTED BELOW
    </p>

    <table class="cheques">
        <thead>
        <tr><th style="width: 16%">DATE</th><th>PAYEES</th><th style="width: 18%">CHEQUE No.</th><th style="width: 20%" class="num">AMOUNT (GH¢)</th></tr>
        </thead>
        <tbody>
        @foreach($records as $record)
            <tr>
                <td>{{ $record->date ? \Illuminate\Support\Carbon::parse($record->date)->format('d-M-Y') : '' }}</td>
                <td>{{ strtoupper($record->payee_name) }}</td>
                <td>{{ $record->cheque_no }}</td>
                <td class="num">{{ number_format($record->pesewas / 100, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="3">TOTAL ({{ $summary['count'] }} {{ $summary['count'] === 1 ? 'CHEQUE' : 'CHEQUES' }})</td>
            <td class="num">{{ number_format($summary['total'] / 100, 2) }}</td>
        </tr>
        </tfoot>
    </table>

    <div class="check">
        <b>Amount in words:</b> {{ $words }}.<br>
        <b>Number of cheques:</b> {{ $summary['count'] }}
        @if($summary['first'])
            &nbsp;·&nbsp; <b>Cheque numbers:</b> {{ $summary['first'] }}@if($summary['last'] !== $summary['first']) to {{ $summary['last'] }}@endif
        @endif
    </div>

    <table class="sign">
        <tr>
            <td>
                <div class="title">CERTIFIED BY</div>
                @if($finance['image'])<img src="{{ $finance['image'] }}" alt="">@else<div class="blank"></div>@endif
                <div>{{ $finance['name'] }}</div>
                <div>{!! nl2br(e($finance['title'])) !!}</div>
                @if($finance['at'])<div class="when">Signed in SPD PAY on {{ $finance['at'] }}</div>@endif
            </td>
            <td>
                <div class="title">PREPARED BY</div>
                @if($cashier['image'])<img src="{{ $cashier['image'] }}" alt="">@else<div class="blank"></div>@endif
                <div>{{ $cashier['name'] }}</div>
                <div>{{ $cashier['title'] }}</div>
                @if($cashier['at'])<div class="when">Signed in SPD PAY on {{ $cashier['at'] }}</div>@endif
            </td>
        </tr>
    </table>

    <table class="verify">
        <tr>
            <td class="qr"><img src="{{ $qr }}" alt="Verification QR code"></td>
            <td>
                <h3>CHECK THAT THIS ADVICE IS GENUINE</h3>
                <p>Scan the code with a phone camera, or go to <b>{{ $verifyHome }}</b> and enter:</p>
                <p class="code">{{ $code }}</p>
                <p>The page shows the official cheque list, total and signatories held by SPD. Do not act on this advice if anything differs, and call the SPD Cash Office.</p>
            </td>
        </tr>
    </table>
</body>
</html>
