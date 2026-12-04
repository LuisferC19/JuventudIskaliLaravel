@extends('layouts.portal')
@section('title', 'Mi credencial | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Acceso a la jornada</p><h1>Mi credencial</h1><p>{{ $actividad->titulo }}</p></div>
@endsection
@section('content')
  <section class="tarjeta credencial">
    @if ($credencial)
      <img class="credencial-qr" src="{{ qr_base64($credencial['token']) }}" alt="Código QR de acceso a {{ $actividad->titulo }}">
      <h2>{{ $actividad->titulo }}</h2>
      <p class="pin-etiqueta">Tu PIN</p>
      <p class="pin-grande" aria-label="PIN {{ substr($credencial['pin'], 0, 3) }} {{ substr($credencial['pin'], 3, 3) }}">{{ substr($credencial['pin'], 0, 3) }} <span>{{ substr($credencial['pin'], 3, 3) }}</span></p>
      <p>Sube el brillo de tu pantalla. Si la cámara no lee el QR, dicta tu PIN al coordinador.</p>
      <p>La credencial vence en <strong id="cuenta-regresiva" data-expira="{{ $credencial['expira_en'] }}">--:--:--</strong></p>
      <script>
        const contador = document.getElementById('cuenta-regresiva');
        let intervalo = null;
        const actualizaCuenta = () => {
          const restantes = Math.max(0, Math.floor((new Date(contador.dataset.expira).getTime() - Date.now()) / 1000));
          contador.textContent = `${String(Math.floor(restantes / 3600)).padStart(2, '0')}:${String(Math.floor((restantes % 3600) / 60)).padStart(2, '0')}:${String(restantes % 60).padStart(2, '0')}`;
          if (restantes === 0 && intervalo !== null) window.clearInterval(intervalo);
        };
        actualizaCuenta();
        intervalo = window.setInterval(actualizaCuenta, 1000);
      </script>
    @else
      <div class="aviso aviso-error">{{ $mensaje }}</div>
      <a class="boton boton-secundario" href="{{ route('portal.actividades') }}">Volver a mis actividades</a>
    @endif
  </section>
@endsection
