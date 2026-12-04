@extends('layouts.portal')
@section('title', 'Portal del donador | Juventud Iskali')
@section('hero')
  <div class="portal-hero-inner">
    <p class="portal-eyebrow">Tu impacto cuenta</p>
    <h1>¡Bienvenido, {{ $nombre }}!</h1>
    <p>Gracias por sumar esfuerzos con Juventud Iskali.</p>
  </div>
@endsection
@section('content')
  @if (! $donador)
    <div class="aviso">Tu cuenta aún no tiene un perfil de donador asociado.</div>
  @else
    <section class="portal-grid portal-grid-two">
      <article class="tarjeta">
        <p class="portal-eyebrow">Tu nivel actual</p>
        <h2>{{ $nivel ?: 'Sin nivel' }}</h2>
        <p>{{ number_format($puntos) }} puntos acumulados</p>
        @if ($siguienteNivel)
          <progress class="barra-progreso" value="{{ $progresoNivel }}" max="100" aria-label="Progreso al siguiente nivel"></progress>
          <p>Te faltan {{ $puntosSiguienteNivel }} puntos para {{ $siguienteNivel->nombre }}.</p>
        @else
          <p>¡Has alcanzado el nivel más alto!</p>
        @endif
      </article>
      <article class="tarjeta">
        <h2>Mis insignias</h2>
        <div class="chips">
          @forelse ($insignias as $insignia)
            <span class="chip">{{ $insignia->nombre }}</span>
          @empty
            <p class="texto-suave">Aún no tienes insignias. Cada aportación suma.</p>
          @endforelse
        </div>
      </article>
    </section>

    <section class="tarjeta">
      <h2>Aportaciones por mes · {{ now()->year }}</h2>
      <div class="grafica-meses" role="img" aria-label="Aportaciones mensuales del año">
        @foreach ($aportacionesPorMes as $mes => $total)
          <div class="mes-columna">
            <span class="mes-valor">{{ $total }}</span>
            <span class="mes-barra"><i class="mes-nivel-{{ min(5, (int) $total) }}"></i></span>
            <span class="mes-etiqueta">{{ \Illuminate\Support\Carbon::create()->month($mes)->locale('es')->translatedFormat('M') }}</span>
          </div>
        @endforeach
      </div>
    </section>

    <section class="tarjeta" id="historial">
      <div class="portal-section-heading">
        <h2>Historial de aportaciones</h2>
        <form class="filtros-portal" method="GET" action="{{ route('portal.donador') }}">
          <label>Campaña
            <select name="campana">
              <option value="">Todas</option>
              @foreach ($campanas as $campana)
                <option value="{{ $campana->id_campana }}" @selected((string) ($filtros['campana'] ?? '') === (string) $campana->id_campana)>{{ $campana->nombre }}</option>
              @endforeach
            </select>
          </label>
          <label>Estado
            <select name="estado">
              <option value="">Todos</option>
              @foreach (['pendiente' => 'Pendiente', 'verificada' => 'Verificada', 'rechazada' => 'Rechazada'] as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $etiqueta }}</option>
              @endforeach
            </select>
          </label>
          <button class="boton boton-secundario" type="submit">Filtrar</button>
        </form>
      </div>
      <div class="lista-reglada">
        @forelse ($aportaciones as $aporte)
          <div class="fila-reglada">
            <div><strong>{{ $aporte->producto }}</strong><small>{{ \Illuminate\Support\Carbon::parse($aporte->fecha_recepcion)->format('d/m/Y') }} · {{ $aporte->cantidad }} {{ $aporte->unidad_medida }}</small></div>
            <div><span class="chip">{{ $aporte->campana ?: 'Sin campaña' }}</span><small>{{ ucfirst($aporte->estado) }}</small></div>
            <a class="boton boton-secundario" href="{{ route('donaciones.constancia', $aporte->id_donacion) }}">Constancia</a>
          </div>
        @empty
          <p class="estado-vacio">No hay aportaciones que coincidan con estos filtros.</p>
        @endforelse
      </div>
    </section>

    <section class="tarjeta" id="diplomas">
      <h2>Mis diplomas</h2>
      <div class="lista-reglada">
        @forelse ($reconocimientos as $reconocimiento)
          <div class="fila-reglada">
            <div><strong>{{ $reconocimiento->folio }}</strong><small>{{ $reconocimiento->nivel ?: 'Reconocimiento' }} · {{ \Illuminate\Support\Carbon::parse($reconocimiento->fecha_emision)->format('d/m/Y') }}</small></div>
            <a class="boton boton-primario" href="{{ route('reconocimientos.pdf', $reconocimiento->id_reconocimiento) }}">Descargar diploma</a>
          </div>
        @empty
          <p class="estado-vacio">Aún no tienes diplomas emitidos.</p>
        @endforelse
      </div>
    </section>
  @endif
@endsection
