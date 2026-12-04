# Programador de tareas

La aplicación programa los respaldos semanales los domingos a las 02:00, la purga semanal los domingos a las 03:00, el respaldo maestro el 31 de diciembre a las 23:30 y las felicitaciones de cumpleaños diariamente a las 08:00. Los horarios usan `America/Mexico_City`.

## Linux

Agrega esta línea al crontab del usuario que ejecuta PHP. Ajusta la carpeta y el ejecutable si es necesario:

```cron
* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Windows con Laragon

Crea una tarea en el Programador de tareas que se repita cada minuto. Usa como programa el ejecutable PHP de Laragon y como argumentos:

```text
C:\ruta\al\proyecto\artisan schedule:run
```

Configura la carpeta del proyecto como directorio de inicio. Un ejemplo de ejecutable PHP es `C:\laragon\bin\php\php-8.4.14-Win32-vs17-x64\php.exe`; usa la versión instalada en el equipo.

## Verificación y pruebas manuales

Lista las tareas registradas:

```powershell
php artisan schedule:list
```

Prueba los comandos manualmente:

```powershell
php artisan iskali:cumpleanos --fecha=2026-11-23 --simular
php artisan iskali:respaldo semanal
php artisan iskali:respaldos-purgar
php artisan iskali:correo-prueba tu@correo.com
```

`--simular` solo lista a las personas que cumplen años y no envía correos.

## Correo

Configura en el `.env` las variables `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` y `APP_URL`. Para Gmail se requiere una contraseña de aplicación de Google. En desarrollo, conserva `MAIL_MAILER=log`; Laravel escribe los mensajes en `storage/logs/laravel.log` en vez de enviarlos.
