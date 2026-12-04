@extends('layouts.app')
@section('title', 'Inventario | Juventud Iskali')
@section('page-title', $historial ? 'Movimientos de inventario' : 'Inventario')
@section('content')
<div class="main module-page inventario-page">
  @include('partials.topbar')
  <div class="content inventory-page">
    @if (session('success'))
      <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        <ul style="margin:0;padding-left:20px;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    @if ($historial)
      <div class="card module-table-card">
        <div class="card-header module-table-header">
          <h3>Historial de movimientos</h3>
          <div class="toolbar">
            <a class="btn btn-secondary" href="{{ route('inventario.index') }}">Volver al inventario</a>
          </div>
        </div>
        <form method="GET" action="{{ route('inventario.movimientos') }}" class="toolbar module-filter-form">
          <label for="filtro-tipo-bien">Tipo de bien</label>
          <select id="filtro-tipo-bien" name="tipo_bien">
            <option value="">Todos</option>
            @foreach ($inventario as $bien)
              <option value="{{ $bien->id_tipo_bien }}" @selected((string) ($tipoBienSeleccionado ?? '') === (string) $bien->id_tipo_bien)>
                {{ $bien->tipo_bien }}
              </option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-secondary">Filtrar</button>
        </form>
        <div class="module-table-wrap module-movements-table">
          @include('partials.inventario_movimientos')
        </div>
      </div>
    @else
<<<<<<< HEAD
      @php
        $tiposBienTotal = $inventario->count();
        $recibidoTotal = (float) $inventario->sum('cantidad_total_recibida');
        $entregadoTotal = (float) $inventario->sum('cantidad_total_entregada');
        $sinExistenciasTotal = $inventario->filter(fn ($bien) => (float) $bien->cantidad_disponible <= 0)->count();
      @endphp

      <div class="inventory-summary-grid">
        <article class="inventory-summary-card inventory-summary-card--primary">
          <span class="inventory-summary-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
          </span>
          <div class="inventory-summary-copy">
            <span class="inventory-summary-label">Tipos de bien</span>
            <strong class="inventory-summary-value">{{ $tiposBienTotal }}</strong>
            <span class="inventory-summary-note">En catálogo</span>
          </div>
        </article>
        <article class="inventory-summary-card inventory-summary-card--received">
          <span class="inventory-summary-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5m-7 7 7-7 7 7"/></svg>
          </span>
          <div class="inventory-summary-copy">
            <span class="inventory-summary-label">Recibido total</span>
            <strong class="inventory-summary-value">{{ number_format($recibidoTotal, 2) }}</strong>
            <span class="inventory-summary-note">Unidades acumuladas</span>
          </div>
        </article>
        <article class="inventory-summary-card inventory-summary-card--delivered">
          <span class="inventory-summary-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14m7-7-7 7-7-7"/></svg>
          </span>
          <div class="inventory-summary-copy">
            <span class="inventory-summary-label">Entregado total</span>
            <strong class="inventory-summary-value">{{ number_format($entregadoTotal, 2) }}</strong>
            <span class="inventory-summary-note">Unidades distribuidas</span>
          </div>
        </article>
        <article class="inventory-summary-card inventory-summary-card--empty">
          <span class="inventory-summary-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/></svg>
          </span>
          <div class="inventory-summary-copy">
            <span class="inventory-summary-label">Sin existencias</span>
            <strong class="inventory-summary-value">{{ $sinExistenciasTotal }}</strong>
            <span class="inventory-summary-note">Tipos agotados</span>
          </div>
        </article>
      </div>

      <div class="card">
        <div class="card-header">
=======
      <div class="card module-table-card">
        <div class="card-header module-table-header">
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
          <h3>Inventario por tipo de bien</h3>
          <div class="toolbar">
            <a class="btn btn-secondary btn-sm btn-ver" href="{{ route('inventario.movimientos') }}">Ver historial</a>
          </div>
        </div>
<<<<<<< HEAD
        <div class="inventory-table-scroll">
        <table class="inventory-table">
