@extends('layouts.panel')
@section('title','Nueva donación | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nueva donación" subtitulo="Lo que tiene * es obligatorio." accion="{{ route('donaciones.store') }}" guardar="Registrar donación">
  <div class="form" x-data="{ productos: [{producto:'',unidad_medida:'',cantidad:'',descripcion:''}] }">
    <div class="panel-form-section">Quién dona</div>
    <label class="panel-field panel-field--full"><span>Donador</span>
      <select name="id_donador">
        <option value="">Donante anónimo</option>
        @foreach($donadores as $donador)<option value="{{ $donador->id_donador }}" @selected(old('id_donador') == $donador->id_donador)>{{ $donador->nombre }}</option>@endforeach
        @foreach($sinCuenta as $donador)<option value="{{ $donador->id_donador }}" @selected(old('id_donador') == $donador->id_donador)> {{ $donador->nombre }} · Persona sin cuenta</option>@endforeach
      </select>
      @error('id_donador')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field"><span>Punto de acopio <em>*</em></span>
      <select name="id_punto" required><option value="">Selecciona un punto</option>@foreach($puntosAcopio as $punto)<option value="{{ $punto->id_punto }}" @selected(old('id_punto') == $punto->id_punto)>{{ $punto->nombre }} · {{ str_replace('San_martin', 'San Martín', str_replace('_',' ',ucfirst($punto->sede))) }}</option>@endforeach</select>
      @error('id_punto')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field"><span>Campaña</span>
      <select name="id_campana"><option value="">Donación general</option>@foreach($campanas as $campana)<option value="{{ $campana->id_campana }}" @selected(old('id_campana') == $campana->id_campana)>{{ $campana->nombre }}</option>@endforeach</select>
    </label>
    <x-panel-campo name="fecha_recepcion" label="Fecha de recepción" type="date" :value="old('fecha_recepcion',now()->toDateString())" required/>
    <x-panel-campo name="evidencia_url" label="URL de evidencia" type="url" :value="old('evidencia_url')" maxlength="255"/>
    <div class="panel-form-section">Productos donados</div>
    <template x-for="(producto, index) in productos" :key="index">
      <div class="form" style="grid-column:1/-1">
        <label class="panel-field"><span>Producto <em>*</em></span><input :name="`productos[${index}][producto]`" x-model="producto.producto" list="lista-productos" maxlength="100" required></label>
        <label class="panel-field"><span>Unidad <em>*</em></span><select :name="`productos[${index}][unidad_medida]`" x-model="producto.unidad_medida" required><option value="">Selecciona</option>@foreach(['pieza','par','kg','litro','caja','paquete','kit'] as $unidad)<option value="{{ $unidad }}">{{ ucfirst($unidad) }}</option>@endforeach</select></label>
        <label class="panel-field"><span>Cantidad <em>*</em></span><input :name="`productos[${index}][cantidad]`" x-model="producto.cantidad" type="number" min="0.01" step="0.01" required></label>
        <label class="panel-field panel-field--full"><span>Descripción</span><textarea :name="`productos[${index}][descripcion]`" x-model="producto.descripcion" rows="3"></textarea></label>
        <button type="button" class="btn-s" x-show="productos.length > 1" @click="productos.splice(index,1)">Quitar producto</button>
      </div>
    </template>
    <button type="button" class="btn-s" @click="productos.push({producto:'',unidad_medida:'',cantidad:'',descripcion:''})">+ Agregar otro producto</button>
    <datalist id="lista-productos">@foreach($tiposBien as $bien)<option value="{{ $bien->nombre }}"></option>@endforeach</datalist>
  </div>
</x-panel-form-fullscreen>
@endsection
