{{--
    Sending a bank advice to the bank, used on "Ready to send" and the advice detail page.
    The PDF is built on the server (AdviceDispatchController); sending asks for the user's 4-digit sending PIN
    (set by the administrator), warns before sending twice, and lists every copy sent with its file fingerprint.
    Expects $advice.
--}}
@php
    $sendRole = optional(optional(Auth::user())->role)->name;
    $canSend = in_array($sendRole, [\App\Support\Navigation::CHIEF_CASHIER, \App\Support\Navigation::ADMIN], true);
    $isCheque = $advice->is_online === 'NO';
    $approved = \App\Services\AdviceDocument::isApproved($advice);
    $sends = $advice->sends()->with('user')->get();
    $verifyCode = $approved ? \App\Services\AdviceDocument::verificationCode($advice) : null;
@endphp

@if($isCheque)
    <section class="adv-send" id="adv_send" data-advice="{{ $advice->id }}"
             data-recipients-url="{{ route('admin.advice.recipients', $advice->id) }}"
             data-send-url="{{ route('admin.email.SendBankEmail') }}">
        <div class="adv-send__head">
            <span class="adv-send__icon" aria-hidden="true"><i class="material-icons">verified_user</i></span>
            <div class="adv-send__titles">
                <h2>Send to the bank</h2>
                @if($approved)
                    <p>The bank receives a secured PDF made by SPD PAY, with a QR code and verification code <b class="adv-send__code">{{ $verifyCode }}</b> it can check at <a href="{{ route('advice.verify.show', $verifyCode) }}" target="_blank" rel="noopener">{{ rtrim(config('app.url'), '/') }}/verify</a>.</p>
                @else
                    <p>Both signatures are needed before this advice can be sent. The preview is marked as a draft until then.</p>
                @endif
            </div>
            <div class="adv-send__actions">
                <a href="{{ route('admin.advice.pdf', $advice->id) }}" target="_blank" rel="noopener" class="btn btn-light">
                    <i class="material-icons" aria-hidden="true">picture_as_pdf</i> Preview PDF
                </a>
                @if($canSend && $approved)
                    <button type="button" class="btn btn-primary" id="bank" data-adv-send-open>
                        <i class="material-icons" aria-hidden="true">forward_to_inbox</i> {{ $sends->count() ? 'Send again' : 'Send Bank Email' }}
                    </button>
                @endif
            </div>
        </div>

        @if($sends->count())
            <ul class="adv-send__log">
                @foreach($sends as $send)
                    <li>
                        <i class="material-icons" aria-hidden="true">mark_email_read</i>
                        <span>
                            Sent {{ $send->created_at->format('j M Y, H:i') }} by {{ optional($send->user)->name ?? 'unknown' }}
                            to {{ implode(', ', $send->recipients ?? []) }}
                            @if(!empty($send->copied_to))<small>Copy to {{ implode(', ', $send->copied_to) }}</small>@endif
                            <small class="adv-send__hash" title="SHA-256 fingerprint of the file sent">Fingerprint {{ substr($send->document_hash, 0, 16) }}…</small>
                        </span>
                        <a href="{{ route('admin.advice.sendCopy', [$advice->id, $send->id]) }}">Download copy</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if($canSend && $approved)
        <div class="modal fade spd-modal" id="adv_send_modal" tabindex="-1" role="dialog" aria-labelledby="adv_send_title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form id="adv_send_form" autocomplete="off">
                        <div class="modal-header">
                            <span class="spd-modal__icon" aria-hidden="true"><i class="material-icons">forward_to_inbox</i></span>
                            <div class="spd-modal__titles">
                                <h5 class="modal-title" id="adv_send_title">Email advice to the bank</h5>
                                <p class="spd-modal__sub">{{ $advice->reference }} · {{ optional($advice->bank)->name }}, {{ optional($advice->branch)->name }}</p>
                            </div>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><i class="material-icons" aria-hidden="true">close</i></button>
                        </div>
                        <div class="modal-body">
                            <div class="adv-send__who">
                                <span class="adv-send__label">To</span>
                                <div id="adv_send_to" class="adv-send__emails"><span class="adv-send__muted">Loading…</span></div>
                                <span class="adv-send__label">Copy to</span>
                                <div id="adv_send_copy" class="adv-send__emails"></div>
                            </div>
                            <p class="adv-send__warn" id="adv_send_previous" hidden></p>
                            <div class="spd-form-field" id="adv_send_pin_field">
                                <label for="adv_send_pin">Your sending PIN</label>
                                <input type="password" id="adv_send_pin" class="form-control pin-input" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required>
                                <small class="adv-send__muted">To protect payments, SPD PAY asks for the 4-digit PIN the administrator gave you before emailing a bank.</small>
                            </div>
                            <p class="adv-send__warn" id="adv_send_nopin" hidden></p>
                            <p class="spd-modal__error" id="adv_send_error" role="alert" hidden></p>
                        </div>
                        <div class="modal-footer spd-form-actions">
                            <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="adv_send_submit" data-loader-text="Sending to the bank…"><i class="material-icons" aria-hidden="true">send</i> <span>Send</span></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @push('scripts')
            <script>
                (function () {
                    var box = document.getElementById('adv_send');
                    var $modal = $('#adv_send_modal');
                    var resend = false, contacts = [];
                    var esc = function (s) { return $('<div>').text(s).html(); };
                    var pills = function (list, empty) {
                        return list.length ? list.map(function (e) { return '<span class="adv-send__pill">' + esc(e) + '</span>'; }).join('') : '<span class="adv-send__muted">' + empty + '</span>';
                    };
                    function error(msg) { $('#adv_send_error').text(msg || '').prop('hidden', !msg); }
                    function busy(on, text) { $('#adv_send_submit').prop('disabled', on).find('span').text(text); }
                    var pinBlocked = false;
                    function pinState(state) {
                        var text = state === 'none'
                            ? 'You don\'t have a sending PIN yet. Ask the administrator to set one for you under Advice settings.'
                            : (state === 'locked' ? @json(\App\Support\SendingPin::lockedMessage()) : '');
                        pinBlocked = !!text;
                        $('#adv_send_nopin').text(text).prop('hidden', !text);
                        $('#adv_send_pin_field').prop('hidden', pinBlocked);
                        $('#adv_send_submit').prop('disabled', pinBlocked);
                    }
                    $('#adv_send_pin').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 4); });

                    $(document).on('click', '[data-adv-send-open]', function () {
                        error(''); resend = false; busy(false, 'Send'); pinState('active');
                        $('#adv_send_pin').val('');
                        $('#adv_send_previous').prop('hidden', true);
                        $('#adv_send_to').html('<span class="adv-send__muted">Loading…</span>');
                        $('#adv_send_copy').html('');
                        $modal.modal('show');
                        $.getJSON(box.getAttribute('data-recipients-url')).done(function (r) {
                            contacts = r.to || [];
                            $('#adv_send_to').html(pills(contacts, 'No email contacts saved for this bank branch'));
                            $('#adv_send_copy').html(pills(r.copy || [], 'Nobody'));
                            if (!contacts.length) error('Ask the administrator to add the bank branch\'s email contacts under Banks & branches.');
                            if (r.sends && r.sends.length) {
                                resend = true;
                                $('#adv_send_previous').text('Already sent on ' + r.sends[0].at + ' to ' + r.sends[0].to.join(', ') + '. Sending again emails the bank a second copy.').prop('hidden', false);
                                busy(false, 'Send again');
                            }
                            pinState(r.pin);
                        });
                    });
                    $modal.on('shown.bs.modal', function () { $('#adv_send_pin').trigger('focus'); });

                    $('#adv_send_form').on('submit', function (e) {
                        e.preventDefault();
                        if (pinBlocked) return;
                        if (!/^\d{4}$/.test($('#adv_send_pin').val())) {
                            error('Enter your 4-digit sending PIN.');
                            $('#adv_send_pin').trigger('focus');
                            return;
                        }
                        error('');
                        busy(true, 'Sending…');
                        $.ajax({
                            type: 'POST',
                            url: box.getAttribute('data-send-url'),
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val(), Accept: 'application/json' },
                            data: { advice_id: box.getAttribute('data-advice'), pin: $('#adv_send_pin').val(), resend: resend ? 1 : 0 },
                            global: false
                        }).done(function (r) {
                            $modal.modal('hide');
                            alertify.alert('Sent', esc(r.success), function () { window.location.reload(); });
                        }).fail(function (xhr) {
                            var body = xhr.responseJSON || {};
                            if (xhr.status === 409 && body.already_sent) {
                                resend = true;
                                $('#adv_send_previous').text(body.message + ' Sending again emails the bank a second copy.').prop('hidden', false);
                                busy(false, 'Send again');
                                return;
                            }
                            var first = body.errors ? Object.values(body.errors)[0][0] : null;
                            error(first || body.message || 'The advice could not be sent. Please try again.');
                            busy(false, resend ? 'Send again' : 'Send');
                            if (body.field === 'pin') {
                                $('#adv_send_pin').val('');
                                if (body.pin && body.pin !== 'active') { pinState(body.pin); error(''); }
                                else $('#adv_send_pin').trigger('focus');
                            }
                        });
                    });
                })();
            </script>
        @endpush
    @endif
@endif
