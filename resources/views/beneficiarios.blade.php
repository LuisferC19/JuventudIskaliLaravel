@extends('layouts.app')
@section('title', 'Beneficiarios | Juventud Iskali')
@section('page-title', 'Beneficiarios')
@section('content')

<div class="module-page beneficiarios-page module-reference-page">
  <div class="main">
    @include('partials.topbar')

    <main class="content">
      <header class="module-page-heading">
        <h1>Beneficiarios</h1>
        <p>Personas y organizaciones que reciben apoyo</p>
      </header>

      <section class="reference-metrics beneficiaries-metrics" aria-label="Resumen de beneficiarios">
        <article class="reference-metric is-primary">
          <div class="reference-metric-copy"><span>Totales</span><strong>{{ $totalBeneficiarios }}</strong><small>Registrados</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/Beneficiarios.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Activos</span><strong>{{ $beneficiariosActivos }}</strong><small>Estado vigente</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/marca_verificacion.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Inactivos</span><strong>{{ $beneficiariosInactivos }}</strong><small>Datos de baja</small></div>
          <span class="reference-metric-icon is-danger"><img src="{{ asset('iconos/Bloqueo_de_cuenta.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Personas físicas</span><strong>{{ $beneficiariosFisicos }}</strong><small>Individuales</small></div>
          <span class="reference-metric-icon is-blue"><img src="{{ asset('iconos/persona.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Personas morales</span><strong>{{ $beneficiariosMorales }}</strong><small>Organizaciones</small></div>
          <span class="reference-metric-icon is-amber"><img src="{{ asset('iconos/empresa.png') }}" alt=""></span>
        </article>
      </section>

      <section class="card reference-list-card" aria-labelledby="beneficiarios-list-title">
        <div class="card-header reference-list-header">
          <div class="reference-list-top">
            <h2 id="beneficiarios-list-title">Beneficiarios registrados</h2>
            <div class="reference-list-actions">
              <label class="reference-search">
                <img src="{{ asset('iconos/buscar_lupa.png') }}" alt="">
                <input type="text" id="buscar-beneficiarios" placeholder="Buscar beneficiario..." aria-label="Buscar beneficiario" oninput="filtrarTabla(this,'tabla-beneficiarios')">
              </label>
              @can('permiso', ['beneficiarios', 'crear'])
                <a href="{{ route('beneficiarios.create') }}" class="btn btn-primary">+ Registrar</a>
              @endcan
            </div>
          </div>

          <div class="module-filter-tabs" data-table-id="tabla-beneficiarios" aria-label="Filtrar beneficiarios por tipo">
            <button type="button" class="module-filter-tab active" data-category="all" aria-pressed="true" onclick="filtrarModulo(this)">Todos · {{ $totalBeneficiarios }}</button>
            <button type="button" class="module-filter-tab" data-category="fisica" aria-pressed="false" onclick="filtrarModulo(this)">Físicas · {{ $beneficiariosFisicos }}</button>
            <button type="button" class="module-filter-tab" data-category="moral" aria-pressed="false" onclick="filtrarModulo(this)">Morales · {{ $beneficiariosMorales }}</button>
          </div>
        </div>

<<<<<<< HEAD
        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#4caf50;">{{ $beneficiariosActivos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Beneficiarios activos</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#f44336;">{{ $beneficiariosInactivos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Beneficiarios inactivos</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#3f51b5;">{{ $beneficiariosFisicos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Personas físicas</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#ff9800;">{{ $beneficiariosMorales }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Personas morales</div>
        </div>

      </div>

      <!-- Tabla de beneficiarios -->
      <div class="card">
        <div class="card-header">
          <h3>Beneficiarios</h3>
          <div class="toolbar">
            <input type="text" class="search-input" placeholder="Buscar beneficiario..." oninput="filtrarTabla(this,'tabla-beneficiarios')">
                          @can('permiso', ['beneficiarios', 'crear'])
                            <a href="{{ route('beneficiarios.create') }}" class="btn btn-primary btn-registrar">+ Registrar</a>
                          @endcan
                      </div>
        </div>

        
        <div style="overflow-x:auto;">
          <table id="tabla-beneficiarios" style="width:100%;border-collapse:collapse;">
