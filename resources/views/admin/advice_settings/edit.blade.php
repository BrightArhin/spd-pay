@extends('layouts.app')

@section('content')
    <div class="spd-page spd-settings">
        @include('layouts.page_header', [
            'title' => 'Advice settings',
            'subtitle' => 'Wording printed on bank advice letters.',
        ])

        @include('flash::message')

        <form method="POST" action="{{ route('admin.adviceSettings.update') }}" class="spd-settings__card">
            @csrf
            @method('PUT')

            <div class="adv-set">
                <div class="adv-set__field">
                    <label for="finance_title">Deputy Director Finance title</label>
                    <p class="adv-set__help">Printed under the Deputy Director Finance's signature. Put each line on its own line, up to {{ \App\Support\AdviceSettings::MAX_LINES }} lines.</p>
                    <textarea name="finance_title" id="finance_title" rows="3" maxlength="{{ \App\Support\AdviceSettings::MAX_LENGTH }}"
                              class="form-control @error('finance_title') is-invalid @enderror" required>{{ old('finance_title', $financeTitle) }}</textarea>
                    @error('finance_title')
                        <p class="adv-set__error" role="alert">{{ $message }}</p>
                    @enderror
                    <button type="button" class="btn btn-link btn-sm adv-set__reset" data-default="{{ $defaultTitle }}">Use default ({{ $defaultTitle }})</button>
                </div>

                <figure class="adv-set__preview">
                    <figcaption>Preview</figcaption>
                    <div class="spd-letter__sign">
                        <div class="finance">
                            <span class="spd-letter__sign-title">CERTIFIED BY</span>
                            <span class="spd-letter__sign-line"></span>
                            <span id="finance_title_preview">{!! \App\Support\AdviceSettings::financeTitleHtml(\App\Support\AdviceSettings::normalise((string) old('finance_title', $financeTitle))) !!}</span>
                        </div>
                    </div>
                </figure>
            </div>

            <div class="spd-settings__note">
                <i class="material-icons" aria-hidden="true">info</i>
                <p>
                    The title appears on every bank advice in the system, whether it is waiting for signatures or already signed.
                    Advice already emailed to a bank is not changed, because the bank received a copy at the time.
                </p>
            </div>

            <div class="spd-form-actions">
                <a href="{{ route('home') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="material-icons" aria-hidden="true">check</i> Save
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var $input = $('#finance_title'), $preview = $('#finance_title_preview');
            var esc = function (s) { return $('<div>').text(s).html(); };
            function render() {
                var lines = $input.val().split(/\r?\n/).map(function (l) { return l.trim().replace(/[ \t]+/g, ' '); }).filter(Boolean);
                $preview.html('<p>' + lines.map(esc).join('<br>') + '</p>');
            }
            $input.on('input', render);
            $('.adv-set__reset').on('click', function () { $input.val($(this).data('default')).trigger('input').focus(); });
        })();
    </script>
@endpush
