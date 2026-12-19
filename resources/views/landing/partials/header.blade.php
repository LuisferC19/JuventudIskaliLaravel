<header class="nav">
  <div class="wrap--wide">
    <a class="brand" href="#inicio" aria-label="Juventud Iskali, ir al inicio"><img src="{{ asset('img/landing/logo-iskali.png') }}" alt="{{ $ajustes['sitio_titulo'] }}" width="84" height="54"></a>
    <nav class="menu" id="menu" aria-label="Principal">
      <a href="#inicio">Inicio</a><a href="#nosotros">Quiénes somos</a><a href="#actividades">Actividades</a><a href="#ayudar">Cómo ayudar</a><a href="#acopios">Acopios</a>
      <span class="menu__acc">
      @auth
        @if($panel_url)<a class="btn btn--login" href="{{ $panel_url }}">Mi panel</a>@endif
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="btn btn--mag" type="submit">Cerrar sesión</button></form>
      @else
        <a class="btn btn--login" href="{{ route('login') }}"><svg class="i" aria-hidden="true"><use href="#user"/></svg> Iniciar sesión</a>
        <a class="btn btn--mag" href="{{ route('registro') }}">Únete</a>
      @endauth
      </span>
    </nav>
    <button class="nav__toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menu"><svg class="i" aria-hidden="true"><use href="#menu"/></svg></button>
  </div>
</header>
