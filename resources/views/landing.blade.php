<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SPDPAY</title>
    <meta name="description" content="SPD PAY takes every Seed Production Division payment from request to bank: approvals, signed bank advice the bank can verify, and an SMS to the payee when their cheque is ready.">
    <meta name="theme-color" content="#0f3d24">
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-public.css') }}?v={{ @filemtime(public_path('css/spd-public.css')) }}">
</head>
<body class="spd-public spd-home">

<main class="hero">
    <section class="hero__pitch" aria-labelledby="hero-title">
        <div class="hero__brand">
            <img src="{{ asset('img/spd-pay-logo.png') }}" alt="" width="52" height="52">
            <div>
                <p class="hero__name">SPD <b>PAY</b></p>
                <p class="hero__division">Seed Production Division</p>
            </div>
        </div>

        <div class="hero__copy">
            <p class="hero__eyebrow">Payments for the Seed Production Division</p>
            <h1 id="hero-title">Every payment, from request to bank, <em>accounted for.</em></h1>
            <p class="hero__lead">
                SPD PAY moves each payment through approval, signing and the bank in one place,
                so farmers and suppliers are paid on time and every cedi can be traced.
            </p>

            <ul class="hero__points">
                <li>
                    <span class="hero__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                    </span>
                    <span><b>Approved and signed online</b>Requests, sign-offs and signatures without the paper chase.</span>
                </li>
                <li>
                    <span class="hero__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 4.5 3.4 8.2 8 9 4.6-.8 8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                    </span>
                    <span><b>Bank advice the bank can check</b>Each letter carries a QR code, so no one can fake or change it.</span>
                </li>
                <li>
                    <span class="hero__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.9A8 8 0 1 1 21 12Z"/><path d="M8.5 10.5h7M8.5 13.5h4.5"/></svg>
                    </span>
                    <span><b>Payees told by SMS</b>A text the moment their cheque is ready to collect.</span>
                </li>
            </ul>

            <div class="hero__actions">
                @auth
                    <a href="{{ route('home') }}" class="btn-gold">
                        Open dashboard
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn-gold">
                        Sign in
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endauth
                <a href="{{ route('advice.verify') }}" class="hero__link">Check an advice or receipt</a>
            </div>
        </div>

        <footer class="hero__foot">&copy; {{ date('Y') }} Seed Production Division, COCOBOD · For SPD staff</footer>
    </section>

    <section class="hero__art" aria-label="Illustration">
        <div class="hero__stage">
            {!! file_get_contents(public_path('img/spd-home.svg')) !!}

            {{-- The journey of one payment, played out over the illustration. --}}
            <div class="hero__cards" aria-hidden="true">
                <div class="hero-card hero-card--signed">
                    <span class="hero-card__icon hero-card__icon--green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                    </span>
                    <span><b>Advice signed</b><small>Chief Cashier · Finance</small></span>
                </div>
                <div class="hero-card hero-card--bank">
                    <span class="hero-card__icon hero-card__icon--gold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10 12 4l9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/></svg>
                    </span>
                    <span><b>Sent to the bank</b><small>Verified · K7QM-3XPA</small></span>
                </div>
                <div class="hero-card hero-card--sms">
                    <span class="hero-card__icon hero-card__icon--deep">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>
                    </span>
                    <span><b>SMS to payee</b><small>&ldquo;Your cheque is ready for collection.&rdquo;</small></span>
                </div>
            </div>
        </div>
    </section>
</main>

</body>
</html>
