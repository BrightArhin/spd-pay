{{--
    Date range picker for filter bars (public/js/spd-datepicker.js). One field showing "1 Dec 2026 – 3 Dec 2026",
    posting YYYY-MM-DD in two hidden inputs. Options: $from, $to, $fromName, $toName, $fromId, $toId,
    $label, $placeholder, $max, $autosubmit.
--}}
<div class="spd-qbar__group spd-qbar__period spd-range" data-spd-range title="{{ $label ?? 'Period' }}" @if(!empty($max)) data-max="{{ $max }}" @endif>
    <i class="material-icons spd-qbar__icon" aria-hidden="true">date_range</i>
    <input type="text" class="spd-range__input" placeholder="{{ $placeholder ?? 'Choose dates' }}" aria-label="{{ $label ?? 'Period' }}" autocomplete="off" readonly>
    <input type="hidden" name="{{ $fromName ?? 'from' }}" @if(!empty($fromId)) id="{{ $fromId }}" @endif value="{{ $from ?? '' }}" data-range-from>
    <input type="hidden" name="{{ $toName ?? 'to' }}" @if(!empty($toId)) id="{{ $toId }}" @endif value="{{ $to ?? '' }}" data-range-to @if(!empty($autosubmit)) data-autosubmit @endif>
    <button type="button" class="spd-range__clear" aria-label="Clear dates" hidden><i class="material-icons" aria-hidden="true">close</i></button>
</div>
