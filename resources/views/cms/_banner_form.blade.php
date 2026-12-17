<label>Título* <input name="titulo" maxlength="150" required value="{{ $item->titulo ?? '' }}" data-count></label><small class="cms-count"></small>
<label>Texto <textarea name="texto" maxlength="300" data-preview-text data-count>{{ $item->texto ?? '' }}</textarea></label><small class="cms-count"></small>
<label>Imagen opcional <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" data-preview></label>
<div class="cms-live-preview"><img data-preview-img src="{{ $item ? cms_imagen_url($item->imagen) : '' }}" alt="Vista previa"><strong data-preview-output>{{ $item->texto ?? '' }}</strong></div>
<label>Texto alternativo (alt)* <input name="alt" maxlength="150" required value="{{ $item->alt ?? '' }}" data-count><small>Describe la foto para personas con discapacidad visual</small></label><small class="cms-count"></small>
<label>Texto del botón <input name="boton_texto" maxlength="40" value="{{ $item->boton_texto ?? '' }}" data-count></label><small class="cms-count"></small>
<label>URL del botón <input name="boton_url" maxlength="255" value="{{ $item->boton_url ?? '' }}" placeholder="#donar, /registro o https://"></label>
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
<div class="cms-fields"><label>Visible desde <input type="date" name="visible_desde" value="{{ $item?->visible_desde?->format('Y-m-d') }}"></label><label>Visible hasta <input type="date" name="visible_hasta" value="{{ $item?->visible_hasta?->format('Y-m-d') }}"></label></div>
