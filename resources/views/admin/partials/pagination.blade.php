@if ($paginator->hasPages())
    <nav class="pager numbered-pager" role="navigation" aria-label="Pagination">
        <span class="pager-total">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        <div class="pager-pages">
            @if ($paginator->onFirstPage())
                <span class="pager-step is-disabled" aria-disabled="true" aria-label="Previous page">‹</span>
            @else
                <a class="pager-step" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">‹</a>
            @endif
            @foreach ($paginator->elements() as $element)
                @if (is_string($element))
                    <span class="pager-ellipsis" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pager-number is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pager-number" href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="pager-step" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">›</a>
            @else
                <span class="pager-step is-disabled" aria-disabled="true" aria-label="Next page">›</span>
            @endif
        </div>
    </nav>
@endif