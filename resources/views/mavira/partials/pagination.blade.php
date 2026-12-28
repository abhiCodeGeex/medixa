{{--
    Mavira Health pagination (care app). Use: {{ $items->links('mavira.partials.pagination') }}
    Laravel's default view needs Tailwind, which the care app doesn't load, so its arrows render huge.
--}}
@if ($paginator->hasPages())
    <nav class="mx-pager" role="navigation" aria-label="Pages">
        <p class="mx-pager-info">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </p>
        <ul class="mx-pager-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="mx-pager-btn is-disabled" aria-disabled="true">‹ Previous</span>
                @else
                    <a class="mx-pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Previous</a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="mx-pager-gap" aria-hidden="true">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="mx-pager-num">
                            @if ($page == $paginator->currentPage())
                                <span class="mx-pager-btn is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="mx-pager-btn" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="mx-pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>
                @else
                    <span class="mx-pager-btn is-disabled" aria-disabled="true">Next ›</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
