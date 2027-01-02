@extends('layouts.panel')
@section('title', 'Donadores | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div><h1>Donadores</h1><p>Registra a quienes donan y revisa sus puntos y niveles.</p></div>
    @can('permiso', ['donadores', 'crear'])
      <a class="btn-p" href="{{ route('donadores.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo donador</span></a>
    @endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <section class="card">
    <div class="card__cab"><h2>Quiénes nos apoyan</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('donadores.index') }}">
        @if(request('tipo'))<input type="hidden" name="tipo" value="{{ request('tipo') }}">@endif
        @if(request('activo'))<input type="hidden" name="activo" value="{{ request('activo') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar donador…" aria-label="Buscar donador">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar donadores">
        @foreach ([['', 'Todos', $totalDonadores], ['fisica', 'Personas', $donadoresFisicos], ['moral', 'Empresas', $donadoresMorales], ['grupo', 'Grupos', $donadoresGrupos]] as [$valor, $texto, $conteo])
          <a class="{{ request('tipo', '') === $valor ? 'on' : '' }}" href="{{ route('donadores.index', array_filter(['buscar' => request('buscar'), 'tipo' => $valor, 'activo' => request('activo')])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>
    <x-panel-tabla caption="Lista de donadores">
      <thead><tr><th>Donador</th><th>Tipo</th><th>Puntos y nivel</th><th>Activo</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($donadores as $donador)
        @php
          $nombre = trim(($donador->nombre_completo ?? '') ?: 'Anónimo');
          $iniciales = mb_strtoupper(mb_substr($nombre, 0, 1).mb_substr(str_contains($nombre,' ') ? trim(substr(strstr($nombre,' '),1)) : '',0,1));
          $tipo = match ($donador->tipo_persona) { 'fisica','persona' => 'Persona', 'moral','organizacion' => 'Empresa', 'grupo' => 'Grupo', default => 'Anónimo' };
          $clase = match (strtolower((string) $donador->nivel)) { 'oro','bronce' => 'w', 'diamante' => 'n', 'plata' => 'ok', default => 'n' };
        @endphp
        <tr>
          <td><div class="usuario-cell"><span class="avatar">{{ $iniciales ?: 'D' }}</span><div><strong>{{ $nombre }}</strong><small>{{ $donador->email ?: 'Sin correo' }}</small></div></div></td>
          <td><span class="et et--n">{{ $tipo }}</span></td>
          <td><strong>{{ number_format((float) $donador->puntos_acumulados, 0) }} pts</strong><small><span class="et et--{{ $clase }}">{{ $donador->nivel ?: '—' }}</span></small></td>
          <td>
            @can('permiso',['donadores','editar'])
              <form method="POST" action="{{ route('donadores.activo',$donador->id_donador) }}">@csrf @method('PATCH')<button type="submit" class="panel-switch-btn" role="switch" aria-checked="{{ $donador->activo ? 'true' : 'false' }}" aria-label="Activo" title="{{ $donador->activo ? 'Desactivar' : 'Activar' }}"><span class="panel-switch"><input type="checkbox" tabindex="-1" @checked($donador->activo) style="pointer-events:none"><span></span></span></button></form>
            @else
              <label class="panel-switch"><input type="checkbox" @checked($donador->activo) disabled><span></span></label>
            @endcan
          </td>
          <td><div class="acc-t">
            @can('permiso',['donaciones','crear'])<a class="btn-s btn-s--ok" href="{{ route('donaciones.create') }}">+ Donación</a>@endcan
            @can('permiso',['donadores','ver'])<a class="btn-i" href="{{ route('donadores.show',$donador->id_donador) }}" title="Ver"><x-panel-icono nombre="eye"/></a>@endcan
            <a class="btn-i" href="{{ route('gamificacion.index') }}" title="Medalla"><x-panel-icono nombre="medal"/></a>
            @can('permiso',['donadores','editar'])<a class="btn-i" href="{{ route('donadores.edit',$donador->id_donador) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endcan
            @can('permiso',['donadores','crear'])
              @if(!$donador->id_usuario && $donador->email)
                <form method="POST" action="{{ route('donadores.invitar',$donador->id_donador) }}" style="display:inline">@csrf<button class="btn-s" type="submit">Invitar</button></form>
              @endif
            @endcan
            @can('permiso',['donadores','eliminar'])
              <x-panel-confirmar titulo="¿Eliminar este donador?" texto="Si tiene donaciones, se desactivará." accion="{{ route('donadores.destroy',$donador->id_donador) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay donadores registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$donadores"/>
  </section>
</div>
@endsection
