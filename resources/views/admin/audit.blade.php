@extends('layouts.app')

@php
    $tones = ['created' => 'green', 'updated' => 'gold', 'deleted' => 'red', 'restored' => 'neutral'];
    $icons = ['created' => 'add_circle_outline', 'updated' => 'edit', 'deleted' => 'delete_outline', 'restored' => 'restore'];
    $dayLabel = function ($date) {
        $d = \Illuminate\Support\Carbon::parse($date);
        return $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('l, j F Y'));
    };
    $initials = function ($name) {
        return collect(preg_split('/\s+/', trim($name)))->filter()->take(2)
            ->map(function ($p) { return mb_strtoupper(mb_substr($p, 0, 1)); })->implode('');
    };
    $shown = 3;
@endphp

@section('content')
    <div class="spd-page spd-audit">
        @include('layouts.page_header', ['title' => 'Audit trail', 'subtitle' => 'Every create, update and delete, newest first.'])
        @include('layouts.metrics')

        <form method="GET" action="{{ route('audits.index') }}" class="spd-qbar spd-audit__filters" role="search" aria-label="Filter the audit trail">
            <label class="spd-qbar__group spd-audit__q" title="Search">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">search</i>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search values, record # or page" aria-label="Search">
            </label>
            <label class="spd-qbar__group" title="Action">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">bolt</i>
                <select name="event" aria-label="Action">
                    <option value="">All actions</option>
                    @foreach(\App\Http\Controllers\Admin\AuditController::EVENTS as $event)
                        <option value="{{ $event }}" @if(($filters['event'] ?? '') === $event) selected @endif>{{ ucfirst($event) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-qbar__group" title="Record type">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">category</i>
                <select name="type" aria-label="Record type">
                    <option value="">All records</option>
                    @foreach($types as $type => $label)
                        <option value="{{ $type }}" @if(($filters['type'] ?? '') === $type) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-qbar__group" title="User">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">person</i>
                <select name="user" aria-label="User">
                    <option value="">Anyone</option>
                    @foreach($users as $id => $name)
                        <option value="{{ $id }}" @if((string) ($filters['user'] ?? '') === (string) $id) selected @endif>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-qbar__group spd-qbar__period" title="Period">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">date_range</i>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From date">
                <span class="spd-qbar__sep" aria-hidden="true">&ndash;</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="To date">
            </label>
            <button type="submit" class="btn btn-primary spd-qbar__go"><i class="material-icons" aria-hidden="true">filter_list</i> Filter</button>
            @if($filtered)
                <a href="{{ route('audits.index') }}" class="spd-audit__clear">Clear</a>
            @endif
        </form>

        <section class="spd-table-card spd-audit__card">
            @forelse($days as $day => $entries)
                <h2 class="spd-audit__day">{{ $dayLabel($day) }}</h2>
                <ol class="spd-audit__list">
                    @foreach($entries as $audit)
                        @php
                            $who = optional($audit->user)->name;
                            $path = $audit->url ? (parse_url($audit->url, PHP_URL_PATH) ?: $audit->url) : null;
                            $tone = $tones[$audit->event] ?? 'neutral';
                        @endphp
                        <li class="spd-audit__item">
                            <time class="spd-audit__time" datetime="{{ $audit->created_at->toIso8601String() }}" title="{{ $audit->created_at->format('j M Y, H:i:s') }}">{{ $audit->created_at->format('H:i') }}</time>

                            <div class="spd-audit__who">
                                <span class="spd-audit__avatar {{ $who ? '' : 'is-system' }}" aria-hidden="true">
                                    @if($who){{ $initials($who) }}@else<i class="material-icons">settings</i>@endif
                                </span>
                                <span class="spd-audit__name" title="{{ $who ?? 'System' }}">{{ $who ?? 'System' }}</span>
                            </div>

                            <div class="spd-audit__what">
                                <span class="spd-audit__event spd-audit__event--{{ $tone }}">
                                    <i class="material-icons" aria-hidden="true">{{ $icons[$audit->event] ?? 'history' }}</i>{{ ucfirst($audit->event) }}
                                </span>
                                <span class="spd-audit__record" title="{{ $audit->auditable_type }}">{{ \App\Http\Controllers\Admin\AuditController::recordLabel($audit->auditable_type) }} <b>#{{ $audit->auditable_id }}</b></span>
                                @if($path)
                                    <small class="spd-audit__via" title="{{ $audit->url }}{{ $audit->ip_address ? ' · ' . $audit->ip_address : '' }}">{{ $path }}</small>
                                @endif
                            </div>

                            <div class="spd-audit__changes">
                                @if(empty($audit->changes))
                                    <span class="spd-audit__none">No field changes</span>
                                @else
                                    <ul>
                                        @foreach(array_slice($audit->changes, 0, $shown) as $change)
                                            @include('admin.partials.audit_change', ['change' => $change, 'event' => $audit->event])
                                        @endforeach
                                    </ul>
                                    @if(count($audit->changes) > $shown)
                                        <details>
                                            <summary><span class="spd-audit__more">{{ count($audit->changes) - $shown }} more {{ count($audit->changes) - $shown === 1 ? 'field' : 'fields' }}</span><span class="spd-audit__less">Show fewer</span></summary>
                                            <ul>
                                                @foreach(array_slice($audit->changes, $shown) as $change)
                                                    @include('admin.partials.audit_change', ['change' => $change, 'event' => $audit->event])
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @empty
                <p class="spd-empty">
                    <i class="material-icons" aria-hidden="true">history</i>
                    {{ $filtered ? 'No activity matches these filters.' : 'No activity has been recorded yet.' }}
                </p>
            @endforelse

            {{ $audits->onEachSide(1)->links('layouts.pagination') }}
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.querySelector('.spd-audit__filters');
            if (!form) return;
            // Keep URLs short: drop empty filters instead of sending "q=&user=&from=".
            form.addEventListener('submit', function () {
                Array.prototype.forEach.call(form.elements, function (el) {
                    if (el.name && !el.value) el.disabled = true;
                });
            });
            Array.prototype.forEach.call(form.querySelectorAll('select, input[type=date]'), function (el) {
                el.addEventListener('change', function () { form.requestSubmit ? form.requestSubmit() : form.submit(); });
            });
        })();
    </script>
@endpush