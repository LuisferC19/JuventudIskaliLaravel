@extends('layouts.app')
@section('title', 'Donadores | Juventud Iskali')
@section('page-title', 'Donadores')
@section('content')

<div class="donadores-page module-reference-page">
  <div class="main">
    @include('partials.topbar')

    <main class="content">
      @php
        $maxPuntos = max(1, (float) $donadores->max('puntos_acumulados'));
        $donadoresPersona = $donadores->where('tipo_persona', 'persona')->count();
        $donadoresOrganizacion = $donadores->where('tipo_persona', 'organizacion')->count();
      @endphp

      <header class="module-page-heading">
        <h1>Donadores</h1>
        <p>Aportantes, niveles y puntos de reconocimiento</p>
      </header>

      <section class="reference-metrics donadores-stats" aria-label="Resumen de donadores">
        <article class="reference-metric is-primary">
          <div class="reference-metric-copy"><span>Donadores totales</span><strong>{{ $totalDonadores }}</strong><small>Registrados</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/patrocinador.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Activos</span><strong>{{ $donadoresActivos }}</strong><small>Con cuenta vigente</small></div>
          <span class="reference-metric-icon"><img src="{{ asset('iconos/marca_verificacion.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Inactivos</span><strong>{{ $donadoresInactivos }}</strong><small>Sin actividad</small></div>
          <span class="reference-metric-icon is-danger"><img src="{{ asset('iconos/Bloqueo_de_cuenta.png') }}" alt=""></span>
        </article>
        <article class="reference-metric">
          <div class="reference-metric-copy"><span>Anónimos</span><strong>{{ $donadoresAnonimos }}</strong><small>Sin identificar</small></div>
          <span class="reference-metric-icon is-amber"><img src="{{ asset('iconos/anonimo.png') }}" alt=""></span>
        </article>
      </section>

      <section class="card reference-list-card" aria-labelledby="donadores-list-title">
        <div class="card-header reference-list-header">
          <div class="reference-list-top">
            <h2 id="donadores-list-title">Donadores registrados</h2>
            <div class="reference-list-actions">
              <label class="reference-search">
                <img src="{{ asset('iconos/buscar_lupa.png') }}" alt="">
                <input type="text" id="buscar-donadores" placeholder="Buscar donador..." aria-label="Buscar donador" oninput="filtrarTabla(this,'tabla-donadores')">
              </label>
              @can('permiso', ['donadores', 'crear'])
                <a href="{{ route('donadores.create') }}" class="btn btn-primary">+ Nuevo donador</a>
              @endcan
            </div>
          </div>

          <div class="module-filter-tabs" data-table-id="tabla-donadores" aria-label="Filtrar donadores por tipo">
            <button type="button" class="module-filter-tab active" data-category="all" aria-pressed="true" onclick="filtrarModulo(this)">Todos · {{ $totalDonadores }}</button>
            <button type="button" class="module-filter-tab" data-category="fisica" aria-pressed="false" onclick="filtrarModulo(this)">Personas físicas · {{ $donadoresFisicos }}</button>
            <button type="button" class="module-filter-tab" data-category="moral" aria-pressed="false" onclick="filtrarModulo(this)">Personas morales · {{ $donadoresMorales }}</button>
            <button type="button" class="module-filter-tab" data-category="grupo" aria-pressed="false" onclick="filtrarModulo(this)">Grupos · {{ $donadoresGrupos }}</button>
            @if ($donadoresPersona > 0)
              <button type="button" class="module-filter-tab" data-category="persona" aria-pressed="false" onclick="filtrarModulo(this)">Personas · {{ $donadoresPersona }}</button>
            @endif
            @if ($donadoresOrganizacion > 0)
              <button type="button" class="module-filter-tab" data-category="organizacion" aria-pressed="false" onclick="filtrarModulo(this)">Organizaciones · {{ $donadoresOrganizacion }}</button>
            @endif
            @if ($donadoresAnonimos > 0)
              <button type="button" class="module-filter-tab" data-category="anonimo" aria-pressed="false" onclick="filtrarModulo(this)">Anónimos · {{ $donadoresAnonimos }}</button>
            @endif
          </div>
        </div>

        <div class="donadores-table-wrap">
          <table id="tabla-donadores" class="donadores-table reference-table">
            <thead>
              <tr>
                <th scope="col">Donador</th>
                <th scope="col">Tipo</th>
                <th scope="col">Teléfono</th>
                <th scope="col">Puntos</th>
                <th scope="col">Nivel</th>
                <th scope="col">Activo</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
            @forelse ($donadores as $donador)
              @php
                $activo = in_array(strtolower((string) data_get($donador, 'activo')), ['1', 'si', 'sí', 'activo', 'true'], true);
                $nombre = ($donador->nombre_completo ?? null) ?: ($donador->razon_social ?? null) ?: trim((($donador->nombre ?? '') . ' ' . ($donador->apellido ?? '')));
                $tipoPersona = (string) data_get($donador, 'tipo_persona', 'anonimo');
                $tipo = match ($tipoPersona) {
                  'fisica' => 'Física',
                  'moral' => 'Moral',
                  'grupo' => 'Grupo',
                  'anonimo' => 'Anónimo',
                  'persona' => 'Persona',
                  'organizacion' => 'Organización',
                  default => 'Desconocido',
                };
                $palabrasNombre = preg_split('/\s+/', trim($nombre ?: 'Donador'));
                $iniciales = strtoupper(substr($palabrasNombre[0] ?? 'D', 0, 1) . substr($palabrasNombre[1] ?? $palabrasNombre[0] ?? 'D', 0, 1));
                $puntos = (float) data_get($donador, 'puntos_acumulados', 0);
                $avancePuntos = min(100, max(0, ($puntos / $maxPuntos) * 100));
                $nivel = (string) data_get($donador, 'nivel', data_get($donador, 'nombre_nivel', '—'));
                $nivelBadge = match (strtolower($nivel)) {
                  'bronce' => 'badge-amber',
                  'plata' => 'badge-gray',
                  'oro' => 'badge-amber',
                  'diamante' => 'badge-blue',
                  default => 'badge-green',
                };
              @endphp
              <tr data-category="{{ $tipoPersona }}">
                <td>
                  <div class="reference-person">
                    <span class="reference-avatar">{{ $iniciales }}</span>
                    <span class="reference-person-copy">
                      <strong>{{ $nombre ?: '—' }}</strong>
                      <small>#{{ data_get($donador, 'id_donador', '—') }} · {{ data_get($donador, 'email', data_get($donador, 'correo', 'Sin correo')) }}</small>
                    </span>
                  </div>
                </td>
                <td><span class="reference-type-badge type-{{ $tipoPersona }}">{{ $tipo }}</span></td>
                <td>{{ data_get($donador, 'telefono', '—') }}</td>
                <td>
                  <div class="reference-points">
                    <strong>{{ number_format($puntos, 0) }}</strong>
                    <span class="reference-points-track"><span style="width: {{ $avancePuntos }}%"></span></span>
                  </div>
                </td>
                <td><span class="badge {{ $nivelBadge }}">{{ $nivel }}</span></td>
                <td><span class="reference-status {{ $activo ? 'is-active' : 'is-inactive' }}">{{ $activo ? 'Sí' : 'No' }}</span></td>
                <td class="reference-actions">
                  <div class="reference-action-group">
                  @can('permiso', ['donadores', 'editar'])
                    <a class="btn btn-secondary btn-sm" href="{{ route('donadores.edit', data_get($donador, 'id_donador')) }}">Editar</a>
                  @endcan
                  @can('permiso', ['donadores', 'eliminar'])
                    <form method="POST" action="{{ route('donadores.destroy', data_get($donador, 'id_donador')) }}" onsubmit="return confirm('¿Eliminar este donador?');">
                      @csrf
                      @method('DELETE')
                      <button class="btn btn-secondary btn-sm" type="submit">Eliminar</button>
                    </form>
                  @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="reference-empty">No hay donadores registrados.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
