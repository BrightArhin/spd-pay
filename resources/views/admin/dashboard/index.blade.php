@extends('layouts.app')

@php
    $user = Auth::user();
    $role = optional(optional($user)->role)->name;

    $tasks = [];
    if ($role === 'Chief Cashier' || $role === 'Admin') {
        $tasks[] = ['label' => 'Pending transactions', 'sub' => 'Recorded, not yet processed', 'icon' => 'hourglass_bottom',
                    'count' => $cashier_pending_transaction, 'href' => route('admin.transactions.pending')];
        $tasks[] = ['label' => 'Chief Cashier sign-off', 'sub' => 'Advice waiting for the Chief Cashier', 'icon' => 'edit',
                    'count' => $cc_approvals, 'href' => route('admin.approve.getCCPenApprovals')];
        $tasks[] = ['label' => 'Ready to send', 'sub' => 'Advice signed by Finance', 'icon' => 'send',
                    'count' => $cc_alerts, 'href' => route('admin.approve.getCCApprovals')];
    }
    if ($role === 'Admin' || \App\Support\Navigation::isFinanceApprover($role)) {
        $tasks[] = ['label' => 'Finance sign-off', 'sub' => 'Advice waiting for Finance', 'icon' => 'rate_review',
                    'count' => $ddf_approvals, 'href' => route('admin.approve.getDDFApprovals')];
    } elseif ($role === 'Front Desk Cashier') {
        $tasks[] = ['label' => 'Awaiting completion', 'sub' => 'Bank details added', 'icon' => 'hourglass_bottom',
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
                <span class="dash-tally__num">
                    @if($waiting === 0)
                        <span class="material-icons" aria-hidden="true">check</span>
                    @else
                        {{ number_format($waiting) }}
                    @endif
                </span>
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
            <div class="dash-tasks">
                @foreach($tasks as $card)
                    <a href="{{ $card['href'] }}" class="dash-task {{ $card['count'] > 0 ? 'dash-task--hot' : '' }}">
                        <span class="dash-task__icon"><span class="material-icons" aria-hidden="true">{{ $card['icon'] }}</span></span>
                        <span class="dash-task__text">
                            <strong>{{ $card['label'] }}</strong>
                            <span>{{ $card['sub'] }}</span>
                        </span>
                        @if($card['count'] > 0)
                            <span class="dash-task__count">{{ number_format($card['count']) }}<span class="sr-only"> waiting</span></span>
                        @else
                            <span class="dash-task__clear"><span class="material-icons" aria-hidden="true">check</span>Clear</span>
                        @endif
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
        <div class="dash-tasks dash-tasks--stats">
            @foreach($records as $card)
                <a href="{{ $card['href'] }}" class="dash-task">
                    <span class="dash-task__icon"><span class="material-icons" aria-hidden="true">{{ $card['icon'] }}</span></span>
                    <span class="dash-task__text">
                        <strong>{{ $card['label'] }}</strong>
                        @if($card['sub'])
                            <span>{{ $card['sub'] }}</span>
                        @endif
                    </span>
                    <span class="dash-task__count">{{ number_format($card['count']) }}</span>
                </a>
            @endforeach
        </div>
    </section>

</div>
@endsection
