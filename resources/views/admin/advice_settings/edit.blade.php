@extends('layouts.app')

@section('content')
    <div class="spd-page spd-settings">
        @include('layouts.page_header', [
            'title' => 'Advice settings',
            'subtitle' => 'Wording printed on bank advice letters, and who can email them to banks.',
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

            <div class="adv-set__field adv-set__copy">
                <label for="copy_to">Copy every bank advice email to</label>
                <p class="adv-set__help">SPD staff who should get a copy of each advice emailed to a bank. One email address per line. Leave empty for no copies.</p>
                <textarea name="copy_to" id="copy_to" rows="3" class="form-control @error('copy_to') is-invalid @enderror" placeholder="name@cocobod.gh">{{ old('copy_to', implode("\n", $copyTo)) }}</textarea>
                @error('copy_to')
                    <p class="adv-set__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="spd-settings__note">
                <i class="material-icons" aria-hidden="true">info</i>
                <p>
                    The title appears on every bank advice in the system, whether it is waiting for signatures or already signed.
                    Advice already emailed to a bank is not changed, because the bank received a copy at the time.
                    Banks receive the advice at the email contacts saved for each branch under Banks &amp; branches.
                    Sending PINs are set further down this page.
                </p>
            </div>

            <div class="spd-form-actions">
                <a href="{{ route('home') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="material-icons" aria-hidden="true">check</i> Save
                </button>
            </div>
        </form>

        <section class="spd-settings__card pin-set" id="sending-pins" aria-labelledby="sending_pins_title">
            <h2 id="sending_pins_title" class="pin-set__title">Sending PINs</h2>
            <p class="adv-set__help">
                Before emailing a bank advice to a bank, the sender types a 4-digit PIN. Only you can set it.
                Tell each person their PIN in person. After {{ \App\Support\SendingPin::MAX_FAILURES }} wrong tries in a row the PIN locks until you set a new one.
            </p>

            <ul class="pin-list">
                @forelse($senders as $sender)
                    @php $pinStatus = \App\Support\SendingPin::status($sender); @endphp
                    <li class="pin-list__row">
                        <div class="pin-list__who">
                            <strong>{{ $sender->name }}</strong>
                            <span>{{ optional($sender->role)->name }} · {{ $sender->email }}</span>
                        </div>
                        <div class="pin-list__state">
                            @if($pinStatus === \App\Support\SendingPin::ACTIVE)
                                <span class="pin-badge pin-badge--ok"><i class="material-icons" aria-hidden="true">lock</i> PIN set</span>
                                <small>{{ \Illuminate\Support\Carbon::parse($sender->sending_pin_set_at)->format('j M Y') }}@if($pinSetBy->get($sender->sending_pin_set_by)) by {{ $pinSetBy->get($sender->sending_pin_set_by) }}@endif</small>
                            @elseif($pinStatus === \App\Support\SendingPin::LOCKED)
                                <span class="pin-badge pin-badge--bad"><i class="material-icons" aria-hidden="true">lock_clock</i> Locked</span>
                                <small>{{ \App\Support\SendingPin::MAX_FAILURES }} wrong tries on {{ \Illuminate\Support\Carbon::parse($sender->sending_pin_locked_at)->format('j M Y, H:i') }}</small>
                            @else
                                <span class="pin-badge"><i class="material-icons" aria-hidden="true">lock_open</i> No PIN</span>
                                <small>Can't send to banks yet</small>
                            @endif
                        </div>
                        <div class="pin-list__actions">
                            <button type="button" class="btn btn-sm {{ $pinStatus === \App\Support\SendingPin::NONE ? 'btn-primary' : 'btn-light' }}"
                                    data-pin-open data-pin-url="{{ route('admin.adviceSettings.setPin', $sender->id) }}"
                                    data-pin-name="{{ $sender->name }}" data-pin-user="{{ $sender->id }}">
                                {{ $pinStatus === \App\Support\SendingPin::NONE ? 'Set PIN' : 'Set new PIN' }}
                            </button>
                            @if($pinStatus !== \App\Support\SendingPin::NONE)
                                <form method="POST" action="{{ route('admin.adviceSettings.removePin', $sender->id) }}"
                                      onsubmit="return confirm('Remove {{ addslashes($sender->name) }}\'s sending PIN? They will not be able to send advice to banks until you set a new one.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-link pin-list__remove">Remove</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="pin-list__empty">No users have the Chief Cashier or Admin role.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="modal fade spd-modal" id="pin_modal" tabindex="-1" role="dialog" aria-labelledby="pin_modal_title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content">
                <form method="POST" id="pin_form" action="{{ old('pin_url') }}" autocomplete="off" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="pin_url" id="pin_url" value="{{ old('pin_url') }}">
                    <input type="hidden" name="pin_user" id="pin_user" value="{{ old('pin_user') }}">
                    <input type="hidden" name="pin_name" id="pin_name" value="{{ old('pin_name') }}">
                    <div class="modal-header">
                        <span class="spd-modal__icon" aria-hidden="true"><i class="material-icons">pin</i></span>
                        <div class="spd-modal__titles">
                            <h5 class="modal-title" id="pin_modal_title">Set sending PIN</h5>
                            <p class="spd-modal__sub" id="pin_modal_sub">{{ old('pin_name') }}</p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><i class="material-icons" aria-hidden="true">close</i></button>
                    </div>
                    <div class="modal-body">
                        <div class="spd-form-field">
                            <label for="pin">New 4-digit PIN</label>
                            <input type="password" name="pin" id="pin" class="form-control pin-input @if($errors->pin->any()) is-invalid @endif"
                                   inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password" required>
                        </div>
                        <div class="spd-form-field">
                            <label for="pin_confirmation">Type it again</label>
                            <input type="password" name="pin_confirmation" id="pin_confirmation" class="form-control pin-input"
                                   inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password" required>
                        </div>
                        <p class="spd-modal__error" id="pin_error" role="alert" @if(!$errors->pin->any()) hidden @endif>{{ $errors->pin->first('pin') }}</p>
                        <small class="adv-send__muted">Avoid easy PINs like 1234 or 1111. Setting a new PIN also unlocks a locked one.</small>
                    </div>
                    <div class="modal-footer spd-form-actions">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="material-icons" aria-hidden="true">check</i> Save PIN</button>
                    </div>
                </form>
            </div>
        </div>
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

            var $pinModal = $('#pin_modal');
            function openPin(url, user, name, keepError) {
                $('#pin_form').attr('action', url);
                $('#pin_url').val(url);
                $('#pin_user').val(user);
                $('#pin_name').val(name);
                $('#pin_modal_sub').text(name);
                $('#pin, #pin_confirmation').val('');
                if (!keepError) { $('#pin_error').prop('hidden', true).text(''); $('#pin').removeClass('is-invalid'); }
                $pinModal.modal('show');
            }
            $(document).on('click', '[data-pin-open]', function () {
                openPin(this.getAttribute('data-pin-url'), this.getAttribute('data-pin-user'), this.getAttribute('data-pin-name'), false);
            });
            $pinModal.on('shown.bs.modal', function () { $('#pin').trigger('focus'); });
            $('.pin-input').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 4); });
            $('#pin_form').on('submit', function (e) {
                var pin = $('#pin').val(), again = $('#pin_confirmation').val(), msg = '';
                if (!/^\d{4}$/.test(pin)) msg = 'The PIN must be exactly 4 numbers.';
                else if (pin !== again) msg = 'The two PINs are not the same. Type the same PIN in both boxes.';
                if (msg) { e.preventDefault(); $('#pin_error').text(msg).prop('hidden', false); $('#pin').trigger('focus'); }
            });
            @if($errors->pin->any() && old('pin_url'))
                openPin(@json(old('pin_url')), @json(old('pin_user')), @json(old('pin_name')), true);
            @endif
        })();
    </script>
@endpush
