@extends('layouts.app')
@section('title', 'Usuarios | Juventud Iskali')
@section('page-title', 'Usuarios')
@section('content')

<div class="module-page usuarios-page">
  <div class="main">
    @include('partials.topbar')

    <div class="content">
      <div class="kpi-grid module-stats-grid">
        <div class="kpi"><div class="kpi-label">Usuarios totales</div><div class="kpi-value">{{ $totalUsuarios }}</div></div>
        <div class="kpi"><div class="kpi-label">Activos</div><div class="kpi-value">{{ $usuariosActivos }}</div></div>
        <div class="kpi amber"><div class="kpi-label">Pendientes</div><div class="kpi-value">{{ $usuariosPendientes }}</div></div>
        <div class="kpi danger"><div class="kpi-label">Bloqueados</div><div class="kpi-value">{{ $usuariosBloqueados }}</div></div>
        <div class="kpi pink"><div class="kpi-label">Inactivos</div><div class="kpi-value">{{ $usuariosInactivos }}</div></div>
      </div>

      <div class="card module-table-card">
        <div class="card-header module-table-header">
          <h3>Gestión de usuarios</h3>
          <div class="toolbar module-toolbar">
            <input
              type="text"
              class="search-input"
              id="buscar-usuarios"
              placeholder="Buscar por nombre, email o rol…"
              oninput="filtrarTabla(this,'tabla-usuarios')"
            >
            @can('permiso', ['usuarios', 'crear'])
              <button class="btn btn-primary btn-icon btn-registrar" type="button" onclick="openModal('modal-crear-usuario')">
             <img src="{{ asset('iconos/Nuevo.png') }}" alt="Nuevo" style="width:16px;height:16px;">
              Nuevo Usuario
              </button>
            @endcan
          </div>
        </div>

        <div class="module-table-wrap">
          <table id="tabla-usuarios" class="module-table module-table-usuarios">
            <thead>
              <tr style="background:var(--surface,#f5f5f5);border-bottom:2px solid var(--border,#ddd);">
                <th class="col-nowrap">ID</th>
                <th>Nombre completo</th>
                <th>Correo electrónico</th>
                <th>Rol</th>
                <th>Estado</th>
                <th class="col-nowrap">Creado</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($usuarios as $usuario)
                @php
                  $nombre = trim(($usuario->nombre ?? '') . ' ' . ($usuario->apellido ?? ''));
                  $badgeEstatus = match ($usuario->estatus) {
                    'ACTIVO' => 'badge-green',
                    'PENDIENTE' => 'badge-amber',
                    'BLOQUEADO' => 'badge-red',
                    default => 'badge-gray',
                  };
                @endphp
                <tr>
                  <td class="col-nowrap">#{{ $usuario->id_usuario }}</td>
                  <td class="module-primary-cell col-texto">
                    <div class="usuario-identity">
                      <div class="usuario-avatar">
                        {{ strtoupper(substr($usuario->nombre ?? '', 0, 1) . substr($usuario->apellido ?? '', 0, 1)) }}
                      </div>
                      <strong>{{ $nombre ?: '—' }}</strong>
                    </div>
                  </td>
                  <td class="col-texto">{{ $usuario->email }}</td>
                  <td>
                    <span class="badge badge-blue">{{ $usuario->rol ?? 'Sin rol' }}</span>
                  </td>
                  <td>
                    <span class="badge {{ $badgeEstatus }}">{{ ucfirst(strtolower($usuario->estatus)) }}</span>
                  </td>
                  <td class="col-nowrap">{{ $usuario->created_at ? \Illuminate\Support\Carbon::parse($usuario->created_at)->format('d/m/Y') : '—' }}</td>
                  <td class="module-actions">
                    @can('permiso', ['usuarios', 'editar'])
                      <a class="btn btn-secondary btn-sm btn-editar" href="{{ route('usuarios.edit', $usuario->id_usuario) }}">Editar</a>
                    @endcan
                    @can('permiso', ['users.approve'])
                      @if ($usuario->estatus === 'PENDIENTE')
                        <form method="POST" action="{{ route('usuarios.aprobar', $usuario->id_usuario) }}" style="display:inline;">
                          @csrf
                          <button class="btn btn-secondary btn-sm btn-aprobar" type="submit">Aprobar</button>
                        </form>
                      @endif
                    @endcan
                    @can('permiso', ['users.block'])
                      @if ($usuario->estatus === 'BLOQUEADO')
                        <form method="POST" action="{{ route('usuarios.desbloquear', $usuario->id_usuario) }}" style="display:inline;">
                          @csrf
                          <button class="btn btn-secondary btn-sm btn-aprobar" type="submit">Desbloquear</button>
                        </form>
                      @endif
                    @endcan
                    @can('permiso', ['usuarios', 'eliminar'])
                      @if ((int) $usuario->id_usuario !== (int) auth()->id())
                        <form method="POST" action="{{ route('usuarios.destroy', $usuario->id_usuario) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar este usuario?');">
                          @csrf
                          @method('DELETE')
                          <button class="btn btn-secondary btn-sm btn-eliminar" type="submit">Eliminar</button>
                        </form>
                      @endif
                    @endcan
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="module-empty">No hay usuarios registrados.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- ── Pie de tabla ── -->
        <div class="usuarios-table-footer">
          <span><strong>{{ $totalUsuarios }}</strong> usuario(s) registrado(s)</span>
        </div>

      </div><!-- /card tabla -->

    </div><!-- /content -->
  </div><!-- /main -->
