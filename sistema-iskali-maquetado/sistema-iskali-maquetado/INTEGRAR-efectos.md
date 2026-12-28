# Decoración de temporada: cómo integrarla en Laravel

Archivo: `efectos.js` (JavaScript sin librerías). No necesita Alpine ni Tailwind.

## Paso 1. Solo para probarlo (botón en la esquina)
1. Copia `efectos.js` a `resources/js/efectos.js`.
2. En la primera línea de `resources/js/landing.js` agrega:
   ```js
   import './efectos.js';
   ```
3. Ejecuta `npm run build` (o `npm run dev`).

No se cambia ningún archivo más. Para ver otra estación: `/?estacion=primavera`
(`invierno`, `primavera`, `verano`, `otono`), o cambia `FORZAR` al inicio del archivo.

## Paso 2. Control desde "Sitio web" (cuando decidas dejarlo)
Usa la tabla `cms_ajustes` que ya existe. No hay tablas nuevas. Las claves
`efectos_activo` y `efectos_estacion` son **nuevas** (propuesta).

1. `app/Services/CmsService.php`: agrega `'efectos_activo','efectos_estacion'` a `CLAVES_PERMITIDAS`.
2. `app/Http/Requests/Cms/AjustesRequest.php`:
   - agrega `'decoracion'` a la lista de `seccion`;
   - agrega la rama:
     ```php
     'decoracion' => [
         'efectos_activo'   => ['required', Rule::in(['0','1'])],
         'efectos_estacion' => ['required', Rule::in(['auto','invierno','primavera','verano','otono'])],
     ],
     ```
3. `resources/views/cms/ajustes.blade.php`: un formulario como los demás, con
   `<input type="hidden" name="seccion" value="decoracion">`, un select para cada clave
   (prendida/apagada y estación) y su botón de guardar.
4. `resources/views/layouts/landing.blade.php`: cambia solo la etiqueta `<html>`:
   ```blade
   @php($cms = app(\App\Services\CmsService::class))
   <html lang="es-MX" data-efectos="{{ $cms->ajuste('efectos_activo', '1') }}"
         data-estacion="{{ $cms->ajuste('efectos_estacion', 'auto') }}">
   ```

El permiso es el actual (`cms,editar`); no hay rutas ni permisos nuevos.

## Cómo comprobarlo
- **Dado** que está apagado en "Sitio web", **cuando** alguien abre la landing, **entonces** no hay animación ni botón.
- **Dado** que está prendido, **cuando** el visitante lo apaga con el botón, **entonces** se queda apagado en su navegador.
- **Dado** un equipo con "reducir movimiento", **cuando** abre la landing, **entonces** no hay animación.
- **Dado** que la pestaña está oculta, **entonces** la animación se pausa.
