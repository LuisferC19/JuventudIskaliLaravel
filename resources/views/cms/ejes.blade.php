@extends('layouts.app')
@section('title','Ejes CMS')
@section('page-title','Sitio web')
@section('content')
<div class="main">
@include('partials.topbar')
<main id="main-content" class="content"><div class="cms-page">
@include('cms._pestanas',['active'=>'ejes'])
<header class="cms-header"><div><h1>Ejes</h1><p>Administra los cuatro ejes de actuación del colectivo.</p></div><a class="btn btn-secondary btn-ver" target="_blank" href="/">Ver sitio público</a></header>
<p class="cms-help">No subas fotos con rostros de menores sin carta de autorización firmada del tutor.</p>
<div class="cms-grid">
@foreach($items as $item)
<article class="cms-card">
<img class="cms-thumb" src="{{ cms_imagen_url($item->imagen) }}" alt="{{ $item->alt }}">
<div class="cms-card-body">
<div class="cms-card-title"><h3>{{ $item->nombre }}</h3><label class="cms-switch"><input type="checkbox" form="eje{{ $item->id_eje }}" name="activo" value="1" {{ $item->activo?'checked':'' }}><span></span></label></div>
<p>{{ $item->descripcion }}</p>
<form id="eje{{ $item->id_eje }}" method="POST" action="{{ route('cms.ejes.update',$item) }}" enctype="multipart/form-data">
@csrf @method('PUT')
<label>Nombre <input name="nombre" maxlength="60" required value="{{ old('nombre', $item->nombre) }}"></label>@error('nombre')<small class="cms-error">{{ $message }}</small>@enderror
<label>Descripción <textarea name="descripcion" maxlength="200" required>{{ old('descripcion', $item->descripcion) }}</textarea></label>@error('descripcion')<small class="cms-error">{{ $message }}</small>@enderror
<label>Proyectos <textarea name="proyectos" rows="8" maxlength="1000">{{ old('proyectos', $item->proyectos) }}</textarea><small>Un proyecto por línea, máximo 12 líneas de 80 caracteres.</small></label>
<label>Imagen <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>@error('imagen')<small class="cms-error">{{ $message }}</small>@enderror
<label>Texto alternativo <input name="alt" maxlength="150" value="{{ old('alt', $item->alt) }}"></label>@error('alt')<small class="cms-error">{{ $message }}</small>@enderror
<label><input type="checkbox" name="quitar_imagen" value="1"> Confirmar quitar imagen y usar la imagen de prueba</label>
<div class="toolbar"><button class="btn btn-primary btn-editar cms-submit">Guardar cambios</button></div>
</form>
</div></article>
@endforeach
</div>
</div></main>
</div>
@include('cms._scripts')
@endsection
