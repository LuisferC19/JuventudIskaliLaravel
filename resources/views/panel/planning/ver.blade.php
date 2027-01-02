@extends('layouts.panel')
@section('title', $actividad->titulo.' | Juventud Iskali')
@section('content')
@php
  $zonaTexto = ['san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas'];
  $estadoClase = ['planeada' => 'n', 'en_curso' => 'w', 'completada' => 'ok', 'cancelada' => 'bad'];
  $empieza = $actividad->fecha_inicio;
  $termina = $actividad->fecha_fin;
  $regreso = route('planning.index', ['mes' => $empieza->month, 'anio' => $empieza->year]);
@endphp
<div class="capa capa--full panel-fullscreen panel-fullscreen--ver">
  <div class="pantalla">
    <header class="pantalla__cab">
      <a class="pantalla__volver" href="{{ $regreso }}">‹ Volver</a>
      <span class="pantalla__ico"><x-panel-icono nombre="calendar"/></span>
      <div><h2>{{ $actividad->titulo }}</h2><small>{{ $empieza->locale('es')->isoFormat('D MMM YYYY') }} · {{ $zonaTexto[$actividad->zona] ?? $actividad->zona }}</small></div>
    </header>
    <div class="pantalla__cuerpo pantalla__cuerpo--ver">
      <section class="card ancho"><h2>De qué trata</h2><p>{{ $actividad->descripcion ?: 'Sin descripción todavía.' }}</p></section>
      <section class="card">
        <h2>Datos</h2>
        <dl class="datos">
          <div><dt>Empieza</dt><dd>{{ $empieza->locale('es')->isoFormat('D MMM YYYY') }} · {{ $empieza->format('H:i') }}</dd></div>
          <div><dt>Termina</dt><dd>{{ ! $termina ? '—' : ($termina->isSameDay($empieza) ? $termina->format('H:i') : $termina->locale('es')->isoFormat('D MMM YYYY').' · '.$termina->format('H:i')) }}</dd></div>
          <div><dt>Puntos</dt><dd>{{ $actividad->puntos }}</dd></div>
          <div><dt>Estado</dt><dd><span class="et et--{{ $estadoClase[$actividad->estado] ?? 'n' }}">{{ ucfirst(str_replace('_',' ',$actividad->estado)) }}</span></dd></div>
          <div><dt>Inscritos</dt><dd>{{ $inscritos }}</dd></div>
          <div><dt>En la página</dt><dd>{{ $actividad->publicar_en_web ? 'Sí' : 'No' }}</dd></div>
        </dl>
      </section>
      <section class="card">
        <h2>Quién asistió</h2>
        @if($asistentes->isEmpty())
          <p style="color:var(--muted)">Todavía nadie.</p>
        @else
          <ul class="lista">
            @foreach($asistentes as $a)
              <li class="fila"><div class="fila__txt"><strong>{{ $a->nombre }} {{ $a->apellido }}</strong><small>Con {{ $a->metodo }}</small></div></li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>
    <footer class="pantalla__pie">
      @can('permiso',['planning','editar'])<a class="btn-s" href="{{ route('planning.edit', $actividad->id_actividad) }}">Editar</a>@endcan
      <a class="btn-s" href="{{ $regreso }}">Cerrar</a>
    </footer>
  </div>
</div>
@endsection
