@extends('layouts.app')
@section('title', 'Donaciones | Juventud Iskali')
@section('page-title', 'Donaciones')
@section('content')

<div class="module-page donaciones-page module-reference-page">
  <div class="main">
    @include('partials.topbar')

    <main class="content">
      @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

      <header class="module-page-heading">
        <h1>Donaciones</h1>
        <p>Seguimiento de donaciones recibidas y verificadas</p>
      </header>

      <section class="reference-metrics donations-metrics" aria-label="Resumen de donaciones">
        <article class="reference-metric is-primary">
          <div class="reference-metric-copy"><span>Total donaciones</span><strong>{{ $totalDonaciones }}</strong><small>Registradas</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/donaciones.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Pendientes</span><strong>{{ $donacionesPendientes }}</strong><small>Por recibir</small></div>
          <span class="reference-metric-icon is-amber"><img src="{{ asset('iconos/horario_reloj.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Recibidas</span><strong>{{ $donacionesRecibidas }}</strong><small>Por verificar</small></div>
          <span class="reference-metric-icon is-blue"><img src="{{ asset('iconos/correo_recibido.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Verificadas</span><strong>{{ $donacionesVerificadas }}</strong><small>Confirmadas</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/marca_verificacion.png') }}" alt=""></span>
        </article>
      </section>

      <section class="card reference-list-card" aria-labelledby="donaciones-list-title">
        <div class="card-header reference-list-header">
          <div class="reference-list-top">
            <h2 id="donaciones-list-title">Listado de donaciones</h2>
            <div class="reference-list-actions">
              <label class="reference-search">
                <img src="{{ asset('iconos/buscar_lupa.png') }}" alt="">
                <input type="text" id="buscar-donaciones" placeholder="Buscar donación..." aria-label="Buscar donación" oninput="filtrarTabla(this,'tabla-donaciones')">
              </label>
              @if (usuarioPuede('donaciones', 'crear'))
                <a class="btn btn-primary" href="{{ route('donaciones.create') }}">+ Nueva donación</a>
              @endif
            </div>
          </div>

          <nav class="module-filter-tabs" aria-label="Filtrar donaciones por estado">
            <a class="module-filter-tab {{ $filtroEstado === '' ? 'active' : '' }}" href="{{ route('donaciones.index') }}" @if ($filtroEstado === '') aria-current="page" @endif>Todas · {{ $totalDonaciones }}</a>
            <a class="module-filter-tab {{ $filtroEstado === 'pendiente' ? 'active' : '' }}" href="{{ route('donaciones.index', ['estado' => 'pendiente']) }}" @if ($filtroEstado === 'pendiente') aria-current="page" @endif>Pendientes · {{ $donacionesPendientes }}</a>
            <a class="module-filter-tab {{ $filtroEstado === 'recibida' ? 'active' : '' }}" href="{{ route('donaciones.index', ['estado' => 'recibida']) }}" @if ($filtroEstado === 'recibida') aria-current="page" @endif>Recibidas · {{ $donacionesRecibidas }}</a>
            <a class="module-filter-tab {{ $filtroEstado === 'verificada' ? 'active' : '' }}" href="{{ route('donaciones.index', ['estado' => 'verificada']) }}" @if ($filtroEstado === 'verificada') aria-current="page" @endif>Verificadas · {{ $donacionesVerificadas }}</a>
            <a class="module-filter-tab {{ $filtroEstado === 'rechazada' ? 'active' : '' }}" href="{{ route('donaciones.index', ['estado' => 'rechazada']) }}" @if ($filtroEstado === 'rechazada') aria-current="page" @endif>Rechazadas · {{ $donacionesRechazadas }}</a>
          </nav>
        </div>
        <div class="module-table-wrap reference-table-wrap">
          <table id="tabla-donaciones" class="reference-table donations-table">
            <thead>
              <tr>
                <th scope="col" class="col-nowrap">ID</th>
                <th scope="col">Producto / donador</th>
                <th scope="col">Campaña</th>
                <th scope="col" class="col-nowrap">Cantidad</th>
                <th scope="col" class="col-nowrap">Fecha</th>
                <th scope="col">Estado</th>
                <th scope="col">Registrado por</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($donaciones as $donacion)
                <tr>
                  <td class="col-nowrap"><span class="reference-id">#{{ $donacion->id_donacion }}</span></td>
                  <td class="col-texto">
                    <span class="reference-person-copy">
                      <strong>{{ $donacion->producto ?? 'Donación en especie' }}</strong>
                      <small>{{ trim($donacion->donador) }}</small>
                    </span>
                  </td>
                  <td class="col-texto">{{ $donacion->campana }}</td>
                  <td class="col-nowrap"><strong>{{ $donacion->cantidad }}</strong> {{ $donacion->unidad_medida }}</td>
                  <td class="col-nowrap">{{ $donacion->fecha_recepcion ? \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->locale('es')->translatedFormat('d M Y') : '—' }}</td>
                  <td>
                    <span class="reference-status {{ $donacion->estado === 'verificada' ? 'is-active' : ($donacion->estado === 'rechazada' ? 'is-inactive' : ($donacion->estado === 'recibida' ? 'is-info' : 'is-pending')) }}">
                      {{ ucfirst($donacion->estado) }}
                    </span>
                  </td>
                  <td>{{ trim($donacion->registrado_por) }}</td>
                  <td class="reference-actions">
                    <div class="reference-action-group">
                    <a class="btn btn-secondary btn-sm" href="{{ url('/donaciones/'.$donacion->id_donacion) }}">Ver</a>
                    <a class="btn btn-secondary btn-sm" href="{{ route('donaciones.constancia', $donacion->id_donacion) }}">Constancia</a>
                    @if ($donacion->estado === 'pendiente' && usuarioPuede('donaciones', 'editar'))
                      <a class="btn btn-secondary btn-sm" href="{{ route('donaciones.edit', $donacion->id_donacion) }}">Editar</a>
                    @endif
                    @if (usuarioPuede('donaciones', 'editar'))
                      @php
                        $transiciones = $donacion->estado === 'pendiente' ? ['recibida'] : ($donacion->estado === 'recibida' ? ['verificada', 'rechazada'] : []);
                      @endphp
                      @foreach ($transiciones as $estadoSiguiente)
                        <form method="POST" action="{{ route('donaciones.cambiarEstado', $donacion->id_donacion) }}">
                          @csrf
                          <input type="hidden" name="estado" value="{{ $estadoSiguiente }}">
                          <button class="btn btn-primary btn-sm" type="submit">{{ ucfirst($estadoSiguiente) }}</button>
                        </form>
                      @endforeach
                    @endif
                    @if ($donacion->estado === 'pendiente' && usuarioPuede('donaciones', 'eliminar'))
                      <form method="POST" action="{{ route('donaciones.destroy', $donacion->id_donacion) }}" onsubmit="return confirm('¿Eliminar esta donación pendiente?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-secondary btn-sm" type="submit">Eliminar</button>
                      </form>
                    @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="reference-empty">No hay donaciones para mostrar.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</div>
@endsection