</div>

<div class="modal-overlay" id="modal-crear-usuario" style="{{ $errors->any() ? 'display:flex;' : 'display:none;' }}">
  <div class="modal" style="max-width:560px;width:95%;">

    <div class="modal-header">
      <h3>
        <img src="{{ asset('iconos/agregar_usuario_circulo.png') }}" alt="Nuevo usuario" style="width:24px;height:24px;">
        Crear Nuevo Usuario
      </h3>
      <button class="btn btn-secondary btn-sm btn-icon" onclick="closeModal('modal-crear-usuario')">✕</button>
    </div>

    <form method="POST" action="{{ route('usuarios.store') }}">
      @csrf

      <!-- CORRECCIÓN #5: Token CSRF (faltaba en el modal de crear) -->
      
      <div class="modal-body">
        <div class="form-grid">

          <!-- Nombre -->
          <div class="form-group">
            <label for="c_nombre">Nombre <span style="color:#f44336;">*</span></label>
            <input type="text"
                   id="c_nombre"
                   name="nombre"
                   value="{{ old('nombre') }}"
                   placeholder="Ej: Juan"
                   maxlength="100"
                   required
                   autocomplete="given-name"
                   data-rules="required|alpha|min:2|max:100|no_special"
                   data-msg_required="El nombre es obligatorio."
                   data-msg_alpha="Solo letras y espacios. No uses números ni símbolos."
                   data-msg_min="El nombre debe tener al menos 2 caracteres."
                   data-msg_no_special="No se permiten caracteres especiales.">
            <div class="field-error">@error('nombre'){{ $message }}@enderror</div>
          </div>

          <!-- Apellido -->
          <div class="form-group">
            <label for="c_apellido">Apellido <span style="color:#f44336;">*</span></label>
            <input type="text"
                   id="c_apellido"
                   name="apellido"
                   value="{{ old('apellido') }}"
                   placeholder="Ej: García López"
                   maxlength="100"
                   required
                   autocomplete="family-name"
                   data-rules="required|alpha|min:2|max:100|no_special"
                   data-msg_required="El apellido es obligatorio."
                   data-msg_alpha="Solo letras y espacios. No uses números ni símbolos."
                   data-msg_min="El apellido debe tener al menos 2 caracteres."
                   data-msg_no_special="No se permiten caracteres especiales.">
            <div class="field-error">@error('apellido'){{ $message }}@enderror</div>
          </div>

          <!-- Email -->
          <div class="form-group full">
            <label for="c_email">Correo Electrónico <span style="color:#f44336;">*</span></label>
            <input type="email"
                   id="c_email"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="correo@iskalli.mx"
                   maxlength="150"
                   required
                   autocomplete="email"
                   data-rules="required|email|max:150"
                   data-msg_required="El correo electrónico es obligatorio."
                   data-msg_email="Ingresa un correo válido (ej: correo@dominio.com)."
                   data-msg_max="El correo no puede superar 150 caracteres.">
            <div class="field-error">@error('email'){{ $message }}@enderror</div>
          </div>

          <!-- Contraseña -->
          <div class="form-group">
            <label for="c_password">Contraseña <span style="color:#f44336;">*</span></label>
            <input type="password"
                   id="c_password"
                   name="password"
                   placeholder="Mínimo 6 caracteres"
                   minlength="6"
                   required
                   autocomplete="new-password"
                   data-rules="required|min:6"
                   data-msg_required="La contraseña es obligatoria."
                   data-msg_min="La contraseña debe tener al menos 6 caracteres.">
            <div class="field-error">@error('password'){{ $message }}@enderror</div>
          </div>

          <!-- Confirmar contraseña -->
          <div class="form-group">
            <label for="c_confirmar">Confirmar Contraseña <span style="color:#f44336;">*</span></label>
            <input type="password"
                   id="c_confirmar"
                   name="confirmar_password"
                   placeholder="Repite la contraseña"
                   minlength="6"
                   required
                   autocomplete="new-password"
                   data-rules="required|match:c_password"
                   data-msg_required="Confirma la contraseña."
                   data-msg_match="Las contraseñas no coinciden.">
            <div class="field-error">@error('confirmar_password'){{ $message }}@enderror</div>
          </div>

          <!-- Rol -->
          <div class="form-group full">
            <label for="c_rol">Rol del Usuario <span style="color:#f44336;">*</span></label>
            <select id="c_rol" name="id_rol" required
                    data-rules="required"
                    data-msg_required="Debes seleccionar un rol.">
              <option value="">— Selecciona un rol —</option>
              @foreach ($roles as $rol)
                <option value="{{ $rol->id_rol }}" data-slug="{{ $rol->slug }}" @selected(old('id_rol') == $rol->id_rol)>{{ $rol->nombre }}</option>
              @endforeach
            </select>
            <div class="field-error">@error('id_rol'){{ $message }}@enderror</div>
          </div>

          <!-- Estatus -->
          <div class="form-group">
            <label for="c_estatus">Estatus del usuario <span style="color:#f44336;">*</span></label>
            <select id="c_estatus" name="estatus" required>
              @foreach (['ACTIVO', 'PENDIENTE', 'INACTIVO', 'BLOQUEADO'] as $estatus)
                <option value="{{ $estatus }}" @selected(old('estatus', 'ACTIVO') === $estatus)>{{ ucfirst(strtolower($estatus)) }}</option>
              @endforeach
            </select>
            <div class="field-error">@error('estatus'){{ $message }}@enderror</div>
          </div>

          <!-- Sede -->
          <div class="form-group full" id="c_campo-sede" style="display:none;">
            <label for="c_sede">Sede <span style="color:#f44336;">*</span></label>
            <select id="c_sede" name="sede">
              <option value="">— Selecciona una sede —</option>
              @foreach (['san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas'] as $valorSede => $nombreSede)
                <option value="{{ $valorSede }}" @selected(old('sede') === $valorSede)>{{ $nombreSede }}</option>
              @endforeach
            </select>
            <div class="field-error">@error('sede'){{ $message }}@enderror</div>
          </div>

        </div><!-- /form-grid -->
      </div><!-- /modal-body -->

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('modal-crear-usuario')">
          Cancelar
        </button>
        <button type="submit" class="btn btn-primary btn-registrar">
          <img src="{{ asset('iconos/aprobado_carpeta.png') }}" alt="Guardar" style="width:16px;height:16px;">
          Guardar Usuario
        </button>
      </div>

    </form>
  </div><!-- /modal -->
</div><!-- /modal-overlay -->

<script>
document.addEventListener('DOMContentLoaded', function () {
  var rol = document.getElementById('c_rol');
  var campoSede = document.getElementById('c_campo-sede');
  var sede = document.getElementById('c_sede');
  function actualizarSede() {
    var coordinador = rol && rol.selectedOptions[0] && rol.selectedOptions[0].dataset.slug === 'coordinador';
    campoSede.style.display = coordinador ? '' : 'none';
    sede.required = coordinador;
    if (!coordinador) sede.value = '';
  }
  if (rol && campoSede && sede) {
    rol.addEventListener('change', actualizarSede);
    actualizarSede();
  }

  var overlay = document.getElementById('modal-crear-usuario');
  if (overlay) {
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closeModal('modal-crear-usuario');
    });
  }
});
</script>

@endsection
