# Auditoría del proyecto Juventud Iskali (Laravel 12)

Fecha: 18 de diciembre de 2026
Base: `JuventudIskali-ligero.zip` (872 archivos, sin `vendor`, `node_modules` ni `.env`) y el repositorio `LuisferC19/JuventudIskaliLaravel`.

## Cómo se hizo y qué no se pudo verificar

- Leí rutas, controladores, requests, servicios, modelos, vistas Blade, CSS y JS de los módulos que mencionaste. Ejecuté `php -l` sobre los 296 archivos PHP del proyecto.
- **No pude ejecutar la aplicación ni las pruebas** (no hay `vendor`, `.env` ni base de datos en el zip). Todo lo marcado como **Confirmado** sale de leer el código o de `php -l`. Lo marcado como **Probable** o **Verificar** depende de tu entorno (php.ini, `.env`, servidor) y trae el comando para comprobarlo.
- No pude leer tus chats compartidos de claude.ai (el enlace solo devuelve la página vacía de la app), así que los prompts del final usan un formato estándar. Si me pegas el texto de uno de tus prompts anteriores, lo adapto a tu estilo.

---

## Verificación contra el repositorio de GitHub

Cloné `LuisferC19/JuventudIskaliLaravel` (último commit `cccaf79`, 18-dic-2026, "Mejoras de diseño de modulos y implementacions de modulo sitio web") y lo comparé con el zip ignorando los saltos de línea de Windows:

- **El código es idéntico al del zip.** Lo único distinto es `database/iskali_bd_completa.sql`, que está en el repositorio y no en el zip.
- **El error de `EjeRequest.php` está en ese commit**: `php -l` falla igual en el repositorio, así que cualquier despliegue desde GitHub tiene la pestaña Ejes rota.
- **"Historial de accesos" tampoco existe en el repositorio**: `sidebar.blade.php` no lo menciona y no hay ruta ni permiso. Esto refuerza que lo que ves viene de vistas compiladas viejas o de un despliegue anterior.
- `public/storage` y `public/build` están en `.gitignore`: no vienen del repositorio, así que en un servidor nuevo hay que ejecutar `php artisan storage:link` y `npm run build`.
- **Revisión pendiente de privacidad:** el repositorio es público e incluye `database/iskali_bd_completa.sql` (60 sentencias `INSERT`). Contiene 12 usuarios con correos `@iskali.test` y sus hashes bcrypt, además de tablas de beneficiarios y donadores con 8 cadenas con formato de CURP. Los correos parecen de prueba, pero confirma que **ningún dato es real** (personas, CURP, RFC, teléfonos). Si alguno lo es, quítalo del repositorio y de su historial, y considera cambiar las contraseñas de esas cuentas.

---

## 1. Resumen ejecutivo

| # | Hallazgo | Gravedad | Estado |
|---|----------|----------|--------|
| 1 | `EjeRequest.php` tiene un error de sintaxis (la función `messages()` quedó dentro de `rules()`). Guardar un eje da error 500 | Crítica | **Confirmado** |
| 2 | El formulario de "Textos y contacto" es todo-o-nada y casi no muestra errores: si falla un campo (por ejemplo el WhatsApp con espacios), se pierden también los títulos y no se ve ningún mensaje | Alta | **Confirmado** |
| 3 | Las imágenes subidas pueden fallar sin mensaje claro: límite de `upload_max_filesize` (2 MB por defecto en PHP) frente al límite de 4 MB del sistema, y fotos de muchos megapíxeles que agotan la memoria de GD | Alta | **Probable** |
| 4 | `public/storage` en el zip es una carpeta real con una imagen copiada, no un enlace simbólico | Media | **Verificar** |
| 5 | La landing se guarda en caché 10 minutos con una versión en `Cache`; si tu `.env` no define `CACHE_STORE`, el valor por defecto es `database` (necesita tabla `cache`) | Media | **Verificar** |
| 6 | "Historial de accesos" **no existe** en el menú, rutas ni permisos de este código | Info | **Confirmado** |
| 7 | 509 estilos en línea, 4 patrones distintos de formulario, `ModulosAdmi.css` con 4,911 líneas y selectores redefinidos 3–4 veces, 3 familias tipográficas por zona | Media | **Confirmado** |
| 8 | Login: JS de la mascota falla en cada carga (la mascota está comentada), datos personales fijos en el código, sin límite por IP en la ruta, contraseñas en texto plano aceptadas | Media/Alta | **Confirmado** |

