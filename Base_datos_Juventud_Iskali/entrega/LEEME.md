# Base de datos Juventud Iskali

## 1. Que archivo importar

Importe UNO solo, siempre en una base VACIA (utf8mb4).

| Archivo | Para que |
| --- | --- |
| `iskali_para_probar_hoy.sql` | **Empiece con este.** Base completa, datos de prueba y compatibilidad con su codigo actual |
| `iskali_completa_con_pruebas.sql` | Base limpia en 3FN con datos de prueba, para cuando el codigo ya este adaptado |
| `iskali_produccion.sql` | Base limpia sin datos de prueba. Mientras no adapte el codigo, importe despues `sql/07_compatibilidad_codigo_actual.sql` |

La carpeta `sql/` tiene lo mismo separado por partes (estructura, datos base, datos de prueba, disparadores, vistas).

## 2. Probar en Laragon

1. Si ya tiene una base `iskali`, saque una copia antes. Estos archivos no convierten su base actual: crean una nueva.
2. Cree una base vacia, por ejemplo `iskali_nueva`, e importe `iskali_para_probar_hoy.sql` (HeidiSQL: Archivo > Ejecutar archivo SQL).
3. En el `.env` del proyecto ponga `DB_DATABASE=iskali_nueva`.
4. NO ejecute `php artisan migrate` ni `migrate:fresh` sobre esta base.
5. Su `composer.lock` pide PHP 8.4. Use PHP 8.4 en Laragon.

Todas las cuentas de prueba usan la contrasena `Iskali2026!`:

| Correo | Rol |
| --- | --- |
| superadmin1@iskali.test | SuperAdmin |
| directiva1@iskali.test | Directiva |
| tesoreria1@iskali.test | Tesoreria y almacen |
| coordinador1@iskali.test | Coordinador |
| voluntario1@iskali.test | Voluntario |
| donador1@iskali.test | Donador |

## 3. Usuarios de MySQL (permisos)

Despues de importar:

    php usuarios_mysql/crear_usuarios.php iskali_nueva root

Muestra las contrasenas una sola vez. Para la aplicacion use `iskali_app`.
Vuelva a ejecutarlo si agrega tablas (cambia las contrasenas).

## 4. Respaldos

1. Copie la carpeta `respaldos/` fuera de `public/`.
2. Copie `config.ejemplo.php` como `config.php` y ajuste proyecto, correo y copia externa.
3. Defina la clave de cifrado (minimo 12 caracteres) en la variable `ISKALI_RESPALDO_CLAVE`
   o en `config.php`. Guardela tambien fuera de la computadora: sin ella no hay forma de abrir los respaldos.
4. Pruebe: `php respaldo.php manual`
5. Programe: en Windows `programar_windows.bat`; en el VPS la linea de `crontab_vps.txt`.

Restaurar:

    php restaurar.php ARCHIVO --probar
    php restaurar.php ARCHIVO --base=NOMBRE_DE_BASE_VACIA

## 5. Cambios en su codigo (carpeta `integracion/`)

1. Copie `RegistrarUsuarioEnBitacora.php` a `app/Http/Middleware/`.
2. En la raiz del proyecto: `git apply ruta/a/cambios_en_tu_codigo.patch`

Con esto el donador queda activo al registrarse, la bitacora guarda quien hizo cada cambio
y se corrige el error de la pagina de ejes del CMS.

Desactive el respaldo anterior de Laravel (tareas `iskali:respaldo`, `respaldos-purgar` y `maestro`
en `routes/console.php`) y no use su boton de importar con la base nueva.

## 6. Publicar en el VPS

- Importe `iskali_produccion.sql` y cree su cuenta con `sql/06_primer_superadmin.sql`.
- Nunca importe los datos de prueba en produccion.
- En la configuracion de MySQL: `default-time-zone='-06:00'` y `log_bin_trust_function_creators=1`.

## Que esta probado y que no

Probado en MySQL 8.0 y Linux: importacion, 23 reglas, 32 operaciones de su aplicacion con `iskali_app`,
respaldo cifrado y restauracion.
Sin probar: Windows/Laragon, su correo real y rclone.
