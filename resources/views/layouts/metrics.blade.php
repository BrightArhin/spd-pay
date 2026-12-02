{{-- Metric cards provided by App\Support\PageMetrics through a view composer. --}}
@if(!empty($pageMetrics))
    <section class="spd-metrics" aria-label="Summary">
        @foreach($pageMetrics as $metric)
            <div class="spd-metric {{ $metric['attention'] ? 'spd-metric--attention' : '' }}">
                <div class="spd-metric__top">
                    <span class="spd-metric__label">{{ $metric['label'] }}</span>
                    <span class="spd-metric__icon"><i class="material-icons" aria-hidden="true">{{ $metric['icon'] }}</i></span>
                </div>
                <div class="spd-metric__value" @if($metric['full']) title="{{ $metric['full'] }}" @endif>
                    @if(!empty($metric['unit']))<span class="spd-metric__unit">{{ $metric['unit'] }}</span>@endif{{ $metric['value'] }}
                </div>
                <div class="spd-metric__hint">{{ $metric['hint'] }}</div>
            </div>
        @endforeach
    </section>
@endif
