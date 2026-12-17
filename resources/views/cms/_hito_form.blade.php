<label>Año <input type="number" name="anio" min="2000" max="{{ now()->year }}" required value="{{ $item->anio ?? now()->year }}"></label>
<label>Título <input name="titulo" maxlength="80" required value="{{ $item->titulo ?? '' }}"></label>
<label>Texto <textarea name="texto" maxlength="400">{{ $item->texto ?? '' }}</textarea></label>
<label>Imagen opcional <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>
<label>Texto alternativo <input name="alt" maxlength="150" value="{{ $item->alt ?? '' }}"></label>
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
