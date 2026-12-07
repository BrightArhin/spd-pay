<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · SPDPAY</title>
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-public.css') }}?v={{ @filemtime(public_path('css/spd-public.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/spd-loading.css') }}?v={{ @filemtime(public_path('css/spd-loading.css')) }}">
</head>
<body class="spd-public">

<div class="auth">
    <aside class="auth__brand">
        <div class="auth__emblem">
            <img src="{{ asset('img/spd-pay-logo.png') }}" alt="Seed Production Division emblem" width="403" height="402">
            <p class="auth__wordmark">SPD <b>PAY</b></p>
            <p class="auth__division">Seed Production Division</p>
        </div>
        <ul class="auth__tags" aria-label="What you can do in SPD PAY">
            <li>Bank advice</li>
            <li>Approvals</li>
            <li>Payee alerts</li>
            <li>Cheque collection</li>
        </ul>
    </aside>

    <main class="auth__panel">
        @yield('form')
    </main>
</div>

<script>
    // "Show" buttons next to password boxes.
    document.querySelectorAll('.reveal').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('aria-controls'));
        if (!input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', String(show));
            input.focus();
        });
    });
</script>
<script src="{{ asset('js/spd-loading.js') }}?v={{ @filemtime(public_path('js/spd-loading.js')) }}"></script>
</body>
</html>
