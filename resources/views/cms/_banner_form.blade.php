<input type="hidden" name="_modal" value="{{ $item ? 'banner'.$item->id_banner : 'bannerNuevo' }}">
<label>Título* <input name="titulo" maxlength="150" required value="{{ old('titulo', $item->titulo ?? '') }}" data-count></label>@error('titulo')<small class="cms-error">{{ $message }}</small>@enderror
<label>Texto <textarea name="texto" maxlength="300" data-preview-text data-count>{{ old('texto', $item->texto ?? '') }}</textarea></label>@error('texto')<small class="cms-error">{{ $message }}</small>@enderror
<label>Imagen opcional (mínimo 600 px de ancho, máximo 4 MB) <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" data-preview></label>@error('imagen')<small class="cms-error">{{ $message }}</small>@enderror
<div class="cms-live-preview"><img data-preview-img src="{{ $item ? cms_imagen_url($item->imagen) : '' }}" alt="Vista previa"><strong data-preview-output>{{ $item->texto ?? '' }}</strong></div>
<label>Texto alternativo (alt) <input name="alt" maxlength="150" value="{{ old('alt', $item->alt ?? '') }}" data-count><small>Obligatorio si eliges una imagen. Describe la foto para personas con discapacidad visual.</small></label>@error('alt')<small class="cms-error">{{ $message }}</small>@enderror
@if($item)
<label><input type="checkbox" name="quitar_imagen" value="1"> Quitar imagen</label>
@endif
<label>Texto del botón <input name="boton_texto" maxlength="40" value="{{ old('boton_texto', $item->boton_texto ?? '') }}" data-count></label><small class="cms-count"></small>
<label>URL del botón <input name="boton_url" maxlength="255" value="{{ old('boton_url', $item->boton_url ?? '') }}" placeholder="#donar, /registro o https://"></label>@error('boton_url')<small class="cms-error">{{ $message }}</small>@enderror
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
<div class="cms-fields"><label>Visible desde <input type="date" name="visible_desde" value="{{ $item?->visible_desde?->format('Y-m-d') }}"></label><label>Visible hasta <input type="date" name="visible_hasta" value="{{ $item?->visible_hasta?->format('Y-m-d') }}"></label></div>
