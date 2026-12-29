@extends('layouts.panel')
@section('title','Entregas | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Entregas</h1><p>Programa las entregas y sigue en qué va cada una.</p></div>
    @can('permiso',['entregas','crear'])<a class="hb" href="{{ route('entregas.create') }}"><x-panel-icono nombre="plus"/> Nueva entrega</a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Todas las entregas</h2></div>
    <div class="herr">
      <nav class="panel-tabs">
        @foreach([['','Todas',$totalEntregas],['programada','Programadas',$entregasProgramadas],['en_proceso','En camino',$entregasEnProceso],['completada','Entregadas',DB::table('entregas')->where('estado','completada')->count()],['cancelada','Canceladas',DB::table('entregas')->where('estado','cancelada')->count()]] as [$estado,$texto,$conteo])
          <a class="{{ request('estado','') === $estado ? 'on' : '' }}" href="{{ route('entregas.index', array_filter(['buscar'=>request('buscar'),'estado'=>$estado])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
      <form class="panel-search" method="GET" action="{{ route('entregas.index') }}">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar entrega">
      </form>
    </div>
    <x-panel-tabla caption="Lista de entregas">
      <thead><tr><th>Entrega</th><th>Para quién</th><th>Qué se entrega</th><th>Cuándo</th><th>Estado</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($entregas as $entrega)
        @php
          $clase = $entrega->estado === 'completada' ? 'ok' : ($entrega->estado === 'cancelada' ? 'bad' : ($entrega->estado === 'en_proceso' ? 'n' : 'w'));
        @endphp
        <tr>
          <td><strong>#{{ $entrega->id_entrega }}</strong><small>{{ $entrega->responsable }}</small></td>
          <td><strong>{{ $entrega->beneficiario }}</strong></td>
          <td><strong>{{ $entrega->tipo_bien ?: 'Tipo no disponible' }} · {{ $entrega->cantidad_entregada }} {{ $entrega->unidad_medida }}</strong></td>
          <td><strong>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</strong><small>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->format('H:i') : '' }}</small></td>
          <td><span class="et et--{{ $clase }}">{{ ucfirst(str_replace('_',' ', $entrega->estado)) }}</span></td>
          <td><div class="acc-t">
            <a class="btn-i" href="{{ route('entregas.show',$entrega->id_entrega) }}" title="Ver"><x-panel-icono nombre="eye"/></a>
            @if($entrega->estado==='completada')<a class="btn-i" href="{{ route('entregas.comprobante',$entrega->id_entrega) }}" title="Comprobante"><x-panel-icono nombre="download"/></a>@endif
            @can('permiso',['entregas','editar'])
              @if(in_array($entrega->estado,['programada','en_proceso'],true))<a class="btn-i" href="{{ route('entregas.edit',$entrega->id_entrega) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endif
              @if($entrega->estado==='programada')
                <form method="POST" action="{{ route('entregas.cambiarEstado',$entrega->id_entrega) }}" style="display:inline">@csrf<input type="hidden" name="estado" value="en_proceso"><button class="btn-s" type="submit">Ya salió</button></form>
              @elseif($entrega->estado==='en_proceso')
                <form method="POST" action="{{ route('entregas.cambiarEstado',$entrega->id_entrega) }}" style="display:inline">@csrf<input type="hidden" name="estado" value="completada"><button class="btn-s btn-s--ok" type="submit">Ya se entregó</button></form>
              @endif
            @endcan
            @can('permiso',['entregas','eliminar'])
              @if(in_array($entrega->estado,['programada','en_proceso'],true))
                <x-panel-confirmar titulo="¿Eliminar esta entrega?" texto="Solo se elimina antes de completarla." accion="{{ route('entregas.destroy',$entrega->id_entrega) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
              @endif
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="6" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay entregas para mostrar.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$entregas"/>
  </section>
</div>
@endsection
