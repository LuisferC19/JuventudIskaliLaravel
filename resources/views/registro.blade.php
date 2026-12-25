@extends('layouts.app')
@section('title', 'Crear cuenta | Juventud Iskali')
@section('body-class', 'auth-register')
@section('content')
@php
  $rolInicial = $rolInicial ?? old('rol');
  $tipoInicial = old('tipo_persona');
  $configCuenta = [
      'rol' => $rolInicial,
      'tipo_persona' => $tipoInicial,
      'paso' => $errors->hasAny(['nombre','apellido','fecha_nacimiento','telefono_contacto','curp','razon_social','rfc','nombre_grupo','representante']) ? 0 : ($errors->has('zona_asignada') ? 1 : 2),
      'nombre' => old('nombre',''),
      'apellido' => old('apellido',''),
      'fecha_nacimiento' => old('fecha_nacimiento',''),
      'telefono_contacto' => old('telefono_contacto',''),
      'zona_asignada' => old('zona_asignada',''),
      'email' => old('email',''),
      'curp' => old('curp',''),
      'rfc' => old('rfc',''),
      'razon_social' => old('razon_social',''),
      'representante_legal' => old('representante_legal',''),
      'giro_comercial' => old('giro_comercial',''),
      'nombre_grupo' => old('nombre_grupo',''),
      'representante' => old('representante',''),
      'telefono' => old('telefono',''),
  ];
