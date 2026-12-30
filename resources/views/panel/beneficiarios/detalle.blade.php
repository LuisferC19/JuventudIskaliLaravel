@extends('layouts.panel')
@section('title','Detalle de beneficiario | Juventud Iskali')
@section('content')
@php
  $nombre = match ($beneficiario->tipo_persona) {
      'fisica' => trim((data_get($beneficiario,'fisico.nombre') ?? '').' '.(data_get($beneficiario,'fisico.apellido') ?? '')),
      'moral' => (string) data_get($beneficiario,'moral.razon_social'),
      'grupo' => (string) data_get($beneficiario,'grupo.nombre_grupo'),
      default => '—',
  } ?: '—';
  $tipoEtiqueta = match ($beneficiario->tipo_persona) {
      'fisica' => 'Persona',
      'moral' => 'Empresa',
      'grupo' => 'Grupo',
      default => ucfirst((string) $beneficiario->tipo_persona),
  };
  $clase = $beneficiario->estado === 'activo' ? 'ok' : ($beneficiario->estado === 'en_espera' ? 'w' : 'n');
@endphp
<div class="panel-page">
  <header class="pagh">
    <div><h1>{{ $nombre }}</h1><p>{{ $tipoEtiqueta }} · {{ $beneficiario->comunidad?->nombre ?: 'Sin comunidad' }}</p></div>
    <div class="acc-t">
      @if($beneficiario->estado === 'activo')
        @can('permiso',['entregas','crear'])<a class="btn-p" href="{{ route('entregas.create',['beneficiario'=>$beneficiario->id_beneficiario]) }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva entrega</span></a>@endcan
      @endif
      <a class="btn-s" href="{{ route('beneficiarios.index') }}">Volver</a>
    </div>
  </header>
  <div class="g">
    <section class="card c5">
      <div class="card__cab"><h2>Datos</h2><span class="et et--{{ $clase }}">{{ ucfirst(str_replace('_',' ',$beneficiario->estado)) }}</span></div>
      <dl class="datos">
        <div><dt>Tipo</dt><dd>{{ $tipoEtiqueta }}</dd></div>
        @if($beneficiario->tipo_persona === 'fisica')
          <div><dt>CURP</dt><dd>{{ data_get($beneficiario,'fisico.curp') ?: 'Sin CURP' }}</dd></div>
          <div><dt>Nacimiento</dt><dd>{{ data_get($beneficiario,'fisico.fecha_nacimiento') ? data_get($beneficiario,'fisico.fecha_nacimiento')->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</dd></div>
        @elseif($beneficiario->tipo_persona === 'moral')
          <div><dt>RFC</dt><dd>{{ data_get($beneficiario,'moral.rfc') ?: 'Sin RFC' }}</dd></div>
        @elseif($beneficiario->tipo_persona === 'grupo')
          <div><dt>Representante</dt><dd>{{ data_get($beneficiario,'grupo.representante') ?: '—' }}</dd></div>
        @endif
        <div><dt>Comunidad</dt><dd>{{ $beneficiario->comunidad?->nombre ?: '—' }}</dd></div>
        <div><dt>Teléfono</dt><dd>{{ $beneficiario->telefono ?: '—' }}</dd></div>
        <div><dt>Dirección</dt><dd>{{ $beneficiario->direccion ?: '—' }}</dd></div>
      </dl>
    </section>
    <section class="card c7">
      <div class="card__cab"><h2>Apoyos recibidos</h2></div>
      <x-panel-tabla caption="Entregas recibidas">
        <thead><tr><th>Entrega</th><th>Qué</th><th>Fecha</th><th>Estado</th></tr></thead>
        <tbody>
        @forelse($entregas as $entrega)
          @php($ec = $entrega->estado === 'completada' ? 'ok' : ($entrega->estado === 'cancelada' ? 'bad' : ($entrega->estado === 'en_proceso' ? 'n' : 'w')))
          <tr>
            <td><a href="{{ route('entregas.show',$entrega->id_entrega) }}"><strong>#{{ $entrega->id_entrega }}</strong></a></td>
            <td><strong>{{ $entrega->tipo_bien ?: '—' }}</strong><small>{{ $entrega->cantidad_entregada }} {{ $entrega->unidad_medida }}</small></td>
            <td>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
            <td><span class="et et--{{ $ec }}">{{ ucfirst(str_replace('_',' ',$entrega->estado)) }}</span></td>
          </tr>
        @empty
          <tr><td colspan="4" class="panel-empty"><strong>Todavía no ha recibido entregas.</strong></td></tr>
        @endforelse
        </tbody>
      </x-panel-tabla>
    </section>
  </div>
</div>
@endsection
