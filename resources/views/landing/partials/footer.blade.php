<footer class="foot" id="contacto">
  <div class="wrap"><div class="foot__grid">
    <div><div class="foot__logo"><img src="{{ asset('img/landing/logo-iskali.png') }}" alt="{{ $ajustes['sitio_titulo'] }}" width="93" height="60"></div><p>Colectivo juvenil que hace servicio a favor de la sociedad y protege el ambiente, en San Martín Texmelucan y Tlaxcala.</p></div>
    <div><h4>Navega</h4><ul><li><a href="#inicio">Inicio</a></li><li><a href="#nosotros">Quiénes somos</a></li><li><a href="#actividades">Actividades</a></li><li><a href="#ayudar">Cómo ayudar</a></li><li><a href="#acopios">Acopios</a></li><li><a href="#aliados">Colaboradores</a></li></ul></div>
    <div><h4>Tu cuenta</h4><ul>
      <li><a href="{{ route('login') }}">Iniciar sesión</a></li>
      <li><a href="{{ route('registro', ['tipo'=>'voluntario']) }}">Crear cuenta de voluntario</a></li>
      @if(config('iskali.landing.registro_donador_activo'))
        <li><a href="{{ route('registro', ['tipo'=>'donador']) }}">Crear cuenta de donador</a></li>
      @endif
    </ul></div>
    <div><h4>Contacto</h4><ul>
      @if($whatsapp)
        <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp institucional</a></li>
      @endif
      @if($ajustes['contacto_correo'])
        <li><a href="mailto:{{ $ajustes['contacto_correo'] }}">{{ $ajustes['contacto_correo'] }}</a></li>
      @endif
      @if($ajustes['contacto_direccion'])
        <li>{{ $ajustes['contacto_direccion'] }}</li>
      @endif
      @if($ajustes['contacto_horario'])
        <li>{{ $ajustes['contacto_horario'] }}</li>
      @endif
    </ul></div>
  </div><small>© {{ now()->year }} {{ $ajustes['sitio_titulo'] }} · <a href="{{ route('aviso.privacidad') }}">Aviso de privacidad</a> · Solo recibimos donaciones en especie.</small></div>
</footer>
