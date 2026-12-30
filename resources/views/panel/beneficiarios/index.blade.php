@extends('layouts.panel')
@section('title','Beneficiarios | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div><h1>Beneficiarios</h1><p>Anota a quién apoyamos y revisa qué ha recibido.</p></div>
    @can('permiso',['beneficiarios','crear'])<a class="btn-p" href="{{ route('beneficiarios.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo beneficiario</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>A quién apoyamos</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('beneficiarios.index') }}">
        @if(request('tipo'))<input type="hidden" name="tipo" value="{{ request('tipo') }}">@endif
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar beneficiario…" aria-label="Buscar beneficiario">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar beneficiarios">
        @foreach([['','Todos',$totalBeneficiarios],['fisica','Personas',$beneficiariosFisicos],['moral','Empresas',$beneficiariosMorales],['grupo','Grupos',$beneficiariosGrupos ?? 0]] as [$tipo,$texto,$conteo])
          <a class="{{ request('tipo','') === $tipo ? 'on' : '' }}" href="{{ route('beneficiarios.index', array_filter(['buscar'=>request('buscar'),'tipo'=>$tipo,'estado'=>request('estado')])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>
    <x-panel-tabla caption="Lista de beneficiarios">
      <thead><tr><th>Nombre</th><th>Tipo</th><th>Comunidad</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($beneficiarios as $beneficiario)
        @php
          $nombre = trim((string) ($beneficiario->nombre_completo ?? '')) ?: '—';
          $tipoEtiqueta = match ($beneficiario->tipo_persona) {
              'fisica' => 'Persona',
              'moral' => 'Empresa',
              'grupo' => 'Grupo',
              default => ucfirst((string) $beneficiario->tipo_persona),
          };
          $secundario = match ($beneficiario->tipo_persona) {
              'fisica' => $beneficiario->curp ?: 'Sin CURP',
              'moral' => $beneficiario->rfc ?: 'Sin RFC',
              'grupo' => ! empty($beneficiario->representante) ? 'Representa: '.$beneficiario->representante : 'Sin representante',
              default => 'Sin identificación',
          };
          $clase = $beneficiario->estado === 'activo' ? 'ok' : ($beneficiario->estado === 'en_espera' ? 'w' : 'n');
        @endphp
        <tr>
          <td><strong>{{ $nombre }}</strong><small>{{ $secundario }}</small></td>
          <td><span class="et et--n">{{ $tipoEtiqueta }}</span></td>
          <td>{{ $beneficiario->comunidad ?: '—' }}</td>
          <td><span class="et et--{{ $clase }}">{{ ucfirst(str_replace('_',' ', $beneficiario->estado)) }}</span></td>
          <td><div class="acc-t">
            @if($beneficiario->estado === 'en_espera')
              @can('permiso',['beneficiarios','editar'])
                <form method="POST" action="{{ route('beneficiarios.activar',$beneficiario->id_beneficiario) }}">@csrf<button class="btn-s btn-s--ok" type="submit">Activar</button></form>
              @endcan
            @elseif($beneficiario->estado === 'activo')
              @can('permiso',['entregas','crear'])
                <a class="btn-s" href="{{ route('entregas.create',['beneficiario'=>$beneficiario->id_beneficiario]) }}">+ Entrega</a>
              @endcan
            @endif
            @can('permiso',['beneficiarios','ver'])<a class="btn-i" href="{{ route('beneficiarios.show',$beneficiario->id_beneficiario) }}" title="Ver sus apoyos" aria-label="Ver sus apoyos"><x-panel-icono nombre="eye" class="ico--s"/></a>@endcan
            @can('permiso',['beneficiarios','editar'])<a class="btn-i" href="{{ route('beneficiarios.edit',$beneficiario->id_beneficiario) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="edit" class="ico--s"/></a>@endcan
            @can('permiso',['beneficiarios','eliminar'])
              <x-panel-confirmar titulo="¿Eliminar este beneficiario?" texto="Si tiene entregas, también se eliminarán los registros vinculados." accion="{{ route('beneficiarios.destroy',$beneficiario->id_beneficiario) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true" title="Eliminar" aria-label="Eliminar"><x-panel-icono nombre="trash" class="ico--s"/></x-panel-confirmar>
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay beneficiarios registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$beneficiarios"/>
  </section>
</div>
@endsection
