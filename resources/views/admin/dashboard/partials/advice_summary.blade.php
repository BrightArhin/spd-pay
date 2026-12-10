{{-- What this advice is, at a glance, with the page's action beside it. It sits above the letter
     so nobody has to scroll past a long list of cheques to find the total or the Approve button.
     Used as a component: expects $records (the advice lines), $branch and $advice; the slot holds
     the action (a button), and may be left empty. --}}
@php
    $first = $records[0] ?? null;
    $lines = count($records);
    $total = collect($records)->sum(function ($r) { return (float) $r->amount; });
    $isCheque = ($advice->is_online ?? 'NO') === 'NO';
@endphp
<section class="adv-summary" aria-label="Advice summary">
    <dl class="adv-summary__facts">
        <div>
            <dt>Bank</dt>
            <dd>{{ optional($first)->bank_name }}@if(!empty($branch)) <small>{{ $branch }}</small>@endif</dd>
        </div>
        <div>
            <dt>Account</dt>
            <dd>{{ optional($first)->account_number }}</dd>
        </div>
        <div>
            <dt>{{ $isCheque ? 'Cheques' : 'Payments' }}</dt>
            <dd>{{ number_format($lines) }}</dd>
        </div>
        <div class="adv-summary__total">
            <dt>Total</dt>
            <dd><small>GH¢</small> {{ number_format($total, 2) }}</dd>
        </div>
    </dl>
    @if(trim((string) $slot) !== '')
        <div class="adv-summary__action">{{ $slot }}</div>
    @endif
</section>
