@if($paginator->hasPages())
<ul class="pagination pagina001">
  <!-- Previous Page Link -->
  @if($paginator->onFirstPage())
    <li class="page-item disabled"><a class="page-link"><i class="fa fa-arrow-left"></i></a></li>
  @else
    <li class="page-item"><a href="{{ $paginator->previousPageUrl() }}" class="page-link" rel="prev"><i class="fa fa-arrow-left"></i></a></li>
  @endif

  <!-- Pagination Elements Here -->
  @php
    $maxPagesToShow = 10;
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
  @endphp

  <!-- Determine the starting and ending pages to display -->
  @php
    $startPage = max($currentPage - 5, 1);
    $endPage = min($startPage + 9, $lastPage);
  @endphp

  <!-- Show first pagination -->
  <li class="page-item"><a href="{{ $paginator->url(1) }}" class="page-link">1</a></li>
  <!-- Show ellipsis if necessary -->
  @if($startPage > 2)
    <li class="page-item disabled"><a class="page-link"><span>...</span></a></li>
  @endif

  <!-- Show up to 10 pages -->
  @for($i = $startPage + 1; $i <= $endPage - 1; $i++)
    @if($i == $currentPage)
      <li class="page-item active"><a class="page-link"><span>{{ $i }}</span></a></li>
    @else
      <li class="page-item"><a href="{{ $paginator->url($i) }}" class="page-link">{{ $i }}</a></li>
    @endif
  @endfor

  <!-- Show ellipsis if necessary -->
  @if($endPage < $lastPage - 1)
    <li class="page-item disabled"><a class="page-link"><span>...</span></a></li>
  @endif

  <!-- Show last pagination -->
  <li class="page-item"><a href="{{ $paginator->url($lastPage) }}" class="page-link">{{ $lastPage }}</a></li>

  <!-- Next Page Link -->
  @if($paginator->hasMorePages())
    <li class="page-item"><a href="{{ $paginator->nextPageUrl() }}" class="page-link"><i class="fa fa-arrow-right"></i></a></li>
  @else
    <li class="page-item disabled"><a class="page-link"><i class="fa fa-arrow-right"></i></a></li>
  @endif
</ul>
@endif
