@extends('layouts.panel')
@section('title', 'Panel principal | Juventud Iskali')
@section('content')
<header class="hero rise">
  <div style="flex:1;min-width:16rem">
    <small>Panel principal</small>
    <h1>¿Cómo va todo?</h1>
    <p>Revisa las cuentas, la seguridad y las copias de la información.</p>
  </div>
  <div class="acc">
    <a class="hb" href="{{ route('respaldos.index') }}"><x-panel-icono nombre="db"/> Ver respaldos</a>
    <a class="hb hb--l" href="{{ route('usuarios.index') }}"><x-panel-icono nombre="users"/> Ver usuarios</a>
  </div>
</header>

<div class="kpis">
  @foreach ([
    ['Cuentas activas', $activas, $nuevasMes.' creadas este mes', 'users', 'lila'],
    ['Cuentas con intentos fallidos', $conIntentos, $conIntentos ? 'Revisar' : 'Todo bien', 'shield', 'magenta'],
    ['Cuentas bloqueadas', $bloqueadas, $bloqueadas ? 'Revisar' : 'Sin cambios', 'alert', 'gris'],
    ['Respaldos guardados', $respaldos, $respaldos ? 'Registrados' : 'Aún no hay', 'db', 'azul'],
  ] as [$titulo, $numero, $nota, $icono, $color])
    <article class="card kpi kpi--{{ $color }} rise">
      <div class="kpi__top"><span class="kpi__lbl">{{ $titulo }}</span><span class="kpi__ico"><x-panel-icono :nombre="$icono"/></span></div>
      <div class="kpi__num">{{ $numero }}</div>
      <div class="kpi__pie"><span class="chip">{{ $nota }}</span></div>
    </article>
  @endforeach
</div>

<div class="g">
  <section class="card rise c8">
    <div class="card__cab"><h2>Cambios registrados por día</h2><small>Últimos 7 días</small></div>
    @php($maximo = max(1, $dias->max('total')))
    <div class="barras">
      @foreach ($dias as $i => $dia)
        <div class="col" title="{{ $dia['total'] }} cambios"><div class="barra {{ $dia['total'] === $maximo ? 'barra--top' : '' }}" style="height:{{ round($dia['total'] / $maximo / 1.12 * 100) }}%;--i:{{ $i }}"></div></div>
      @endforeach
    </div>
    <div class="eje">@foreach ($dias as $dia)<span>{{ $dia['nombre'] }}</span>@endforeach</div>
    @if ($dias->sum('total') === 0)<p class="vacio-panel">Aún no hay cambios esta semana.</p>@endif
  </section>

  <section class="card rise c4">
    <div class="card__cab"><h2>Cuentas por rol</h2></div>
    @php($totalRoles = max(1, $roles->sum('total')))
    <ul class="prog">
      @foreach ($roles as $i => $rol)
        <li><div class="prog__t"><span>{{ $rol->nombre }}</span><small>{{ $rol->total }}</small></div><div class="prog__b"><i style="--p:{{ round($rol->total / $totalRoles * 100) }}%;--i:{{ $i }}"></i></div></li>
      @endforeach
    </ul>
  </section>

  <section class="card rise c7">
    <div class="card__cab"><h2>Actividad reciente</h2></div>
    @if ($actividad->isEmpty())
      <p class="vacio-panel">Todavía no hay cambios registrados.</p>
    @else
      <div class="scroll"><table class="tabla">
        <thead><tr><th>Fecha</th><th>Qué pasó</th><th>Cuenta</th></tr></thead>
        <tbody>@foreach ($actividad as $fila)<tr><td>{{ $fila['fecha'] }}</td><td>{{ $fila['evento'] }}</td><td>{{ $fila['cuenta'] }}</td></tr>@endforeach</tbody>
      </table></div>
    @endif
  </section>

  <section class="card rise c5">
    <div class="card__cab"><h2>Estado del sistema</h2></div>
    <ul class="lista">
      <li class="fila"><span class="burbuja-i tono-teal"><x-panel-icono nombre="db" class="ico--s"/></span><div class="fila__txt"><strong>Último respaldo</strong><small>{{ $ultimoRespaldo ? \Carbon\Carbon::parse($ultimoRespaldo->fechayhora)->format('d/m/Y H:i') : 'Todavía no se ha hecho ninguno' }}</small></div><span class="et et--{{ $ultimoRespaldo ? 'ok' : 'w' }}">{{ $ultimoRespaldo ? 'OK' : 'Pendiente' }}</span></li>
      <li class="fila"><span class="burbuja-i tono-lila"><x-panel-icono nombre="calendar" class="ico--s"/></span><div class="fila__txt"><strong>Copia grande del año</strong><small>31 de diciembre</small></div></li>
      <li class="fila"><span class="burbuja-i tono-magenta"><x-panel-icono nombre="shield" class="ico--s"/></span><div class="fila__txt"><strong>Intentos fallidos</strong><small>{{ $conIntentos }} {{ $conIntentos === 1 ? 'cuenta' : 'cuentas' }}</small></div><span class="et et--{{ $conIntentos ? 'bad' : 'ok' }}">{{ $conIntentos ? 'Revisar' : 'Bien' }}</span></li>
    </ul>
  </section>
</div>
@endsection