---

## 2. Módulo Sitio web (CMS)

### 2.1 Por qué no cambian títulos e imágenes

**H1. Confirmado: `app/Http/Requests/Cms/EjeRequest.php` no compila.**
`php -l` responde `unexpected token "public" in EjeRequest.php on line 37`. La función `public function messages()` está dentro del `foreach` que está dentro del closure de `rules()`. Resultado: la pestaña **Ejes** (nombre, descripción, proyectos, imagen de cada eje) devuelve error 500 al guardar. Es el único archivo PHP del proyecto con error de sintaxis.

Corrección: sacar `messages()` de `rules()` y dejarlo como método de la clase (el archivo corregido va en el Prompt 1).

**H2. Confirmado: el formulario "Textos y contacto" falla en silencio.**
En `resources/views/cms/ajustes.blade.php`:
- Solo `sitio_titulo`, `hero_titulo` y los 8 títulos de sección (`titulo_*`) tienen `@error`. **Ningún** campo de contacto, redes, descripción, portada, nosotros ni aviso de privacidad muestra su error, y la vista no incluye `cms/_errores.blade.php`.
- Todos los campos viajan en un solo `<form>` y `AjustesRequest` valida todo junto. Si un solo campo es inválido (WhatsApp con `+52` o espacios, que debe cumplir `^[0-9]{10,13}$`; una red social que no sea `https://facebook.com…`; un H1 con más de 40 caracteres por línea), **no se guarda nada**, incluidos los títulos que sí estaban bien.
- Los campos de contacto leen `$ajustes[...]` y no `old(...)`, así que lo escrito se pierde al volver.
- Los títulos aparecen **vacíos** en el formulario si nunca se guardaron, mientras la página pública muestra el texto por defecto. Parece que "no se guardó" o "no refleja".

Efecto para ti: editas un título, el WhatsApp tiene un formato que no pasa, se recarga la página sin ningún aviso y el título sigue igual.

**H3. Probable: la subida de imágenes falla por límites del servidor.**
- El sistema acepta 4 MB (`max:4096`), pero PHP trae `upload_max_filesize=2M` por defecto. Un archivo de 2–4 MB llega vacío y Laravel responde "The imagen failed to upload" sin que ninguna request tenga un mensaje en español para `imagen.uploaded`.
- `CmsService::guardarImagen()` abre la imagen completa con GD. Un JPG de 4 MB puede medir 12000×8000 px y necesitar más de 400 MB, lo que supera `memory_limit` y produce un 500.
- Comprobación: `php -i | findstr /i "upload_max_filesize post_max_size memory_limit"` en la terminal del proyecto, o `phpinfo()` en el servidor.

**H4. Verificar: el enlace `public/storage`.**
Las imágenes administradas se guardan en `storage/app/public/cms` y se sirven desde `/storage/...`. En el zip, `public/storage` es una **carpeta real** con una copia de una imagen. Eso pasa al comprimir en Windows, pero si en tu servidor también es una carpeta (no un enlace), las imágenes nuevas no se verán. Solución: borrar `public/storage` y ejecutar `php artisan storage:link`.

