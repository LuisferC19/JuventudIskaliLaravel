<nav class="cms-tabs" aria-label="Secciones del sitio web">
  <a class="{{ $active === 'banners' ? 'active' : '' }}" href="{{ route('cms.banners.index') }}" @if ($active === 'banners') aria-current="page" @endif>Avisos y convocatorias</a>
  <a class="{{ $active === 'ejes' ? 'active' : '' }}" href="{{ route('cms.ejes.index') }}" @if ($active === 'ejes') aria-current="page" @endif>Ejes</a>
  <a class="{{ $active === 'hitos' ? 'active' : '' }}" href="{{ route('cms.hitos.index') }}" @if ($active === 'hitos') aria-current="page" @endif>Historia</a>
  <a class="{{ $active === 'publicaciones' ? 'active' : '' }}" href="{{ route('cms.publicaciones.index') }}" @if ($active === 'publicaciones') aria-current="page" @endif>Publicaciones</a>
  <a class="{{ $active === 'puntos' ? 'active' : '' }}" href="{{ route('cms.puntos.index') }}" @if ($active === 'puntos') aria-current="page" @endif>Puntos de acopio</a>
  <a class="{{ $active === 'aliados' ? 'active' : '' }}" href="{{ route('cms.aliados.index') }}" @if ($active === 'aliados') aria-current="page" @endif>Aliados</a>
  <a class="{{ $active === 'ajustes' ? 'active' : '' }}" href="{{ route('cms.ajustes.index') }}" @if ($active === 'ajustes') aria-current="page" @endif>Textos y contacto</a>
</nav>
@include('cms._errores')
@if (usuarioPuede('cms','editar') && !file_exists(public_path('storage')))
  <div class="alert alert-warning" role="alert">Falta ejecutar <strong>php artisan storage:link</strong>; las imágenes subidas no se verán.</div>
@endif
