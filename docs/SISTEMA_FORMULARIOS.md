# Sistema de formularios del panel

El archivo `resources/css/panel-formularios.css` define componentes comunes sin estilos en línea.

```blade
<div class="form-card">
  <fieldset class="form-section">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label is-required" for="nombre">Nombre</label>
        <input class="form-control" id="nombre" name="nombre" required>
        <small class="form-hint">Nombre completo de la persona.</small>
      </div>
      <div class="form-group">
        <label class="form-label" for="correo">Correo</label>
        <input class="form-control" id="correo" name="correo" type="email">
        <small class="form-error">Ejemplo de error de validación.</small>
      </div>
    </div>
  </fieldset>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary">Cancelar</button>
    <button type="submit" class="btn btn-primary">Guardar</button>
  </div>
</div>
```

Clases disponibles:

- `form-card`: contenedor.
- `form-grid`: dos columnas; `form-grid-3`: tres columnas.
- `form-section`: agrupación semántica.
- `form-group`: etiqueta, control y ayuda/error.
- `form-label.is-required`: indicador visual obligatorio.
- `form-control`: input, select y textarea.
- `form-hint`, `form-error` y `form-actions`: ayuda, error y acciones.
