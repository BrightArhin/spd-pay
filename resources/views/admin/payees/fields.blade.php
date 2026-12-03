@php
    $current = $payee ?? null;
    $editing = (bool) $current;
    $similar = $editing ? [] : session('similar_payees', []);
    $phoneValue = function ($key) use ($current) {
        if (old($key) !== null) return old($key);
        if (!$current) return null;
        $nine = \App\Support\PayeeMatcher::normalisePhone($current->{$key});
        return $nine ? '0' . $nine : null;
    };
@endphp

<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name') !!}
    {!! Form::text('name', null, ['class' => 'form-control' . ($errors->has('name') ? ' is-invalid' : ''), 'required', 'maxlength' => 191, 'autocomplete' => 'off', 'id' => 'name']) !!}
</div>

<!-- Type Field -->
<div class="form-group col-sm-6">
    {!! Form::label('type', 'Type') !!}
    {!! Form::select('type', \App\Http\Controllers\Admin\PayeeController::TYPES, null, ['class' => 'form-control', 'id' => 'type']) !!}
</div>

<!-- Phone Number Fields -->
<div class="form-group col-sm-6">
    {!! Form::label('phone_number', 'Phone number') !!}
    <input type="tel" name="phone_number" id="phone_number" value="{{ $phoneValue('phone_number') }}" class="form-control{{ $errors->has('phone_number') ? ' is-invalid' : '' }}" placeholder="e.g. 024 412 3456" maxlength="20" autocomplete="off">
</div>

<div class="form-group col-sm-6">
    {!! Form::label('phone_number_2', 'Second phone (optional)') !!}
    <input type="tel" name="phone_number_2" id="phone_number_2" value="{{ $phoneValue('phone_number_2') }}" class="form-control{{ $errors->has('phone_number_2') ? ' is-invalid' : '' }}" maxlength="20" autocomplete="off">
</div>

<div class="form-group col-sm-6">
    {!! Form::label('phone_number_3', 'Third phone (optional)') !!}
    <input type="tel" name="phone_number_3" id="phone_number_3" value="{{ $phoneValue('phone_number_3') }}" class="form-control{{ $errors->has('phone_number_3') ? ' is-invalid' : '' }}" maxlength="20" autocomplete="off">
</div>

@unless($editing)
    <div class="col-sm-12 spd-similar-wrap">
        <div class="spd-similar" id="payee_similar" @if(!$similar) hidden @endif>
            @include('admin.payees._similar', ['matches' => $similar])
        </div>
        <label class="spd-similar__confirm" id="payee_confirm" @if(!$similar) hidden @endif>
            <input type="checkbox" name="confirm_similar" value="1">
            <span>I've checked: this is a different payee. Create it anyway.</span>
        </label>
    </div>
@endunless

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.payees.index') }}" class="btn btn-secondary">Cancel</a>
</div>

@unless($editing)
    @push('scripts')
        <script src="{{ asset('js/spd-payee.js') }}?v={{ @filemtime(public_path('js/spd-payee.js')) }}"></script>
        <script>
            (function () {
                var box = document.getElementById('payee_similar');
                var confirm = document.getElementById('payee_confirm');
                window.SpdPayeeSimilar.watch(
                    @json(route('admin.payees.similar')),
                    document.getElementById('name'),
                    ['phone_number', 'phone_number_2', 'phone_number_3'].map(function (id) { return document.getElementById(id); }),
                    function (matches) {
                        window.SpdPayeeSimilar.render(box, matches);
                        confirm.hidden = !matches.length;
                    }
                );
            })();
        </script>
    @endpush
@endunless