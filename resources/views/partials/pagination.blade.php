@if ($paginator->hasPages())
    <nav class="vl-pager" aria-label="Halaman daftar kunjungan">
        @if ($paginator->onFirstPage())
            <span class="pg-btn off" aria-disabled="true"><i class="bi bi-chevron-left"></i> Sebelumnya</span>
        @else
            <a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left"></i> Sebelumnya</a>
        @endif

        <span class="pg-info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya <i class="bi bi-chevron-right"></i></a>
        @else
            <span class="pg-btn off" aria-disabled="true">Berikutnya <i class="bi bi-chevron-right"></i></span>
        @endif
    </nav>
@endif
