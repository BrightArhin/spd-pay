{{-- Themed pagination: $items->links('layouts.pagination') --}}
@if ($paginator->total() > 0)
    <nav class="spd-pager" aria-label="Pagination">
        <p class="spd-pager__info">
            Showing <b>{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</b>
            of <b>{{ number_format($paginator->total()) }}</b>
        </p>

        @if ($paginator->hasPages())
            <ul class="spd-pager__list">
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="spd-pager__link is-disabled" aria-disabled="true" aria-label="Previous page"><i class="material-icons" aria-hidden="true">chevron_left</i></span>
                    @else
                        <a class="spd-pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="material-icons" aria-hidden="true">chevron_left</i></a>
                    @endif
                </li>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li><span class="spd-pager__gap" aria-hidden="true">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <li>
                                @if ($page == $paginator->currentPage())
                                    <span class="spd-pager__link is-current" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="spd-pager__link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach

                <li>
                    @if ($paginator->hasMorePages())
                        <a class="spd-pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="material-icons" aria-hidden="true">chevron_right</i></a>
                    @else
                        <span class="spd-pager__link is-disabled" aria-disabled="true" aria-label="Next page"><i class="material-icons" aria-hidden="true">chevron_right</i></span>
                    @endif
                </li>
            </ul>
        @endif
    </nav>
@endif
