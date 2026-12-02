<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · Seed Production Division</title>
    <meta name="description" content="SPD PAY: payments for the Seed Production Division.">
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-public.css') }}">
</head>
<body class="spd-public spd-home">

<main class="home">
    <div class="home__art">
        {!! file_get_contents(public_path('img/spd-home.svg')) !!}
    </div>

    <div class="home__brand">
        <img src="{{ asset('img/spd-pay-logo.png') }}" alt="" width="52" height="52">
        <div>
            <h1>SPD <b>PAY</b></h1>
            <p>Seed Production Division</p>
        </div>
    </div>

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
</main>

<footer class="home__foot">&copy; {{ date('Y') }} Seed Production Division</footer>

</body>
</html>
