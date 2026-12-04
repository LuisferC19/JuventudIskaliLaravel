<nav class="cms-tabs" aria-label="Secciones del sitio web">
  <a class="{{ $active === 'banners' ? 'active' : '' }}" href="{{ route('cms.banners.index') }}">Portada</a>
  <a class="{{ $active === 'publicaciones' ? 'active' : '' }}" href="{{ route('cms.publicaciones.index') }}">Publicaciones</a>
  <a class="{{ $active === 'puntos' ? 'active' : '' }}" href="{{ route('cms.puntos.index') }}">Puntos de acopio</a>
  <a class="{{ $active === 'aliados' ? 'active' : '' }}" href="{{ route('cms.aliados.index') }}">Aliados</a>
  <a class="{{ $active === 'ajustes' ? 'active' : '' }}" href="{{ route('cms.ajustes.index') }}">Textos y contacto</a>
</nav>
