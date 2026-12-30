@extends('layouts.panel')
@section('title','Campañas | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div><h1>Campañas</h1><p>Crea campañas de recaudación y sigue su avance.</p></div>
    @can('permiso',['campanas','crear'])<a class="btn-p" href="{{ route('campanas.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva campaña</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Todas las campañas</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('campanas.index') }}">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar campaña…" aria-label="Buscar campaña">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar campañas">
        @foreach([['','Todas',$totalCampanas],['borrador','Borrador',$campanasBorrador],['activa','Activas',$campanasActivas],['pausada','Pausadas',$campanasPausadas],['cerrada','Cerradas',$campanasCerradas],['cancelada','Canceladas',$campanasCanceladas]] as [$estado,$texto,$conteo])
          <a class="{{ request('estado','') === $estado ? 'on' : '' }}" href="{{ route('campanas.index', array_filter(['buscar'=>request('buscar'),'estado'=>$estado])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>
    <x-panel-tabla caption="Lista de campañas">
      <thead><tr><th>Campaña</th><th>Avance</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($campanas as $campana)
        @php
          $acopiado = (float) ($acopiosPorCampana[$campana->id_campana] ?? 0);
          $meta = (float) $campana->meta_cantidad;
          $pct = $meta > 0 ? min(100, (int) round(($acopiado / $meta) * 100)) : 0;
          $clase = match($campana->estado){'activa'=>'ok','cerrada'=>'n','cancelada'=>'bad',default=>'w'};
        @endphp
        <tr x-data="{ avance: false, extender: false }">
          <td><strong>{{ $campana->nombre }}</strong><small>Cierra el {{ $campana->fecha_cierre->locale('es')->isoFormat('DD MMM YYYY') }}</small></td>
          <td>
            <div class="mini">
              <small>{{ rtrim(rtrim(number_format($acopiado, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($meta, 2), '0'), '.') }} · {{ $pct }}%</small>
              <div class="prog__b"><i style="--p:{{ $pct }}%"></i></div>
            </div>
          </td>
          <td><span class="et et--{{ $clase }}">{{ ucfirst($campana->estado) }}</span></td>
          <td><div class="acc-t">
            @can('permiso',['campanas','editar'])
              @if($campana->estado === 'borrador')
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="activa"><button class="btn-s btn-s--ok" type="submit">Activar</button></form>
              @elseif($campana->estado === 'activa')
                <button class="btn-s btn-s--ok" type="button" @click="avance = true">+ Avance</button>
                <button class="btn-s" type="button" @click="extender = true">Extender</button>
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="pausada"><button class="btn-s" type="submit">Pausar</button></form>
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="cerrada"><button class="btn-s" type="submit">Cerrar</button></form>
              @elseif($campana->estado === 'pausada')
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="activa"><button class="btn-s btn-s--ok" type="submit">Reabrir</button></form>
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="cancelada"><button class="btn-s btn-s--bad" type="submit">Cancelar</button></form>
              @elseif($campana->estado === 'cerrada')
                <form method="POST" action="{{ route('campanas.cambiarEstado',$campana->id_campana) }}">@csrf<input type="hidden" name="estado" value="activa"><button class="btn-s" type="submit">Reabrir</button></form>
              @endif
              @if(in_array($campana->estado,['borrador','activa','pausada'],true))
                <a class="btn-i" href="{{ route('campanas.edit',$campana->id_campana) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="edit" class="ico--s"/></a>
              @endif
            @endcan
            @can('permiso',['campanas','eliminar'])
              @if($campana->estado === 'borrador')
                <x-panel-confirmar titulo="¿Eliminar esta campaña?" texto="Solo se elimina una campaña en borrador." accion="{{ route('campanas.destroy',$campana->id_campana) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true" title="Eliminar" aria-label="Eliminar"><x-panel-icono nombre="trash" class="ico--s"/></x-panel-confirmar>
              @endif
            @endcan

            @can('permiso',['campanas','editar'])
              @if($campana->estado === 'activa')
                <div class="capa panel-confirmar__capa" x-show="avance" x-cloak @keydown.escape.window="avance = false" @click.self="avance = false">
                  <form method="POST" action="{{ route('campanas.avances.store',$campana->id_campana) }}" class="modal modal--form">
                    @csrf
                    <h2>Sumar avance</h2>
                    <p>{{ $campana->nombre }}</p>
                    <div class="form">
                      <label class="panel-field panel-field--full"><span>Cantidad acopiada <em>*</em></span><input name="cantidad_acopiada" type="number" step="0.01" min="0.01" required></label>
                      <label class="panel-field panel-field--full"><span>Descripción</span><textarea name="descripcion" rows="2" maxlength="500" placeholder="Ej. Se recibieron despensas en San Martín"></textarea></label>
                    </div>
                    <div class="modal__bot"><button type="button" class="btn-s" @click="avance = false">Cancelar</button><button type="submit" class="btn-p">Guardar avance</button></div>
                  </form>
                </div>
                <div class="capa panel-confirmar__capa" x-show="extender" x-cloak @keydown.escape.window="extender = false" @click.self="extender = false">
                  <form method="POST" action="{{ route('campanas.extender',$campana->id_campana) }}" class="modal modal--form">
                    @csrf @method('PATCH')
                    <h2>Extender fecha de cierre</h2>
                    <p>{{ $campana->nombre }}</p>
                    <div class="form">
                      <label class="panel-field panel-field--full"><span>Nueva fecha de cierre <em>*</em></span><input name="fecha_cierre" type="date" value="{{ $campana->fecha_cierre->format('Y-m-d') }}" min="{{ $campana->fecha_inicio->format('Y-m-d') }}" required></label>
                    </div>
                    <div class="modal__bot"><button type="button" class="btn-s" @click="extender = false">Cancelar</button><button type="submit" class="btn-p">Guardar fecha</button></div>
                  </form>
                </div>
              @endif
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="4" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay campañas registradas.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$campanas"/>
  </section>
</div>
@endsection
