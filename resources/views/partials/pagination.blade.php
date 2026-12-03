@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" style="display:flex;gap:12px;align-items:center">
        @if ($paginator->onFirstPage())<span class="meta">Previous</span>@else<a href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
        <span class="meta num">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="meta">Next</span>@endif
    </nav>
@endif
