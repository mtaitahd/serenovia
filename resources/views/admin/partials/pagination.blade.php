@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();

        if ($lastPage <= 7) {
            $pageItems = range(1, $lastPage);
        } elseif ($currentPage <= 4) {
            $pageItems = array_merge(range(1, 5), ['...'], range($lastPage - 1, $lastPage));
        } elseif ($currentPage >= $lastPage - 3) {
            $pageItems = array_merge([1], ['...'], range($lastPage - 4, $lastPage));
        } else {
            $pageItems = array_merge([1], ['...'], range($currentPage - 1, $currentPage + 1), ['...'], range($lastPage - 1, $lastPage));
        }
    @endphp
    <nav class="pager numbered-pager" role="navigation" aria-label="Pagination">
        <span class="pager-total">Page {{ $currentPage }} of {{ $lastPage }}</span>
        <div class="pager-pages">
            @if ($paginator->onFirstPage())
                <span class="pager-step is-disabled" aria-disabled="true" aria-label="Previous page">&lsaquo;</span>
            @else
                <a class="pager-step" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&lsaquo;</a>
            @endif
            @foreach ($pageItems as $page)
                @if (is_string($page))
                    <span class="pager-ellipsis" aria-hidden="true">{{ $page }}</span>
                @elseif ($page === $currentPage)
                    <span class="pager-number is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pager-number" href="{{ $paginator->url($page) }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="pager-step" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&rsaquo;</a>
            @else
                <span class="pager-step is-disabled" aria-disabled="true" aria-label="Next page">&rsaquo;</span>
            @endif
        </div>
    </nav>
@endif