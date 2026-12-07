<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · SPDPAY</title>
    <link rel="icon" href="{{ asset('img/spd-pay-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spd-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spd-public.css') }}">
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
        <form action="{{ url('/login') }}" method="POST" class="auth__form" novalidate>
            @csrf
            <a href="{{ url('/') }}" class="auth__back">
                <span aria-hidden="true">&larr;</span> Back to home
            </a>

            <h1>Sign in</h1>
            <p class="auth__intro">Use your SPD PAY staff account to continue.</p>

            @if ($errors->any())
                <div class="alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg>
                    <span>{{ $errors->first('email') ?: $errors->first('password') ?: $errors->first() }}</span>
                </div>
            @endif

            <div class="field">
                <label for="email">Email address</label>
                <div class="field__control">
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           placeholder="name@example.com" autocomplete="username" required autofocus
                           @if($errors->has('email')) aria-invalid="true" @endif>
                </div>
            </div>

            <div class="field field--password">
                <label for="password">Password</label>
                <div class="field__control">
                    <input id="password" type="password" name="password" autocomplete="current-password" required
                           @if($errors->has('password')) aria-invalid="true" @endif>
                    <button type="button" class="reveal" aria-controls="password" aria-pressed="false">Show</button>
                </div>
            </div>

            <div class="auth__row">
                <label class="check">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    Keep me signed in
                </label>
            </div>

            <button type="submit" class="btn-gold">
                Sign in
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>

            <p class="auth__help">Can't sign in? Ask the SPD PAY administrator to check your account.</p>
        </form>
    </main>
</div>

<script>
    (function () {
        var btn = document.querySelector('.reveal');
        var input = document.getElementById('password');
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', String(show));
            input.focus();
        });
    })();
</script>
<script src="{{ asset('js/spd-loading.js') }}?v={{ @filemtime(public_path('js/spd-loading.js')) }}"></script>
</body>
</html>
