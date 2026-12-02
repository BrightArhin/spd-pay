@php
    $money = function ($v) { return number_format($v, 2); };
    $short = function ($v) {
        $a = abs($v);
        if ($a >= 1e9) return number_format($v / 1e9, 1) . 'B';
        if ($a >= 1e6) return number_format($v / 1e6, 1) . 'M';
        if ($a >= 1e3) return number_format($v / 1e3, 0) . 'k';
        return number_format($v, 0);
    };
    // Spending up is a caution; income up is good.
    $delta = function ($change, $goodWhenUp) {
        if ($change === null) return null;
        $up = $change >= 0;
        return [
            'text' => ($up ? '▲ ' : '▼ ') . number_format(abs($change) * 100, abs($change) < 0.1 ? 1 : 0) . '%',
            'tone' => $up === $goodWhenUp ? 'good' : 'warn',
        ];
    };
    $m = $finance['month'];
    $trend = $finance['trend'];
    $cover = $finance['cover'];
    $shortfall = $finance['committed'] - $finance['cash'];
    $pipelineTotal = max(1, $finance['committed']);
    $shortAccounts = collect($finance['accounts'])->filter(function ($a) { return $a['after'] < 0; });
    $stageTones = ['PENDING' => 1, 'BANK_DETAILS_ADDED' => 2, 'READY_FOR_ADVICE' => 3, 'AWAITING' => 4, 'ADVICE_GENERATED' => 5];
@endphp

