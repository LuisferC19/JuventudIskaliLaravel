<div class="campo" :class="{ 'campo--error': tocados.email && err.email }">
    <label for="cuenta-email">Correo electrónico</label>
    <input id="cuenta-email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="150" placeholder="nombre@correo.com" x-model="datos.email" @input="editar('email')" @focus="foco = 'email'" @blur="foco = null; tocados.email = true" :aria-invalid="!!(tocados.email && err.email)" aria-describedby="cuenta-email-msg" required>
    <p class="campo__msg" id="cuenta-email-msg" x-show="tocados.email && err.email" x-text="err.email" x-cloak></p>
</div>
<div class="campo" :class="{ 'campo--error': tocados.password && err.password }">
    <label for="cuenta-password">Crea tu contraseña</label>
    <div class="campo__input">
        <input id="cuenta-password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" x-model="datos.password" @input="editar('password')" @focus="foco = 'password'" @blur="foco = null; tocados.password = true" :aria-invalid="!!(tocados.password && err.password)" aria-describedby="cuenta-password-msg" required>
        <button type="button" class="ojo" @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
            <svg x-show="!show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg x-show="show" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
        </button>
    </div>
    <div class="reglas" aria-label="Reglas de la contraseña">
        <template x-for="regla in reglas" :key="regla.texto">
            <span class="reglas__item" :class="{ ok: regla.ok }"><span x-text="regla.ok ? '✓' : '•'"></span> <span x-text="regla.texto"></span></span>
        </template>
    </div>
    <p class="campo__msg" id="cuenta-password-msg" x-show="tocados.password && err.password" x-text="err.password" x-cloak></p>
</div>
<div class="campo" :class="{ 'campo--error': tocados.confirmar && err.confirmar }">
    <label for="cuenta-confirmar">Repite tu contraseña</label>
    <input id="cuenta-confirmar" name="confirmar" :type="show ? 'text' : 'password'" autocomplete="new-password" x-model="datos.confirmar" @input="editar('confirmar')" @focus="foco = 'confirmar'" @blur="foco = null; tocados.confirmar = true" :aria-invalid="!!(tocados.confirmar && err.confirmar)" aria-describedby="cuenta-confirmar-msg" required>
    <p class="campo__msg" id="cuenta-confirmar-msg" x-show="tocados.confirmar && err.confirmar" x-text="err.confirmar" x-cloak></p>
</div>
<div class="campo" :class="{ 'campo--error': tocados.acepto && err.acepto }">
    <label class="check" for="cuenta-acepto">
        <input id="cuenta-acepto" name="acepto" type="checkbox" value="1" x-model="datos.acepto" @change="tocados.acepto = true; editar('acepto')">
        <span>Leí y acepto el <a class="enlace" href="{{ route('aviso.privacidad') }}" target="_blank" rel="noopener noreferrer">aviso de privacidad</a>.</span>
    </label>
    <p class="campo__msg" x-show="tocados.acepto && err.acepto" x-text="err.acepto" x-cloak></p>
</div>
