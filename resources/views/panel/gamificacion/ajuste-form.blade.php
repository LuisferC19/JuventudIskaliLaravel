@extends('layouts.panel')
@section('title', 'Ajustar puntos | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="Ajustar puntos"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ route('gamificacion.ajustes.store') }}"
  volver="gamificacion.index"
  icono="star"
  guia="Úsalo solo si el conteo real no coincide. Queda guardado en el historial."
  guardar="Guardar ajuste"
>
  <div class="form">
    <div class="panel-form-section">A quién y qué puntos</div>
    <x-panel-campo name="id_voluntario" label="Voluntario" type="select" required>
      <option value="">— Selecciona —</option>
      @foreach($voluntarios as $voluntario)
        <option value="{{ $voluntario->id_voluntario }}" @selected(old('id_voluntario', $idVoluntario) == $voluntario->id_voluntario)>
          {{ $voluntario->nombre }} {{ $voluntario->apellido }} · {{ str_replace('_', ' ', ucfirst($voluntario->zona_asignada)) }}
        </option>
      @endforeach
    </x-panel-campo>
    <x-panel-campo name="bolsa" label="¿Qué puntos?" type="select" required>
      <option value="b1" @selected(old('bolsa') === 'b1')>Para premios</option>
      <option value="b2" @selected(old('bolsa', 'b2') === 'b2')>Para campamento</option>
      <option value="ambas" @selected(old('bolsa') === 'ambas')>Ambas</option>
    </x-panel-campo>
    <x-panel-campo name="ajuste" label="Puntos a sumar o restar" type="number" value="{{ old('ajuste') }}" required step="1" min="-2147483648" max="2147483647" placeholder="Ej. 10 o -5"/>
    <x-panel-campo name="motivo" label="¿Por qué?" type="textarea" value="{{ old('motivo') }}" required full maxlength="255" rows="3"/>
    <small class="panel-field__help panel-field--full">Los puntos no pueden dejar ninguna bolsa en negativo.</small>
  </div>
</x-panel-form-fullscreen>
@endsection
