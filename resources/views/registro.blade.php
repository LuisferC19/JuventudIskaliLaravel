@extends('layouts.publico-login')
@section('title', 'Crear cuenta | Juventud Iskali')
@section('content')
@php
    $rolFormulario = in_array($rolInicial, ['voluntario', 'donador'], true) ? $rolInicial : null;
    $erroresRegistro = $errors->messages();
    $camposPrimerPaso = ['nombre', 'apellido', 'nacimiento', 'telefono', 'tipo', 'curp', 'razon', 'rfc', 'representante', 'giro', 'grupo'];
    $camposParticipacion = ['zona', 'disponibilidad', 'tutor', 'tutorCel'];
    $pasoInicial = 0;
    if (collect(array_keys($erroresRegistro))->intersect($camposParticipacion)->isNotEmpty()) {
        $pasoInicial = 1;
    } elseif (collect(array_keys($erroresRegistro))->intersect(['email', 'password', 'confirmar', 'acepto'])->isNotEmpty()) {
        $pasoInicial = $rolFormulario === 'donador' ? 1 : 2;
    } elseif (collect(array_keys($erroresRegistro))->intersect($camposPrimerPaso)->isEmpty() && $errors->any()) {
        $pasoInicial = $rolFormulario === 'donador' ? 1 : 2;
    }
    $configCuenta = [
        'rol' => $rolFormulario,
        'tipo' => old('tipo', 'fisica'),
        'paso' => $pasoInicial,
        'datos' => [
            'nombre' => old('nombre', ''),
            'apellido' => old('apellido', ''),
            'nacimiento' => old('nacimiento', ''),
            'telefono' => old('telefono', ''),
            'tutor' => old('tutor', ''),
            'tutorCel' => old('tutorCel', ''),
            'zona' => old('zona', ''),
            'disponibilidad' => old('disponibilidad', ''),
            'curp' => old('curp', ''),
            'razon' => old('razon', ''),
            'rfc' => old('rfc', ''),
            'representante' => old('representante', ''),
            'giro' => old('giro', ''),
            'grupo' => old('grupo', ''),
            'email' => old('email', ''),
            'acepto' => (bool) old('acepto', false),
        ],
        'errores' => $erroresRegistro,
        'verificacion' => $verificacion,
        'final' => $registroFinal,
        'codigoError' => $codigoError,
        'enviosRestantes' => $verificacion['envios_restantes'] ?? 3,
        'resta' => isset($verificacion['reintentar_en'])
            ? max(0, (int) $verificacion['reintentar_en'] - now()->timestamp)
            : 0,
    ];
