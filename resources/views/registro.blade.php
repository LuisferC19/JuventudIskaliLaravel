@extends('layouts.app')
@section('title', 'Registro | Juventud Iskali')
@section('content')
<div class="login-container" style="max-width:480px;">
  <div class="login-header">
    <div class="login-brand">Juventud Iskali<span>.</span></div>
    <h1 class="login-title">Crear cuenta</h1>
    <p class="login-subtitle">Únete al equipo de Fundación Iskali</p>
  </div>

  <div class="register-note">
    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
      <circle cx="8" cy="8" r="6"/>
      <path d="M8 6V8M8 10V10.5"/>
    </svg>
    <span>El acceso al sistema es aprobado por un administrador. Al registrarte, tu cuenta quedará pendiente de activación.</span>
  </div>

  
  
  @if (session('success'))
    <div class="success-message" role="status">
      <span class="success-icon" aria-hidden="true">✓</span>
      <div class="notice-text">{{ session('success') }}</div>
    </div>
  @endif

  <form method="POST" action="{{ route('registro.store') }}" id="registerForm">
    @csrf
    
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="nombre">Nombre(s)</label>
        <input type="text" id="nombre" name="nombre" class="form-input" value="{{ old('nombre') }}" placeholder="Ana" maxlength="100" required>
        @error('nombre')<div class="error-message">{{ $message }}</div>@enderror
      </div>
      <div class="form-group">
        <label class="form-label" for="apellido">Apellido(s)</label>
        <input type="text" id="apellido" name="apellido" class="form-input" value="{{ old('apellido') }}" placeholder="García" maxlength="100" required>
        @error('apellido')<div class="error-message">{{ $message }}</div>@enderror
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="email">Correo Electrónico</label>
      <input type="email" id="email" name="email" class="form-input" value="{{ old('email') }}" placeholder="tu@correo.com" maxlength="150" required>
      @error('email')<div class="error-message">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
      <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento</label>
      <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-input" value="{{ old('fecha_nacimiento') }}" max="{{ now()->toDateString() }}" required>
      @error('fecha_nacimiento')<div class="error-message">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
      <label class="form-label" for="telefono_contacto">Teléfono (opcional)</label>
      <input type="tel" id="telefono_contacto" name="telefono_contacto" class="form-input" value="{{ old('telefono_contacto') }}" maxlength="20">
      @error('telefono_contacto')<div class="error-message">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
      <label class="form-label" for="zona_asignada">¿En qué zona quieres participar?</label>
      <select id="zona_asignada" name="zona_asignada" class="form-input" required>
        <option value="">Selecciona una zona...</option>
        <option value="san_martin" @selected(old('zona_asignada') === 'san_martin')>San Martín Texmelucan</option>
        <option value="tlaxcala" @selected(old('zona_asignada') === 'tlaxcala')>Tlaxcala</option>
      </select>
      @error('zona_asignada')<div class="error-message">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Contraseña</label>
      <input type="password" id="password" name="password" class="form-input" placeholder="Mínimo 8 caracteres" required>
      @error('password')<div class="error-message">{{ $message }}</div>@enderror
      <p class="password-hint">Usa al menos 8 caracteres, una mayúscula y un número.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="password_confirm">Confirmar contraseña</label>
      <input type="password" id="password_confirm" name="password_confirm" class="form-input" placeholder="Repite tu contraseña" required>
      @error('password_confirm')<div class="error-message">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn-login">Solicitar acceso</button>

    <p class="login-link-note">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
  </form>

  <div class="login-footer">
    <a href="{{ route('landing') }}">← Volver al inicio</a>
  </div>
</div>

<div id="passwordMismatchNotice" class="success-message password-mismatch" role="alert" style="display:none;">
  <span class="error-icon" aria-hidden="true">!</span>
  <div class="error-text">
    <strong>Las contraseñas no coinciden</strong>
    <span>Revisa ambos campos antes de continuar.</span>
  </div>
</div>

<script>
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
  const pwd = document.getElementById('password').value;
  const confirm = document.getElementById('password_confirm').value;
  if (pwd !== confirm) {
    e.preventDefault();
    const notice = document.getElementById('passwordMismatchNotice');
    notice.style.display = 'flex';
    notice.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
});
</script>
@endsection
