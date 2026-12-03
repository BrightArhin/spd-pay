{{--
    Payee picker for the transaction forms, with an inline "New payee" panel.
    Keeps the forms' existing contract: #payee_id shows the payee's name, and its value
    attribute holds the payee id ($('#payee_id').attr('value')). See js/spd-payee.js.
    Optional: $payee (the transaction's current payee).
--}}
@php $current = $payee ?? null; @endphp
<div class="form-group col-sm-12 spd-payee" id="payee_field" data-spd-payee
     data-find-url="{{ route('findPayee') }}"
     data-store-url="{{ route('storePayee') }}"
     data-similar-url="{{ route('admin.payees.similar') }}">
    <label for="payee_id">Payee</label>
    <div class="spd-payee__combo">
        <i class="material-icons spd-payee__icon" aria-hidden="true">person_search</i>
        <input type="text" id="payee_id" name="payee_id" class="form-control spd-payee__input"
               value="{{ optional($current)->id }}" data-name="{{ optional($current)->name }}"
               placeholder="Type a name or phone number" autocomplete="off" spellcheck="false"
               role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="payee_listbox" aria-describedby="payee_status" required>
        <i class="material-icons spd-payee__ok" aria-hidden="true">check_circle</i>
    </div>
    <div class="spd-payee__menu" id="payee_listbox" role="listbox" aria-label="Matching payees" hidden></div>
    <p class="spd-payee__status" id="payee_status" aria-live="polite"></p>

    <section class="spd-payee-new" id="payee_new" aria-labelledby="payee_new_title" hidden>
        <header class="spd-payee-new__head">
            <span class="spd-payee-new__badge" aria-hidden="true"><i class="material-icons">person_add</i></span>
            <div>
                <h3 id="payee_new_title">New payee</h3>
                <p>Saved straight away and selected for this transaction. Your transaction details stay as they are.</p>
            </div>
        </header>

        <div class="spd-payee-new__grid">
            <label class="spd-payee-new__field spd-payee-new__field--wide">
                <span>Name</span>
                <input type="text" class="form-control" id="payee_new_name" maxlength="191" autocomplete="off">
            </label>
            <label class="spd-payee-new__field">
                <span>Type</span>
                <select class="form-control" id="payee_new_type">
                    @foreach(\App\Http\Controllers\Admin\PayeeController::TYPES as $value => $label)
                        <option value="{{ $value }}" @if($value === 'INDIVIDUAL') selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="spd-payee-new__field">
                <span>Phone number</span>
                <input type="tel" class="form-control" id="payee_new_phone" placeholder="e.g. 024 412 3456" maxlength="20" autocomplete="off" data-phone>
            </label>
            <label class="spd-payee-new__field" data-extra-phone hidden>
                <span>Second phone <small>optional</small></span>
                <input type="tel" class="form-control" id="payee_new_phone_2" maxlength="20" autocomplete="off" data-phone>
            </label>
            <label class="spd-payee-new__field" data-extra-phone hidden>
                <span>Third phone <small>optional</small></span>
                <input type="tel" class="form-control" id="payee_new_phone_3" maxlength="20" autocomplete="off" data-phone>
            </label>
            <button type="button" class="spd-payee-new__more" data-payee-more>
                <i class="material-icons" aria-hidden="true">add</i> Add another phone number
            </button>
        </div>

        <div class="spd-similar" data-payee-similar hidden></div>

        <label class="spd-similar__confirm" data-payee-confirm hidden>
            <input type="checkbox" id="payee_new_confirm">
            <span>I've checked: this is a different payee. Create it anyway.</span>
        </label>

        <p class="spd-payee-new__error" role="alert" hidden></p>

        <footer class="spd-payee-new__actions">
            <button type="button" class="btn btn-light" data-payee-cancel>Cancel</button>
            <button type="button" class="btn btn-primary" data-payee-save>
                <i class="material-icons" aria-hidden="true">check</i> Save payee
            </button>
        </footer>
    </section>
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/spd-payee.js') }}?v={{ @filemtime(public_path('js/spd-payee.js')) }}"></script>
    @endpush
@endonce
