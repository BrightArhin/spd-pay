<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Check an SPD document') · SPDPAY</title>
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-verify.css') }}?v={{ @filemtime(public_path('css/spd-verify.css')) }}">
<link rel="stylesheet" href="{{ asset('css/spd-loading.css') }}?v={{ @filemtime(public_path('css/spd-loading.css')) }}">
</head>
<body class="vf">
    <header class="vf-top">
        <a href="{{ route('advice.verify') }}" class="vf-brand">
            <img src="{{ asset('img/spd-pay-logo.png') }}" width="38" height="38" alt="">
            <span><b>Seed Production Division</b><small>Document check</small></span>
        </a>
    </header>
    <main class="vf-main">
        @yield('content')
    </main>
    <footer class="vf-foot">
        Questions about an advice or receipt? Call the SPD Cash Office on 233-302-661236 or email info.spd@cocobod.gh.
    </footer>
<script src="{{ asset('js/spd-loading.js') }}?v={{ @filemtime(public_path('js/spd-loading.js')) }}"></script>
</body>
</html>