@endphp
<main class="b" x-data="cuentaForm(@js($configCuenta))" @input="intento = false" :data-intento="intento">
  <span class="forma g1"></span><span class="forma g2"></span><span class="forma g3"></span>
  <button type="button" class="tema" @click="$store.tema.alternar()" :aria-label="$store.tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'">
    <svg x-show="$store.tema.valor !== 'dark'" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    <svg x-show="$store.tema.valor === 'dark'" x-cloak viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
  </button>
  <div class="b__col">
    <div class="b__asoma">
      <p class="burbuja" x-text="iskiTexto" aria-live="polite"></p>
      <div class="b__iski"><x-iski :estado="'iskiEstado'" /></div>
    </div>
    <section class="b__tarjeta" aria-labelledby="titulo">
      <noscript>
        <h1 id="titulo">Crear cuenta</h1>
        <p class="lead">Elige cómo quieres sumarte:</p>
        <div class="rol-cards">
          <a class="rol-card" href="{{ route('registro', ['rol'=>'voluntario']) }}"><b>Quiero ser voluntaria/o</b><span>Participa en jornadas y sumas puntos.</span></a>
          <a class="rol-card" href="{{ route('registro', ['rol'=>'donador']) }}"><b>Quiero donar</b><span>Todas las donaciones son en especie.</span></a>
        </div>
      </noscript>

      <div x-show="!rol && !enviado">
        <h1 id="titulo">Crear cuenta</h1>
        <p class="lead">Elige cómo quieres sumarte al colectivo.</p>
        <div class="rol-cards">
          <button type="button" class="rol-card" @click="elegir('voluntario')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.6-9.2-9A5.2 5.2 0 0 1 12 6.6 5.2 5.2 0 0 1 21.2 12C19 16.4 12 21 12 21z"/></svg>
            <b>Quiero ser voluntaria/o</b><span>Participa en jornadas, suma puntos y canjea premios.</span>
          </button>
          <button type="button" class="rol-card" @click="elegir('donador')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8"/></svg>
            <b>Quiero donar</b><span>Aporta en especie y consulta tu historial y diplomas.</span>
          </button>
        </div>
        @if ($rolInicial !== null)
          <script>document.currentScript.closest('[x-data]')?.removeAttribute('x-cloak')</script>
        @endif
      </div>

      <div x-show="rol && !enviado" x-cloak>
        @if ($rolInicial === 'donador')
          <h1>Registro de donador</h1>
        @else
          <h1 x-text="rol === 'donador' ? 'Registro de donador' : 'Únete como voluntaria o voluntario'"></h1>
        @endif
        <p class="lead" x-text="rol === 'donador' ? 'Tu registro nos ayuda a darte seguimiento y reconocerte.' : 'Llena tu solicitud; la Directiva la revisa antes de activar tu cuenta.'"></p>
        @if (session('success'))
          <div class="aviso aviso--ok" role="status" x-init="enviado = true"><span class="aviso__ico">✓</span><div><strong>Solicitud enviada</strong><span>{{ session('success') }}</span></div></div>
        @endif
        @if ($errors->any())
          <div class="aviso aviso--error" role="alert"><span class="aviso__ico">!</span><div><strong>No pudimos enviar tu solicitud</strong><span>Revisa los campos marcados y vuelve a intentarlo.</span></div></div>
        @endif

        <ol class="stepper" aria-label="Progreso del registro">
          <template x-for="(item, index) in pasos" :key="item">
            <li :class="{ activo: index === paso, listo: index < paso }"><span class="stepper__n" x-text="index < paso ? '✓' : index + 1"></span><span class="stepper__t" x-text="item"></span></li>
          </template>
        </ol>

        <form x-ref="form" method="POST" action="{{ route('registro.store') }}" @submit.prevent="siguiente()" novalidate>
          @csrf
          <input type="hidden" name="rol" :value="rol">

          <div class="panel-paso" x-show="paso === 0" x-cloak>
            <template x-if="rol === 'voluntario'">
              <div>
                <div class="dos">
                  <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="100" autocomplete="given-name" x-model="data.nombre" @blur="tocar('nombre')" required>@error('nombre')<p class="campo__msg">{{ $message }}</p>@enderror</div>
                  <div class="campo"><label for="apellido">Apellidos</label><input id="apellido" name="apellido" value="{{ old('apellido') }}" maxlength="100" autocomplete="family-name" x-model="data.apellido" @blur="tocar('apellido')" required>@error('apellido')<p class="campo__msg">{{ $message }}</p>@enderror</div>
                </div>
                <div class="dos">
                  <div class="campo"><label for="fecha_nacimiento">Fecha de nacimiento</label><input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="{{ old('fecha_nacimiento') }}" :max="hoy" x-model="data.fecha_nacimiento" required>@error('fecha_nacimiento')<p class="campo__msg">{{ $message }}</p>@enderror</div>
                  <div class="campo"><label for="telefono_contacto">Teléfono <span class="opt">(opcional)</span></label><input id="telefono_contacto" name="telefono_contacto" type="tel" value="{{ old('telefono_contacto') }}" maxlength="20" autocomplete="tel" x-model="data.telefono_contacto"></div>
                </div>
              </div>
            </template>

            <template x-if="rol === 'donador'">
              <div>
                <div class="campo">
                  <span class="grupo-l">Tipo de donador</span>
                  <div class="opciones">
                    <label class="op"><input type="radio" name="tipo_persona" value="fisica" x-model="data.tipo_persona" @change="configurarPasos()"><span>Persona física</span></label>
                    <label class="op"><input type="radio" name="tipo_persona" value="moral" x-model="data.tipo_persona" @change="configurarPasos()"><span>Persona moral</span></label>
                    <label class="op"><input type="radio" name="tipo_persona" value="grupo" x-model="data.tipo_persona" @change="configurarPasos()"><span>Grupo</span></label>
                  </div>
                  @error('tipo_persona')<p class="campo__msg">{{ $message }}</p>@enderror
                </div>
                <div x-show="data.tipo_persona === 'fisica'">
                  <div class="dos"><div class="campo"><label for="nombre_d">Nombre</label><input id="nombre_d" name="nombre" value="{{ old('nombre') }}" maxlength="100" x-model="data.nombre"></div><div class="campo"><label for="apellido_d">Apellidos</label><input id="apellido_d" name="apellido" value="{{ old('apellido') }}" maxlength="100" x-model="data.apellido"></div></div>
                  <div class="dos"><div class="campo"><label for="curp">CURP</label><input id="curp" name="curp" value="{{ old('curp') }}" maxlength="18" autocapitalize="characters" x-model="data.curp"></div><div class="campo"><label for="fecha_nacimiento_d">Fecha de nacimiento</label><input id="fecha_nacimiento_d" name="fecha_nacimiento" type="date" value="{{ old('fecha_nacimiento') }}" x-model="data.fecha_nacimiento"></div></div>
                </div>
                <div x-show="data.tipo_persona === 'moral'">
                  <div class="campo"><label for="razon_social">Razón social</label><input id="razon_social" name="razon_social" value="{{ old('razon_social') }}" maxlength="200" x-model="data.razon_social"></div>
                  <div class="dos"><div class="campo"><label for="rfc">RFC</label><input id="rfc" name="rfc" value="{{ old('rfc') }}" maxlength="13" autocapitalize="characters" x-model="data.rfc"></div><div class="campo"><label for="representante_legal">Representante legal</label><input id="representante_legal" name="representante_legal" value="{{ old('representante_legal') }}" maxlength="150" x-model="data.representante_legal"></div></div>
                  <div class="campo"><label for="giro_comercial">Giro comercial</label><input id="giro_comercial" name="giro_comercial" value="{{ old('giro_comercial') }}" maxlength="150" x-model="data.giro_comercial"></div>
                </div>
                <div x-show="data.tipo_persona === 'grupo'">
                  <div class="campo"><label for="nombre_grupo">Nombre del grupo</label><input id="nombre_grupo" name="nombre_grupo" value="{{ old('nombre_grupo') }}" maxlength="150" x-model="data.nombre_grupo"></div>
                  <div class="campo"><label for="representante">Representante</label><input id="representante" name="representante" value="{{ old('representante') }}" maxlength="150" x-model="data.representante"></div>
                </div>
                <div class="nota"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 10v6M12 7v.01"/></svg><span>Todas las donaciones son en especie. No pedimos datos bancarios ni dinero.</span></div>
              </div>
            </template>
          </div>

          <div class="panel-paso" x-show="paso === 1" x-cloak>
            <template x-if="rol === 'voluntario'">
              <div class="campo"><span class="grupo-l">Sede donde quieres participar</span><div class="opciones"><label class="op"><input type="radio" name="zona_asignada" value="san_martin" x-model="data.zona_asignada"><span>San Martín Texmelucan</span></label><label class="op"><input type="radio" name="zona_asignada" value="tlaxcala" x-model="data.zona_asignada"><span>Tlaxcala</span></label></div>@error('zona_asignada')<p class="campo__msg">{{ $message }}</p>@enderror</div>
            </template>
            <template x-if="rol === 'donador'">
              <div>
                <div class="campo"><label for="telefono">Teléfono</label><input id="telefono" name="telefono" type="tel" value="{{ old('telefono') }}" maxlength="20" inputmode="tel" autocomplete="tel" x-model="data.telefono" placeholder="10 dígitos">@error('telefono')<p class="campo__msg">{{ $message }}</p>@enderror</div>
                <div class="nota"><span>Tu información solo se usa para dar seguimiento a tu registro y tus aportaciones.</span></div>
              </div>
            </template>
          </div>

          <div class="panel-paso" x-show="paso === 2" x-cloak>
            <div class="campo"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" x-model="data.email" required>@error('email')<p class="campo__msg">{{ $message }}</p>@enderror</div>
            <div class="campo"><label for="password">Crea tu contraseña</label><div class="campo__input"><input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" x-model="data.password" required><button type="button" class="ojo" @click="show = !show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">◉</button></div><ul class="reglas"><template x-for="rule in reglas" :key="rule.id"><li :class="{ ok: rule.ok }"><span x-text="rule.ok ? '✓' : '•'"></span> <span x-text="rule.txt"></span></li></template></ul>@error('password')<p class="campo__msg">{{ $message }}</p>@enderror</div>
            <div class="campo"><label for="password_confirm">Repite tu contraseña</label><input id="password_confirm" name="password_confirm" :type="showConfirm ? 'text' : 'password'" autocomplete="new-password" x-model="data.password_confirm" required>@error('password_confirm')<p class="campo__msg">{{ $message }}</p>@enderror</div>
          </div>

          <div class="acciones">
            <button class="btn btn--linea" type="button" @click="atras()" x-text="paso === 0 ? 'Cambiar tipo' : 'Atrás'"></button>
            <button class="btn btn--primario" type="submit" :disabled="loading" :aria-busy="loading"><span x-show="!loading" x-text="paso === pasos.length - 1 ? 'Crear mi cuenta' : 'Continuar'"></span><span x-show="loading" x-cloak>Enviando…</span></button>
          </div>
        </form>
        <p class="pie">¿Ya tienes cuenta? <a class="enlace" href="{{ route('login') }}">Inicia sesión</a></p>
        <p class="pie"><a class="enlace" href="{{ route('landing') }}">← Volver al inicio</a></p>
      </div>

      <div class="hecho" x-show="enviado" x-cloak role="status">
        <h2>Solicitud enviada</h2><p>La Directiva revisa las solicitudes antes de activar cada cuenta.</p><a class="btn btn--linea" href="{{ route('login') }}">Ir a iniciar sesión</a>
      </div>
    </section>
  </div>
</main>
@endsection
