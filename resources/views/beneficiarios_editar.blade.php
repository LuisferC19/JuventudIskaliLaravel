@extends('layouts.app')
@section('title', 'Editar beneficiario | Juventud Iskali')
@section('page-title', 'Editar beneficiario')
@section('content')

<div style="display:flex;width:100%;">
  
  <div class="main">
    @include('partials.topbar')
    
    <div class="content" style="padding:24px;">

      <!-- Breadcrumb -->
      <div style="margin-bottom:16px;font-size:var(--fs-sm);color:var(--muted);">
        <a href="{{ route('beneficiarios.index') }}" style="color:var(--primary);text-decoration:none;">Beneficiarios</a>
        <span style="margin:0 8px;opacity:.5;">›</span>
        <span>Editar Beneficiario</span>
      </div>

      <div class="card form-card" style="max-width:960px;">
        <div class="card-header">
          <h3>Editar Beneficiario</h3>
                      <span style="font-size:var(--fs-xs);color:var(--muted);">
              ID #{{ $beneficiario->id_beneficiario }} ·
              Creado: {{ $beneficiario->created_at?->format('d/m/Y') ?? '—' }}            </span>
                  </div>

        <div class="card-body" style="padding:24px;">

          
          <form method="POST" action="{{ route('beneficiarios.update', $beneficiario->id_beneficiario) }}" id="form-beneficiario" data-validate="true">
            @csrf
            @method('PUT')

            <!-- SELECTOR TIPO -->
            <div class="form-group" style="margin-bottom:20px;">
              <label style="color:var(--muted);display:block;margin-bottom:6px;">
                Tipo de Beneficiario <span style="color:#f44336;">*</span>
              </label>
              <select id="tipo_persona" name="tipo_persona" required onchange="toggleTipoBeneficiario()"
                      style="width:100%;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:var(--fs-base);outline:none;">
                <option value="fisica" @selected(old('tipo_persona', $beneficiario->tipo_persona) === 'fisica')>Persona Física (individuo / familia)</option>
                <option value="moral" @selected(old('tipo_persona', $beneficiario->tipo_persona) === 'moral')>Persona Moral (albergue, escuela, organización)</option>
              </select>
              <div class="field-error">@error('tipo_persona'){{ $message }}@enderror</div>
            </div>

            <!-- ═══ PERSONA FÍSICA ═══ -->
            <div id="fisica-fields" style="display:block;">
              <div style="background:rgba(10,175,160,.04);border:1px solid rgba(10,175,160,.12);border-radius:10px;padding:16px;margin-bottom:16px;">
                <div style="font-size:var(--fs-lg);font-weight:600;color:var(--primary);letter-spacing:normal;text-transform:none;margin-bottom:14px;">
                  Datos personales
                </div>
                <div class="form-grid">

                  <div class="form-group">
                    <label for="nombre">Nombre <span style="color:#f44336;">*</span></label>
                    <input type="text" id="nombre" name="nombre"
                           value="{{ old('nombre', data_get($beneficiario, 'fisico.nombre')) }}"
                           placeholder="Nombre(s)"
                           autocomplete="given-name"
                           data-rules="required|alpha|min:2|max:100|no_special"
                           data-msg_alpha="Solo letras y espacios. No uses números ni símbolos especiales.">
                    <div class="field-error">@error('nombre'){{ $message }}@enderror</div>
                  </div>

                  <div class="form-group">
                    <label for="apellido">Apellido <span style="color:#f44336;">*</span></label>
                    <input type="text" id="apellido" name="apellido"
                           value="{{ old('apellido', data_get($beneficiario, 'fisico.apellido')) }}"
                           placeholder="Apellido(s)"
                           autocomplete="family-name"
                           data-rules="required|alpha|min:2|max:100|no_special">
                    <div class="field-error">@error('apellido'){{ $message }}@enderror</div>
                  </div>

                  <div class="form-group">
                    <label for="edad">Edad</label>
                    <input type="number" id="edad" name="edad"
                           value="{{ old('edad', data_get($beneficiario, 'fisico.edad')) }}"
                           placeholder="Ej: 34"
                           min="0" max="150"
                           data-rules="numeric|min_val:0|max_val:150"
                           data-msg_max_val="La edad no puede superar 150 años.">
                    <div class="field-error">@error('edad'){{ $message }}@enderror</div>
                  </div>

                  <div class="form-group">
                    <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                           value="{{ old('fecha_nacimiento', data_get($beneficiario, 'fisico.fecha_nacimiento')?->format('Y-m-d')) }}"
                           data-rules="date">
                    <div class="field-error">@error('fecha_nacimiento'){{ $message }}@enderror</div>
                  </div>

                  <div class="form-group full">
                    <label for="curp">CURP</label>
                    <input type="text" id="curp" name="curp"
                           value="{{ old('curp', data_get($beneficiario, 'fisico.curp')) }}"
                           placeholder="HEGJ830428HMNRRL05"
                           maxlength="18"
                           style="text-transform:uppercase;"
                           data-rules="curp"
                           oninput="this.value=this.value.toUpperCase()">
                    <div class="field-error">@error('curp'){{ $message }}@enderror</div>
                  </div>

                </div>
              </div>
            </div>

            <!-- ═══ PERSONA MORAL ═══ -->
            <div id="moral-fields" style="display:none;">
              <div style="background:rgba(232,160,32,.04);border:1px solid rgba(232,160,32,.15);border-radius:10px;padding:16px;margin-bottom:16px;">
                <div style="font-size:var(--fs-lg);font-weight:600;color:var(--amber);letter-spacing:normal;text-transform:none;margin-bottom:14px;">
                  Datos de la organización
                </div>
                <div class="form-grid">

                  <div class="form-group full">
                    <label for="razon_social">Razón Social / Nombre de la organización <span style="color:#f44336;">*</span></label>
                    <input type="text" id="razon_social" name="razon_social"
                           value="{{ old('razon_social', data_get($beneficiario, 'moral.razon_social')) }}"
                           placeholder="Ej: Albergue Esperanza A.C."
                           data-rules="required|min:3|max:150|no_special">
                    <div class="field-error">@error('razon_social'){{ $message }}@enderror</div>
                  </div>

                  <div class="form-group">
                    <label for="rfc">RFC</label>
                    <input type="text" id="rfc" name="rfc"
                           value="{{ old('rfc', data_get($beneficiario, 'moral.rfc')) }}"
                           placeholder="RFC (12 caracteres)"
                           maxlength="13"
                           style="text-transform:uppercase;"
                           data-rules="rfc_moral"
                           oninput="this.value=this.value.toUpperCase()">
                    <div class="field-error">@error('rfc'){{ $message }}@enderror</div>
                  </div>

                </div>
              </div>
            </div>

            <!-- ═══ DATOS COMUNES ═══ -->
            <div style="background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:16px;">
              <div style="font-size:var(--fs-lg);font-weight:600;color:var(--muted);letter-spacing:normal;text-transform:none;margin-bottom:14px;">
                Ubicación y contacto
              </div>
              <div class="form-grid">

                <div class="form-group full">
                  <label for="id_comunidad">Comunidad <span style="color:#f44336;">*</span></label>
                  <select id="id_comunidad" name="id_comunidad" required
                          style="width:100%;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:var(--fs-base);outline:none;">
                    <option value="">— Selecciona una comunidad —</option>
                    @foreach ($comunidades as $comunidad)
                      <option value="{{ $comunidad->id_comunidad }}" @selected(old('id_comunidad', $beneficiario->id_comunidad) == $comunidad->id_comunidad)>{{ $comunidad->nombre }}</option>
                    @endforeach
                                      </select>
                  <div class="field-error">@error('id_comunidad'){{ $message }}@enderror</div>
                </div>

                <div class="form-group full">
                  <label for="direccion">Dirección</label>
                  <input type="text" id="direccion" name="direccion"
                         value="{{ old('direccion', $beneficiario->direccion) }}"
                         placeholder="Calle, número, colonia"
                         data-rules="max:255|no_special">
                  <div class="field-error">@error('direccion'){{ $message }}@enderror</div>
                </div>

                <div class="form-group">
                  <label for="telefono">Teléfono</label>
                  <input type="tel" id="telefono" name="telefono"
                         value="{{ old('telefono', $beneficiario->telefono) }}"
                         placeholder="222 123 4567"
                         maxlength="15"
                         data-rules="phone">
                  <div class="field-error">@error('telefono'){{ $message }}@enderror</div>
                </div>

                <div class="form-group">
                  <label for="estado">Estado del beneficiario <span style="color:#f44336;">*</span></label>
                  <select id="estado" name="estado" required
                          style="width:100%;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:var(--fs-base);outline:none;">
                    <option value="activo" @selected(old('estado', $beneficiario->estado) === 'activo')>Activo</option>
                    <option value="en_espera" @selected(old('estado', $beneficiario->estado) === 'en_espera')>En espera</option>
                    <option value="inactivo" @selected(old('estado', $beneficiario->estado) === 'inactivo')>Inactivo</option>
                  </select>
                  <div class="field-error">@error('estado'){{ $message }}@enderror</div>
                </div>

              </div>
            </div>

            <!-- Botones -->
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
              <a href="{{ route('beneficiarios.index') }}"
                 class="btn btn-cancelar"
                 style="padding:9px 12px;border-radius:10px;border:1px solid var(--border);background:transparent;color:var(--text);font-size:var(--fs-base);font-weight:500;text-decoration:none;">
                Cancelar
              </a>
              <button type="submit" class="btn btn-primary btn-editar" style="padding:10px 28px;">
                Actualizar beneficiario              </button>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function toggleTipoBeneficiario() {
  const tipo = document.getElementById('tipo_persona').value;
  document.getElementById('fisica-fields').style.display = tipo === 'fisica' ? 'block' : 'none';
  document.getElementById('moral-fields').style.display  = tipo === 'moral'  ? 'block' : 'none';

  // Ajustar reglas según el tipo seleccionado
  const nombre      = document.getElementById('nombre');
  const apellido    = document.getElementById('apellido');
  const razon       = document.getElementById('razon_social');

  if (tipo === 'fisica') {
    nombre.dataset.rules   = 'required|alpha|min:2|max:100|no_special';
    apellido.dataset.rules = 'required|alpha|min:2|max:100|no_special';
    razon.dataset.rules    = '';
  } else {
    nombre.dataset.rules   = '';
    apellido.dataset.rules = '';
    razon.dataset.rules    = 'required|min:3|max:150|no_special';
  }
}

document.addEventListener('DOMContentLoaded', toggleTipoBeneficiario);
</script>

@endsection
