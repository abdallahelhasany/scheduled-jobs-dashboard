@if ($paginator->hasPages())
    <nav class="pager-links" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-quiet disabled">Newer</span>
        @else
            <a class="btn btn-secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev">Newer</a>
        @endif
        <span class="meta">Page {{ $paginator->currentPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-secondary" href="{{ $paginator->nextPageUrl() }}" rel="next">Older</a>
        @else
            <span class="btn btn-quiet disabled">Older</span>
        @endif
    </nav>
@endif