@endphp
<main class="publico-registro relative grid min-h-screen place-items-center overflow-hidden bg-iskali-lavender px-4 pb-12 pt-[4.5rem] transition-colors duration-300"
      x-data="cuentaForm(@js($configCuenta))" @input="intento = false" :data-intento="intento">
    <span class="pointer-events-none absolute -left-32 -top-32 size-96 rounded-full bg-iskali-teal/22"></span>
    <span class="pointer-events-none absolute -right-16 bottom-[10%] size-56 rounded-full bg-iskali-yellow/50"></span>
    <span class="pointer-events-none absolute right-[16%] top-[12%] size-24 rounded-full bg-iskali-magenta-soft/35"></span>

    <x-publico-login.tema />

    <div class="relative z-[1] w-full max-w-[33rem]">
        <x-publico-login.mascota />

        <section class="registro-tarjeta relative rounded-iskali-lg border-2 border-iskali-border bg-iskali-card px-[clamp(1.25rem,4vw,2.25rem)] pb-7 pt-8 shadow-iskali-lg transition-colors duration-300"
                 aria-labelledby="registro-titulo">
            <div x-show="!rol && !verificando && !enviado">
                <h1 id="registro-titulo" class="mb-[.4rem] text-center text-[clamp(1.6rem,3vw,2.1rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">Crear cuenta</h1>
                <p class="registro-lead">Elige cómo quieres sumarte al colectivo.</p>
                <div class="rol-cards">
                    <button type="button" class="rol-card" @click="elegir('voluntario')">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.6-9.2-9A5.2 5.2 0 0 1 12 6.6 5.2 5.2 0 0 1 21.2 12C19 16.4 12 21 12 21z"/></svg>
                        <b>Quiero ser voluntaria o voluntario</b>
                        <span>Participa en jornadas, suma puntos y canjea premios.</span>
                    </button>
                    <button type="button" class="rol-card" @click="elegir('donador')">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8M8.5 8a2.5 2.5 0 1 1 0-5C11 3 12 8 12 8s1-5 3.5-5a2.5 2.5 0 1 1 0 5"/></svg>
                        <b>Quiero donar</b>
                        <span>Aporta en especie y consulta tu historial y tus diplomas.</span>
                    </button>
                </div>
            </div>

            <div x-show="rol && !verificando && !enviado" x-cloak>
                <h1 class="mb-[.4rem] text-center text-[clamp(1.6rem,3vw,2.1rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text"
                    x-text="rol === 'donador' ? 'Registro de donador' : 'Únete como voluntaria o voluntario'">{{ $rolFormulario === 'donador' ? 'Registro de donador' : 'Únete como voluntaria o voluntario' }}</h1>
                <p class="registro-lead" x-text="rol === 'donador' ? 'Tu registro nos ayuda a darte seguimiento y reconocerte.' : 'Llena tu solicitud; la Directiva la revisa antes de activar tu cuenta.'"></p>

                @if ($errors->any())
                    <div class="registro-aviso" role="alert">
                        <span aria-hidden="true">!</span>
                        <div><strong>No pudimos crear tu cuenta</strong><span>Revisa los campos marcados y vuelve a intentarlo.</span></div>
                    </div>
                @endif

                <ol class="stepper" aria-label="Progreso del registro">
                    <template x-for="(item, index) in pasos" :key="item.titulo">
                        <li :class="{ activo: index === paso, listo: index < paso }" :aria-current="index === paso ? 'step' : null">
                            <span class="stepper__n" x-text="index < paso ? '✓' : index + 1"></span>
                            <span class="stepper__t" x-text="item.titulo"></span>
                        </li>
                    </template>
                </ol>

                <form x-ref="form" method="POST" action="{{ route('registro.store') }}" @submit.prevent="siguiente()" novalidate>
                    @csrf
                    <input type="hidden" name="rol" :value="rol">

                    <template x-if="rol === 'voluntario'">
                        <div>
                            <div class="panel-paso" x-show="paso === 0" x-cloak>
                                <div class="dos">
                                    <div class="campo" :class="{ 'campo--error': tocados.nombre && err.nombre }">
                                        <label for="vol-nombre">Nombre</label>
                                        <input id="vol-nombre" name="nombre" type="text" maxlength="100" autocomplete="given-name" x-model="datos.nombre" @input="editar('nombre')" @focus="foco = 'nombre'" @blur="foco = null; tocados.nombre = true" :aria-invalid="!!(tocados.nombre && err.nombre)" aria-describedby="vol-nombre-msg" required>
                                        <p class="campo__msg" id="vol-nombre-msg" x-show="tocados.nombre && err.nombre" x-text="err.nombre" x-cloak></p>
                                    </div>
                                    <div class="campo" :class="{ 'campo--error': tocados.apellido && err.apellido }">
                                        <label for="vol-apellido">Apellidos</label>
                                        <input id="vol-apellido" name="apellido" type="text" maxlength="100" autocomplete="family-name" x-model="datos.apellido" @input="editar('apellido')" @focus="foco = 'apellido'" @blur="foco = null; tocados.apellido = true" :aria-invalid="!!(tocados.apellido && err.apellido)" aria-describedby="vol-apellido-msg" required>
                                        <p class="campo__msg" id="vol-apellido-msg" x-show="tocados.apellido && err.apellido" x-text="err.apellido" x-cloak></p>
                                    </div>
                                </div>
                                <div class="campo" :class="{ 'campo--error': tocados.nacimiento && err.nacimiento }">
                                    <label for="vol-nacimiento">Fecha de nacimiento</label>
                                    <input id="vol-nacimiento" name="nacimiento" type="date" :max="hoy" autocomplete="bday" x-model="datos.nacimiento" @input="editar('nacimiento')" @focus="foco = 'nacimiento'" @blur="foco = null; tocados.nacimiento = true" :aria-invalid="!!(tocados.nacimiento && err.nacimiento)" aria-describedby="vol-nacimiento-msg" required>
                                    <p class="campo__msg" id="vol-nacimiento-msg" x-show="tocados.nacimiento && err.nacimiento" x-text="err.nacimiento" x-cloak></p>
                                </div>
                                <div class="campo" :class="{ 'campo--error': tocados.telefono && err.telefono }">
                                    <label for="vol-telefono">Celular</label>
                                    <input id="vol-telefono" name="telefono" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="10 dígitos" x-model="datos.telefono" @input="normalizar('telefono')" @focus="foco = 'telefono'" @blur="foco = null; tocados.telefono = true" :aria-invalid="!!(tocados.telefono && err.telefono)" aria-describedby="vol-telefono-msg" required>
                                    <p class="campo__msg" id="vol-telefono-msg" x-show="tocados.telefono && err.telefono" x-text="err.telefono" x-cloak></p>
                                </div>
                                <div class="tutor" x-show="menor" x-cloak>
                                    <p>Como tienes menos de 18 años, necesitamos los datos de tu mamá, papá o tutor.</p>
                                    <div class="campo" :class="{ 'campo--error': tocados.tutor && err.tutor }">
                                        <label for="vol-tutor">Nombre completo del tutor</label>
                                        <input id="vol-tutor" name="tutor" type="text" maxlength="150" x-model="datos.tutor" @input="editar('tutor')" @focus="foco = 'tutor'" @blur="foco = null; tocados.tutor = true" :aria-invalid="!!(tocados.tutor && err.tutor)" aria-describedby="vol-tutor-msg">
                                        <p class="campo__msg" id="vol-tutor-msg" x-show="tocados.tutor && err.tutor" x-text="err.tutor" x-cloak></p>
                                    </div>
                                    <div class="campo" :class="{ 'campo--error': tocados.tutorCel && err.tutorCel }">
                                        <label for="vol-tutor-cel">Celular del tutor</label>
                                        <input id="vol-tutor-cel" name="tutorCel" type="tel" inputmode="numeric" maxlength="10" placeholder="10 dígitos" x-model="datos.tutorCel" @input="normalizar('tutorCel')" @focus="foco = 'tutorCel'" @blur="foco = null; tocados.tutorCel = true" :aria-invalid="!!(tocados.tutorCel && err.tutorCel)" aria-describedby="vol-tutor-cel-msg">
                                        <p class="campo__msg" id="vol-tutor-cel-msg" x-show="tocados.tutorCel && err.tutorCel" x-text="err.tutorCel" x-cloak></p>
                                    </div>
                                </div>
                            </div>

                            <div class="panel-paso" x-show="paso === 1" x-cloak>
                                <div class="campo">
                                    <span class="grupo-l" id="g-zona">Sede donde quieres participar</span>
                                    <div class="opciones" role="radiogroup" aria-labelledby="g-zona" :class="{ 'opciones--error': tocados.zona && err.zona }">
                                        <label class="op"><input type="radio" name="zona" value="san_martin" x-model="datos.zona" @change="tocados.zona = true; editar('zona')"><span>San Martín Texmelucan</span></label>
                                        <label class="op"><input type="radio" name="zona" value="tlaxcala" x-model="datos.zona" @change="tocados.zona = true; editar('zona')"><span>Tlaxcala</span></label>
                                        <label class="op"><input type="radio" name="zona" value="ambas" x-model="datos.zona" @change="tocados.zona = true; editar('zona')"><span>En ambas sedes</span></label>
                                    </div>
                                    <p class="campo__msg" x-show="tocados.zona && err.zona" x-text="err.zona" x-cloak></p>
                                </div>
                                <div class="campo">
                                    <span class="grupo-l" id="g-disponibilidad">¿Cuándo puedes participar?</span>
                                    <div class="opciones" role="radiogroup" aria-labelledby="g-disponibilidad" :class="{ 'opciones--error': tocados.disponibilidad && err.disponibilidad }">
                                        <label class="op"><input type="radio" name="disponibilidad" value="fines_semana" x-model="datos.disponibilidad" @change="tocados.disponibilidad = true; editar('disponibilidad')"><span>Fines de semana</span></label>
                                        <label class="op"><input type="radio" name="disponibilidad" value="entre_semana" x-model="datos.disponibilidad" @change="tocados.disponibilidad = true; editar('disponibilidad')"><span>Entre semana</span></label>
                                        <label class="op"><input type="radio" name="disponibilidad" value="bajo_demanda" x-model="datos.disponibilidad" @change="tocados.disponibilidad = true; editar('disponibilidad')"><span>Cuando me necesiten</span></label>
                                    </div>
                                    <p class="campo__msg" x-show="tocados.disponibilidad && err.disponibilidad" x-text="err.disponibilidad" x-cloak></p>
                                </div>
                            </div>

                            <div class="panel-paso" x-show="paso === 2" x-cloak>
                                @include('registro.partials.cuenta')
                            </div>
                        </div>
                    </template>

                    <template x-if="rol === 'donador'">
                        <div>
                            <div class="panel-paso" x-show="paso === 0" x-cloak>
                                <div class="campo">
                                    <span class="grupo-l" id="g-tipo">¿Quién va a donar?</span>
                                    <div class="opciones" role="radiogroup" aria-labelledby="g-tipo" :class="{ 'opciones--error': tocados.tipo && err.tipo }">
                                        <label class="op"><input type="radio" name="tipo" value="fisica" x-model="tipo" @change="tocados.tipo = true; editar('tipo')"><span>Persona<small>A título personal</small></span></label>
                                        <label class="op"><input type="radio" name="tipo" value="moral" x-model="tipo" @change="tocados.tipo = true; editar('tipo')"><span>Empresa<small>Negocio o empresa</small></span></label>
                                        <label class="op"><input type="radio" name="tipo" value="grupo" x-model="tipo" @change="tocados.tipo = true; editar('tipo')"><span>Grupo u organización<small>Escuela, colectivo…</small></span></label>
                                    </div>
                                    <p class="campo__msg" x-show="tocados.tipo && err.tipo" x-text="err.tipo" x-cloak></p>
                                </div>

                                <template x-if="tipo === 'fisica'">
                                    <div>
                                        <div class="dos">
                                            <div class="campo" :class="{ 'campo--error': tocados.nombre && err.nombre }">
                                                <label for="don-nombre">Nombre</label>
                                                <input id="don-nombre" name="nombre" maxlength="100" autocomplete="given-name" x-model="datos.nombre" @input="editar('nombre')" @focus="foco = 'nombre'" @blur="foco = null; tocados.nombre = true" :aria-invalid="!!(tocados.nombre && err.nombre)" aria-describedby="don-nombre-msg" required>
                                                <p class="campo__msg" id="don-nombre-msg" x-show="tocados.nombre && err.nombre" x-text="err.nombre" x-cloak></p>
                                            </div>
                                            <div class="campo" :class="{ 'campo--error': tocados.apellido && err.apellido }">
                                                <label for="don-apellido">Apellidos</label>
                                                <input id="don-apellido" name="apellido" maxlength="100" autocomplete="family-name" x-model="datos.apellido" @input="editar('apellido')" @focus="foco = 'apellido'" @blur="foco = null; tocados.apellido = true" :aria-invalid="!!(tocados.apellido && err.apellido)" aria-describedby="don-apellido-msg" required>
                                                <p class="campo__msg" id="don-apellido-msg" x-show="tocados.apellido && err.apellido" x-text="err.apellido" x-cloak></p>
                                            </div>
                                        </div>
                                        <div class="campo" :class="{ 'campo--error': tocados.curp && err.curp }">
                                            <label for="don-curp">CURP <span class="opt">(opcional)</span></label>
                                            <input id="don-curp" name="curp" maxlength="18" autocapitalize="characters" spellcheck="false" placeholder="18 caracteres" x-model="datos.curp" @input="normalizar('curp')" @focus="foco = 'curp'" @blur="foco = null; tocados.curp = true" :aria-invalid="!!(tocados.curp && err.curp)" aria-describedby="don-curp-msg">
                                            <p class="campo__msg" id="don-curp-msg" x-show="tocados.curp && err.curp" x-text="err.curp" x-cloak></p>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="tipo === 'moral'">
                                    <div>
                                        <div class="campo" :class="{ 'campo--error': tocados.razon && err.razon }">
                                            <label for="don-razon">Razón social</label>
                                            <input id="don-razon" name="razon" maxlength="200" placeholder="Como aparece en su RFC" x-model="datos.razon" @input="editar('razon')" @focus="foco = 'razon'" @blur="foco = null; tocados.razon = true" :aria-invalid="!!(tocados.razon && err.razon)" aria-describedby="don-razon-msg" required>
                                            <p class="campo__msg" id="don-razon-msg" x-show="tocados.razon && err.razon" x-text="err.razon" x-cloak></p>
                                        </div>
                                        <div class="dos">
                                            <div class="campo" :class="{ 'campo--error': tocados.rfc && err.rfc }">
                                                <label for="don-rfc">RFC <span class="opt">(opcional)</span></label>
                                                <input id="don-rfc" name="rfc" maxlength="12" autocapitalize="characters" spellcheck="false" placeholder="12 caracteres" x-model="datos.rfc" @input="normalizar('rfc')" @focus="foco = 'rfc'" @blur="foco = null; tocados.rfc = true" :aria-invalid="!!(tocados.rfc && err.rfc)" aria-describedby="don-rfc-msg">
                                                <p class="campo__msg" id="don-rfc-msg" x-show="tocados.rfc && err.rfc" x-text="err.rfc" x-cloak></p>
                                            </div>
                                            <div class="campo" :class="{ 'campo--error': tocados.giro && err.giro }">
                                                <label for="don-giro">Giro comercial <span class="opt">(opcional)</span></label>
                                                <input id="don-giro" name="giro" maxlength="150" x-model="datos.giro" @input="editar('giro')" @focus="foco = 'giro'" @blur="foco = null; tocados.giro = true" :aria-invalid="!!(tocados.giro && err.giro)" aria-describedby="don-giro-msg">
                                                <p class="campo__msg" id="don-giro-msg" x-show="tocados.giro && err.giro" x-text="err.giro" x-cloak></p>
                                            </div>
                                        </div>
                                        <div class="campo" :class="{ 'campo--error': tocados.representante && err.representante }">
                                            <label for="don-representante-m">Nombre del representante</label>
                                            <input id="don-representante-m" name="representante" maxlength="150" x-model="datos.representante" @input="editar('representante')" @focus="foco = 'representante'" @blur="foco = null; tocados.representante = true" :aria-invalid="!!(tocados.representante && err.representante)" aria-describedby="don-representante-m-msg" required>
                                            <p class="campo__msg" id="don-representante-m-msg" x-show="tocados.representante && err.representante" x-text="err.representante" x-cloak></p>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="tipo === 'grupo'">
                                    <div>
                                        <div class="campo" :class="{ 'campo--error': tocados.grupo && err.grupo }">
                                            <label for="don-grupo">Nombre del grupo u organización</label>
                                            <input id="don-grupo" name="grupo" maxlength="150" x-model="datos.grupo" @input="editar('grupo')" @focus="foco = 'grupo'" @blur="foco = null; tocados.grupo = true" :aria-invalid="!!(tocados.grupo && err.grupo)" aria-describedby="don-grupo-msg" required>
                                            <p class="campo__msg" id="don-grupo-msg" x-show="tocados.grupo && err.grupo" x-text="err.grupo" x-cloak></p>
                                        </div>
                                        <div class="campo" :class="{ 'campo--error': tocados.representante && err.representante }">
                                            <label for="don-representante-g">Nombre del representante</label>
                                            <input id="don-representante-g" name="representante" maxlength="150" x-model="datos.representante" @input="editar('representante')" @focus="foco = 'representante'" @blur="foco = null; tocados.representante = true" :aria-invalid="!!(tocados.representante && err.representante)" aria-describedby="don-representante-g-msg" required>
                                            <p class="campo__msg" id="don-representante-g-msg" x-show="tocados.representante && err.representante" x-text="err.representante" x-cloak></p>
                                        </div>
                                    </div>
                                </template>

                                <div class="campo" :class="{ 'campo--error': tocados.telefono && err.telefono }">
                                    <label for="don-telefono">Teléfono de contacto</label>
                                    <input id="don-telefono" name="telefono" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="10 dígitos" x-model="datos.telefono" @input="normalizar('telefono')" @focus="foco = 'telefono'" @blur="foco = null; tocados.telefono = true" :aria-invalid="!!(tocados.telefono && err.telefono)" aria-describedby="don-telefono-msg" required>
                                    <p class="campo__msg" id="don-telefono-msg" x-show="tocados.telefono && err.telefono" x-text="err.telefono" x-cloak></p>
                                </div>
                                <p class="nota"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Todas las donaciones son <strong>en especie</strong> (alimentos, ropa, medicamentos y útiles). No pedimos datos bancarios.</span></p>
                            </div>

                            <div class="panel-paso" x-show="paso === 1" x-cloak>
                                @include('registro.partials.cuenta')
                            </div>
                        </div>
                    </template>

                    <div class="acciones">
                        <button class="btn btn--linea" type="button" @click="atras()" x-text="paso === 0 ? 'Cambiar tipo' : 'Atrás'"></button>
                        <button class="btn btn--primario" type="submit" :disabled="loading" :aria-busy="loading">
                            <span x-show="!loading" x-text="paso === pasos.length - 1 ? 'Crear mi cuenta' : 'Continuar'"></span>
                            <span x-show="loading" x-cloak class="cargando"><i class="spinner"></i> Enviando…</span>
                        </button>
                    </div>
                </form>
            </div>

            <div x-show="verificando" x-cloak>
                <h1 class="mb-[.4rem] text-center text-[clamp(1.6rem,3vw,2.1rem)] font-black leading-[1.08] text-iskali-text">Confirma tu correo</h1>
                <p class="registro-lead">Te enviamos un código de 6 dígitos a <strong>{{ $verificacion['email'] ?? '' }}</strong>.</p>
                @if ($envioFallido)
                    <div class="registro-aviso" role="alert"><span aria-hidden="true">!</span><div><strong>No pudimos enviar el código</strong><span>Espera un minuto y vuelve a pedirlo.</span></div></div>
                @elseif (session('registro.codigo_enviado'))
                    <p class="registro-ayuda-ok" role="status">Te enviamos un código nuevo.</p>
                @endif
                <form x-ref="formCodigo" method="POST" action="{{ route('registro.codigo') }}" @submit.prevent="verificar()" novalidate>
                    @csrf
                    <div class="campo" :class="{ 'campo--error': codigoError }">
                        <label for="registro-codigo">Código de 6 dígitos</label>
                        <input id="registro-codigo" class="codigo" name="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" x-model="codigo" @input="codigo = codigo.replace(/\D/g, '').slice(0, 6); codigoError = ''" :aria-invalid="!!codigoError" aria-describedby="registro-codigo-msg" required>
                        <p class="campo__msg" id="registro-codigo-msg" x-show="codigoError" x-text="codigoError" x-cloak role="alert"></p>
                        @error('codigo')<p class="campo__msg" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <p class="ayuda-codigo">Vence en 10 minutos · máximo 5 intentos.</p>
                    <button class="btn btn--primario" type="submit" :disabled="loading" :aria-busy="loading">
                        <span x-show="!loading">Confirmar mi correo</span>
                        <span x-show="loading" x-cloak>Revisando…</span>
                    </button>
                </form>
                <form x-ref="formReenviar" class="registro-reenviar" method="POST" action="{{ route('registro.codigo.reenviar') }}">
                    @csrf
                    <button type="button" class="btn btn--ghost" :disabled="resta > 0 || enviosRestantes <= 0 || loading" @click="reenviar()"
                            x-text="enviosRestantes <= 0 ? 'Máximo 3 envíos por hora' : resta > 0 ? 'Reenviar en ' + mmss : 'Reenviar código'"></button>
                </form>
            </div>

            <div class="hecho" x-show="enviado" x-cloak role="status">
                <h2 x-text="rol === 'donador' ? '¡Correo confirmado!' : '¡Solicitud enviada!'"></h2>
                <p x-show="rol === 'voluntario'">Tu correo quedó confirmado. La Directiva revisará tu solicitud y te avisaremos a <strong>{{ $registroFinal['email'] ?? '' }}</strong>. Tu cuenta quedará activa cuando la aprueben.@if (!empty($registroFinal['menor'])) Como eres menor de edad, entra y sube el permiso firmado por tu tutor.@endif</p>
                <p x-show="rol === 'donador'">Tu correo <strong>{{ $registroFinal['email'] ?? '' }}</strong> quedó confirmado y tu cuenta ya está activa. Ya puedes iniciar sesión.</p>
                <a class="btn btn--linea" href="{{ route('login') }}">Ir a iniciar sesión</a>
            </div>

            <p class="pie">¿Ya tienes cuenta? <a class="enlace" href="{{ route('login') }}">Inicia sesión</a></p>
        </section>
    </div>
</main>
@endsection
