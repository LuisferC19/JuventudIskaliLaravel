# Auditoría 2 · Login, Crear cuenta, Recuperar contraseña y stack (Tailwind / Alpine)

Repositorio revisado: `LuisferC19/JuventudIskaliLaravel`, rama `master`, commit `e5b49a5` (22-dic-2026, "Mejoras de diseño de landing, login, crear cuenta y recuperar contraseña").
Método: lectura estática del código (vistas, CSS, JS, controlador, rutas, tests, `package.json`, `vite.config.js`) comparada contra las maquetas `login-b-iski-v8/`, `crear-cuenta-v2/` y `recuperar-v1/`.
No pude ejecutar `composer`, `php artisan test` ni `vite build` aquí (la red de esta sesión bloquea packagist y el mirror de npm), así que lo de abajo es lo que se ve en el código, no resultados de pruebas.

---

## Resumen

| Pantalla | ¿Quedó como la maqueta? | Qué pasó |
|---|---|---|
| Recuperar contraseña (y restablecer) | **Sí, en lo principal** | Usa `<x-iski>`, Alpine `recuperarForm`, pasos, medidor, avisos. Faltan la mirada que sigue al cursor y el tema sin parpadeo. |
| Iniciar sesión | **No** | Sigue siendo la vista vieja con otra apariencia: imagen fija de la mascota, sin Alpine, sin estados de Iski. |
| Crear cuenta (registro) | **No** | Formulario plano de voluntario; no tiene el flujo por pasos ni las **dos tarjetas (voluntario / donador)** de `crear-cuenta-v2`, y el backend no registra donadores. |

Causa de fondo: en el commit se nota que **se reinterpretó el diseño con las clases que ya existían** (`iski-auth`, `iski-card`, `Auth_Iski.css`) **en lugar de portar la maqueta tal cual**. Para recuperar sí se portó (por eso quedó bien); para login y registro no.

---

## 1. Hallazgos críticos

### C1 · `login.blade.php` NO es la maqueta
Evidencia:
- La vista abre con `<main class="iski-auth">` y `<section class="iski-card">`. La maqueta usa `<main class="b" x-data="loginForm(...)">`, `.b__asoma`, `.b__iski`, `.b__tarjeta`.
- La mascota es `<img class="iski-mascot" src="img/landing/mascota-iski-1.png">`. La maqueta usa `<x-iski>` (el SVG por capas con `data-estado`). **Ese componente existe en el repo (`components/iski.blade.php` e `iski-svg.blade.php`) pero login no lo usa.**
- Cero `x-data`, cero `x-` en la vista. No existe `loginForm` en ningún JS (`auth-iski.js` solo define `recuperarForm`).
- `Auth_Iski.css` tiene 296 líneas y **1 solo `@keyframes`**. `auth.css` (el de la maqueta) tiene 73. Por eso "no tiene los movimientos".
- `auth-iski.js` solo hace `classList.add('is-happy' | 'is-worried')` sobre la imagen. No hay estados saludo / contento / pensando / tapa / error / celebra.

Lo que se perdió respecto a la maqueta: Iski con brazo que saluda, ojos que se cierran al escribir la contraseña, expresión de error y de celebración, burbuja con texto que cambia, validación en vivo con palomita, ícono de ojo, aviso de mayúsculas, avisos de error / cuenta bloqueada / acceso pausado con la barrita de intentos, botón con estado "Ingresando…", animación de entrada (`asoma`), sacudida en error.

### C2 · `registro.blade.php` NO es `crear-cuenta-v2`
Evidencia: misma estructura vieja (`iski-auth`, `iski-card`, `<img>` fija, `.iski-row`, `.iski-field`). No existe `cuentaForm` en ningún JS. Se perdió el indicador de pasos, las reglas de contraseña que se marcan, la animación entre pasos, la pantalla de "hecho" y los estados de Iski.