**H5. Verificar: caché de la landing.**
`LandingService::datos()` guarda todo 600 segundos con la clave `landing:v{versión}:{fecha}` y cada guardado del CMS sube la versión con `Cache::forever`. Funciona solo si el almacén de caché persiste. `config/cache.php` usa `database` por defecto; `.env.example` pone `file`. Si tu `.env` real no define `CACHE_STORE`, necesitas la tabla `cache` o los cambios no se verán. Comprobación: `php artisan config:show cache.default` y, tras guardar, `php artisan optimize:clear`.

### 2.2 Otros problemas del módulo

- Las 4 tarjetas de Ejes comparten `old('nombre')`, `old('descripcion')`, etc.: tras un error de validación, las cuatro muestran el valor del eje que falló.
- Banners e hitos permiten subir imagen pero no quitarla (solo los ejes tienen "quitar imagen").
- `AjusteController::update` revisa claves no permitidas, pero `AjustesRequest::prepareForValidation()` ya las descartó con `replace()`: código inalcanzable.
- Ninguna request tiene el mensaje `imagen.uploaded`.
- Cada módulo CMS repite la lógica de subir, guardar y borrar imagen en el controlador. Conviene mover eso a un solo servicio.
- Fuera del CMS pero relacionado con esta pestaña: `docs/CMS.md` y `docs/CMS_LANDING_CONTRATO.md` describen cinco pestañas; el menú ya trae siete (ejes e hitos).

---

## 3. Menú: "Historial de accesos"

**Confirmado: no aparece en este código.** `resources/views/partials/sidebar.blade.php` solo define estos módulos: Campañas, Donadores, Donaciones, Beneficiarios, Entregas, Usuarios, Inventario, Voluntarios, Respaldos, Sitio web, Gamificación, Planning, Reportes y Notificaciones. No hay ruta ni controlador de "historial de accesos" ni permiso `PermisosUsuario` asociado.

Lo único que existe es la **tabla** `historial_accesos` y el modelo `HistorialAcceso`, que el login, el logout, el bloqueo de cuentas y la API móvil usan para registrar eventos. Eso conviene conservarlo: la tabla se respalda (`RespaldoService`) y varias pruebas dependen de ella.

Si a ti todavía te aparece el módulo, la causa está fuera del código fuente. Revisa en este orden:
1. Vistas compiladas viejas: `php artisan view:clear` y `php artisan optimize:clear` (la carpeta `storage/framework/views` no venía en el zip).
2. Servidor con una versión anterior del código: confirma que el último commit está desplegado.
3. Caché del navegador: recarga forzada (Ctrl+F5).
4. Si aun así sale, dime la URL exacta y qué texto dice; puede venir de otra copia del proyecto.

Archivos huérfanos que puedes limpiar: `public/iconos/Historial_De_Acesso.png` y `storage/app/iconos-originales/Historial_De_Acesso.png`.

---

## 4. Consistencia de diseño en formularios

Medición sobre `resources/views` y `resources/css`:

| Patrón | Dónde | Cómo está hecho |
|---|---|---|
| A. Tarjeta con estilos en línea | `beneficiarios_nuevo/editar`, `donadores_nuevo/editar`, `usuarios_nuevo/editar` | 18–34 atributos `style=""` por vista; selects con borde, radio y color escritos a mano |
| B. Parciales con clases | `partials/forms/campanas, donaciones, entregas, voluntarios` | `.form-group` / `.field`, pocos estilos en línea |
| C. CMS | `cms/_*_form`, `cms/ajustes` | `<label>` suelto sin `.form-group`, estilos propios en `cms.css` |
| D. Pantallas mixtas | `gamificacion`, `planning`, `respaldos` | 19–47 estilos en línea cada una |

