@extends('layouts.panel')
@section('title','Planning | Juventud Iskali')
@section('content')
@php
  use Illuminate\Support\Carbon;
  $zonaClase = ['san_martin' => 'z-sm', 'tlaxcala' => 'z-tx', 'ambas' => 'z-am'];
  $zonaTexto = ['san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas'];
  $estadoClase = ['planeada' => 'n', 'en_curso' => 'w', 'completada' => 'ok', 'cancelada' => 'bad'];
  $porDia = $actividades->groupBy(fn ($a) => Carbon::parse($a->fecha_inicio)->day);
  $anterior = $fechaCalendario->subMonthNoOverflow();
  $posterior = $fechaCalendario->addMonthNoOverflow();
  $puedeCrear = auth()->user()->can('permiso', ['planning', 'crear']);
@endphp
<div class="panel-page">
  <header class="pagh">
    <div>
      <h1>Planning</h1>
      <p>Arma el calendario y revisa qué actividad sigue.</p>
    </div>
    @if($puedeCrear)
      <a class="btn-p" href="{{ route('planning.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva actividad</span></a>
    @endif
  </header>

  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif

  @if($siguiente)
    @php
      $inicioSiguiente = Carbon::parse($siguiente->fecha_inicio);
      $faltan = (int) now()->startOfDay()->diffInDays($inicioSiguiente->copy()->startOfDay());
    @endphp
    <section class="sigue">
      <div class="sigue__d"><b>{{ $faltan }}</b><span>{{ $faltan === 1 ? 'día' : 'días' }}</span></div>
      <div>
        <small>Lo que sigue</small>
        <h2>{{ $siguiente->titulo }}</h2>
        <p>{{ $inicioSiguiente->locale('es')->isoFormat('D MMM YYYY') }} · {{ $inicioSiguiente->format('H:i') }} · {{ $zonaTexto[$siguiente->zona] ?? $siguiente->zona }} · +{{ $siguiente->puntos }} puntos</p>
      </div>
      <a class="hb" href="{{ route('planning.show', $siguiente->id_actividad) }}">Ver actividad</a>
    </section>
  @endif

  <div class="g">
    <section class="card c8">
      <div class="card__cab" style="display:flex;justify-content:space-between;align-items:center;gap:.5rem">
        <h2>{{ ucfirst($fechaCalendario->locale('es')->isoFormat('MMMM [de] YYYY')) }}</h2>
        <div class="planning-acciones">
          <a class="btn-s" href="{{ route('planning.index', ['mes' => $anterior->month, 'anio' => $anterior->year]) }}" aria-label="Mes anterior">‹</a>
          <a class="btn-s" href="{{ route('planning.index', ['mes' => $posterior->month, 'anio' => $posterior->year]) }}" aria-label="Mes siguiente">›</a>
        </div>
      </div>
      <div class="cal">
        @foreach(['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $nombreDia)<b>{{ $nombreDia }}</b>@endforeach
        @for($i = 1; $i < $fechaCalendario->dayOfWeekIso; $i++)<span></span>@endfor
        @for($dia = 1; $dia <= $fechaCalendario->daysInMonth; $dia++)
          @php
            $fecha = $fechaCalendario->setDay($dia);
            $delDia = $porDia->get($dia, collect());
            $clases = 'dia'.($fecha->isToday() ? ' hoy' : '').($delDia->isNotEmpty() ? ' con' : '');
          @endphp
          @if($puedeCrear)
            <a class="{{ $clases }}" href="{{ route('planning.create', ['fecha' => $fecha->toDateString()]) }}" aria-label="Agregar actividad el {{ $fecha->locale('es')->isoFormat('D MMM YYYY') }}">{{ $dia }}@foreach($delDia as $evento)<i class="{{ $zonaClase[$evento->zona] ?? '' }}" title="{{ $evento->titulo }}">{{ $evento->titulo }}</i>@endforeach</a>
          @else
            <span class="{{ $clases }}">{{ $dia }}@foreach($delDia as $evento)<i class="{{ $zonaClase[$evento->zona] ?? '' }}" title="{{ $evento->titulo }}">{{ $evento->titulo }}</i>@endforeach</span>
          @endif
        @endfor
      </div>
      <div class="zonas">
        <span class="z-sm">San Martín</span><span class="z-tx">Tlaxcala</span><span class="z-am">Ambas</span>
        @if($puedeCrear)<small style="color:var(--muted)">Toca un día para agregar algo.</small>@endif
      </div>
    </section>

    <section class="card c4">
      <h2 style="margin-bottom:.9rem">Actividades del mes · {{ $actividades->count() }}</h2>
      @if($actividades->isEmpty())
        <div class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>Mes libre</strong><br><span>Todavía no hay actividades.</span></div>
      @else
        <ul class="lista">
          @foreach($actividades as $actividad)
            @php
              $inicio = Carbon::parse($actividad->fecha_inicio);
            @endphp
            <li class="act {{ $zonaClase[$actividad->zona] ?? '' }}">
              <div class="fecha"><b>{{ $inicio->format('d') }}</b><span>{{ rtrim($inicio->locale('es')->isoFormat('MMM'), '.') }}</span></div>
              <div class="fila__txt">
                <strong>{{ $actividad->titulo }}</strong>
                <small>{{ $zonaTexto[$actividad->zona] ?? $actividad->zona }} · {{ $actividad->puntos }} pts</small>
                <span class="et et--{{ $estadoClase[$actividad->estado] ?? 'n' }}">{{ ucfirst(str_replace('_',' ',$actividad->estado)) }}</span>
              </div>
              <div class="acc-t">
                <a class="btn-i" href="{{ route('planning.show', $actividad->id_actividad) }}" title="Ver detalle" aria-label="Ver detalle"><x-panel-icono nombre="eye"/></a>
                @can('permiso',['planning','editar'])<a class="btn-i" href="{{ route('planning.edit', $actividad->id_actividad) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="edit"/></a>@endcan
                @can('permiso',['planning','eliminar'])
                  <x-panel-confirmar titulo="¿Eliminar esta actividad?" :texto="$actividad->titulo" :accion="route('planning.destroy', $actividad->id_actividad)" metodo="DELETE" boton="Sí, eliminar" peligro="true" title="Eliminar" aria-label="Eliminar"><x-panel-icono nombre="trash"/></x-panel-confirmar>
                @endcan
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
</div>
@endsection
