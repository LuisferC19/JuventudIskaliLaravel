<input type="hidden" name="_modal" value="{{ $item ? 'punto'.$item->id_punto : 'puntoNuevo' }}">
<label>Sede* <select name="sede" required><option value="san_martin" {{ old('sede', $item->sede ?? '')==='san_martin'?'selected':'' }}>San Martín Texmelucan</option><option value="tlaxcala" {{ old('sede', $item->sede ?? '')==='tlaxcala'?'selected':'' }}>Tlaxcala</option></select></label>
<label>Nombre* <input name="nombre" maxlength="120" required value="{{ old('nombre', $item->nombre ?? '') }}"></label>@error('nombre')<small class="cms-error">{{ $message }}</small>@enderror
<label>Dirección* <input name="direccion" maxlength="255" required value="{{ old('direccion', $item->direccion ?? '') }}"></label>@error('direccion')<small class="cms-error">{{ $message }}</small>@enderror
<label>Referencia <input name="referencia" maxlength="255" value="{{ old('referencia', $item->referencia ?? '') }}"></label>
<label>Teléfono <input name="telefono" maxlength="20" value="{{ old('telefono', $item->telefono ?? '') }}" placeholder="10 a 15 dígitos"></label>
<label>Horario <input name="horario" maxlength="255" value="{{ old('horario', $item->horario ?? '') }}"></label>
<label>Insumos prioritarios <textarea name="insumos_prioritarios">{{ old('insumos_prioritarios', $item->insumos_prioritarios ?? '') }}</textarea></label>
<label>URL de Google Maps <input type="url" name="maps_url" maxlength="255" value="{{ old('maps_url', $item->maps_url ?? '') }}" placeholder="https://"></label>
<label><input type="checkbox" name="activo" value="1" {{ old('activo', ($item->activo ?? true) ? '1' : '0')==='1'?'checked':'' }}> Visible en el sitio</label>
