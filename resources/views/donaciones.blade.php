@extends('layouts.app')
@section('title', 'Donaciones | Juventud Iskali')
@section('page-title', 'Donaciones')
@section('content')
<<<<<<< HEAD
<div style="display:flex;width:100%;"><div class="main">
  @include('partials.topbar')
  <div class="content">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="kpi-grid">
      <div class="kpi"><div class="kpi-label">Total donaciones</div><div class="kpi-value">{{ $totalDonaciones }}</div></div>
      <div class="kpi amber"><div class="kpi-label">Pendientes</div><div class="kpi-value">{{ $donacionesPendientes }}</div></div>
      <div class="kpi blue"><div class="kpi-label">Recibidas</div><div class="kpi-value">{{ $donacionesRecibidas }}</div></div>
      <div class="kpi"><div class="kpi-label">Verificadas</div><div class="kpi-value">{{ $donacionesVerificadas }}</div></div>
    </div>
    <div class="card">
      <div class="card-header">
        <h3>Donaciones</h3>
        <div class="toolbar">
          <input type="text" class="search-input" placeholder="Buscar..." oninput="filtrarTabla(this,'tabla-donaciones')">
          <form method="GET" action="{{ route('donaciones.index') }}"><select name="estado" onchange="this.form.submit()" style="width:150px;">
            <option value="">Todos los estados</option>
            @foreach (['pendiente', 'recibida', 'verificada', 'rechazada'] as $estado)
              <option value="{{ $estado }}" @selected($filtroEstado === $estado)>{{ ucfirst($estado) }}</option>
            @endforeach
          </select></form>
          @if (usuarioPuede('donaciones', 'crear'))<a class="btn btn-primary btn-registrar" href="{{ route('donaciones.create') }}">+ Nueva donación</a>@endif
        </div>
      </div>
      <table id="tabla-donaciones">
        <thead><tr><th>ID</th><th>Donador</th><th>Producto</th><th>Cantidad</th><th>Fecha recepción</th><th>Campaña</th><th>Registrado por</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
          @forelse ($donaciones as $donacion)
            <tr>
              <td>#{{ $donacion->id_donacion }}</td>
              <td>{{ trim($donacion->donador) }}</td>
              <td>{{ $donacion->producto ?? '—' }}</td>
              <td>{{ $donacion->cantidad }} {{ $donacion->unidad_medida }}</td>
              <td>{{ $donacion->fecha_recepcion }}</td>
              <td>{{ $donacion->campana }}</td>
              <td>{{ trim($donacion->registrado_por) }}</td>
              <td><span class="badge {{ $donacion->estado === 'verificada' ? 'badge-green' : ($donacion->estado === 'rechazada' ? 'badge-red' : ($donacion->estado === 'recibida' ? 'badge-blue' : 'badge-amber')) }}">{{ ucfirst($donacion->estado) }}</span></td>
              <td style="white-space:nowrap;">
                <a class="btn btn-secondary btn-sm btn-ver" href="{{ url('/donaciones/'.$donacion->id_donacion) }}">Ver</a>
                <a class="btn btn-secondary btn-sm btn-comprobante" href="{{ route('donaciones.constancia', $donacion->id_donacion) }}">Constancia</a>
                @if ($donacion->estado === 'pendiente' && usuarioPuede('donaciones', 'editar'))
                  <a class="btn btn-secondary btn-sm btn-editar" href="{{ route('donaciones.edit', $donacion->id_donacion) }}">Editar</a>
                @endif
                @if (usuarioPuede('donaciones', 'editar'))
                  @php
                    $transiciones = $donacion->estado === 'pendiente' ? ['recibida'] : ($donacion->estado === 'recibida' ? ['verificada', 'rechazada'] : []);
                  @endphp
                  @foreach ($transiciones as $estadoSiguiente)
                    <form method="POST" action="{{ route('donaciones.cambiarEstado', $donacion->id_donacion) }}" style="display:inline;">
                      @csrf
                      <input type="hidden" name="estado" value="{{ $estadoSiguiente }}">
                      <button class="btn btn-primary btn-sm {{ $estadoSiguiente === 'verificada' ? 'btn-aprobar' : ($estadoSiguiente === 'rechazada' ? 'btn-cancelar' : 'btn-completar') }}" type="submit">{{ ucfirst($estadoSiguiente) }}</button>
                    </form>
                  @endforeach
                @endif
                @if ($donacion->estado === 'pendiente' && usuarioPuede('donaciones', 'eliminar'))
                  <form method="POST" action="{{ route('donaciones.destroy', $donacion->id_donacion) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar esta donación pendiente?')">
                    @csrf @method('DELETE')<button class="btn btn-secondary btn-sm btn-eliminar" type="submit">Eliminar</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="9">No hay donaciones para mostrar.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
=======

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
        <div class="reference-table-wrap">
          <table id="tabla-donaciones" class="reference-table donations-table">
            <thead>
              <tr>
                <th scope="col">ID</th>
                <th scope="col">Producto / donador</th>
                <th scope="col">Campaña</th>
                <th scope="col">Cantidad</th>
                <th scope="col">Fecha</th>
                <th scope="col">Estado</th>
                <th scope="col">Registrado por</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($donaciones as $donacion)
                <tr>
                  <td><span class="reference-id">#{{ $donacion->id_donacion }}</span></td>
                  <td>
                    <span class="reference-person-copy">
                      <strong>{{ $donacion->producto ?? 'Donación en especie' }}</strong>
                      <small>{{ trim($donacion->donador) }}</small>
                    </span>
                  </td>
                  <td>{{ $donacion->campana }}</td>
                  <td><strong>{{ $donacion->cantidad }}</strong> {{ $donacion->unidad_medida }}</td>
                  <td>{{ $donacion->fecha_recepcion ? \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->locale('es')->translatedFormat('d M Y') : '—' }}</td>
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
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
  </div>
</div>
@endsection
