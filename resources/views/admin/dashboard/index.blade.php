@extends('layouts.app')

@php
    $user = Auth::user();
    $role = optional(optional($user)->role)->name;

    $tasks = [];
    if ($role === 'Chief Cashier' || $role === 'Admin') {
        $tasks[] = ['label' => 'Pending transactions', 'sub' => 'Recorded, not yet processed', 'icon' => 'hourglass_bottom',
                    'count' => $cashier_pending_transaction, 'href' => route('admin.transactions.pending')];
        $tasks[] = ['label' => 'Pending approvals', 'sub' => 'Awaiting Chief Cashier', 'icon' => 'edit',
                    'count' => $cc_approvals, 'href' => route('admin.approve.getCCPenApprovals')];
        $tasks[] = ['label' => 'Alerts', 'sub' => 'Signed by Finance', 'icon' => 'quickreply',
                    'count' => $cc_alerts, 'href' => route('admin.approve.getCCApprovals')];
    }
    if ($role === 'Admin' || \App\Support\Navigation::isFinanceApprover($role)) {
        $tasks[] = ['label' => 'Pending approvals', 'sub' => 'Awaiting Finance', 'icon' => 'rate_review',
                    'count' => $ddf_approvals, 'href' => route('admin.approve.getDDFApprovals')];
    } elseif ($role === 'Front Desk Cashier') {
        $tasks[] = ['label' => 'Pending transactions', 'sub' => 'Bank details added', 'icon' => 'hourglass_bottom',
                    'count' => $fd_pending_transactions, 'href' => route('admin.transactions.complete')];
    }

    $records = [
        ['label' => 'Cheques disbursed', 'sub' => null, 'icon' => 'receipt_long',
         'count' => $total_cheques_disbursed, 'href' => url('/admin/chequeRecievals')],
        ['label' => 'Payees', 'sub' => null, 'icon' => 'request_quote',
         'count' => $total_payees, 'href' => url('/admin/payees')],
        ['label' => 'Banks', 'sub' => number_format($total_accounts) . ' ' . \Illuminate\Support\Str::plural('bank account', $total_accounts),
         'icon' => 'account_balance', 'count' => $total_banks, 'href' => url('/admin/banks')],
    ];
    if ($role === 'Admin') {
        $records[] = ['label' => 'Users', 'sub' => null, 'icon' => 'group',
                      'count' => $total_users, 'href' => url('/admin/users')];
    }

    $waiting = array_sum(array_column($tasks, 'count'));
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $firstName = $user ? \Illuminate\Support\Str::before(trim($user->name) . ' ', ' ') : '';
@endphp

@section('content')
<div class="spd-dash">

    <section class="dash-hero">
        <div>
            <p class="dash-hero__date">{{ now()->format('l, j F Y') }}</p>
            <h1>{{ $greeting }}{{ $firstName ? ', ' . $firstName : '' }}</h1>
            @if($role)
                <p class="dash-hero__role">Signed in as <strong>{{ $role }}</strong></p>
            @endif
        </div>

        @if(count($tasks))
            <div class="dash-tally {{ $waiting === 0 ? 'dash-tally--clear' : '' }}">
                <span class="dash-tally__num">{{ number_format($waiting) }}</span>
                <span class="dash-tally__text">
                    @if($waiting === 0)
                        <strong>All clear</strong>
                        <span>Nothing is waiting on you</span>
                    @else
                        <strong>{{ \Illuminate\Support\Str::plural('item', $waiting) }} waiting</strong>
                        <span>across your queues</span>
                    @endif
                </span>
            </div>
        @endif
    </section>

    @if(count($tasks))
        <section class="dash-section" aria-labelledby="dash-tasks">
            <div class="dash-section__head">
                <h2 id="dash-tasks">Needs your attention</h2>
                <p>Work queued for your role</p>
            </div>
            <div class="dash-grid">
                @foreach($tasks as $card)
                    <a href="{{ $card['href'] }}" class="dash-card dash-card--task {{ $card['count'] > 0 ? 'dash-card--hot' : '' }}">
                        <span class="dash-card__top">
                            <span class="dash-card__icon"><span class="material-icons" aria-hidden="true">{{ $card['icon'] }}</span></span>
                            <span class="dash-pill">{{ $card['count'] > 0 ? 'Needs action' : 'Clear' }}</span>
                        </span>
                        <span class="dash-card__count">{{ number_format($card['count']) }}</span>
                        <span class="dash-card__label">{{ $card['label'] }}</span>
                        <span class="dash-card__sub">{{ $card['sub'] }}</span>
                        <span class="dash-card__go">Open <span aria-hidden="true">&rarr;</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if(!empty($finance))
        @include('admin.dashboard.partials.finance')
    @endif

    <section class="dash-section" aria-labelledby="dash-records">
        <div class="dash-section__head">
            <h2 id="dash-records">Records</h2>
            <p>Totals across SPD PAY</p>
        </div>
        <div class="dash-grid">
            @foreach($records as $card)
                <a href="{{ $card['href'] }}" class="dash-card">
                    <span class="dash-card__top">
                        <span class="dash-card__icon"><span class="material-icons" aria-hidden="true">{{ $card['icon'] }}</span></span>
                    </span>
                    <span class="dash-card__count">{{ number_format($card['count']) }}</span>
                    <span class="dash-card__label">{{ $card['label'] }}</span>
                    @if($card['sub'])
                        <span class="dash-card__sub">{{ $card['sub'] }}</span>
                    @endif
                    <span class="dash-card__go">View all <span aria-hidden="true">&rarr;</span></span>
                </a>
            @endforeach
        </div>
    </section>

</div>
@endsection
