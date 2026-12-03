<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Receipt {{ $number }} · SPDPAY</title>
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-receipt.css') }}?v={{ @filemtime(public_path('css/spd-receipt.css')) }}">
    <style id="page-size">@page { size: 80mm 200mm; margin: 0; }</style>
</head>
<body class="rc">
    <div class="rc-bar" role="toolbar" aria-label="Receipt actions">
        <div class="rc-bar__title">
            <strong>Receipt {{ $number }}</strong>
            @if($justIssued)
                <span class="rc-bar__ok">Saved. The print window opens by itself.</span>
            @else
                <span>Ready to print on the receipt printer.</span>
            @endif
        </div>
        <div class="rc-bar__actions">
            <div class="rc-seg" role="group" aria-label="Paper width">
                <button type="button" data-paper="80" aria-pressed="true">80 mm</button>
                <button type="button" data-paper="58" aria-pressed="false">58 mm</button>
            </div>
            <button type="button" class="rc-btn rc-btn--primary" id="rc-print">Print</button>
            <a class="rc-btn" href="{{ route('admin.receipts.create') }}">New receipt</a>
            <a class="rc-btn" href="{{ route('admin.receipts.index') }}">All receipts</a>
        </div>
    </div>
    <p class="rc-tip">In the print window choose the <b>receipt printer</b>, set <b>Margins</b> to <b>None</b> and switch <b>Headers and footers</b> off.</p>

    <article class="slip" id="slip" aria-label="Receipt {{ $number }}">
        <header class="slip-head">
            <img src="{{ asset('img/spd.png') }}" alt="" class="slip-logo">
            <p class="slip-parent">GHANA COCOA BOARD</p>
            <p class="slip-org">SEED PRODUCTION DIVISION</p>
            <p class="slip-addr">P.O. Box 3197, Accra<br>Tel: 233-302-661236</p>
        </header>

        <div class="slip-rule slip-rule--double"></div>
        <div class="slip-title">
            <h1>OFFICIAL RECEIPT</h1>
            <span class="slip-copy" id="rc-copy">{{ $printCount === 0 ? 'ORIGINAL' : 'REPRINT · COPY ' . ($printCount + 1) }}</span>
        </div>

        <dl class="slip-kv slip-kv--head">
            <div><dt>Receipt no.</dt><dd class="slip-num">{{ $number }}</dd></div>
            <div><dt>Date</dt><dd>{{ $date }}</dd></div>
        </dl>

        <div class="slip-rule"></div>
        <div class="slip-block">
            <p class="slip-label">Received from</p>
            <p class="slip-value slip-value--big">{{ $payee }}</p>
        </div>
        @if($purpose !== '')
            <div class="slip-block">
                <p class="slip-label">Being payment for</p>
                <p class="slip-value">{{ $purpose }}</p>
            </div>
        @endif

        <div class="slip-rule"></div>
        <dl class="slip-kv">
            @if($codeLabel)<div><dt>Receipt code</dt><dd>{{ $codeLabel }}</dd></div>@endif
            <div><dt>Paid by</dt><dd>{{ $paidBy }}</dd></div>
            @if($bank)<div><dt>Paid into</dt><dd>{{ $bank }}</dd></div>@endif
            @if($account)<div><dt>Account no.</dt><dd>{{ $account }}</dd></div>@endif
            @if($estate)<div><dt>Estate</dt><dd>Yes</dd></div>@endif
        </dl>

        <div class="slip-amount">
            <p class="slip-label">Amount paid</p>
            <p class="slip-figure">GH&#8373; {{ $amount }}</p>
            <p class="slip-words">{{ $words }}</p>
        </div>

        <dl class="slip-kv">
            @if($issuedBy)<div><dt>Issued by</dt><dd>{{ $issuedBy }}@if($issuedRole)<small>{{ $issuedRole }}</small>@endif</dd></div>@endif
            @if($issuedAt)<div><dt>Issued on</dt><dd>{{ $issuedAt }}</dd></div>@endif
        </dl>

        <div class="slip-sign">
            <span></span>
            <p>Cashier's signature</p>
        </div>

        <div class="slip-verify">
            <img src="{{ $qr }}" alt="QR code to check this receipt" class="slip-qr">
            <div>
                <p class="slip-label">Check this receipt</p>
                <p>Scan the code, or visit<br><b class="slip-url">{{ $verifyHost }}<wbr>/verify</b><br>and enter</p>
                <p class="slip-code">{{ $code }}</p>
            </div>
        </div>

        <div class="slip-rule"></div>
        <footer class="slip-foot">
            <p><b>No receipt is valid unless on this printed form.</b></p>
            <p>Printed {{ now()->format('d M Y, H:i') }}@if(auth()->user()) by {{ auth()->user()->name }}@endif</p>
            <p class="slip-thanks">Thank you</p>
        </footer>
        <div class="slip-cut" aria-hidden="true"></div>
    </article>

    <script>
        (function () {
            var body = document.body;
            var slip = document.getElementById('slip');
            var pageSize = document.getElementById('page-size');
            var copy = document.getElementById('rc-copy');
            var buttons = document.querySelectorAll('[data-paper]');
            var KEY = 'spd.receiptPaper';
            var printed = {{ (int) $printCount }};
            var printedUrl = @json(route('admin.receipts.printed', $receipt->id));
            var token = document.querySelector('meta[name="csrf-token"]').content;

            function width() { return body.classList.contains('rc--58') ? 58 : 80; }

            // Roll paper has no fixed length: make the page exactly as long as the receipt.
            function sizePage() {
                var mm = Math.ceil(slip.offsetHeight * 25.4 / 96) + 2;
                pageSize.textContent = '@page { size: ' + width() + 'mm ' + mm + 'mm; margin: 0; }';
            }

            function setPaper(w) {
                body.classList.toggle('rc--58', w === 58);
                buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.dataset.paper) === w)); });
                try { localStorage.setItem(KEY, String(w)); } catch (e) {}
                sizePage();
            }

            buttons.forEach(function (b) {
                b.addEventListener('click', function () { setPaper(Number(b.dataset.paper)); });
            });
            var saved = null;
            try { saved = localStorage.getItem(KEY); } catch (e) {}
            setPaper(saved === '58' ? 58 : 80);

            window.addEventListener('beforeprint', function () {
                sizePage();
                fetch(printedUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                }).catch(function () {});
                printed++;
            });
            // Anything printed after the first copy is clearly marked as a reprint.
            window.addEventListener('afterprint', function () {
                copy.textContent = 'REPRINT · COPY ' + (printed + 1);
            });

            document.getElementById('rc-print').addEventListener('click', function () { window.print(); });

            window.addEventListener('load', function () {
                sizePage();
                @if($autoprint)
                    if (window.history.replaceState) {
                        window.history.replaceState(null, '', window.location.pathname);
                    }
                    setTimeout(function () { window.print(); }, 250);
                @endif
            });
        })();
    </script>
</body>
</html>
