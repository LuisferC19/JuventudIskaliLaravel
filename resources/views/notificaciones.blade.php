@extends('layouts.app')
@section('title', 'Notificaciones | Juventud Iskali')
@section('page-title', 'Notificaciones')
@section('content')

<div style="display:flex;width:100%;">
  <div class="main">
    @include('partials.topbar')
    <div class="content">
      <div class="kpi-grid">
        <div class="kpi">
          <div class="kpi-label">Total notificaciones</div>
          <div class="kpi-value">{{ $notificaciones->count() }}</div>
        </div>
        <div class="kpi amber">
          <div class="kpi-label">No leídas</div>
          <div class="kpi-value">{{ $noLeidas }}</div>
        </div>
        <div class="kpi blue">
          <div class="kpi-label">Leídas</div>
          <div class="kpi-value">{{ $notificaciones->count() - $noLeidas }}</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3>Mis Notificaciones</h3>
          @can('permiso', ['notificaciones', 'editar'])
          @if ($noLeidas > 0)
            <form method="POST" action="{{ route('notificaciones.leer-todas') }}">
              @csrf
              <button class="btn btn-secondary btn-completar" type="submit">Marcar todas como leídas</button>
            </form>
          @endif
          @endcan
        </div>
        <div class="module-table-wrap">
          <table class="notifications-table">
            <thead>
              <tr>
                <th class="col-nowrap">Leída</th>
                <th class="col-nowrap">Tipo</th>
                <th>Asunto</th>
                <th>Mensaje</th>
                <th class="col-nowrap">Canal</th>
                <th class="col-nowrap">Fecha</th>
                <th class="col-nowrap">Acción</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($notificaciones as $notificacion)
                <tr @if (!$notificacion->leida) style="background:rgba(10,175,160,.05);" @endif>
                  <td>
                    @if ($notificacion->leida)
                      <span class="notification-read-label col-nowrap">Leída</span>
                    @else
                      <span class="badge badge-teal">Nueva</span>
                    @endif
                  </td>
                  <td class="col-nowrap"><span class="badge badge-gray" style="text-transform:capitalize;">{{ $notificacion->tipo }}</span></td>
                  <td class="col-texto"><strong>{{ $notificacion->asunto }}</strong></td>
                  <td class="col-texto notification-message" style="color:var(--muted);font-size:var(--fs-sm);">{{ $notificacion->mensaje }}</td>
                  <td class="col-nowrap"><span class="notification-channel">{{ str_replace(',', ', ', $notificacion->canal) }}</span></td>
                  <td class="col-nowrap" style="font-size:var(--fs-xs);color:var(--muted);">{{ \Illuminate\Support\Carbon::parse($notificacion->fecha_envio)->format('d/m/Y H:i') }}</td>
                  <td class="col-nowrap">
                    @if (!$notificacion->leida)
                      @can('permiso', ['notificaciones', 'editar'])
                      <form method="POST" action="{{ route('notificaciones.leer', $notificacion->id_notificacion) }}">
                        @csrf
                        <button class="btn btn-sm btn-secondary btn-completar" type="submit">Marcar leída</button>
                      </form>
                      @else
                        <span class="notification-read-label">—</span>
                      @endcan
                    @else
                      <span class="notification-read-label">—</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">No tienes notificaciones.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
