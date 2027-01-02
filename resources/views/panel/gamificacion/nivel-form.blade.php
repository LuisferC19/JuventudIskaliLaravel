@extends('layouts.panel')
@section('title', ($nivel ? 'Editar nivel' : 'Crear nivel').' | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="{{ $nivel ? 'Editar nivel' : 'Crear nivel' }}"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ $nivel ? route('gamificacion.niveles.update', $nivel->id_nivel) : route('gamificacion.niveles.store') }}"
  volver="gamificacion.index"
  metodo="{{ $nivel ? 'PUT' : 'POST' }}"
  icono="trophy"
  guia="Los niveles se ganan juntando puntos."
  guardar="{{ $nivel ? 'Guardar cambios' : 'Crear nivel' }}"
  enctype="multipart/form-data"
>
  <div class="form">
    <div class="panel-form-section">Datos del nivel</div>
    <x-panel-campo name="nombre" label="Nombre del nivel" type="text" :value="old('nombre', $nivel->nombre ?? '')" required full maxlength="50" placeholder="Ej. Platino"/>
    <x-panel-campo name="puntos_minimos" label="Desde cuántos puntos" type="number" :value="old('puntos_minimos', $nivel->puntos_minimos ?? '')" required min="0" step="1"/>
    <x-panel-campo name="puntos_maximos" label="Hasta cuántos puntos" type="number" :value="old('puntos_maximos', $nivel->puntos_maximos ?? '')" min="0" step="1" help="Déjalo vacío si es el último nivel."/>
    <x-panel-campo name="descripcion" label="Descripción" type="textarea" :value="old('descripcion', $nivel->descripcion ?? '')" full maxlength="255" rows="3"/>
    <div class="panel-form-section">Imagen</div>
    <x-panel-campo name="imagen_catalogo" label="Imagen de diseno-iskali" type="select" full>
      <option value="">Conservar la imagen actual o no elegir una</option>
      @foreach($imagenes as $imagen)
        <option value="{{ $imagen }}" @selected(old('imagen_catalogo', $nivel->imagen_url ?? '') === $imagen)>
          {{ ucfirst(str_replace(['nivel-', '-'], ['', ' '], pathinfo($imagen, PATHINFO_FILENAME))) }}
        </option>
      @endforeach
    </x-panel-campo>
    <x-panel-campo name="imagen" label="O subir una imagen" type="file" full accept="image/jpeg,image/png,image/webp" help="PNG, JPG o WebP; máximo 2 MB. Al subir una imagen se usa en lugar de la del catálogo."/>
    @if($nivel?->imagen_url)
      <div class="panel-field panel-field--full">
        <span>Imagen actual</span>
        <img class="gamificacion-form-preview" src="{{ str_starts_with($nivel->imagen_url, 'gamificacion/') ? asset('storage/'.$nivel->imagen_url) : asset($nivel->imagen_url) }}" alt="Imagen actual de {{ $nivel->nombre }}">
      </div>
    @endif
  </div>
</x-panel-form-fullscreen>
@endsection
