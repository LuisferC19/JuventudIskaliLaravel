@extends('layouts.app')
@section('title', 'Mi portal de donador | Juventud Iskali')
@section('page-title', 'Mi portal de donador')
@section('content')
<div style="display:flex;width:100%;"><div class="main">
  @include('partials.topbar')
  <div class="content">
    <div class="kpi-grid">
      <div class="kpi"><div class="kpi-label">Mis donaciones</div><div class="kpi-value">{{ $donaciones->count() }}</div></div>
      <div class="kpi blue"><div class="kpi-label">Puntos acumulados</div><div class="kpi-value">{{ $puntos }}</div></div>
    </div>
    <div class="card">
      <div class="card-header"><h3>Historial de mis donaciones</h3></div>
      <table>
        <thead><tr><th>Fecha</th><th>Campaña</th><th>Detalle</th><th>Estado</th></tr></thead>
        <tbody>
          @forelse ($donaciones as $donacion)
            <tr>
              <td>{{ \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->format('d/m/Y') }}</td>
              <td>{{ $donacion->campana ?? 'Sin campaña' }}</td>
              <td>
                @if ($donacion->cantidad !== null)
                  {{ $donacion->detalle_especie ?: 'Donación en especie' }} — {{ $donacion->cantidad }} {{ $donacion->unidad_medida }}
                @else
                  Donación registrada
                @endif
              </td>
              <td>{{ ucfirst($donacion->estado) }}</td>
            </tr>
          @empty
            <tr><td colspan="4">Aún no tienes donaciones registradas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div></div>
@endsection
