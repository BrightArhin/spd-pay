@extends('verify.layout')

@section('content')
    <section class="vf-card vf-card--narrow">
        <h1>Check a bank advice or receipt</h1>
        <p class="vf-lead">Every bank advice and receipt from the Seed Production Division has a verification code next to a QR code at the bottom. Enter it here to see the official details SPD holds.</p>
        <form method="GET" action="{{ route('advice.verify') }}" class="vf-form">
            <label for="code">Verification code</label>
            <input type="text" id="code" name="code" value="{{ $entered ?? '' }}" placeholder="e.g. K7QM-3XPA" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="20" required autofocus>
            @if(!empty($error))<p class="vf-error" role="alert">{{ $error }}</p>@endif
            <button type="submit">Check code</button>
        </form>
    </section>
@endsection
