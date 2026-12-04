<label>Nombre* <input name="nombre" maxlength="120" required value="{{ $item->nombre ?? '' }}"></label>
<label>Logo* <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-preview {{ $item?'':'required' }}></label><img class="cms-live-img" data-preview-img src="{{ $item?cms_imagen_url($item->logo):'' }}" alt="Vista previa">
<label>URL <input type="url" name="url" maxlength="255" value="{{ $item->url ?? '' }}" placeholder="https://"></label>
<label>Tipo* <select name="tipo" required><option value="aliado" {{ ($item->tipo ?? '')==='aliado'?'selected':'' }}>Aliado</option><option value="academico" {{ ($item->tipo ?? '')==='academico'?'selected':'' }}>Académico</option><option value="benefactor" {{ ($item->tipo ?? '')==='benefactor'?'selected':'' }}>Benefactor</option></select></label>
<label>Nivel <select name="nivel"><option value="">Sin nivel</option>@foreach(['Bronce','Plata','Oro','Diamante'] as $n)<option {{ ($item->nivel ?? '')==$n?'selected':'' }}>{{ $n }}</option>@endforeach</select></label>
<label><input type="checkbox" name="activo" value="1" {{ ($item->activo ?? true)?'checked':'' }}> Visible en el sitio</label>
