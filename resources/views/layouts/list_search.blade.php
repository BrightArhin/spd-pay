{{--
    Server-side search box for a paginated list (js/spd-list.js re-runs it as you type).
    Expects: $placeholder; optional $term (current search).
--}}
<form method="GET" action="{{ url()->current() }}" class="spd-search" data-spd-list-search role="search">
    <input type="search" name="q" value="{{ $term ?? '' }}" class="spd-search__input" placeholder="{{ $placeholder }}" aria-label="{{ rtrim($placeholder, '…') }}" autocomplete="off" maxlength="100">
</form>
