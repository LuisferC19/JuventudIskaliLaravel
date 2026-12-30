@extends('layouts.panel')
@section('title','Entregas | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div><h1>Entregas</h1><p>Programa las entregas y sigue en qué va cada una.</p></div>
    @can('permiso',['entregas','crear'])<a class="btn-p" href="{{ route('entregas.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva entrega</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Todas las entregas</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('entregas.index') }}">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar entrega…" aria-label="Buscar entrega">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar entregas">
        @foreach([['','Todas',$totalEntregas],['programada','Programadas',$entregasProgramadas],['en_proceso','En camino',$entregasEnProceso],['completada','Entregadas',$entregasCompletadas],['cancelada','Canceladas',$entregasCanceladas]] as [$estado,$texto,$conteo])
          <a class="{{ request('estado','') === $estado ? 'on' : '' }}" href="{{ route('entregas.index', array_filter(['buscar'=>request('buscar'),'estado'=>$estado])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>
    <x-panel-tabla caption="Lista de entregas">
      <thead><tr><th>Qué</th><th>Para</th><th>Cuándo</th><th>Va en</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($entregas as $entrega)
        @php
          $clase = $entrega->estado === 'completada' ? 'ok' : ($entrega->estado === 'cancelada' ? 'bad' : ($entrega->estado === 'en_proceso' ? 'n' : 'w'));
          $paso = match ($entrega->estado) {
              'programada' => 0,
              'en_proceso' => 1,
              'completada' => 2,
              default => -1,
          };
          $etiquetaEstado = match ($entrega->estado) {
              'programada' => 'Programada',
              'en_proceso' => 'En camino',
              'completada' => 'Entregada',
              'cancelada' => 'Cancelada',
              default => ucfirst(str_replace('_',' ', $entrega->estado)),
          };
          $cantidad = rtrim(rtrim(number_format((float) $entrega->cantidad_entregada, 2), '0'), '.');
        @endphp
        <tr>
          <td><strong>{{ $entrega->tipo_bien ?: 'Tipo no disponible' }} · {{ $cantidad }} {{ $entrega->unidad_medida }}</strong><small>Entrega #{{ $entrega->id_entrega }}</small></td>
          <td><strong>{{ $entrega->beneficiario }}</strong><small>{{ $entrega->responsable }}</small></td>
          <td><strong>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</strong><small>{{ $entrega->fecha_entrega ? \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->format('H:i') : '' }}</small></td>
          <td>
            <span class="et et--{{ $clase }}">{{ $etiquetaEstado }}</span>
            <span class="puntos-e" aria-hidden="true">
              @foreach([0,1,2] as $punto)
                <i class="{{ $paso >= $punto ? 'on' : '' }}"></i>
              @endforeach
            </span>
          </td>
          <td><div class="acc-t">
            @can('permiso',['entregas','editar'])
              @if($entrega->estado === 'programada')
                <form method="POST" action="{{ route('entregas.cambiarEstado',$entrega->id_entrega) }}">@csrf<input type="hidden" name="estado" value="en_proceso"><button class="btn-s btn-s--ok" type="submit">Ya salió</button></form>
              @elseif($entrega->estado === 'en_proceso')
                <form method="POST" action="{{ route('entregas.cambiarEstado',$entrega->id_entrega) }}">@csrf<input type="hidden" name="estado" value="completada"><button class="btn-s btn-s--ok" type="submit">Ya se entregó</button></form>
              @endif
            @endcan
            @if($entrega->estado === 'completada')<a class="btn-i" href="{{ route('entregas.comprobante',$entrega->id_entrega) }}" title="Descargar comprobante" aria-label="Descargar comprobante"><x-panel-icono nombre="download" class="ico--s"/></a>@endif
            <a class="btn-s" href="{{ route('entregas.show',$entrega->id_entrega) }}">Ver estado</a>
            @can('permiso',['entregas','editar'])
              @if(in_array($entrega->estado,['programada','en_proceso'],true))<a class="btn-i" href="{{ route('entregas.edit',$entrega->id_entrega) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="edit" class="ico--s"/></a>@endif
            @endcan
            @can('permiso',['entregas','eliminar'])
              @if(in_array($entrega->estado,['programada','en_proceso'],true))
                <x-panel-confirmar titulo="¿Eliminar esta entrega?" texto="Solo se elimina antes de completarla." accion="{{ route('entregas.destroy',$entrega->id_entrega) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true" title="Eliminar" aria-label="Eliminar"><x-panel-icono nombre="trash" class="ico--s"/></x-panel-confirmar>
              @endif
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay entregas para mostrar.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$entregas"/>
  </section>
</div>
@endsection
