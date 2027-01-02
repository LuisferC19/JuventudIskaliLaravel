@extends('layouts.panel')
@section('title', ($insignia ? 'Editar insignia' : 'Crear insignia').' | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="{{ $insignia ? 'Editar insignia' : 'Crear insignia' }}"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ $insignia ? route('gamificacion.insignias.update', $insignia->id_insignia) : route('gamificacion.insignias.store') }}"
  volver="gamificacion.index"
  metodo="{{ $insignia ? 'PUT' : 'POST' }}"
  icono="award"
  guia="Una medalla por un logro especial."
  guardar="{{ $insignia ? 'Guardar cambios' : 'Crear insignia' }}"
  enctype="multipart/form-data"
>
  <div class="form">
    <div class="panel-form-section">Datos de la insignia</div>
    <x-panel-campo name="nombre" label="Nombre de la insignia" type="text" :value="old('nombre', $insignia->nombre ?? '')" required full maxlength="100"/>
    <x-panel-campo name="descripcion" label="¿Cómo se gana?" type="textarea" :value="old('descripcion', $insignia->descripcion ?? '')" full maxlength="255" rows="3"/>
    <x-panel-campo name="puntos_otorgados" label="Puntos que regala" type="number" :value="old('puntos_otorgados', $insignia->puntos_otorgados ?? 0)" required min="0" step="1"/>
    <div class="panel-field panel-field--switch">
      <span>Disponible</span>
      <label class="panel-switch">
        <input type="hidden" name="activa" value="0">
        <input type="checkbox" name="activa" value="1" @checked(old('activa', $insignia->activa ?? true)) aria-label="Disponible">
        <span></span>
      </label>
      @error('activa')<small class="panel-field__error">{{ $message }}</small>@enderror
    </div>
    <div class="panel-form-section">Imagen</div>
    <x-panel-campo name="imagen_catalogo" label="Imagen de diseno-iskali" type="select" full>
      <option value="">Conservar la imagen actual o no elegir una</option>
      @foreach($imagenes as $imagen)
        <option value="{{ $imagen }}" @selected(old('imagen_catalogo', $insignia->imagen_url ?? '') === $imagen)>
          {{ ucfirst(str_replace('-', ' ', pathinfo($imagen, PATHINFO_FILENAME))) }}
        </option>
      @endforeach
    </x-panel-campo>
    <x-panel-campo name="imagen" label="O subir una imagen" type="file" full accept="image/jpeg,image/png,image/webp" help="PNG, JPG o WebP; máximo 2 MB. Al subir una imagen se usa en lugar de la del catálogo."/>
    @if($insignia?->imagen_url)
      <div class="panel-field panel-field--full">
        <span>Imagen actual</span>
        <img class="gamificacion-form-preview" src="{{ str_starts_with($insignia->imagen_url, 'gamificacion/') ? asset('storage/'.$insignia->imagen_url) : asset($insignia->imagen_url) }}" alt="Imagen actual de {{ $insignia->nombre }}">
      </div>
    @endif
  </div>
</x-panel-form-fullscreen>
@endsection
