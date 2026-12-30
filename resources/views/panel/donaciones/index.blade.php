@extends('layouts.panel')
@section('title','Donaciones | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Donaciones</h1><p>Registra lo que llega y revísalo antes de entregarlo.</p></div>
    @can('permiso',['donaciones','crear'])<a class="btn-p" href="{{ route('donaciones.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva donación</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Lo que nos han donado</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('donaciones.index') }}">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar donación…" aria-label="Buscar donación">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar donaciones">
        @foreach([['','Todas',$totalDonaciones],['por_verificar','Por verificar',$donacionesPendientes+$donacionesRecibidas],['verificada','Verificadas',$donacionesVerificadas],['rechazada','Rechazadas',$donacionesRechazadas]] as [$valor,$texto,$conteo])
          <a class="{{ request('estado','') === $valor ? 'on' : '' }}" href="{{ route('donaciones.index', array_filter(['estado'=>$valor,'buscar'=>request('buscar')])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>
    <x-panel-tabla caption="Lista de donaciones">
      <thead><tr><th>No.</th><th>Qué y quién</th><th>Recibido en</th><th>Estado</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($donaciones as $donacion)
        <tr>
          <td><strong>#{{ $donacion->id_donacion }}</strong></td>
          <td><strong>{{ $donacion->producto ?: 'Donación en especie' }} · {{ $donacion->cantidad }} {{ $donacion->unidad_medida }}</strong><small>{{ $donacion->donador }}</small></td>
          <td><strong>{{ $donacion->punto_acopio }}</strong><small>{{ $donacion->fecha_recepcion ? \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</small></td>
          <td><span class="et et--{{ $donacion->estado === 'verificada' ? 'ok' : ($donacion->estado === 'rechazada' ? 'bad' : ($donacion->estado === 'recibida' ? 'n' : 'w')) }}">{{ ucfirst($donacion->estado) }}</span></td>
          <td><div class="acc-t">
            @can('permiso',['donaciones','editar'])
              @if($donacion->estado === 'pendiente')<a class="btn-i" href="{{ route('donaciones.edit',$donacion->id_donacion) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endif
              @if($donacion->estado === 'pendiente')
                <form method="POST" action="{{ route('donaciones.cambiarEstado',$donacion->id_donacion) }}" style="display:inline">@csrf<input type="hidden" name="estado" value="recibida"><button class="btn-s" type="submit">Recibida</button></form>
              @elseif($donacion->estado === 'recibida')
                <form method="POST" action="{{ route('donaciones.cambiarEstado',$donacion->id_donacion) }}" style="display:inline">@csrf<input type="hidden" name="estado" value="verificada"><button class="btn-s btn-s--ok" type="submit">Verificar</button></form>
                <div x-data="{rechazar:false}" style="display:inline">
                  <button type="button" class="btn-s btn-s--bad" @click="rechazar=true">Rechazar</button>
                  <div class="capa" x-show="rechazar" x-cloak>
                    <form method="POST" action="{{ route('donaciones.cambiarEstado',$donacion->id_donacion) }}" class="modal">
                      @csrf<input type="hidden" name="estado" value="rechazada">
                      <h2>Rechazar donación</h2><p>Escribe el motivo.</p>
                      <label class="panel-field"><span>Motivo <em>*</em></span><input name="motivo_rechazo" required maxlength="255"></label>
                      <div class="modal__bot"><button type="button" class="btn-s" @click="rechazar=false">Cancelar</button><button class="btn-p btn-p--bad" type="submit">Rechazar</button></div>
                    </form>
                  </div>
                </div>
              @endif
            @endcan
             <a class="btn-i" href="{{ url('/donaciones/'.$donacion->id_donacion) }}" title="Ver"><x-panel-icono nombre="eye"/></a>
             @if($donacion->estado === 'verificada' && $donacion->id_donador)
               <a class="btn-i" href="{{ route('donaciones.constancia',$donacion->id_donacion) }}" title="Descargar constancia"><x-panel-icono nombre="download"/></a>
             @endif
             @can('permiso',['donaciones','eliminar'])
               @if($donacion->estado === 'pendiente')
                 <x-panel-confirmar titulo="¿Eliminar esta donación?" texto="Solo se puede eliminar mientras está pendiente." accion="{{ route('donaciones.destroy',$donacion->id_donacion) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
               @endif
             @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay donaciones para mostrar.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$donaciones"/>
  </section>
</div>
@endsection