Causas técnicas (todas confirmadas):
- **509** atributos `style=""` en las vistas (49 de ellos en `_archivo/landing_anterior.blade.php`, un archivo que ya no se usa).
- `ModulosAdmi.css` tiene 4,911 líneas y 140 `!important`. Los selectores `.modal`, `.form-group`, `.form-grid`, `.content`, `.topbar`, `.kpi`, `.tab` y otros aparecen definidos 3–4 veces; gana el último, no el más correcto.
- Tres familias tipográficas por zona: panel = Plus Jakarta Sans + Syne; login = DM Sans + Syne (cargadas desde Google Fonts con `@import`); landing = Nunito + Quicksand (Google Fonts en `Landing_Styles.css` **y** fuentes locales en `landing.css`).
- Tres paletas con la misma variable y valores distintos: `--accent #22946f` (panel), `--verde #0aafa0` (login), `--teal #0aafa0` (landing); `--border` también cambia entre archivos.
- El `@import` de Google Fonts bloquea el renderizado y envía datos del visitante a un tercero; el panel ya usa `@fontsource` local, que es la opción correcta.

Dirección recomendada: un solo conjunto de componentes (`.form-card`, `.form-grid`, `.form-group`, `.form-label`, `.form-control`, `.form-error`, `.form-actions`) basado en variables de diseño únicas, y migrar vista por vista quitando los estilos en línea. Hacerlo por fases (Prompt 4) evita romper pantallas que hoy funcionan.

---

## 5. Login y autenticación

### 5.1 Funcionalidad que debe conservarse

- Correo y contraseña con `Auth::validate` y rehash automático de contraseñas antiguas.
- Límite de 5 intentos por correo+IP en 15 minutos (`RateLimiter`), contador visual de intentos y mensaje de "acceso pausado".
- Bloqueo de cuenta tras 5 fallos, notificación a la directiva (`NotificacionService::cuentaBloqueada`) y mensaje con contacto de Coordinación (correo y WhatsApp, tomados del CMS).
- Mensajes para cuenta pendiente de aprobación y cuenta desactivada.
- Registro en `historial_accesos` (login, fallo, logout), regeneración de sesión y redirección según rol (donador, voluntario, panel).
- Enlaces a recuperar contraseña, registro y volver al inicio; mensaje de éxito flash.
- Cabeceras `no-store` en la página.

### 5.2 Hallazgos

- **Confirmado: la mascota Iski está comentada y su JS sigue activo.** El bloque `<!-- ══ KOALA ISKI … ══ -->` envuelve el `<img id="iski">`, pero el `<script>` llama `iskiHabla()` a 1 s de cargar y en cada foco. Como `getElementById('iski')` devuelve `null`, hay un error de JavaScript en la consola en cada visita. No impide iniciar sesión, pero ensucia la consola.
- **Confirmado: datos personales fijos.** `Fernandocort7@gmail.com` y `2481602590` están escritos 3 veces en `AuthController::index()` como valores por defecto, y el número de WhatsApp está fijo en el texto visible de `login.blade.php` (ignora el valor del CMS). Conviene moverlos a `config/iskali.php` con variables del `.env`.
- **Confirmado: contraseñas en texto plano aceptadas.** Si `contrasena_hash` no parece un hash, se compara con `hash_equals` contra el texto. Después se re-cifra al entrar. Es una vía de migración razonable, pero deja abierto que existan contraseñas en claro en la base. Recomendación: migrar todo a hash con un comando único y eliminar la rama.
- **Confirmado: enumeración de cuentas.** La comprobación de "cuenta bloqueada" ocurre **antes** de validar la contraseña, y revela a cualquiera que ese correo existe y está bloqueado. Además, para un correo inexistente no se calcula ningún hash, así que la respuesta es más rápida que para uno real.
- **Confirmado: bloqueo por abuso.** Cinco intentos con contraseña errónea bloquean **de forma persistente** la cuenta de cualquier persona (hay que desbloquearla desde Usuarios). Es una decisión de diseño, pero permite molestar a cualquier usuario conocido. Alternativa: bloqueo temporal con expiración (el campo `fecha_bloqueo_temporal` ya existe).
- **Confirmado: faltan límites.** La ruta `POST /login` no tiene `throttle` por IP (la de recuperar contraseña sí). La contraseña no tiene longitud máxima (bcrypt solo usa 72 bytes; un campo enorme obliga a procesar texto de más).
- **Confirmado: experiencia de uso.** No hay botón mostrar/ocultar contraseña, aviso de Bloq Mayús, validación en el navegador con mensajes propios ni protección contra doble envío; faltan `autocomplete`, `autocapitalize="off"` y `spellcheck="false"`. Los mensajes de validación de Laravel pueden salir en inglés si `lang/es` no está instalado (**Verificar**: no existe la carpeta `lang` en el proyecto, así que Laravel usa sus textos en inglés salvo que los hayas configurado de otra forma).
- **Observación de arquitectura:** los datos del contador (`intentos_restantes`, `intentos_maximos`) viajan dentro de la bolsa de errores (`withErrors`). Funciona, pero mezcla datos con errores; es más claro usar `with('login_estado', [...])`.
- `Login_Styles.css` lo comparten login, registro, recuperar y restablecer contraseña. Rediseñar el login sin tocar esa hoja evita romper las otras tres pantallas.

