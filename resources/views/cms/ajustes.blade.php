@extends('layouts.app')
@section('title','Textos y contacto CMS')
@section('page-title','Sitio web')
@section('content')
<div class="main">
@include('partials.topbar')
<main id="main-content" class="content"><div class="cms-page">@include('cms._pestanas',['active'=>'ajustes'])
<header class="cms-header"><div><h1>Textos y contacto</h1><p>Define los mensajes, datos de contacto y redes visibles en el sitio público.</p></div><a class="btn btn-secondary btn-ver" target="_blank" href="/">Ver sitio público</a></header>
<div class="cms-settings">
@include('cms._errores')
<p class="cms-help">Cada sección se guarda de forma independiente. Si dejas un dato vacío, la página pública no mostrará ese elemento.</p>
<form method="POST" action="{{ route('cms.ajustes.update') }}" class="cms-settings">
@csrf @method('PUT')<input type="hidden" name="seccion" value="identidad">
<section><h2>Identidad y cifras</h2><label>Título del sitio <input name="sitio_titulo" maxlength="150" value="{{ old('sitio_titulo', $ajustes['sitio_titulo'] ?? '') }}"><small>Nombre que aparece como identidad del sitio.</small></label>@error('sitio_titulo')<small class="cms-error">{{ $message }}</small>@enderror<label>Descripción del sitio <textarea name="sitio_descripcion" maxlength="300">{{ old('sitio_descripcion', $ajustes['sitio_descripcion'] ?? '') }}</textarea></label>@error('sitio_descripcion')<small class="cms-error">{{ $message }}</small>@enderror<label>Texto de portada <textarea name="hero_texto" maxlength="500">{{ old('hero_texto', $ajustes['hero_texto'] ?? '') }}</textarea></label>@error('hero_texto')<small class="cms-error">{{ $message }}</small>@enderror<label>Texto sobre nosotros <textarea name="nosotros_texto" maxlength="5000">{{ old('nosotros_texto', $ajustes['nosotros_texto'] ?? '') }}</textarea></label>@error('nosotros_texto')<small class="cms-error">{{ $message }}</small>@enderror<input type="hidden" name="mostrar_cifras" value="0"><label><input type="checkbox" name="mostrar_cifras" value="1" {{ old('mostrar_cifras', $ajustes['mostrar_cifras'] ?? '1') === '1' ? 'checked' : '' }}> Mostrar cifras de impacto en la página</label><div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar identidad y cifras</button></div></section>
</form>
<form method="POST" action="{{ route('cms.ajustes.update') }}" class="cms-settings">
@csrf @method('PUT')<input type="hidden" name="seccion" value="titulos">
<section><h2>Títulos de la página</h2><p class="cms-help">Puedes usar *asteriscos* para resaltar una frase. Si se deja vacío se usa el texto original.</p>
<label>Título del H1 (hasta 3 líneas)<textarea name="hero_titulo" maxlength="500" rows="3" placeholder="Nadie puede hacerlo todo,&#10;pero todos podemos&#10;hacer algo.">{{ old('hero_titulo', $ajustes['hero_titulo'] ?? '') }}</textarea><small>Valor por defecto: «Nadie puede hacerlo todo, / pero todos podemos / hacer algo.» Usa *palabra* para resaltar.</small></label>@error('hero_titulo')<small class="cms-error">{{ $message }}</small>@enderror
@foreach([
  'titulo_nosotros' => ['Título Nosotros', 'Jóvenes que se organizan para que nadie se quede atrás.'],
  'titulo_hacemos' => ['Título Hacemos', 'Lo que hacemos.'],
  'titulo_historia' => ['Título Historia', 'Nuestra historia, año con año.'],
  'titulo_noticias' => ['Título Noticias', 'Noticias y actividades'],
  'titulo_ayudar' => ['Título Ayudar', 'Hay un lugar para ti.'],
  'titulo_acopios' => ['Título Acopios', 'Acopios: qué recibimos y dónde.'],
  'titulo_aliados' => ['Título Aliados', 'Gracias a quienes caminan con nosotros.'],
  'titulo_redes' => ['Título Redes', 'Síguenos y entérate primero.'],
] as $clave => [$etiqueta, $default])
<label>{{ $etiqueta }}<input name="{{ $clave }}" maxlength="120" placeholder="{{ $default }}" value="{{ old($clave, $ajustes[$clave] ?? '') }}"><small>Valor por defecto: «{{ $default }}». Sintaxis de resaltado: *palabra*.</small></label>@error($clave)<small class="cms-error">{{ $message }}</small>@enderror
@endforeach
<div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar títulos</button></div></section>
</form>
<form method="POST" action="{{ route('cms.ajustes.update') }}" class="cms-settings">
@csrf @method('PUT')<input type="hidden" name="seccion" value="contacto">
<section><h2>Contacto y redes</h2><p class="cms-help">Datos que se usan en botones de WhatsApp, correo y redes sociales.</p><label>WhatsApp <input name="contacto_whatsapp" inputmode="numeric" pattern="[0-9]{10,13}" value="{{ old('contacto_whatsapp', $ajustes['contacto_whatsapp'] ?? '') }}"><small>Solo dígitos, con lada, entre 10 y 13 caracteres.</small></label>@error('contacto_whatsapp')<small class="cms-error">{{ $message }}</small>@enderror<label>Mensaje inicial de WhatsApp <input name="whatsapp_mensaje" maxlength="160" value="{{ old('whatsapp_mensaje', $ajustes['whatsapp_mensaje'] ?? '') }}"></label>@error('whatsapp_mensaje')<small class="cms-error">{{ $message }}</small>@enderror<label>Correo <input type="email" name="contacto_correo" value="{{ old('contacto_correo', $ajustes['contacto_correo'] ?? '') }}"></label>@error('contacto_correo')<small class="cms-error">{{ $message }}</small>@enderror<label>Dirección de la sede <input name="contacto_direccion" maxlength="200" value="{{ old('contacto_direccion', $ajustes['contacto_direccion'] ?? '') }}"></label>@error('contacto_direccion')<small class="cms-error">{{ $message }}</small>@enderror<label>Horario <input name="contacto_horario" maxlength="255" value="{{ old('contacto_horario', $ajustes['contacto_horario'] ?? '') }}"></label>@error('contacto_horario')<small class="cms-error">{{ $message }}</small>@enderror<label>Facebook <input type="url" name="red_facebook" value="{{ old('red_facebook', $ajustes['red_facebook'] ?? '') }}"><small>Debe ser una URL https:// de facebook.com.</small></label>@error('red_facebook')<small class="cms-error">{{ $message }}</small>@enderror<label>Instagram <input type="url" name="red_instagram" value="{{ old('red_instagram', $ajustes['red_instagram'] ?? '') }}"><small>Debe ser una URL https:// de instagram.com.</small></label>@error('red_instagram')<small class="cms-error">{{ $message }}</small>@enderror<label>TikTok <input type="url" name="red_tiktok" value="{{ old('red_tiktok', $ajustes['red_tiktok'] ?? '') }}"><small>Debe ser una URL https:// de tiktok.com.</small></label>@error('red_tiktok')<small class="cms-error">{{ $message }}</small>@enderror<div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar contacto y redes</button></div></section>
</form>
<form method="POST" action="{{ route('cms.ajustes.update') }}" class="cms-settings">
@csrf @method('PUT')<input type="hidden" name="seccion" value="privacidad">
<section><h2>Aviso de privacidad</h2><p class="cms-help">Texto plano publicado en el sitio público.</p><label>Contenido <textarea name="aviso_privacidad" maxlength="20000">{{ old('aviso_privacidad', $ajustes['aviso_privacidad'] ?? '') }}</textarea></label>@error('aviso_privacidad')<small class="cms-error">{{ $message }}</small>@enderror<div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar aviso de privacidad</button></div></section>
</form>
<form method="POST" action="{{ route('cms.ajustes.update') }}" class="cms-settings">
@csrf @method('PUT')<input type="hidden" name="seccion" value="decoracion">
<section><h2>Decoración de temporada</h2><p class="cms-help">Controla los efectos visuales de la página pública. Si el visitante prefiere reducir movimiento, no se mostrarán.</p>
<label>Efectos de temporada
<select name="efectos_activo">
<option value="1" {{ old('efectos_activo', $ajustes['efectos_activo'] ?? '1') === '1' ? 'selected' : '' }}>Activados</option>
<option value="0" {{ old('efectos_activo', $ajustes['efectos_activo'] ?? '1') === '0' ? 'selected' : '' }}>Apagados</option>
</select>
</label>@error('efectos_activo')<small class="cms-error">{{ $message }}</small>@enderror
<label>Temporada
<select name="efectos_estacion">
@foreach(['auto'=>'Automática','invierno'=>'Invierno','primavera'=>'Primavera','verano'=>'Verano','otono'=>'Otoño'] as $valor => $etiqueta)
<option value="{{ $valor }}" {{ old('efectos_estacion', $ajustes['efectos_estacion'] ?? 'auto') === $valor ? 'selected' : '' }}>{{ $etiqueta }}</option>
@endforeach
</select><small>La opción automática elige la temporada por la fecha.</small>
</label>@error('efectos_estacion')<small class="cms-error">{{ $message }}</small>@enderror
<div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar decoración</button></div></section>
</form>
</div></main></div>@include('cms._scripts')@endsection
