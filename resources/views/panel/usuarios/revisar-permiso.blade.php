@extends('layouts.panel')
@section('title', 'Revisar permiso de tutor | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="Revisar permiso de tutor"
  subtitulo="#{{ $usuario->id_usuario }} · {{ $usuario->nombre }} {{ $usuario->apellido }} · {{ $usuario->email }}"
  accion="{{ route('usuarios.permiso-tutor.revisar', $usuario->id_usuario) }}"
  metodo="POST"
  guardar="Aprobar permiso"
>
  <div class="form">
    <div class="panel-form-section">Permiso del tutor</div>

    <div class="panel-field panel-field--full">
      <span>Estado actual</span>
      <span class="et et--{{ $permiso->estado === 'aprobado' ? 'ok' : ($permiso->estado === 'rechazado' ? 'bad' : 'w') }}">
        {{ ucfirst($permiso->estado ?? 'sin estado') }}
      </span>
      @if($permiso->motivo_rechazo)
        <small class="panel-field__help">Motivo del rechazo: {{ $permiso->motivo_rechazo }}</small>
      @endif
      @if($permiso->revisado_en)
        <small class="panel-field__help">Revisado el {{ \Illuminate\Support\Carbon::parse($permiso->revisado_en)->locale('es')->isoFormat('DD MMM YYYY') }}.</small>
      @endif
    </div>

    @if($tieneArchivo)
      <div class="panel-field panel-field--full">
        <span>Documento del tutor</span>
        <a class="btn-s" href="{{ $rutaArchivo }}" target="_blank"><x-panel-icono nombre="file"/><span>Abrir permiso (PDF)</span></a>
      </div>
    @else
      <div class="panel-aviso panel-aviso--bad" role="status"><span>!</span><p>No hay archivo de permiso disponible para revisar.</p></div>
    @endif

    <div class="panel-form-section">Decisión sobre el permiso</div>

    <label class="panel-field panel-field--full">
      <span>Acción <em>*</em></span>
      <select id="accion" name="accion" required>
        <option value="">Elige una acción</option>
        <option value="aprobar">Aprobar permiso</option>
        <option value="rechazar">Rechazar permiso</option>
      </select>
      @error('accion')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>

    <label class="panel-field panel-field--full" id="campo-motivo" {{ old('accion') !== 'rechazar' ? 'hidden' : '' }}>
      <span>Motivo del rechazo <em>*</em></span>
      <textarea id="motivo_rechazo" name="motivo_rechazo" rows="3" maxlength="255" placeholder="Escribe por qué se rechaza el permiso.">{{ old('motivo_rechazo') }}</textarea>
      @error('motivo_rechazo')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>

    @if($permiso->estado !== 'aprobado')
      <div class="panel-form-section">Aprobación de la cuenta</div>
      <p class="panel-texto-ayuda">Si apruebas el permiso, la cuenta del voluntario quedará activa automáticamente al aprobarla desde esta misma revisión.</p>
      <button type="button" class="btn-s btn-s--ok" onclick="document.getElementById('form-aprobar-cuenta')?.requestSubmit()">{{ $permiso->estado === 'aprobado' ? 'Cuenta ya aprobada' : 'Aprobar cuenta de usuario' }}</button>
      <form id="form-aprobar-cuenta" method="POST" action="{{ route('usuarios.aprobar', $usuario->id_usuario) }}" style="display:none">
        @csrf
        <button type="submit">Aprobar cuenta de usuario</button>
      </form>
    @endif
  </div>
</x-panel-form-fullscreen>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const accion = document.getElementById('accion');
  const motivo = document.getElementById('campo-motivo');
  const actualizar = () => {
    motivo.hidden = accion.value !== 'rechazar';
    document.querySelector('[name="motivo_rechazo"]').required = accion.value === 'rechazar';
  };
  accion?.addEventListener('change', actualizar);
  actualizar();
});
</script>
@endsection
