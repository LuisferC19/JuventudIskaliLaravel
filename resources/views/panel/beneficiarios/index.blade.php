@extends('layouts.panel')
@section('title','Beneficiarios | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Beneficiarios</h1><p>Personas y organizaciones que reciben apoyo.</p></div>
    @can('permiso',['beneficiarios','crear'])<a class="hb" href="{{ route('beneficiarios.create') }}"><x-panel-icono nombre="plus"/> Nuevo beneficiario</a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>A quién apoyamos</h2></div>
    <div class="herr">
      <nav class="panel-tabs">
        @foreach([['','Todos',$totalBeneficiarios],['fisica','Personas',$beneficiariosFisicos],['moral','Empresas',$beneficiariosMorales]] as [$tipo,$texto,$conteo])
          <a class="{{ request('tipo','') === $tipo ? 'on' : '' }}" href="{{ route('beneficiarios.index', array_filter(['buscar'=>request('buscar'),'tipo'=>$tipo,'estado'=>request('estado')])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
      <form class="panel-search" method="GET" action="{{ route('beneficiarios.index') }}">
        @if(request('tipo'))<input type="hidden" name="tipo" value="{{ request('tipo') }}">@endif
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar beneficiario">
      </form>
    </div>
    <x-panel-tabla caption="Lista de beneficiarios">
      <thead><tr><th>Beneficiario</th><th>Tipo</th><th>Fecha de nacimiento</th><th>Comunidad</th><th>Estado</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($beneficiarios as $beneficiario)
        @php
          $nombre = $beneficiario->nombre_completo ?: '—';
          $tipo = $beneficiario->tipo_persona === 'fisica' ? 'Persona' : 'Empresa';
          $clase = $beneficiario->estado === 'activo' ? 'ok' : ($beneficiario->estado === 'en_espera' ? 'w' : 'n');
        @endphp
        <tr>
          <td><strong>{{ $nombre }}</strong><small>{{ $beneficiario->curp ?: $beneficiario->rfc ?: 'Sin identificación' }}</small></td>
          <td><span class="et et--n">{{ $tipo }}</span></td>
          <td>{{ $beneficiario->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($beneficiario->fecha_nacimiento)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
          <td>{{ $beneficiario->comunidad ?: '—' }}</td>
          <td><span class="et et--{{ $clase }}">{{ ucfirst(str_replace('_',' ', $beneficiario->estado)) }}</span></td>
          <td><div class="acc-t">
            @can('permiso',['beneficiarios','editar'])<a class="btn-i" href="{{ route('beneficiarios.edit',$beneficiario->id_beneficiario) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endcan
            @can('permiso',['beneficiarios','eliminar'])
              <x-panel-confirmar titulo="¿Eliminar este beneficiario?" texto="Si tiene entregas, no se podrá borrar." accion="{{ route('beneficiarios.destroy',$beneficiario->id_beneficiario) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="6" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay beneficiarios registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$beneficiarios"/>
  </section>
</div>
@endsection
