{{-- One field in an audit entry. Expects $change = [field, old, new] and the audit $event. --}}
@php
    $empty = '<em>empty</em>';
    $value = function ($v) use ($empty) {
        return $v === null || $v === '' ? $empty : e($v);
    };
@endphp
<li class="spd-audit__change">
    <span class="spd-audit__field" title="{{ $change['field'] }}">{{ $change['field'] }}</span>
    @if($event === 'created' || $change['old'] === null)
        <span class="spd-audit__val spd-audit__val--new" title="{{ $change['new'] }}">{!! $value($change['new']) !!}</span>
    @elseif($event === 'deleted' || $change['new'] === null)
        <span class="spd-audit__val spd-audit__val--old" title="{{ $change['old'] }}">{!! $value($change['old']) !!}</span>
    @else
        <span class="spd-audit__val spd-audit__val--old" title="{{ $change['old'] }}">{!! $value($change['old']) !!}</span>
        <i class="material-icons spd-audit__arrow" aria-label="changed to">arrow_forward</i>
        <span class="spd-audit__val spd-audit__val--new" title="{{ $change['new'] }}">{!! $value($change['new']) !!}</span>
    @endif
</li>
