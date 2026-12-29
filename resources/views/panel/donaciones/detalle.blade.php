@extends('layouts.panel')
@section('title','Detalle de donación | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div><h1>Donación #{{ $donacion->id_donacion }}</h1><p>{{ ucfirst($donacion->estado) }}</p></div>
    <a class="hb hb--l" href="{{ route('donaciones.index') }}">Volver</a>
  </header>
  <div class="g">
    <section class="card c12">
      <h2>Datos de la donación</h2>
      <dl class="datos">
        <div><dt>Producto</dt><dd>{{ $donacion->producto ?: '—' }}</dd></div>
        <div><dt>Cantidad</dt><dd>{{ $donacion->cantidad }} {{ $donacion->unidad_medida }}</dd></div>
        <div><dt>Donador</dt><dd>{{ $donacion->donador }}</dd></div>
        <div><dt>Campaña</dt><dd>{{ $donacion->campana }}</dd></div>
        <div><dt>Fecha</dt><dd>{{ $donacion->fecha_recepcion ? \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</dd></div>
        <div><dt>Estado</dt><dd>{{ ucfirst($donacion->estado) }}</dd></div>
        <div><dt>Descripción</dt><dd>{{ $donacion->descripcion ?: '—' }}</dd></div>
      </dl>
      @if($donacion->estado === 'verificada')
        <p class="nota-b">Puede descargarse la constancia. No es un comprobante fiscal.</p>
      @endif
    </section>
  </div>
</div>
@endsection
