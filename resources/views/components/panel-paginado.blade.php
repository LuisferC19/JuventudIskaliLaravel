@props(['paginador'])
@if(method_exists($paginador, 'total'))
  @php
    $desde = $paginador->total() ? $paginador->firstItem() : 0;
    $hasta = $paginador->total() ? $paginador->lastItem() : 0;
  @endphp
  <div class="panel-pagination" aria-label="Paginación">
    <span class="panel-pagination__info">Mostrando {{ $desde }}–{{ $hasta }} de {{ $paginador->total() }}</span>
    <nav>
      @if($paginador->onFirstPage())
        <span class="panel-pagination__disabled">Anterior</span>
      @else
        <a href="{{ $paginador->previousPageUrl() }}" rel="prev">Anterior</a>
      @endif
      @foreach($paginador->getUrlRange(1, $paginador->lastPage()) as $pagina => $url)
        @if($pagina == $paginador->currentPage())
          <span class="panel-pagination__current" aria-current="page">{{ $pagina }}</span>
        @else
          <a href="{{ $url }}">{{ $pagina }}</a>
        @endif
      @endforeach
      @if($paginador->hasMorePages())
        <a href="{{ $paginador->nextPageUrl() }}" rel="next">Siguiente</a>
      @else
        <span class="panel-pagination__disabled">Siguiente</span>
      @endif
    </nav>
  </div>
@endif
