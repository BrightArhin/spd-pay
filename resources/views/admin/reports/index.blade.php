@extends('layouts.app')

@php
    $fmt = function ($value, $kind) {
        switch ($kind) {
            case 'money':
                $v = (int) $value;
                return ($v < 0 ? '−' : '') . number_format(abs($v) / 100, 2);
            case 'number':
                return number_format((int) $value);
            case 'date':
                return $value ? \Illuminate\Support\Carbon::parse($value)->format('d M Y') : '';
            default:
                return (string) $value;
        }
    };
    $statusTone = ['COMPLETED' => 'green', 'ADVICE_SENT' => 'green', 'PENDING' => 'gold', 'CANCELLED' => 'red'];
    $isBalances = $type === 'balances';
    $query = array_merge(\Illuminate\Support\Arr::except(request()->query(), ['page', 'print']), ['type' => $type]);
    $today = \Illuminate\Support\Carbon::today();
    $presets = [
        'This month' => [$today->copy()->startOfMonth(), $today],
        'Last month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
        'This year' => [$today->copy()->startOfYear(), $today],
    ];
    $searching = $filters['q'] !== '';
@endphp

@section('content')
    <div class="spd-page spd-reports {{ $printing ? 'is-printing' : '' }}">
        @if($printing)
            <div class="spd-report-printbar">
                <i class="material-icons" aria-hidden="true">print</i>
                <span>Print view · {{ number_format(count($rows)) }} {{ \Illuminate\Support\Str::plural('row', count($rows)) }} on one page.</span>
                <a href="{{ route('admin.reports.index', $query) }}">Back to report</a>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print again</button>
            </div>
        @endif
        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>Reports</h1>
                <p>Choose a report and its filters, then print it or export it to Excel.</p>
            </div>
            <div class="spd-reports__actions" data-report-region="actions">
                <a href="{{ route('admin.reports.index', array_merge($query, ['print' => 1])) }}" target="_blank" rel="noopener" class="btn btn-light @if(!$report['count']) disabled @endif" @if(!$report['count']) aria-disabled="true" tabindex="-1" @endif title="Opens every row in a new tab, ready to print">
                    <i class="material-icons" aria-hidden="true">print</i> Print
                </a>
                <a href="{{ route('admin.reports.export', $query) }}" class="btn btn-primary @if(!$report['count']) disabled @endif" @if(!$report['count']) aria-disabled="true" tabindex="-1" @endif>
                    <i class="material-icons" aria-hidden="true">download</i> Excel
                </a>
            </div>
        </header>

        @if(count($types) > 1)
            <nav class="spd-report-tabs" aria-label="Report type">
                @foreach($types as $key => $def)
                    <a href="{{ route('admin.reports.index', ['type' => $key]) }}" class="{{ $key === $type ? 'is-active' : '' }}" @if($key === $type) aria-current="page" @endif>
                        <i class="material-icons" aria-hidden="true">{{ $def['icon'] }}</i>{{ $def['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        <form method="GET" action="{{ route('admin.reports.index') }}" class="spd-qbar spd-report-filters" id="report_filters" aria-label="Report filters">
            <input type="hidden" name="type" value="{{ $type }}">

            @if($isBalances)
                <label class="spd-qbar__group spd-qbar__period" title="As at">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">event</i>
                    <span class="spd-qbar__label">As at</span>
                    <input type="date" name="date" value="{{ $filters['date'] }}" max="{{ $today->toDateString() }}" aria-label="As at date" data-autosubmit>
                </label>
            @else
                <label class="spd-qbar__group spd-qbar__period" title="Period">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">date_range</i>
                    <input type="date" name="from" value="{{ $filters['from'] }}" aria-label="From date">
                    <span class="spd-qbar__sep" aria-hidden="true">&ndash;</span>
                    <input type="date" name="to" value="{{ $filters['to'] }}" aria-label="To date">
                </label>
            @endif

            <label class="spd-qbar__group" title="Bank">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">account_balance</i>
                <select name="bank" id="report_bank" aria-label="Bank" data-autosubmit>
                    <option value="">All banks</option>
                    @foreach($banks as $id => $name)
                        <option value="{{ $id }}" @if($filters['bank'] === (int) $id) selected @endif>{{ $name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="spd-qbar__group" title="Bank account">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">credit_card</i>
                <select name="account" id="report_account" aria-label="Bank account" data-autosubmit>
                    <option value="">All accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" data-bank="{{ $account->bank_id }}" @if($filters['account'] === (int) $account->id) selected @endif>{{ $account->account_number }}{{ $filters['bank'] ? '' : ' · ' . $account->bank }}</option>
                    @endforeach
                </select>
            </label>

            @if($type === 'payments')
                <label class="spd-qbar__group" title="Account type">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">category</i>
                    <select name="account_type" aria-label="Account type" data-autosubmit>
                        <option value="">All account types</option>
                        @foreach($accountTypes as $id => $name)
                            <option value="{{ $id }}" @if($filters['account_type'] === (int) $id) selected @endif>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="spd-qbar__group" title="Status">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">flag</i>
                    <select name="status" aria-label="Status" data-autosubmit>
                        @foreach(\App\Support\Reports::PAYMENT_STATUSES as $key => $label)
                            <option value="{{ $key }}" @if($filters['status'] === $key) selected @endif>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif($type === 'receipts')
                <label class="spd-qbar__group" title="Receipt code">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">qr_code_2</i>
                    <select name="code" aria-label="Receipt code" data-autosubmit>
                        <option value="">All receipt codes</option>
                        @foreach($codes as $code)
                            <option value="{{ $code->id }}" @if($filters['code'] === (int) $code->id) selected @endif>{{ $code->name }} ({{ $code->account_code }})</option>
                        @endforeach
                    </select>
                </label>
            @endif

            @if(!$isBalances)
                <label class="spd-qbar__group" title="Show">
                    <i class="material-icons spd-qbar__icon" aria-hidden="true">view_list</i>
                    <select name="group" aria-label="Show" data-autosubmit>
                        @foreach(\App\Support\Reports::GROUPS[$type] as $key => $label)
                            <option value="{{ $key }}" @if($filters['group'] === $key) selected @endif>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <button type="submit" class="btn btn-primary spd-qbar__go"><i class="material-icons" aria-hidden="true">play_arrow</i> Run</button>
        </form>

        @if(!$isBalances)
            <div class="spd-report-presets" aria-label="Quick periods">
                @foreach($presets as $label => [$from, $to])
                    @php $active = $filters['from'] === $from->toDateString() && $filters['to'] === $to->toDateString(); @endphp
                    <a href="{{ route('admin.reports.index', array_merge($query, ['from' => $from->toDateString(), 'to' => $to->toDateString()])) }}" class="{{ $active ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('admin.reports.index', array_merge($query, ['from' => '', 'to' => ''])) }}" class="{{ !$filters['from'] && !$filters['to'] ? 'is-active' : '' }}">All time</a>
            </div>
        @endif

        <article class="spd-report" aria-labelledby="report_title">
            <header class="spd-report__head">
                <img src="{{ asset('img/spd-pay-logo.png') }}" alt="" width="56" height="56">
                <div class="spd-report__titles">
                    <p class="spd-report__org">Seed Production Division</p>
                    <h2 id="report_title">{{ $report['title'] }}</h2>
                    <p class="spd-report__sub" data-report-region="sub">{{ $report['subtitle'] }}</p>
                </div>
                <p class="spd-report__meta">
                    Generated {{ now()->format('j M Y, H:i') }}<br>
                    by {{ optional(Auth::user())->name }}
                </p>
            </header>

            <div class="spd-report__kpis" data-report-region="kpis">
                @foreach($report['kpis'] as [$label, $value, $kind])
                    <div class="spd-report__kpi">
                        <span>{{ $label }}</span>
                        <strong @if($kind === 'text') title="{{ $value }}" @endif>@if($kind === 'money')<small>GH¢</small>@endif{{ $fmt($value, $kind) }}</strong>
                    </div>
                @endforeach
            </div>

            @if(!$printing)
                <div class="spd-report__toolbar">
                    <div class="spd-search">
                        <input type="search" name="q" id="report_q" form="report_filters" class="spd-search__input" value="{{ $filters['q'] }}"
                               placeholder="{{ $isBalances ? 'Search bank, branch or account…' : 'Search this report…' }}" aria-label="Search this report" autocomplete="off" maxlength="100">
                        <span class="spd-search__count" aria-live="polite" data-report-region="count">
                            @if($searching){{ number_format($report['count']) }} {{ $report['count'] === 1 ? 'match' : 'matches' }}@endif
                        </span>
                    </div>
                    <label class="spd-report__perpage">
                        Rows per page
                        <select name="per_page" id="report_per_page" form="report_filters" aria-label="Rows per page">
                            @foreach(\App\Support\Reports::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}" @if($perPage === $option) selected @endif>{{ $option }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            @endif

            <div data-report-region="body">
            @if($report['count'])
                <div class="spd-table-scroll">
                    <table class="spd-report__table">
                        <thead>
                        <tr>
                            @foreach($report['columns'] as $key => [$label, $kind])
                                <th class="is-{{ $kind }}">{{ $label }}@if($kind === 'money') <small>(GH¢)</small>@endif</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($rows as $row)
                            <tr>
                                @foreach($report['columns'] as $key => [$label, $kind])
                                    @php $value = $row[$key] ?? null; @endphp
                                    @if($kind === 'share')
                                        <td class="is-share">
                                            <span class="spd-report__bar"><i style="width: {{ min(100, max(0, (float) $value)) }}%"></i></span>
                                            {{ number_format((float) $value, 1) }}%
                                        </td>
                                    @elseif($kind === 'status')
                                        <td><span class="spd-pill spd-pill--{{ $statusTone[$value] ?? 'neutral' }}">{{ ucwords(strtolower(str_replace('_', ' ', $value))) }}</span></td>
                                    @else
                                        <td class="is-{{ $kind }} {{ $kind === 'money' && (int) $value < 0 ? 'is-negative' : '' }}" @if($kind === 'text' && $value) title="{{ $value }}" @endif>{{ $fmt($value, $kind) }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            @foreach($report['columns'] as $key => [$label, $kind])
                                @if($loop->first && !array_key_exists($key, $report['totals']))
                                    <th scope="row">Total · {{ number_format($report['count']) }} {{ $report['count'] === 1 ? 'row' : 'rows' }}</th>
                                @elseif(array_key_exists($key, $report['totals']))
                                    <td class="is-{{ $kind }}">{{ $fmt($report['totals'][$key], $kind) }}</td>
                                @else
                                    <td></td>
                                @endif
                            @endforeach
                        </tr>
                        </tfoot>
                    </table>
                </div>
                @if($printing && $report['count'] > count($rows))
                    <p class="spd-report__note">
                        <i class="material-icons" aria-hidden="true">info</i>
                        Printing the first {{ number_format(count($rows)) }} of {{ number_format($report['count']) }} rows. Totals include every row; export to Excel for the full list.
                    </p>
                @endif
                @if(!$printing)
                    {{ $paginator->links('layouts.pagination') }}
                @endif
            @elseif($searching)
                <p class="spd-empty">
                    <i class="material-icons" aria-hidden="true">search_off</i>
                    No rows match “{{ $filters['q'] }}”.
                    <a href="{{ route('admin.reports.index', \Illuminate\Support\Arr::except($query, ['q'])) }}" data-report-clear>Clear search</a>
                </p>
            @else
                <p class="spd-empty">
                    <i class="material-icons" aria-hidden="true">search_off</i>
                    {{ $isBalances ? 'No bank balances were recorded on or before this date.' : 'Nothing matches these filters. Try a wider period.' }}
                </p>
            @endif
            </div>
        </article>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('report_filters');
            var bank = document.getElementById('report_bank');
            var account = document.getElementById('report_account');
            if (!form) return;

            // Only offer accounts at the chosen bank.
            function syncAccounts() {
                var b = bank.value;
                Array.prototype.forEach.call(account.options, function (o) {
                    if (!o.value) return;
                    var show = !b || o.getAttribute('data-bank') === b;
                    o.hidden = !show;
                    o.disabled = !show;
                });
                var chosen = account.options[account.selectedIndex];
                if (chosen && chosen.disabled) account.value = '';
            }
            syncAccounts();

            // Drop empty filters from the URL, but keep an empty period so "All time" stays all time.
            function submit() {
                Array.prototype.forEach.call(form.elements, function (el) {
                    if (el.name && el.name !== 'from' && el.name !== 'to' && !el.value) el.disabled = true;
                });
                form.submit();
            }

            bank.addEventListener('change', function () { syncAccounts(); submit(); });
            Array.prototype.forEach.call(form.querySelectorAll('[data-autosubmit]'), function (el) {
                if (el !== bank) el.addEventListener('change', submit);
            });
            form.addEventListener('submit', function (e) { e.preventDefault(); submit(); });

            var perPage = document.getElementById('report_per_page');
            if (perPage) perPage.addEventListener('change', submit);

            // Live search: re-run the report as you type and swap in the results, totals and links.
            var search = document.getElementById('report_q');
            if (!search) return;
            var timer = null, pending = null, last = search.value.trim();

            function url() {
                var params = new URLSearchParams();
                Array.prototype.forEach.call(form.elements, function (el) {
                    if (!el.name || el.disabled) return;
                    var value = el.value.trim();
                    if (value || el.name === 'from' || el.name === 'to') params.append(el.name, value);
                });
                return form.action + '?' + params.toString();
            }

            function run() {
                clearTimeout(timer);
                var q = search.value.trim();
                if (q === last) return;
                last = q;
                var target = url();
                if (pending && pending.abort) pending.abort();
                pending = window.AbortController ? new AbortController() : null;
                document.querySelector('.spd-report').classList.add('is-loading');
                fetch(target, { credentials: 'same-origin', signal: pending ? pending.signal : undefined })
                    .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
                    .then(function (html) {
                        var doc = new DOMParser().parseFromString(html, 'text/html');
                        document.querySelectorAll('[data-report-region]').forEach(function (region) {
                            var fresh = doc.querySelector('[data-report-region="' + region.getAttribute('data-report-region') + '"]');
                            if (fresh) region.replaceWith(fresh);
                        });
                        history.replaceState(null, '', target);
                        document.querySelector('.spd-report').classList.remove('is-loading');
                    })
                    .catch(function (e) {
                        if (e && e.name === 'AbortError') return;
                        window.location = target;
                    });
            }

            search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 300); });
            search.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); run(); }
                if (e.key === 'Escape' && search.value) { e.preventDefault(); search.value = ''; run(); }
            });
            // "/" jumps to the search box, as on the other lists.
            document.addEventListener('keydown', function (e) {
                var tag = (e.target.tagName || '').toLowerCase();
                if (e.key === '/' && !/input|select|textarea/.test(tag) && !e.target.isContentEditable) { e.preventDefault(); search.focus(); }
            });
            document.addEventListener('click', function (e) {
                var clear = e.target.closest && e.target.closest('[data-report-clear]');
                if (!clear) return;
                e.preventDefault();
                search.value = '';
                run();
                search.focus();
            });
        })();

        @if($printing)
            window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
        @endif
    </script>
@endpush
