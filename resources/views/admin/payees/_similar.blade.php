{{-- Similar-payee list; the same markup is drawn live by SpdPayeeSimilar.render() in js/spd-payee.js. --}}
@if(!empty($matches))
    <p class="spd-similar__title"><i class="material-icons" aria-hidden="true">warning_amber</i>{{ count($matches) === 1 ? 'A similar payee already exists' : count($matches) . ' similar payees already exist' }}</p>
    <p class="spd-similar__help">Check this isn't one of them before creating a new payee.</p>
    <ul class="spd-similar__list">
        @foreach($matches as $match)
            @php $initials = collect(preg_split('/\s+/', trim($match['name'])))->filter()->pipe(function ($w) { return strtoupper(mb_substr($w->first(), 0, 1) . ($w->count() > 1 ? mb_substr($w->last(), 0, 1) : '')); }); @endphp
            <li class="spd-similar__item">
                <span class="spd-similar__avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="spd-similar__body">
                    <strong>{{ $match['name'] }}</strong>
                    <small>{{ implode(' · ', array_filter(array_merge([ucfirst(strtolower($match['type']))], $match['phones']))) }}</small>
                    <span class="spd-similar__why">@foreach($match['reasons'] as $reason)<em>{{ $reason }}</em>@endforeach</span>
                </span>
            </li>
        @endforeach
    </ul>
@endif