### 5.3 Qué se puede mejorar sin perder nada

Validación en tiempo real (formato de correo, campo requerido) con mensajes en español; mostrar/ocultar contraseña; aviso de Bloq Mayús; estado de carga y bloqueo de doble envío; foco automático (contraseña si hay intentos restantes); `autocomplete="username"` y `current-password`; límite por IP; normalizar el correo antes de validar; hash ficticio para igualar tiempos; accesibilidad (`aria-live`, `aria-describedby`, contraste, `prefers-reduced-motion`); fuentes locales en vez de Google Fonts; JS en un archivo de Vite en lugar de bloque en línea.

---

## 6. Otros puntos rápidos

- No pude ejecutar `php artisan test`. Hay 22 archivos de pruebas en `tests/Feature` (incluye `AuthLoginTest`); córrelos antes y después de cada cambio.
- El módulo 8 (Gamificación, doble bolsa), el 10 y el 11 (app móvil) figuran como pendientes en tu guía de evaluación; la landing (módulo 3) todavía tiene pendientes el feed, eventos y aliados según esa guía, aunque el código del CMS ya los incluye. Conviene actualizar la guía.
- Archivos que probablemente sobran en el repositorio: `ter`, `.phpunit.result.cache`, `resources/views/_archivo/`, `resources/views/Maquetado_Referencia/`, `maquetado-landing-final-iskali/` (si ya se integró), `preparar_fuentes.py` y `preparar_iconos.py`.
- `README.md` es el de Laravel por defecto; conviene reemplazarlo por pasos de instalación del proyecto (incluye `storage:link`, `npm run build`, `.env`).

---

## 7. Prompts listos para usar

Orden sugerido: 1 → 2 → 3 → 4. Cada prompt parte de que el otro Claude tiene el proyecto (zip o repo). Pega primero el prompt y adjunta este informe.

### Prompt 1: Arreglar el módulo Sitio web (CMS)

