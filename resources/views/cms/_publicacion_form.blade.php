<label>Título* <input name="titulo" maxlength="150" required value="{{ $item->titulo ?? '' }}" data-count></label><small class="cms-count"></small>
<label>Descripción <textarea name="descripcion" maxlength="5000">{{ $item->descripcion ?? '' }}</textarea></label>
<label>Imagen* <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" data-preview {{ $item?'':'required' }}></label>
<img class="cms-live-img" data-preview-img src="{{ $item?cms_imagen_url($item->imagen):'' }}" alt="Vista previa">
<label>Texto alternativo (alt)* <input name="alt" maxlength="150" required value="{{ $item->alt ?? '' }}" data-count><small>Describe la foto para personas con discapacidad visual</small></label><small class="cms-count"></small>
<label>Categoría* <select name="categoria" required><option value="social" {{ ($item->categoria ?? '')==='social'?'selected':'' }}>Social</option><option value="ambiental" {{ ($item->categoria ?? '')==='ambiental'?'selected':'' }}>Ambiental</option></select></label>
<label>Fecha de jornada <input type="date" name="fecha_jornada" max="{{ now()->format('Y-m-d') }}" value="{{ $item?->fecha_jornada?->format('Y-m-d') }}"></label>
<label class="cms-confirm"><input type="checkbox" name="sin_menores_confirmado" value="1" required> Confirmo que en esta foto no aparecen rostros de menores de edad, o que cuento con la carta de autorización firmada por sus tutores</label>