<<<<<<< HEAD

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#f44336;">{{ $donadoresInactivos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Donadores inactivos</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#2196f3;">{{ $donadoresFisicos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Personas físicas</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#ff9800;">{{ $donadoresMorales }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Personas morales</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#2196f3;">{{ $donadoresGrupos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Grupos</div>
        </div>

        <div class="card" style="flex:1;min-width:150px;padding:20px;text-align:center;">
          <div style="font-size:32px;font-weight:700;color:#607d8b;">{{ $donadoresAnonimos }}</div>
          <div style="font-size:13px;color:var(--muted);margin-top:4px;">Anónimos</div>
        </div>

      </div>

      <div class="card">
        <div class="card-header">
          <h3>Donadores</h3>
          <div class="toolbar">
            <input type="text" class="search-input" placeholder="Buscar donador..." oninput="filtrarTabla(this,'tabla-donadores')">
                          @can('permiso', ['donadores', 'crear'])
                            <a href="{{ route('donadores.create') }}" class="btn btn-primary btn-registrar">+ Nuevo donador</a>
                          @endcan
                      </div>
        </div>

                
        <table id="tabla-donadores">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nombre</th>
              <th>Tipo</th>
              <th>Email</th>
              <th>Teléfono</th>
              <th>Puntos</th>
              <th>Nivel</th>
              <th>Activo</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
          @forelse ($donadores as $donador)
            @php
              $activo = in_array(strtolower((string) data_get($donador, 'activo')), ['1', 'si', 'sí', 'activo', 'true'], true);
              $nombre = ($donador->nombre_completo ?? null) ?: ($donador->razon_social ?? null) ?: trim((($donador->nombre ?? '') . ' ' . ($donador->apellido ?? '')));
              $tipo = match (data_get($donador, 'tipo_persona')) {
                'fisica' => 'Física',
                'moral' => 'Moral',
                'grupo' => 'Grupo',
                'anonimo' => 'Anónimo',
                'persona' => 'Persona',
                'organizacion' => 'Organización',
                default => 'Desconocido',
              };
            @endphp
            <tr>
              <td>{{ data_get($donador, 'id_donador', '—') }}</td>
              <td>{{ $nombre ?: '—' }}</td>
              <td>{{ $tipo }}</td>
              <td>{{ data_get($donador, 'email', data_get($donador, 'correo', '—')) }}</td>
              <td>{{ data_get($donador, 'telefono', '—') }}</td>
              <td>{{ data_get($donador, 'puntos_acumulados', '—') }}</td>
              <td>{{ data_get($donador, 'nivel', data_get($donador, 'nombre_nivel', '—')) }}</td>
              <td>{{ $activo ? 'Sí' : 'No' }}</td>
              <td style="white-space:nowrap;">
                @can('permiso', ['donadores', 'editar'])
                  <a class="btn btn-secondary btn-sm btn-editar" href="{{ route('donadores.edit', data_get($donador, 'id_donador')) }}">Editar</a>
                @endcan
                @can('permiso', ['donadores', 'eliminar'])
                  <form method="POST" action="{{ route('donadores.destroy', data_get($donador, 'id_donador')) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar este donador?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-secondary btn-sm btn-eliminar" type="submit">Eliminar</button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" style="padding:16px;text-align:center;">No hay donadores registrados.</td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>

    </div>
=======
      </section>
    </main>
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
  </div>
</div>

@endsection