**Falta también el registro de donador (dato nuevo, 23-dic).** La maqueta `crear-cuenta-v2` ya trae lo que pediste: una primera pantalla con **dos tarjetas** ("Quiero ser voluntaria/o" y "Quiero donar") y, al elegir donador, un formulario por pasos con el tipo **Persona física / Persona moral / Grupo**, sus campos propios y la nota de que las donaciones son solo en especie. En el repo real eso desapareció: `registro.blade.php` solo tiene el formulario de voluntario, y el backend tampoco lo soporta:
- `AuthController::crearCuenta` solo crea voluntarios (rol `voluntario`, estatus `PENDIENTE`, perfil en `voluntarios`). No hay ruta ni método para donadores.
- `config('iskali.landing.registro_donador_activo')` está en `false` (el enlace de la landing para donadores está apagado).
- `UsuarioController::aprobar()` solo activa perfiles de voluntario; un donador aprobado quedaría con `usuarios.estatus = ACTIVO` pero `donadores.activo = false`, y el portal (`DonadorPortalController`) exige `donadores.activo = 1`.
- Lo que sí está listo y se puede reutilizar: rol `donador`, la columna `donadores.id_usuario` (única, opcional; ya la usa el portal), los modelos `Donador`, `DonadorFisico`, `DonadorMoral`, `DonadorGrupo` y las reglas de `DonadorRequest` (CURP, RFC, correo único, teléfono de 10 dígitos). No se necesita migración, salvo que tu base real no tenga `id_usuario` en `donadores` (verificar).

### C3 · Datos personales como respaldo en el login (rompe una regla que fijaste)
- `config/iskali.php`: `correo` = `Fernandocort7@gmail.com`, `whatsapp` = `2481602590` como valores por defecto.
- `AuthController::index` y `login.blade.php` usan esos valores cuando el CMS no tiene dato (`$contactoWhatsapp ?? config('iskali.contacto.whatsapp')`).
- Tus reglas: el contacto sale **solo** del CMS (`contacto_correo` / `contacto_whatsapp`), **sin dato fijo de respaldo**, y si el CMS no tiene datos el bloque no se muestra.
- Además `tests/Feature/AuthLoginTest.php` (líneas 128-129 y 211-212) **exige** que aparezcan esos datos personales, así que el test está protegiendo el comportamiento equivocado.
- La vista de recuperar sí lo hace bien (`cms_ajuste('contacto_correo', '')`). Hay incoherencia entre pantallas.

### C4 · Iski no sigue el cursor con la mirada (ni siquiera en recuperar)
`auth.css` tiene la regla `.iski-svg .pupila{transform:translate(var(--px),var(--py))}` pero **ningún JS fija `--px/--py`**: no hay `pointermove` en `auth-iski.js`. El bloque "Iski sigue el cursor" del final de `login-comun.js` no se portó.

---

## 2. Hallazgos medios

### M1 · Tres sistemas de CSS de autenticación mezclados
- `Auth_Iski.css` (viejo) está cargado por login y registro.
- `auth.css` (nuevo) hace `@import './Auth_Iski.css'` **al inicio**, así que recuperar carga lo viejo **y** lo nuevo. Se ve en el HTML: clases dobles como `class="campo iski-field"` y `class="aviso aviso--error iski-error"` para tapar conflictos.
- `Login_Styles.css` (663 líneas) y `Auth_Moderno.css` (143) **no los carga ninguna vista**, pero siguen en `vite.config.js` (se compilan para nada). `resources/js/login.js` igual: sin uso.

### M2 · Modo oscuro: no se unificó
- Auth usa `data-theme` en `<html>` y la llave `iskali-tema`. El panel usa la clase `.dark` y la llave `iskali.tema` (con punto). Quien elija oscuro en el panel no lo ve en el login y viceversa.
- `layouts/app.blade.php` excluye login / registro / recuperar del script que aplica el tema antes de pintar (`$uiEnabled`), y auth no tiene su propio script: **parpadeo de tema claro al cargar** para quien usa oscuro.

### M3 · Cómo está repartido el JavaScript
- `auth-iski.js` mezcla código viejo manipulando el DOM (mascota, mostrar contraseña, bloqueo de botón) con el `Alpine.data('recuperarForm')`. Nombre y contenido no coinciden; no hay un `auth.js` único con `loginForm`, `cuentaForm`, `recuperarForm`, store `tema` y mirada.