<section class="dash-section fin" aria-labelledby="fin-title">
    <div class="dash-section__head">
        <h2 id="fin-title">Financial position</h2>
        <p>As at {{ now()->format('j M Y, H:i') }}</p>
    </div>

    {{-- Liquidity: can we pay what we have committed to? --}}
    <div class="fin-kpis">
        <div class="fin-kpi">
            <span class="fin-kpi__label">Cash at bank</span>
            <span class="fin-kpi__value"><small>GH¢</small>{{ $money($finance['cash']) }}</span>
            <span class="fin-kpi__hint">Across {{ count($finance['accounts']) }} {{ \Illuminate\Support\Str::plural('account', count($finance['accounts'])) }}</span>
        </div>
        <div class="fin-kpi">
            <span class="fin-kpi__label">Committed, not yet paid</span>
            <span class="fin-kpi__value"><small>GH¢</small>{{ $money($finance['committed']) }}</span>
            <span class="fin-kpi__hint">{{ number_format($finance['pipeline']['count']) }} {{ \Illuminate\Support\Str::plural('payment', $finance['pipeline']['count']) }} in the pipeline</span>
        </div>
        <div class="fin-kpi {{ ($cover !== null && $cover < 1) ? 'fin-kpi--risk' : (($cover !== null && $cover < 1.2) || $shortAccounts->isNotEmpty() ? 'fin-kpi--warn' : '') }}">
            <span class="fin-kpi__label">Payment cover</span>
            @if($cover === null)
                <span class="fin-kpi__value">—</span>
                <span class="fin-kpi__hint">Nothing committed</span>
            @else
                <span class="fin-kpi__value">{{ number_format($cover, 2) }}×</span>
                @if($cover < 1)
                    <span class="fin-kpi__hint">Short by GH¢ {{ $money($shortfall) }}</span>
                @elseif($shortAccounts->isNotEmpty())
                    <span class="fin-kpi__hint fin-kpi__hint--warn" title="Short after commitments: {{ $shortAccounts->pluck('account')->implode(', ') }}">{{ $shortAccounts->count() }} {{ \Illuminate\Support\Str::plural('account', $shortAccounts->count()) }} short</span>
                @else
                    <span class="fin-kpi__hint">GH¢ {{ $short(-$shortfall) }} to spare</span>
                @endif
            @endif
        </div>
        <div class="fin-kpi">
            <span class="fin-kpi__label">Net cash flow · {{ $m['short_label'] }}</span>
            <span class="fin-kpi__value {{ $m['net'] < 0 ? 'is-neg' : '' }}"><small>GH¢</small>{{ $m['net'] < 0 ? '−' : '' }}{{ $money(abs($m['net'])) }}</span>
            <span class="fin-kpi__hint">Income minus expenditure</span>
        </div>
    </div>

    <div class="fin-grid fin-grid--trend">
        {{-- This month vs the same days last month --}}
        <div class="fin-card">
            <h3>{{ $m['label'] }} so far</h3>
            <p class="fin-card__sub">Compared with {{ $m['compare_label'] }}</p>
            @foreach([['Expenditure', $m['spent'], $delta($m['spent_change'], false), 'spent'], ['Income', $m['income'], $delta($m['income_change'], true), 'income']] as [$label, $value, $d, $key])
                <div class="fin-month">
                    <span class="fin-dot fin-dot--{{ $key }}" aria-hidden="true"></span>
                    <span class="fin-month__label">{{ $label }}</span>
                    <span class="fin-month__value">GH¢ {{ $money($value) }}</span>
                    @if($d)
                        <span class="fin-delta fin-delta--{{ $d['tone'] }}">{{ $d['text'] }}</span>
                    @else
                        <span class="fin-delta" title="Nothing in the comparison period">{{ $value > 0 ? 'new' : '—' }}</span>
                    @endif
                </div>
            @endforeach
            <div class="fin-month fin-month--total">
                <span class="fin-month__label">Payments recorded</span>
                <span class="fin-month__value">{{ number_format($m['payments']) }}</span>
            </div>
        </div>

        {{-- 12-month income vs expenditure --}}
        <div class="fin-card">
            <div class="fin-card__row">
                <div>
                    <h3>Income vs expenditure</h3>
                    <p class="fin-card__sub">Last 12 months · income GH¢ {{ $short($trend['income_total']) }}, expenditure GH¢ {{ $short($trend['spent_total']) }}</p>
                </div>
                <div class="fin-legend">
                    <span><i class="fin-dot fin-dot--income"></i>Income</span>
                    <span><i class="fin-dot fin-dot--spent"></i>Expenditure</span>
                </div>
            </div>
            <div class="fin-chart" role="img" aria-label="Monthly income and expenditure for the last 12 months">
                <div class="fin-chart__grid" aria-hidden="true">
                    <span data-v="{{ $short($trend['max']) }}"></span>
                    <span data-v="{{ $short($trend['max'] / 2) }}"></span>
                    <span data-v="0"></span>
                </div>
                @foreach($trend['rows'] as $row)
                    <div class="fin-chart__col" title="{{ $row['title'] }} · Income GH¢ {{ $money($row['income']) }} · Expenditure GH¢ {{ $money($row['spent']) }}">
                        <div class="fin-chart__bars">
                            <span class="fin-bar fin-bar--income" style="height: {{ round($row['income'] / $trend['max'] * 100, 2) }}%"></span>
                            <span class="fin-bar fin-bar--spent" style="height: {{ round($row['spent'] / $trend['max'] * 100, 2) }}%"></span>
                        </div>
                        <span class="fin-chart__label">{{ $row['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="fin-grid">
        {{-- Where committed money is waiting --}}
        <div class="fin-card">
            <h3>Payment pipeline</h3>
            <p class="fin-card__sub">Where GH¢ {{ $money($finance['committed']) }} is waiting before it reaches the bank</p>
            <div class="fin-stack" aria-hidden="true">
                @foreach($finance['pipeline']['stages'] as $stage)
                    @if($stage['amount'] > 0)
                        <span class="fin-stack__seg fin-tone-{{ $stageTones[$stage['status']] }}" style="width: {{ round($stage['amount'] / $pipelineTotal * 100, 2) }}%"></span>
                    @endif
                @endforeach
            </div>
            <ul class="fin-list">
                @foreach($finance['pipeline']['stages'] as $stage)
                    <li class="{{ $stage['count'] ? '' : 'is-empty' }}">
                        <span class="fin-dot fin-tone-{{ $stageTones[$stage['status']] }}" aria-hidden="true"></span>
                        <span class="fin-list__name">
                            {{ $stage['label'] }}
                            <small>{{ $stage['owner'] }}@if($stage['oldest_days'] !== null) · oldest {{ $stage['oldest_days'] }} {{ \Illuminate\Support\Str::plural('day', $stage['oldest_days']) }}@endif</small>
                        </span>
                        <span class="fin-list__count">{{ $stage['count'] }}</span>
                        <span class="fin-list__value">{{ $money($stage['amount']) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Per-account liquidity --}}
        <div class="fin-card">
            <h3>Bank accounts after commitments</h3>
            <p class="fin-card__sub">Balance less payments already allocated to each account</p>
            @if(count($finance['accounts']))
                <table class="fin-table" @if(count($finance['accounts']) > 5) data-spd-search="Search account or bank…" @endif>
                    <thead>
                    <tr><th>Account</th><th>Balance</th><th>Committed</th><th>After</th></tr>
                    </thead>
                    <tbody>
                    @foreach($finance['accounts'] as $acct)
                        <tr class="{{ $acct['after'] < 0 ? 'is-short' : '' }}">
                            <td><strong>{{ $acct['account'] }}</strong><small>{{ $acct['bank'] }}</small></td>
                            <td>{{ $money($acct['balance']) }}</td>
                            <td>{{ $acct['committed'] ? $money($acct['committed']) : '—' }}</td>
                            <td class="fin-table__after">{{ $acct['after'] < 0 ? '−' : '' }}{{ $money(abs($acct['after'])) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <p class="fin-empty">No bank balances recorded yet.</p>
            @endif
        </div>
    </div>

    <div class="fin-grid fin-grid--three">
        @foreach([
            ['Expenditure by category', 'Last 12 months, by account type', $finance['categories'], 'spent'],
            ['Largest payees', 'Last 12 months, share of expenditure', $finance['payees'], 'spent'],
            ['Income by source', 'Last 12 months, by receipt code', $finance['sources'], 'income'],
        ] as [$title, $sub, $data, $tone])
            <div class="fin-card">
                <h3>{{ $title }}</h3>
                <p class="fin-card__sub">{{ $sub }}</p>
                @if(count($data['items']))
                    <ol class="fin-rank">
                        @foreach($data['items'] as $item)
                            <li class="{{ !empty($item['other']) ? 'is-other' : '' }}">
                                <div class="fin-rank__row">
                                    <span class="fin-rank__name" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
                                    <span class="fin-rank__value">{{ $short($item['total']) }}</span>
                                    <span class="fin-rank__share">{{ number_format($item['share'] * 100, 0) }}%</span>
                                </div>
                                <span class="fin-rank__bar"><span class="fin-bar--{{ $tone }}" style="width: {{ round($item['share'] * 100, 2) }}%"></span></span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="fin-empty">Nothing recorded in the last 12 months.</p>
                @endif
            </div>
        @endforeach
    </div>
</section>
