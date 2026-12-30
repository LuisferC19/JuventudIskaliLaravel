@extends('layouts.panel')
@section('title', 'Usuarios | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh">
    <div>
      <h1>Usuarios</h1>
      <p>Cuentas, roles, aprobaciones y desbloqueos.</p>
    </div>
    @can('permiso', ['usuarios', 'crear'])
      <a class="btn-p" href="{{ route('usuarios.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo usuario</span></a>
    @endcan
  </header>

  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <section class="card">
    <div class="card__cab"><h2>Las cuentas</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('usuarios.index') }}">
        @if(request('estatus'))<input type="hidden" name="estatus" value="{{ request('estatus') }}">@endif
        <x-panel-icono nombre="search" class="ico--s"/>
        <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar usuario…" aria-label="Buscar usuario">
      </form>
      <nav class="panel-tabs" aria-label="Filtrar usuarios">
        @foreach ([['', 'Todos', $totalUsuarios], ['ACTIVO', 'Activos', $usuariosActivos], ['PENDIENTE', 'Pendientes', $usuariosPendientes], ['BLOQUEADO', 'Bloqueados', $usuariosBloqueados], ['INACTIVO', 'Inactivos', $usuariosInactivos]] as [$valor, $texto, $conteo])
          <a class="{{ request('estatus', '') === $valor ? 'on' : '' }}" href="{{ route('usuarios.index', array_filter(['buscar' => request('buscar'), 'estatus' => $valor])) }}">{{ $texto }} · {{ $conteo }}</a>
        @endforeach
      </nav>
    </div>

    <x-panel-tabla caption="Lista de usuarios">
      <thead><tr><th>Nombre</th><th>Rol</th><th>Estado</th><th>Desde</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
        @forelse($usuarios as $usuario)
          @php
            $nombre = trim(($usuario->nombre ?? '').' '.($usuario->apellido ?? ''));
            $iniciales = mb_strtoupper(mb_substr($usuario->nombre ?? '', 0, 1).mb_substr($usuario->apellido ?? '', 0, 1));
            $menor = $usuario->fecha_nacimiento ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age < 18 : false;
          @endphp
          <tr>
            <td><div class="usuario-cell"><span class="avatar">{{ $iniciales }}</span><div><strong>{{ $nombre ?: '—' }}</strong><small>{{ $usuario->email }}</small></div></div></td>
            <td><span class="et et--n">{{ $usuario->rol ?? 'Sin rol' }}</span></td>
            <td>
              @php
                $clase = match ($usuario->estatus) { 'ACTIVO' => 'ok', 'PENDIENTE' => 'w', 'BLOQUEADO' => 'bad', default => 'n' };
              @endphp
              <span class="et et--{{ $clase }}">{{ ucfirst(strtolower($usuario->estatus)) }}</span>
            </td>
            <td>{{ $usuario->created_at ? \Illuminate\Support\Carbon::parse($usuario->created_at)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
            <td>
              <div class="acc-t">
                @if($usuario->estatus === 'PENDIENTE')
                  @if($menor)
                    @can('permiso', ['users.approve'])
                      @if($usuario->archivo_ruta)
                        <a class="btn-s btn-s--ok" href="{{ route('usuarios.permiso-tutor.archivo', $usuario->id_usuario) }}" target="_blank">Revisar permiso</a>
                      @endif
                      @if($usuario->permiso_tutor_estado !== 'aprobado')
                        <form method="POST" action="{{ route('usuarios.permiso-tutor.revisar', $usuario->id_usuario) }}" style="display:inline">
                          @csrf
                          <input type="hidden" name="accion" value="aprobar">
                          <button class="btn-s btn-s--ok" type="submit">Aprobar permiso</button>
                        </form>
                      @else
                        @can('permiso', ['users.approve'])
                          <form method="POST" action="{{ route('usuarios.aprobar', $usuario->id_usuario) }}" style="display:inline">
                            @csrf
                            <button class="btn-s btn-s--ok" type="submit">Aprobar cuenta</button>
                          </form>
                        @endcan
                      @endif
                    @endcan
                  @else
                    @can('permiso', ['users.approve'])
                      <form method="POST" action="{{ route('usuarios.aprobar', $usuario->id_usuario) }}" style="display:inline">@csrf<button class="btn-s btn-s--ok" type="submit">Aprobar</button></form>
                    @endcan
                  @endif
                @elseif($usuario->estatus === 'BLOQUEADO')
                  @can('permiso', ['users.block'])
                    @if((int) $usuario->id_usuario !== (int) auth()->id())
                      <form method="POST" action="{{ route('usuarios.desbloquear', $usuario->id_usuario) }}" style="display:inline">@csrf<button class="btn-s" type="submit">Desbloquear</button></form>
                    @endif
                  @endcan
                @endif

                @can('permiso', ['usuarios', 'editar'])
                  <a class="btn-i" href="{{ route('usuarios.edit', $usuario->id_usuario) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="edit"/></a>
                @endcan
                @can('permiso', ['usuarios', 'eliminar'])
                  @if((int) $usuario->id_usuario !== (int) auth()->id())
                    <x-panel-confirmar titulo="¿Eliminar este usuario?" texto="Si tiene datos históricos, se desactivará en lugar de borrarlo." accion="{{ route('usuarios.destroy', $usuario->id_usuario) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true">
                      <x-panel-icono nombre="trash"/>
                    </x-panel-confirmar>
                  @endif
                @endcan
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay usuarios registrados.</strong></td></tr>
        @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$usuarios"/>
  </section>
</div>
@endsection
