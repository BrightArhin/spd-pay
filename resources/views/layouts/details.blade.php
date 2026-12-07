{{-- Read-only details as label/value pairs. Expects $items = ['Label' => value]; empty values are left out. --}}
<dl class="spd-details">
    @foreach($items as $label => $value)
        @if($value !== null && $value !== '')
            <div>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endif
    @endforeach
</dl>