```
Contexto: proyecto Laravel 12 "Juventud Iskali" (repositorio LuisferC19/JuventudIskaliLaravel). Adjunto la auditoría; usa la sección 2 como referencia. El módulo Sitio web (rutas cms.*, carpeta app/Http/Controllers/Cms, resources/views/cms, app/Services/CmsService.php y LandingService.php) no guarda bien títulos ni imágenes.

Objetivo: dejar el módulo funcionando y probado, sin cambiar rutas, nombres de tablas ni permisos existentes.

Haz esto en orden, mostrando qué cambiaste en cada paso:

1. app/Http/Requests/Cms/EjeRequest.php tiene un error de sintaxis (messages() está dentro de rules()). Corrígelo: messages() debe ser un método de la clase; conserva todas las reglas y agrega el mensaje 'imagen.uploaded' => 'No se pudo subir la imagen. Revisa que pese menos de 4 MB y que el servidor permita archivos de ese tamaño.'. Verifica con php -l en todos los .php.

2. resources/views/cms/ajustes.blade.php:
   - Incluye resources/views/cms/_errores.blade.php arriba del formulario para ver todos los errores.
   - Agrega @error y old() a TODOS los campos (sitio_descripcion, hero_texto, nosotros_texto, contacto_*, whatsapp_mensaje, red_*, aviso_privacidad). Hoy solo tienen error sitio_titulo, hero_titulo y los títulos de sección.
   - Muestra el valor por defecto como placeholder en los 8 títulos y en hero_titulo para que no parezcan vacíos.
   - Normaliza contacto_whatsapp en AjustesRequest::prepareForValidation (quita espacios, guiones, paréntesis y un "+" inicial) antes de validar con la regex existente.
   - Divide el formulario en secciones que se guarden por separado (Identidad, Títulos, Contacto y redes, Aviso de privacidad) con un campo oculto "seccion", de modo que un error en Contacto no impida guardar los Títulos. Mantén las claves permitidas de CmsService::CLAVES_PERMITIDAS.
   - Elimina el código inalcanzable de comprobar claves en AjusteController::update().

3. resources/views/cms/ejes.blade.php: cada tarjeta debe usar old() solo si el error corresponde a ese eje (por ejemplo con un campo oculto id_eje y @if(old('id_eje') == $item->id_eje)).

4. Imágenes:
   - En CmsService::guardarImagen rechaza imágenes con más de 20 megapíxeles (ancho*alto) con un mensaje claro antes de abrir GD.
   - Agrega a todas las requests de app/Http/Requests/Cms el mensaje 'imagen.uploaded' (o 'logo.uploaded' donde aplique) con el texto del punto 1.
   - Agrega "quitar imagen" en banners e hitos igual que ya existe en ejes.
   - Mueve la lógica repetida de guardar/reemplazar/borrar imagen de los controladores Cms a un método del CmsService (sin cambiar el comportamiento visible).

5. Entorno: crea docs/CMS_DIAGNOSTICO.md con comandos para comprobar: php -i | findstr /i "upload_max_filesize post_max_size memory_limit" (recomendar upload_max_filesize=8M, post_max_size=10M, memory_limit=256M), php artisan storage:link (si public/storage es carpeta real, borrarla antes), php artisan config:show cache.default (si es database, crear la tabla con php artisan cache:table y migrar, o poner CACHE_STORE=file), y php artisan optimize:clear.

6. Pruebas: agrega tests de Feature para guardar un Eje (con y sin imagen), guardar Ajustes con WhatsApp "+52 248 160 2590" y con un campo inválido (debe mostrar error y no perder los demás valores), y subir una imagen que no es imagen. Ejecuta php artisan test y deja todo en verde.

Restricciones: no toques el diseño de otros módulos, no borres columnas ni tablas, no subas .env. Mantén los textos de la interfaz en español.

Entrega: lista de archivos modificados, resultado de php artisan test y pasos manuales para probar en el navegador (guardar un título, cambiar la imagen de un eje, ver el cambio en la página pública).
```

### Prompt 2: Menú "Historial de accesos" y limpieza

