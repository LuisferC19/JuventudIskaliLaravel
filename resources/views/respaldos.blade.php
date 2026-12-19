@extends('layouts.app')
@section('title', 'Respaldos | Juventud Iskali')
@section('page-title', 'Respaldos')
@section('content')

<div style="display:flex;width:100%;">
  <div class="main">
    @include('partials.topbar')
    <div class="content">
      <div style="margin-bottom:1.1rem;">
        <h2 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:var(--fs-xl);font-weight:700;color:var(--text);margin-bottom:4px;">Respaldos de Base de Datos</h2>
        <p style="font-size:var(--fs-sm);color:var(--muted);max-width:720px;line-height:1.6;">
          Los respaldos SQL comprimidos incluyen datos, omiten columnas calculadas y solo permiten importar tablas y sentencias validadas.
        </p>
        <p class="alert alert-info">
          Las imágenes subidas al sitio (storage/app/public/cms) no se incluyen en el respaldo de la base de datos; cópialas por separado.
        </p>
      </div>
      @error('backup_file')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
      @enderror

      <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">Operaciones registradas</div><div class="kpi-value">{{ $historial->count() }}</div></div>
        <div class="kpi amber"><div class="kpi-label">Base de datos</div><div class="kpi-value" style="font-size:var(--fs-lg);">{{ config('database.connections.'.config('database.default').'.database') }}</div></div>
        <div class="kpi blue"><div class="kpi-label">Formato</div><div class="kpi-value" style="font-size:var(--fs-lg);">SQL.GZ firmado</div></div>
        <div class="kpi danger"><div class="kpi-label">Acceso</div><div class="kpi-value" style="font-size:var(--fs-lg);">Administración / auditoría</div></div>
      </div>

      <div class="card">
        <div class="card-header"><h3>Acciones</h3></div>
        <div class="card-body toolbar" style="padding:16px;">
          @can('permiso', ['respaldos', 'crear'])
            <form method="POST" action="{{ route('respaldos.generar') }}">
              @csrf
              <button type="submit" class="btn btn-primary">Generar respaldo (.sql.gz)</button>
            </form>
          @endcan
          @can('permiso', ['respaldos', 'editar'])
            <form id="form-importar" method="POST" action="{{ route('respaldos.importar') }}" enctype="multipart/form-data">
              @csrf
              <input type="file" name="backup_file" id="backup_file" accept=".gz,.zip,application/gzip,application/zip" required style="display:none;" onchange="document.getElementById('nombre-archivo').textContent=this.files[0]?.name || ''">
              <label for="backup_file" class="btn btn-secondary">Seleccionar respaldo (.sql.gz o .zip)</label>
              <span id="nombre-archivo" style="font-size:var(--fs-xs);color:var(--muted);"></span>
              <button type="submit" class="btn btn-danger" onclick="return confirmarImportacion()">Importar respaldo</button>
              @error('backup_file')<div class="field-error">{{ $message }}</div>@enderror
            </form>
          @endcan
          <span style="font-size:var(--fs-xs);color:var(--muted);max-width:320px;line-height:1.6;">
            Importar reemplaza los datos de las tablas permitidas. Se aceptan archivos .sql.gz validados y ZIP antiguos creados por esta aplicación.
          </span>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3>Respaldos automáticos</h3></div>
        <div class="card-body">
          <div class="kpi-grid">
            <div class="kpi blue">
              <div class="kpi-label">Próximo respaldo semanal</div>
              <div class="kpi-value" style="font-size:var(--fs-lg);">Domingo {{ $panelAutomaticos['proximo_semanal']->format('Y-m-d H:i') }}</div>
            </div>
            <div class="kpi">
              <div class="kpi-label">Último respaldo automático</div>
              <div class="kpi-value" style="font-size:var(--fs-lg);">{{ $panelAutomaticos['ultimo_automatico']?->fechayhora ?? 'Aún no generado' }}</div>
            </div>
            <div class="kpi amber">
              <div class="kpi-label">Retención</div>
              <div class="kpi-value" style="font-size:var(--fs-lg);">{{ $panelAutomaticos['retencion_dias'] }} días</div>
            </div>
            <div class="kpi">
              <div class="kpi-label">Copia maestra (31 de diciembre)</div>
              <div class="kpi-value" style="font-size:var(--fs-lg);">{{ $panelAutomaticos['ultimo_maestro'] ?? 'Última: no generada' }} · Próxima: {{ $panelAutomaticos['proximo_maestro']->format('Y-m-d') }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3>Historial de operaciones</h3></div>
        <div class="card-body" style="padding:0;">
          <div class="module-table-wrap">
          <table>
            <thead><tr><th class="col-nowrap">#</th><th>Tipo</th><th>Operación</th><th>Archivo</th><th class="col-nowrap">Tamaño</th><th>Quién lo generó</th><th class="col-nowrap">Fecha y hora</th><th>Estado</th><th>Descarga</th></tr></thead>
            <tbody>
              @forelse ($historial as $respaldo)
                <tr>
                  <td class="col-nowrap">{{ $respaldo->id }}</td>
                  <td>{{ str_contains($respaldo->nombre_archivo, 'respaldo-maestro-') ? 'Maestro' : (str_contains($respaldo->nombre_archivo, 'respaldo-semanal-') ? 'Semanal' : (str_contains($respaldo->nombre_archivo, 'respaldo-manual-') ? 'Manual' : 'Importación')) }}</td>
                  <td><span class="badge {{ $respaldo->tipo_operacion === 'EXPORTACION' ? 'badge-green' : 'badge-amber' }}">{{ $respaldo->tipo_operacion }}</span></td>
                  <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $respaldo->nombre_archivo }}">{{ $respaldo->nombre_archivo }}</td>
                  <td>{{ $respaldo->tamanio_bytes ? number_format($respaldo->tamanio_bytes / 1024, 1).' KB' : '—' }}</td>
                  <td>{{ $respaldo->usuario_id === null ? 'Automático' : trim(($respaldo->nombre_usuario ?? '').' '.($respaldo->apellido_usuario ?? '')) }}</td>
                  <td style="white-space:nowrap;">{{ \Illuminate\Support\Carbon::parse($respaldo->fechayhora)->format('Y-m-d H:i:s') }}</td>
                  <td>{{ $respaldo->purgado ? 'Purgado por retención' : 'Disponible' }}</td>
                  <td>
                    @if ($respaldo->descargable)
                      <a class="btn btn-secondary" href="{{ route('respaldos.descargar', $respaldo->id) }}">Descargar</a>
                    @else
                      —
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">No hay operaciones registradas.</td></tr>
              @endforelse
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function confirmarImportacion() {
  return confirm('Esta operación reemplazará los datos existentes. ¿Deseas continuar?');
}
</script>
@endsection
