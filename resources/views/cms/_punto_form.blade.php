<label>Sede* <select name="sede" required><option value="san_martin" {{ ($item->sede ?? '')==='san_martin'?'selected':'' }}>San Martín Texmelucan</option><option value="tlaxcala" {{ ($item->sede ?? '')==='tlaxcala'?'selected':'' }}>Tlaxcala</option></select></label>
<label>Nombre* <input name="nombre" maxlength="120" required value="{{ $item->nombre ?? '' }}"></label>
<label>Dirección* <input name="direccion" maxlength="255" required value="{{ $item->direccion ?? '' }}"></label>
<label>Referencia <input name="referencia" maxlength="255" value="{{ $item->referencia ?? '' }}"></label>
<label>Teléfono <input name="telefono" maxlength="20" value="{{ $item->telefono ?? '' }}" placeholder="10 a 15 dígitos"></label>
<label>Horario <input name="horario" maxlength="255" value="{{ $item->horario ?? '' }}"></label>
<label>Insumos prioritarios <textarea name="insumos_prioritarios">{{ $item->insumos_prioritarios ?? '' }}</textarea></label>
<label>URL de Google Maps <input type="url" name="maps_url" maxlength="255" value="{{ $item->maps_url ?? '' }}" placeholder="https://"></label>
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