```
Contexto: proyecto Laravel 12 "Juventud Iskali". Adjunto la auditoría (sección 3). En el menú todavía me aparece "Historial de accesos" y no lo necesito.

1. Busca en TODO el proyecto (resources/views, resources/js, routes, app/Services/PermisosUsuario.php, database/seeders, config, public/build) cualquier enlace, ítem de menú, ruta, permiso o texto "historial de accesos" / "Historial_De_Acesso" y dime exactamente dónde aparece. En la copia que revisé no está en sidebar.blade.php; si no lo encuentras, dime qué comprobar (php artisan view:clear, optimize:clear, build de Vite pendiente, versión desplegada) en vez de inventar cambios.
2. Si existe, quítalo del menú y bloquea su ruta. NO borres la tabla historial_accesos, el modelo HistorialAcceso ni los registros que hacen AuthController, PortalVoluntarioController y Api\AuthController: se usan para seguridad y respaldos.
3. Borra los archivos huérfanos public/iconos/Historial_De_Acesso.png y storage/app/iconos-originales/Historial_De_Acesso.png solo si nada los referencia.
4. Limpieza segura: lista (sin borrar todavía) los archivos que parecen sobrar: ter, .phpunit.result.cache, resources/views/_archivo, resources/views/Maquetado_Referencia, maquetado-landing-final-iskali, preparar_fuentes.py, preparar_iconos.py. Pregúntame cuáles borrar.
5. Ejecuta php artisan test y php artisan view:clear.

Entrega: dónde estaba el problema, qué cambió y qué comprobar en el navegador.
```

### Prompt 3: Rediseño del login (sin perder funcionalidad)

```
Contexto: proyecto Laravel 12 "Juventud Iskali". Adjunto la auditoría (sección 5). Vamos a rediseñar SOLO la pantalla de login (resources/views/login.blade.php, ruta login / AuthController@index y @authenticate) para que se vea mucho mejor, sea interactiva y dinámica, y tenga mejores validaciones. No modifiques registro, recuperar contraseña ni restablecer: esas pantallas siguen usando resources/css/Login_Styles.css.

Funcionalidad que NO se puede perder:
- Correo + contraseña, rehash automático de contraseñas antiguas, redirección por rol (donador, voluntario, dashboard) y redirect()->intended.
- Límite de 5 intentos por correo+IP (RateLimiter), contador visual de intentos con barra, mensaje "acceso pausado", bloqueo de cuenta tras 5 fallos con notificación a la directiva.
- Mensajes de cuenta bloqueada, pendiente de aprobación y desactivada.
- Caja de ayuda con correo y WhatsApp de Coordinación (valores del CMS: contacto_correo y contacto_whatsapp).
- Mensaje de éxito flash, enlaces a recuperar contraseña, registro y volver al inicio, cabeceras no-store, registro en historial_accesos.
- Las claves del error bag que ya usa la vista: email, cuenta_bloqueada, acceso_limitado, intentos_restantes, intentos_maximos.

Diseño (frontend):
- Diseño a dos paneles en escritorio (panel de marca con logo public/img/landing/logo-iskali.png, la mascota public/img/landing/mascota-iski-1.png y un lema; panel del formulario), y una sola columna en móvil. Paleta de la landing (teal #0AAFA0 / #057A6F, acentos magenta y lila, fondo #F8FFFE). Tipografía local con @fontsource (nada de Google Fonts por @import).
- Crea resources/css/Auth_Moderno.css y resources/js/login.js (módulo de Vite, sin JS en línea). Agrégalos a vite.config.js y carga solo esos dos en la ruta login desde layouts/app.blade.php; registro y recuperar siguen con Login_Styles.css. Usa clases con prefijo (por ejemplo .lg-) para no chocar con otros estilos.
- Interactividad: animación de entrada, mascota Iski que reacciona (saluda, "no miro la contraseña" al enfocar la contraseña, se alegra o se preocupa según el error), mostrar/ocultar contraseña, aviso de Bloq Mayús, estado de carga en el botón y bloqueo de doble envío (restablecer al volver con el botón Atrás, evento pageshow), animación sutil de error. Respeta prefers-reduced-motion.
- Elimina el JS actual de la mascota (hoy la mascota está comentada y el script lanza errores en consola) y rehaz la mascota como parte del nuevo diseño.

Validaciones y optimización:
- Cliente: formato de correo y campo requerido en tiempo real con mensajes en español (aria-live, aria-describedby), autocomplete="username" y "current-password", autocapitalize="off", spellcheck="false", foco automático (contraseña si quedan intentos).
- Servidor (AuthController): normaliza el correo (trim + minúsculas) antes de validar, mensajes de validación en español, contraseña con máximo 255 caracteres, throttle por IP en la ruta POST /login (por ejemplo throttle:20,1) además del límite actual, y compara contra un hash ficticio cuando el correo no existe para igualar tiempos de respuesta. Mueve los datos fijos (Fernandocort7@gmail.com y 2481602590) a config/iskali.php con variables de .env, y usa SIEMPRE el valor dinámico del CMS en la vista (hoy el WhatsApp visible está escrito a mano).
- No cambies la lógica de bloqueo ni los textos de seguridad sin avisarme: dime las decisiones pendientes (la comprobación de cuenta bloqueada ocurre antes de validar la contraseña y revela que el correo existe; el bloqueo persistente permite bloquear cuentas ajenas) y propón la alternativa, pero déjala sin aplicar hasta que yo apruebe.

Accesibilidad y calidad: contraste AA, foco visible, navegación por teclado, etiquetas reales (label for), roles ARIA en alertas. Prueba en 360 px, 768 px y 1440 px.

Pruebas: ejecuta php artisan test (en especial AuthLoginTest) y agrega pruebas para correo con mayúsculas y espacios, contraseña mayor a 255 caracteres, límite por IP y que la caja de ayuda use el correo y WhatsApp del CMS. Ejecuta npm run build.

Entrega: archivos creados y modificados, capturas del login en normal, con error de intentos, cuenta bloqueada y acceso pausado (en escritorio y móvil), y la lista de decisiones pendientes.
```