=======
        <div class="reference-table-wrap">
          <table id="tabla-beneficiarios" class="reference-table beneficiaries-table">
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
            <thead>
              <tr>
                <th scope="col">Beneficiario</th>
                <th scope="col">Tipo</th>
                <th scope="col">Edad</th>
                <th scope="col">Comunidad</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
            @forelse ($beneficiarios as $beneficiario)
              @php
                $estado = data_get($beneficiario, 'activo', data_get($beneficiario, 'estado'));
                $activo = in_array(strtolower((string) $estado), ['1', 'si', 'sí', 'activo', 'true'], true);
                $nombre = ($beneficiario->nombre_completo ?? null) ?: ($beneficiario->razon_social ?? null) ?: trim((($beneficiario->nombre ?? '') . ' ' . ($beneficiario->apellido ?? '')));
                $tipoPersona = (string) data_get($beneficiario, 'tipo_persona', '');
                $tipo = match ($tipoPersona) {
                  'fisica' => 'Física',
                  'moral' => 'Moral',
                  default => ucfirst($tipoPersona ?: 'Sin tipo'),
                };
                $palabrasNombre = preg_split('/\s+/', trim($nombre ?: 'Beneficiario'));
                $iniciales = strtoupper(substr($palabrasNombre[0] ?? 'B', 0, 1) . substr($palabrasNombre[1] ?? $palabrasNombre[0] ?? 'B', 0, 1));
                $creado = data_get($beneficiario, 'created_at');
                $fechaCreado = $creado ? \Illuminate\Support\Carbon::parse($creado)->format('d/m/Y') : '—';
              @endphp
              <tr data-category="{{ $tipoPersona }}">
                <td>
                  <div class="reference-person">
                    <span class="reference-avatar">{{ $iniciales }}</span>
                    <span class="reference-person-copy">
                      <strong>{{ $nombre ?: '—' }}</strong>
                      <small>#{{ data_get($beneficiario, 'id_beneficiario', '—') }} · {{ data_get($beneficiario, 'telefono', 'Sin teléfono') }} · {{ data_get($beneficiario, 'registrado_por', data_get($beneficiario, 'nombre_registrador', 'No disponible')) }} · {{ $fechaCreado }}</small>
                    </span>
                  </div>
                </td>
                <td><span class="reference-type-badge type-{{ $tipoPersona }}">{{ $tipo }}</span></td>
                <td>{{ data_get($beneficiario, 'edad') ?? '—' }}</td>
                <td>{{ data_get($beneficiario, 'comunidad', data_get($beneficiario, 'nombre_comunidad', '—')) }}</td>
                <td><span class="reference-status {{ $activo ? 'is-active' : 'is-inactive' }}">{{ $activo ? 'Activo' : 'Inactivo' }}</span></td>
                <td class="reference-actions">
                  <div class="reference-action-group">
                  @can('permiso', ['beneficiarios', 'editar'])
                    <a class="btn btn-secondary btn-sm btn-editar" href="{{ route('beneficiarios.edit', data_get($beneficiario, 'id_beneficiario')) }}">Editar</a>
                  @endcan
                  @can('permiso', ['beneficiarios', 'eliminar'])
                    <form method="POST" action="{{ route('beneficiarios.destroy', data_get($beneficiario, 'id_beneficiario')) }}" onsubmit="return confirm('¿Eliminar este beneficiario?');">
                      @csrf
                      @method('DELETE')
                      <button class="btn btn-secondary btn-sm btn-eliminar" type="submit">Eliminar</button>
                    </form>
                  @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="reference-empty">No hay beneficiarios registrados.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</div>

@endsection
