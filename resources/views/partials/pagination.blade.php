@if ($paginator->hasPages())
  <nav class="portal-pagination no-print" role="navigation" aria-label="Navigasi Halaman">
    <div class="pagination-summary">
      Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}</strong>&ndash;<strong>{{ $paginator->lastItem() ?? 0 }}</strong>
      dari <strong>{{ $paginator->total() }}</strong> data
    </div>

    <div class="pagination-controls">
      @if ($paginator->onFirstPage())
        <span class="page-btn is-disabled" aria-disabled="true">&larr; Sebelumnya</span>
      @else
        <a href="{{ $paginator->previousPageUrl() }}" class="page-btn" rel="prev">&larr; Sebelumnya</a>
      @endif

      <span class="page-indicator">
        Halaman <strong>{{ $paginator->currentPage() }}</strong> / {{ $paginator->lastPage() }}
      </span>

      @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="page-btn" rel="next">Berikutnya &rarr;</a>
      @else
        <span class="page-btn is-disabled" aria-disabled="true">Berikutnya &rarr;</span>
      @endif
    </div>
  </nav>
@endif
