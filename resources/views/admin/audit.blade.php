@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Audit trail', 'subtitle' => 'Every create, update and delete, newest first.'])

        <section class="spd-table-card">
            <div class="spd-table-scroll">
                <table class="table spd-queue-table" data-spd-search="Search record, action, user or value…">
                    <thead>
                    <tr>
                        <th>Record</th>
                        <th>Action</th>
                        <th>User</th>
                        <th>Time</th>
                        <th>Old values</th>
                        <th>New values</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($audits as $audit)
                        @php
                            $tone = ['created' => 'green', 'updated' => 'gold', 'deleted' => 'red'][$audit->event] ?? 'neutral';
                        @endphp
                        <tr>
                            <td class="text-nowrap" title="{{ $audit->auditable_type }}">{{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</td>
                            <td><span class="spd-pill spd-pill--{{ $tone }}">{{ ucfirst($audit->event) }}</span></td>
                            <td class="text-nowrap">{{ optional($audit->user)->name ?? 'System' }}</td>
                            <td class="text-nowrap">{{ $audit->created_at->format('d M Y, H:i') }}</td>
                            @foreach([$audit->old_values, $audit->new_values] as $values)
                                <td>
                                    @if(empty($values))
                                        <span class="text-muted">—</span>
                                    @else
                                        <ul class="spd-audit-changes">
                                            @foreach($values as $attribute => $value)
                                                @php $shown = is_scalar($value) || is_null($value) ? (string) $value : json_encode($value); @endphp
                                                <li><b>{{ $attribute }}</b><span title="{{ $shown }}">{{ $shown }}</span></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if(count($audits) === 0)
                <p class="spd-empty"><i class="material-icons" aria-hidden="true">history</i>No activity has been recorded yet.</p>
            @endif
        </section>
    </div>
@endsection
