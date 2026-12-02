{{-- Page title row. Expects $title; optional $subtitle, $action = ['label' => ..., 'href' => ..., 'modal' => true].
     Actions open in a modal on the same page (js/spd-modal.js) unless 'modal' => false. --}}
<header class="spd-page__head">
    <div class="spd-page__titles">
        <h1>{{ $title }}</h1>
        @if(!empty($subtitle))
            <p>{{ $subtitle }}</p>
        @endif
    </div>
    @if(!empty($action))
        <a href="{{ $action['href'] }}" class="btn btn-primary spd-page__action"
           @if($action['modal'] ?? true) data-spd-modal="{{ $action['label'] }}" @endif>
            <i class="material-icons" aria-hidden="true">add</i>
            <span>{{ $action['label'] }}</span>
        </a>
    @endif
</header>
