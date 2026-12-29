@extends('layouts.panel')
@section('title','Campañas | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Campañas</h1><p>Crea campañas de recaudación y sigue su avance.</p></div>
    @can('permiso',['campanas','crear'])<a class="hb" href="{{ route('campanas.create') }}"><x-panel-icono nombre="plus"/> Nueva campaña</a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Todas las campañas</h2></div>
    <div class="herr">
      <nav class="panel-tabs">
        @foreach([['','Todas',$totalCampanas],['borrador','Borrador',\App\Models\Campana::where('estado','borrador')->count()],['activa','Activas',$campanasActivas],['pausada','Pausadas',\App\Models\Campana::where('estado','pausada')->count()],['cerrada','Cerradas',$campanasCerradas],['cancelada','Canceladas',\App\Models\Campana::where('estado','cancelada')->count()]] as [$estado,$texto,$conteo])
          <a class="{{ request('estado','') === $estado ? 'on' : '' }}" href="{{ route('campanas.index', array_filter(['buscar'=>request('buscar'),'estado'=>$estado])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
      <form class="panel-search" method="GET" action="{{ route('campanas.index') }}">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar campaña">
      </form>
    </div>
    <x-panel-tabla caption="Lista de campañas">
      <thead><tr><th>Campaña</th><th>Meta</th><th>Fechas</th><th>Estado</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($campanas as $campana)
        @php
          $transiciones = ['borrador'=>['activa'],'activa'=>['pausada','cerrada'],'pausada'=>['activa','cancelada'],'cerrada'=>[],'cancelada'=>[]][$campana->estado] ?? [];
          $clase = match($campana->estado){'activa'=>'ok','cerrada'=>'n','cancelada'=>'bad',default=>'w'};
        @endphp
        <tr>
          <td><strong>{{ $campana->nombre }}</strong><small>Cierra {{ $campana->fecha_cierre->locale('es')->isoFormat('DD MMM YYYY') }}</small></td>
          <td><strong>{{ number_format((float)$campana->meta_cantidad,2) }}</strong> · {{ $campana->tipo_meta }}</td>
          <td><strong>{{ $campana->fecha_inicio->locale('es')->isoFormat('DD MMM YYYY') }}</strong><small>Hasta {{ $campana->fecha_cierre->locale('es')->isoFormat('DD MMM YYYY') }}</small></td>
          <td><span class="et et--{{ $clase }}">{{ ucfirst($campana->estado) }}</span></td>
          <td><div class="acc-t">
            @can('permiso',['campanas','editar'])
              @if(in_array($campana->estado,['borrador','activa','pausada'],true))<a class="btn-i" href="{{ route('campanas.edit',$campana->id_campana) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endif
              @foreach($transiciones as $estado)
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}" style="display:inline">@csrf<input type="hidden" name="estado" value="{{ $estado }}"><button class="btn-s {{ $estado==='activa'?'btn-s--ok':'' }}" type="submit">{{ ucfirst($estado) }}</button></form>
              @endforeach
            @endcan
            @can('permiso',['campanas','eliminar'])
              @if($campana->estado==='borrador')
                <x-panel-confirmar titulo="¿Eliminar esta campaña?" texto="Solo se elimina una campaña en borrador." accion="{{ route('campanas.destroy',$campana->id_campana) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
              @endif
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay campañas registradas.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$campanas"/>
  </section>
</div>
@endsection
