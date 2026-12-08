@extends('layouts.app')

@section('content')
    <div class="spd-page spd-settings">
        @include('layouts.page_header', [
            'title' => 'Balance settings',
            'subtitle' => 'Choose which entries count towards bank account balances.',
        ])

        @include('flash::message')

        <form method="POST" action="{{ route('admin.balanceSettings.update') }}" class="spd-settings__card">
            @csrf
            @method('PUT')

            <div class="spd-settings__list">
                @foreach($options as $option)
                    <label class="spd-switch spd-settings__row" for="include_{{ $option['type'] }}">
                        <input type="hidden" name="include[{{ $option['type'] }}]" value="0">
                        <input type="checkbox" name="include[{{ $option['type'] }}]" value="1" id="include_{{ $option['type'] }}" @if($option['enabled']) checked @endif>
                        <span class="spd-switch__track" aria-hidden="true"></span>
                        <span class="spd-switch__text">
                            <strong>Count {{ strtolower($option['label']) }}</strong>
                            <small>{{ $option['help'] }} &middot; {{ number_format($option['entries']) }} {{ \Illuminate\Support\Str::plural('entry', $option['entries']) }} recorded</small>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="spd-settings__note">
                <i class="material-icons" aria-hidden="true">info</i>
                <p>
                    Entries that aren't counted are still recorded and listed, but leave the balance unchanged.
                    Saving recalculates every account's running balance with the new rules.
                    Opening balances, transfers in, other payments and advice payments always count.
                </p>
            </div>

            <div class="spd-form-actions">
                <a href="{{ route('admin.accountBalances.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="material-icons" aria-hidden="true">check</i> Save and recalculate
                </button>
            </div>
        </form>
    </div>
@endsection
