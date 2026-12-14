@if ($paginator->hasPages())
<nav class="pagination" aria-label="Paginación">
  <span class="muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }} · {{ $paginator->total() }} registro{{ $paginator->total() === 1 ? '' : 's' }}</span>
  <div class="pages">
    @if ($paginator->onFirstPage())<span class="page is-disabled"><x-icon name="chevron-left"/></span>
    @else<a class="page" href="{{ $paginator->previousPageUrl() }}" aria-label="Página anterior"><x-icon name="chevron-left"/></a>@endif

    @foreach (range(1, $paginator->lastPage()) as $n)
      @if ($n === $paginator->currentPage())<span class="page is-current" aria-current="page">{{ $n }}</span>
      @elseif ($n === 1 || $n === $paginator->lastPage() || abs($n - $paginator->currentPage()) <= 2)<a class="page" href="{{ $paginator->url($n) }}">{{ $n }}</a>
      @elseif (abs($n - $paginator->currentPage()) === 3)<span class="page is-disabled">…</span>@endif
    @endforeach

    @if ($paginator->hasMorePages())<a class="page" href="{{ $paginator->nextPageUrl() }}" aria-label="Página siguiente"><x-icon name="chevron-right"/></a>
    @else<span class="page is-disabled"><x-icon name="chevron-right"/></span>@endif
  </div>
</nav>
@endif
