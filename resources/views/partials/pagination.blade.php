@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <span class="muted small">
            Showing {{ indian_number($paginator->firstItem()) }}–{{ indian_number($paginator->lastItem()) }} of {{ indian_number($paginator->total()) }}
        </span>
        <span class="actions">
            @if ($paginator->onFirstPage())
                <span class="btn btn-ghost btn-sm" aria-disabled="true" style="opacity:.5">Previous</span>
            @else
                <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
            <span class="small">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn btn-ghost btn-sm" aria-disabled="true" style="opacity:.5">Next</span>
            @endif
        </span>
    </nav>
@endif