### M4 · Limpieza pendiente
- Siguen en la raíz del repo y en git: `login-b-iski-v8/`, `crear-cuenta-v2/`, `recuperar-v1/` (maquetas; deben quedarse hasta confirmar que el diseño real es idéntico y luego borrarse).
- Archivo basura **`ter`** en la raíz: es una salida de `grep` con marcadores de conflicto de git (`>>>>>>> Stashed changes`). No es código; hay que borrarlo.
- `preparar_fuentes.py` y `preparar_iconos.py` en la raíz (scripts de una sola vez).
- `vite.config.js` lista entradas sin uso: `app.css`, `Login_Styles.css`, `Auth_Moderno.css`, `login.js`, y `landing.css` / `landing.js` junto a `Landing_Styles.css` / `AppSistema.js` (revisar cuáles usa cada layout).
- `package-lock.json` tiene **166 URLs `resolved` apuntando a `registry.npmmirror.com`**. En cualquier equipo o servidor sin ese mirror, `npm ci` falla (me pasó aquí). Regenerar con el registro oficial.

### M5 · Revisión de marcadores de conflicto
Ya no hay `<<<<<<<` / `>>>>>>>` en archivos de código (revisé todo el árbol). Bien.

---

## 3. ¿Ya usamos Tailwind CSS y el framework JS?

### Tailwind 4 (CSS): instalado, **casi sin uso real**
- ✅ Instalado: `tailwindcss ^4` y `@tailwindcss/vite` en `package.json`, plugin activo en `vite.config.js`.
- ⚠️ `resources/css/app.css` (el que hace `@import 'tailwindcss'`) **no lo carga ninguna vista**.
- ⚠️ El único uso es `iskali-ui.css` con prefijo `tw:` (16 usos en 1 sola vista, la galería `/ui`).
- ❌ Los 11 componentes `x-ui.*` (button, input, select, card…) se usan **en 0 vistas del panel**. Solo `toasts`, `confirm` y `theme-toggle` están en el layout.
- ❌ El panel sigue en `ModulosAdmi.css`: 4,911 líneas y ~409 colores fijos (`#xxxxxx`). Las pantallas de autenticación están en CSS escrito a mano, no en Tailwind.
- Conclusión: Prompt 3 dejó la **base** (tokens + componentes). Todavía **no hay migración**. Según el orden que acordamos eso va en el paso 6 (módulo por módulo); lo que sí tocaba ya en el paso 4 era login/registro, y no quedó.

### Alpine.js (JS): usado en 2 lugares
- ✅ En recuperar / restablecer (`recuperarForm`) y en el panel (toasts, confirmación, tema, galería).
- ❌ Login y registro: **no usan Alpine** (ver C1 y C2).
- Detalle técnico: `auth-iski.js` y `ui/index.js` cada uno importa y arranca su propio Alpine. Hoy no chocan porque nunca se cargan en la misma página, pero conviene un solo punto de arranque.

---

## 4. Lo que sí quedó bien
- Recuperar y restablecer: pasos, medidor de fuerza, reglas, cuenta atrás de reenvío, avisos de enlace expirado y de límite, contacto desde el CMS.
- Controlador: `email_enviado` por flash, token inválido redirige con error, manejador del throttle (`bootstrap/app.php`), `FAKE_PASSWORD_HASH` para igualar tiempos cuando el correo no existe (buena mejora de seguridad).
- Tests nuevos del flujo de recuperación (render del formulario, errores del servidor, throttle, token usado / expirado).
- Limpieza de `Historial_De_Acesso.png`; el árbol no tiene conflictos.

---

## 5. Plan de corrección (en este orden)
1. Quitar los datos personales del respaldo + corregir los tests (C3).
2. Portar login literalmente desde `login-b-iski-v8/` (C1).
3. Portar registro literalmente desde `crear-cuenta-v2/` (C2).
4. Un solo `auth.css` y un solo `auth.js` (con mirada del cursor), tema unificado con script previo al pintado (C4, M1, M2, M3).
5. Verificación visual contra las maquetas con capturas (criterio de aceptación).
6. Limpieza con lista y confirmación (M4).
7. Después (paso 6 del plan original): migrar el panel a los componentes Tailwind módulo por módulo.

---

## 6. Prompt de corrección (pégalo tal cual)

