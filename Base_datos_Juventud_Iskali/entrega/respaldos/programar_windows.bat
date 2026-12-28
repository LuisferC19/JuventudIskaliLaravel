@echo off
rem Ejecute este archivo una vez (clic derecho, Ejecutar como administrador).
rem Crea una tarea diaria; el programa decide si toca semanal, mensual o anual.
set "CARPETA=%~dp0"
for /f "delims=" %%p in ('where php') do set "PHP=%%p" & goto :listo
echo No se encontro php. Abra la terminal de Laragon y ejecute este archivo desde ahi.
pause & exit /b 1
:listo
schtasks /Create /F /SC DAILY /ST 14:00 /TN "Respaldo Iskali" /TR "\"%PHP%\" \"%CARPETA%respaldo.php\""
schtasks /Create /F /SC ONLOGON /DELAY 0005:00 /TN "Respaldo Iskali al iniciar" /TR "\"%PHP%\" \"%CARPETA%respaldo.php\""
pause
