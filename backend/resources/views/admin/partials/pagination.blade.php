@if ($paginator->hasPages())
    <nav class="pager" aria-label="Phân trang">
        <span>Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}, tổng {{ number_format($paginator->total(), 0, ',', '.') }}</span>
        <div>
            @if ($paginator->onFirstPage())
                <span class="btn btn-sm" aria-disabled="true">Trang trước</span>
            @else
                <a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Trang trước</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Trang sau</a>
            @else
                <span class="btn btn-sm" aria-disabled="true">Trang sau</span>
            @endif
        </div>
    </nav>
@endif