```
CONTEXTO Y REGLA PRINCIPAL
Proyecto Laravel 12 "Juventud Iskali". En la raíz están las maquetas APROBADAS:
- login-b-iski-v8/opcion-b-iski.html  (+ assets/js/login-comun.js, assets/css/login-comun.css)
- crear-cuenta-v2/opcion-a.html       (+ assets/js/cuenta-comun.js, assets/css/cuenta-comun.css)
- recuperar-v1/opcion-recuperar.html  (+ assets/js/recuperar.js)  ← esta YA quedó bien en la vista real
La vez anterior login y registro NO quedaron como las maquetas: se reinterpretaron con las clases viejas (iski-auth, iski-card, <img> de la mascota, Auth_Iski.css). ESO ESTÁ PROHIBIDO ahora.
REGLA: PORTAR, NO REINTERPRETAR. Copia la estructura HTML, las clases, el CSS y el JS de la maqueta tal cual y solo reemplaza lo "Laravel:" (rutas, @csrf, old(), errores del servidor, datos del CMS). Si dudas entre mejorar y copiar, copia. No borres ninguna carpeta de maqueta hasta pasar el PASO 6.

PASO 0 · DIAGNÓSTICO (no escribas código)
Confírmame en 10 líneas: qué CSS/JS cargan hoy login, registro y recuperar (layouts/app.blade.php), qué hay en Auth_Iski.css, Auth_Moderno.css, Login_Styles.css, auth.css, auth-iski.js, login.js, y cuáles se usan de verdad.

PASO 1 · DATOS PERSONALES (C3)
- config/iskali.php: quita 'Fernandocort7@gmail.com' y '2481602590' de los valores por defecto (deja '' / null). Es dato de prueba mío, no debe ir en el código.
- AuthController::index y login: el contacto sale SOLO de cms_ajuste('contacto_correo') y cms_ajuste('contacto_whatsapp'). Si el CMS no tiene dato, el bloque "¿Necesitas ayuda? Escríbele a Coordinación" NO se muestra (y si solo falta uno, se muestra solo el que existe). Sin respaldo.
- Corrige tests/Feature/AuthLoginTest.php (y cualquier otro test) para que siembre los ajustes en el CMS dentro del test y verifique: con datos => aparecen; sin datos => no aparece el bloque.

PASO 2 · UN SOLO CSS Y UN SOLO JS DE AUTH (M1, M3)
- resources/css/auth.css = login-comun.css + cuenta-comun.css (sin duplicar) + el bloque de Iski + los estilos de recuperar que ya están. SIN `@import './Auth_Iski.css'`. Quita las clases dobles (campo iski-field, aviso iski-error, etc.) de las vistas.
- resources/js/auth.js (renombra auth-iski.js; borra el código viejo que manipula el DOM) con: store `tema`, `loginForm`, `cuentaForm`, `recuperarForm` y el bloque "Iski sigue el cursor con la mirada" (el IIFE del final de login-comun.js, que fija --px/--py; respeta prefers-reduced-motion). Un solo Alpine.start(). Cópialos de las maquetas.
- Layout: login, registro, recuperar_password y recuperar_password.reset cargan solo @vite(['resources/css/auth.css','resources/js/auth.js']).
- Tema: unifica con el panel (decide UNA convención: la clase `.dark` en <html> y la llave 'iskali.tema'; adapta [data-theme=dark] del CSS de auth a `.dark`). Agrega en el <head> de las páginas de auth el script que aplica el tema ANTES de pintar (sin parpadeo).
- vite.config.js: deja solo las entradas que se usan de verdad.

PASO 3 · LOGIN (C1)
Reescribe resources/views/login.blade.php a partir de login-b-iski-v8/opcion-b-iski.html:
- Misma estructura: <main class="b" x-data="loginForm({...})">, .b__asoma con <x-iski :estado="'iskiEstado'"/> + .burbuja, .b__tarjeta, botón de tema, formas decorativas.
- Quita la barra .demo y todo lo "solo maqueta" (forzado, simular, claveDemo).
- Conecta: action="{{ route('login.authenticate') }}", @csrf, old('email'), autocomplete/inputmode igual que la maqueta.
- Errores del servidor => estado del componente: errores normales => 'error' con usados = intentos_maximos - intentos_restantes; cuenta_bloqueada => 'bloqueada'; acceso_limitado => 'pausada'. Mantén los textos actuales del backend.
- success de sesión => aviso 'ok' (incluye el de "contraseña actualizada").
- NO cambies la lógica de bloqueo ni el rate limit del controlador.

PASO 4 · CREAR CUENTA CON DOS TARJETAS: VOLUNTARIO Y DONADOR (C2)
Reescribe resources/views/registro.blade.php a partir de crear-cuenta-v2/opcion-a.html. Esa maqueta empieza con DOS TARJETAS ("voluntario" / "donador") y cada una abre su formulario por pasos (stepper, reglas de contraseña, Iski con estados, pantalla de "hecho"). El camino donador pide el tipo: Persona física / Persona moral / Grupo, con campos distintos por tipo. Portar tal cual (cuentaForm en auth.js), sin simplificar.

4A · Vista y componente
- action="{{ route('registro.store') }}", @csrf y un campo oculto `rol` (voluntario|donador) que fija la tarjeta elegida. `old('rol')` reabre el camino correcto tras un error; si no hay rol, se muestran las dos tarjetas.
- Errores del servidor por campo (@error) y el componente salta al paso que contiene el primer campo con error.
- Sin JavaScript el formulario debe poder enviarse igual (mejora progresiva): si no hay JS, muestra las dos tarjetas como enlaces `?rol=voluntario` / `?rol=donador`.
- Los textos de la tarjeta de donador y la nota "todas las donaciones son en especie, no pedimos datos bancarios" se conservan.

4B · Backend del VOLUNTARIO (ya existe; solo ajustar)
- Campos y nombres exactos que hoy valida AuthController::crearCuenta: nombre, apellido, email, fecha_nacimiento, telefono_contacto (opcional), zona_asignada (san_martin|tlaxcala), password, password_confirm. NO cambies la lógica ni los mensajes.
- Lo que la maqueta tiene y el backend NO soporta (tutor de 15–17 años, zona "ambas", disponibilidad si no se guarda, casilla del aviso de privacidad): déjalo OCULTO o comentado, no inventes columnas, y lístalo al final como pendiente de decisión. (La disponibilidad sí tiene columna `voluntarios.disponibilidad`: si ya la guardas, valida fines_semana|entre_semana|bajo_demanda; si no, ocúltala.)

4C · Backend del DONADOR (NUEVO; mismo patrón que el voluntario)
- Mueve la lógica a una clase reutilizable (p. ej. App\Actions\RegistrarDonadorPublico o un método del servicio que ya uses) y reutiliza las reglas de DonadorRequest (CURP, RFC, nombre/razón social/nombre del grupo según tipo, teléfono de 10 dígitos). Extrae `tipoDonante()` de DonadorController para no duplicarlo.
- Tipos permitidos en el registro público: fisica, moral, grupo (NO anonimo).
- Validación: email único en `usuarios` Y en `donadores`; password con las mismas reglas del voluntario (min 8, mayúscula, número, confirmación); CURP/RFC únicos si se capturan; aceptar el aviso de privacidad solo si ya existe ese texto/enlace en el sistema.
- Transacción: crea Usuario (rol `donador`, estatus PENDIENTE, contrasena_hash con Hash::make, intentos_fallidos 0); crea `donadores` con id_usuario, tipo_donante, email, telefono, puntos_acumulados 0, activo = false (y id_nivel el inicial si la tabla lo exige); crea el subtipo (donadores_fisicos / donadores_morales / donadores_grupos) con los campos del tipo elegido.
- Si el rol 'donador' no existe, responde con error amable igual que el voluntario.
- Notifica a la Directiva como el voluntario ("Nueva solicitud de donador"), con el mismo NotificacionService.
- Mensaje al terminar: el mismo patrón de "solicitud enviada; la Directiva revisará tu acceso".
- UsuarioController::aprobar(): además de activar usuarios.estatus, si el usuario tiene perfil de donador (donadores.id_usuario) pon donadores.activo = true. Revisa también el flujo de rechazo/inactivación para que quede coherente. Esto es necesario porque DonadorPortalController exige donadores.activo = 1.
- Activa el enlace de la landing: config('iskali.landing.registro_donador_activo') pasa a true (o a un ajuste del CMS si ya existe) y el enlace apunta a route('registro', ['rol' => 'donador']). Muéstrame antes cómo se controla.
- Migraciones: NO deberían hacer falta (donadores.id_usuario ya existe en iskali_bd_completa.sql). Verifica el esquema real; si faltara algo, SOLO propón la migración, no la ejecutes contra producción.
- No cambies la lógica de bloqueo de cuenta ni el throttle. Agrega throttle al POST de registro si no lo tiene (propónlo y espera mi OK).

4D · Pruebas (SQLite en memoria)
- GET registro muestra las dos tarjetas; GET registro?rol=donador abre el camino de donador; old('rol') conserva el camino.
- Voluntario: los tests actuales de PublicAccountFlowTest siguen pasando.
- Donador físico, moral y grupo: cada uno crea usuario PENDIENTE + donadores.activo=false + subtipo correcto + notificación a Directiva.
- Validaciones: correo repetido (en usuarios y en donadores), CURP/RFC inválidos o repetidos, campos obligatorios según el tipo, teléfono mal formado, contraseñas inválidas, rol inexistente, tipo 'anonimo' rechazado.
- Aprobar un donador activa usuarios.estatus y donadores.activo; el donador aprobado puede entrar al portal (/mi-portal) y uno pendiente no.

PASO 5 · RECUPERAR (ajustes)
Mantén recuperar/restablecer como están; solo: quita clases dobles, usa el auth.css/auth.js nuevos, y verifica que la mirada que sigue al cursor funcione.

PASO 6 · VERIFICACIÓN VISUAL OBLIGATORIA (criterio de aceptación)
Con Playwright (o capturas manuales) toma capturas de login, registro y recuperar de la maqueta y de la vista real, en claro y oscuro, 1280px y 390px, en estos estados: login (saludo, contraseña enfocada/tapa, error con intentos, bloqueada, pausada), registro (las dos tarjetas, cada paso del voluntario, cada tipo de donador y "hecho"), recuperar (4 pantallas + enlace expirado + límite). Compáralas y dime las diferencias. NO me digas "listo" si Iski sigue siendo una imagen fija, si no hay estados o si faltan animaciones. Checklist que debes confirmar uno por uno:
 1. Iski es el SVG por capas (<x-iski>), no la imagen .png.
 2. Saluda con el brazo; cierra los ojos al enfocar la contraseña; piensa al enviar; error y celebra.
 3. La mirada sigue el cursor.
 4. La burbuja cambia de texto según el estado.
 5. Validación en vivo con palomita; ojo mostrar/ocultar; aviso de mayúsculas.
 6. Barra de intentos y avisos de bloqueada/pausada.
 7. Animación de entrada de Iski y de la tarjeta; sacudida en error.
 8. Modo claro y oscuro sin parpadeo y compartido con el panel.
 9. prefers-reduced-motion apaga animaciones.
 10. Sin datos personales fijos en código ni en tests.
 11. Crear cuenta abre con DOS tarjetas (voluntario y donador) y el camino de donador ofrece Persona física / moral / grupo con sus campos.
 12. Un donador registrado queda PENDIENTE y, al aprobarlo, puede entrar a su portal.
Corre `php artisan test` y `npm run build`; ambos deben pasar.

PASO 7 · LIMPIEZA (pide confirmación; antes haz grep de cada archivo)
Muéstrame la lista y espera mi OK para borrar: Auth_Iski.css, Auth_Moderno.css, Login_Styles.css, resources/js/login.js, auth-iski.js (si quedó reemplazado), el archivo `ter` de la raíz, preparar_fuentes.py y preparar_iconos.py (si ya no se usan), la mascota PNG si nadie más la usa, las carpetas login-b-iski-v8/, crear-cuenta-v2/ y recuperar-v1/ (SOLO después del PASO 6), y las entradas muertas de vite.config.js.
Además regenera package-lock.json con el registro oficial (hoy tiene 166 URLs de registry.npmmirror.com): `npm install --package-lock-only --registry=https://registry.npmjs.org/` y confirma que `npm ci` funciona.

REGLAS
- No ejecutes migraciones contra producción. No cambies lógica de bloqueo, throttle ni hashing.
- No agregues datos de contacto fijos.
- Al final: lista de archivos creados/modificados/borrados, resultado de tests y build, y las capturas comparativas.
```

---

## 7. Siguiente paso recomendado (después de corregir auth)
Prompt del panel (paso 5 del plan) y luego migrar módulo por módulo (paso 6) a los componentes `x-ui.*` con Tailwind, para que Tailwind deje de ser solo "base instalada". Antes de eso conviene decidir: tutor de 15–17 años y zona "ambas". (El registro público de donadores ya quedó decidido: sí, con dos tarjetas.)