=======
        <div class="module-table-wrap">
        <table class="module-table module-table-inventario">
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
          <thead>
            <tr>
              <th>Tipo de bien</th>
              <th>Unidad de medida</th>
              <th>Recibido</th>
              <th>Entregado</th>
              <th>Disponible</th>
              <th>Estado</th>
              <th>Última actualización</th>
              <th>Actualizado por</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($inventario as $bien)
              @php
                $recibidoBien = (float) $bien->cantidad_total_recibida;
                $disponibleBien = (float) $bien->cantidad_disponible;
                $porcentajeDisponible = $recibidoBien > 0
                  ? min(100, max(0, ($disponibleBien / $recibidoBien) * 100))
                  : 0;
                $estadoDisponible = $disponibleBien <= 0
                  ? 'agotado'
                  : ($porcentajeDisponible < 75 ? 'medio' : 'disponible');
              @endphp
              <tr>
                <td>
                  <span class="inventory-item-name">
                    <span class="inventory-item-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                    </span>
                    <strong>{{ $bien->tipo_bien }}</strong>
                  </span>
                </td>
                <td>{{ $bien->unidad_medida }}</td>
                <td>{{ number_format((float) $bien->cantidad_total_recibida, 2) }}</td>
                <td>{{ number_format((float) $bien->cantidad_total_entregada, 2) }}</td>
                <td>
                  <div class="inventory-available">
                    <strong class="inventory-available-value">{{ number_format($disponibleBien, 2) }}</strong>
                    <span class="inventory-progress-track" role="progressbar" aria-label="Existencias de {{ $bien->tipo_bien }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ number_format($porcentajeDisponible, 0) }}">
                      <span class="inventory-progress-fill" style="width: {{ number_format($porcentajeDisponible, 2, '.', '') }}%;"></span>
                    </span>
                  </div>
                </td>
                <td><span class="inventory-status inventory-status--{{ $estadoDisponible }}">{{ $estadoDisponible === 'agotado' ? 'Agotado' : ($estadoDisponible === 'medio' ? 'Stock medio' : 'Disponible') }}</span></td>
                <td>{{ $bien->ultima_actualizacion ?? '—' }}</td>
                <td>{{ $bien->actualizado_por ?: '—' }}</td>
              </tr>
            @empty
<<<<<<< HEAD
              <tr><td colspan="8" style="text-align:center;color:var(--muted);">No hay tipos de bien registrados.</td></tr>
=======
              <tr><td colspan="7" class="module-empty">No hay tipos de bien registrados.</td></tr>
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
            @endforelse
          </tbody>
        </table>
        </div>
      </div>

      <div class="card module-table-card">
        <div class="card-header module-table-header">
          <h3>Movimientos recientes</h3>
          <a class="btn btn-secondary btn-sm btn-ver" href="{{ route('inventario.movimientos') }}">Ver todos</a>
        </div>
        <div class="module-table-wrap module-movements-table">
          @include('partials.inventario_movimientos')
        </div>
      </div>

      @if (usuarioPuede('inventario', 'editar'))
<<<<<<< HEAD
        <div class="card">
          <div class="card-header">
            <div class="inventory-adjustment-heading">
              <h3>Ajuste manual</h3>
              <p>Actualiza las cantidades y registra el motivo para dejar constancia del cambio.</p>
            </div>
          </div>
          <form class="inventory-adjustment-form" method="POST" action="{{ route('inventario.ajustar') }}" style="padding:16px;">
=======
        <div class="card module-table-card">
          <div class="card-header module-table-header"><h3>Ajuste manual</h3></div>
          <form method="POST" action="{{ route('inventario.ajustar') }}" class="module-adjustment-form">
>>>>>>> ce4867acfa3d99426a7cac45d4931f02c97c398a
            @csrf
            <div class="form-grid">
              <div class="form-group">
                <label for="ajuste-tipo">Tipo de bien *</label>
                <select id="ajuste-tipo" name="id_tipo_bien" required>
                  @foreach ($inventario as $bien)
                    <option value="{{ $bien->id_tipo_bien }}" @selected((string) old('id_tipo_bien') === (string) $bien->id_tipo_bien)>
                      {{ $bien->tipo_bien }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label for="ajuste-recibida">Cantidad recibida nueva *</label>
                <input id="ajuste-recibida" type="number" name="cantidad_total_recibida" min="0" step="0.01" value="{{ old('cantidad_total_recibida') }}" required>
              </div>
              <div class="form-group">
                <label for="ajuste-entregada">Cantidad entregada nueva *</label>
                <input id="ajuste-entregada" type="number" name="cantidad_total_entregada" min="0" step="0.01" value="{{ old('cantidad_total_entregada') }}" required>
              </div>
              <div class="form-group" style="grid-column:1/-1;">
                <label for="ajuste-motivo">Motivo *</label>
                <textarea id="ajuste-motivo" name="motivo" rows="3" required>{{ old('motivo') }}</textarea>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-registrar">Registrar ajuste</button>
          </form>
        </div>
      @endif
    @endif
  </div>
</div>
@endsection