### Prompt 4: Unificar el diseño de formularios (por fases)

```
Contexto: proyecto Laravel 12 "Juventud Iskali". Adjunto la auditoría (sección 4). Los formularios de los módulos se ven distintos entre sí (tipografía, tamaños, bordes, espaciado). Hay 509 atributos style="" en las vistas, ModulosAdmi.css (4,911 líneas) redefine .modal, .form-group, .form-grid, .content, .topbar, .kpi y .tab 3–4 veces, y hay 140 !important.

Objetivo: un solo sistema de formularios para el panel, aplicado por fases para no romper pantallas que hoy funcionan.

Fase 0 (sin cambiar pantallas): crea resources/css/panel-formularios.css con variables únicas (colores, radios, sombras, tamaños de texto, espaciado) y componentes: .form-card, .form-grid (1/2/3 columnas), .form-group, .form-label (con indicador de obligatorio), .form-control (input/select/textarea), .form-hint, .form-error, .form-actions, .form-section y estados (focus, invalid, disabled). Tipografía única del panel: Plus Jakarta Sans (local). Documenta el patrón en docs/SISTEMA_FORMULARIOS.md con un ejemplo de cada componente. Importa el archivo desde resources/js/ModuleShell.js después de ModulosAdmi.css.

Fase 1: migra una vista modelo (beneficiarios_nuevo y beneficiarios_editar) quitando todos los style="" y usando solo las clases nuevas, sin cambiar nombres de campos, rutas ni validaciones. Muéstrame capturas antes y después y espera mi aprobación.

Fase 2: migra donadores, usuarios y partials/forms (campanas, donaciones, entregas, voluntarios) y actividades/form.

Fase 3: migra los formularios y modales del CMS (cms/_*_form y ajustes), gamificación, planning y respaldos.

Fase 4: elimina de ModulosAdmi.css los bloques duplicados y los !important que ya no se usan, verificando pantalla por pantalla; consolida las variables de color (hoy --accent, --verde y --teal significan lo mismo con valores distintos) y quita @import de Google Fonts de Landing_Styles.css si landing.css ya carga las fuentes locales.

Restricciones: no cambies rutas, nombres de campos, validaciones del servidor ni permisos; conserva data-validate y data-rules de Validaciones.js; después de cada fase ejecuta npm run build y php artisan test.

Entrega por fase: archivos cambiados, capturas antes/después en 360, 768 y 1440 px, y número de style="" eliminados.
```