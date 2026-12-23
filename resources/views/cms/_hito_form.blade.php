<input type="hidden" name="_modal" value="{{ $item ? 'hito'.$item->id_hito : 'hitoNuevo' }}">
<label>Año <input type="number" name="anio" min="2000" max="{{ now()->year }}" required value="{{ old('anio', $item->anio ?? now()->year) }}"></label>@error('anio')<small class="cms-error">{{ $message }}</small>@enderror
<label>Título <input name="titulo" maxlength="80" required value="{{ old('titulo', $item->titulo ?? '') }}"></label>@error('titulo')<small class="cms-error">{{ $message }}</small>@enderror
<label>Texto <textarea name="texto" maxlength="400">{{ old('texto', $item->texto ?? '') }}</textarea></label>
<label>Imagen opcional <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>@error('imagen')<small class="cms-error">{{ $message }}</small>@enderror
<label>Texto alternativo <input name="alt" maxlength="150" value="{{ old('alt', $item->alt ?? '') }}"></label>@error('alt')<small class="cms-error">{{ $message }}</small>@enderror
@if($item)
<label><input type="checkbox" name="quitar_imagen" value="1"> Quitar imagen</label>
@endif
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
