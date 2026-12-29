@extends('layouts.panel')
@section('title','Detalle de entrega | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Entrega #{{ $entrega->id_entrega }}</h1><p>{{ ucfirst(str_replace('_',' ', $entrega->estado)) }}</p></div><a class="hb hb--l" href="{{ route('entregas.index') }}">Volver</a></header>
  <div class="g">
    <section class="card c12"><h2>Datos de la entrega</h2><dl class="datos">
      <div><dt>Beneficiario</dt><dd>{{ $entrega->beneficiario }}</dd></div>
      <div><dt>Donación</dt><dd>{{ $entrega->tipo_donacion ?: '—' }} · {{ $entrega->cantidad_entregada }} {{ $entrega->unidad_medida }}</dd></div>
      <div><dt>Fecha</dt><dd>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->locale('es')->isoFormat('DD MMM YYYY H:mm') : '—' }}</dd></div>
      <div><dt>Responsable</dt><dd>{{ $entrega->responsable }}</dd></div>
      <div><dt>Observaciones</dt><dd>{{ $entrega->observaciones ?: '—' }}</dd></div>
    </dl></section>
  </div>
</div>
@endsection
