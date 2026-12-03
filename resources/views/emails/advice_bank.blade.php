<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank advice {{ $advice->reference }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #1b1b1b; line-height: 1.5;">
    <p>Dear Sir/Madam,</p>
    <p>
        Please find attached bank advice <b>{{ $advice->reference }}</b> for our account
        <b>{{ optional($advice->bank_account)->account_number }}</b>, covering
        <b>{{ $summary['count'] }} {{ $summary['count'] === 1 ? 'cheque' : 'cheques' }}</b> with a total of
        <b>GH¢ {{ number_format($summary['total'] / 100, 2) }}</b>.
    </p>

    <table cellpadding="0" cellspacing="0" style="margin: 18px 0; border: 1px solid #1a683d; border-radius: 6px;">
        <tr>
            <td style="padding: 12px 16px;">
                <p style="margin: 0 0 6px; font-weight: bold; color: #1a683d;">Before acting on this advice, please confirm it is genuine</p>
                <p style="margin: 0 0 6px;">
                    Open <a href="{{ $verifyUrl }}">{{ $verifyUrl }}</a>, or scan the QR code on the letter.
                    The verification code is <b style="font-family: 'Courier New', monospace; font-size: 15px; letter-spacing: 2px;">{{ $code }}</b>.
                </p>
                <p style="margin: 0; font-size: 12px; color: #555;">
                    On that page you can also upload the attached file to confirm it has not been changed.
                    File fingerprint (SHA-256): {{ $hash }}
                </p>
            </td>
        </tr>
    </table>

    <p>If anything differs, please do not act on the advice and contact the SPD Cash Office.</p>
    <br>
    <p style="margin: 0; font-weight: bold;">{{ $sender->name }}</p>
    <p style="margin: 0; font-weight: bold;">{{ optional($sender->role)->name }}</p>
    <p style="margin: 8px 0 0; font-style: italic;">
        Seed Production Division (COCOBOD)<br>
        41, Kwame Nkrumah Avenue<br>
        P. O. Box 3197, Accra, Ghana<br>
        Tel. 233-302-661236 · info.spd@cocobod.gh
    </p>
</body>
</html>
