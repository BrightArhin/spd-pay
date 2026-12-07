{{-- One field on the sign-in style pages. Expects $name, $label; optional $type, $value, $autocomplete, $placeholder, $autofocus. --}}
@php $type = $type ?? 'text'; $isPassword = $type === 'password'; @endphp
<div class="field {{ $isPassword ? 'field--password' : '' }}">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="field__control">
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $isPassword ? '' : ($value ?? old($name)) }}"
               @if(!empty($placeholder)) placeholder="{{ $placeholder }}" @endif
               @if(!empty($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
               @if(!empty($autofocus)) autofocus @endif
               required @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}_error" @endif>
        @if($isPassword)
            <button type="button" class="reveal" aria-controls="{{ $name }}" aria-pressed="false">Show</button>
        @endif
    </div>
    @error($name)<p class="field__error" id="{{ $name }}_error">{{ $message }}</p>@enderror
</div>
