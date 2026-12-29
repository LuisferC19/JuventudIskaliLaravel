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
      <a class="hb" href="{{ route('usuarios.create') }}"><x-panel-icono nombre="users"/> Nuevo usuario</a>
    @endcan
  </header>

  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <section class="panel-stats" aria-label="Resumen de usuarios">
    <div class="panel-stat"><span>Usuarios totales</span><strong>{{ $totalUsuarios }}</strong></div>
    <div class="panel-stat"><span>Activos</span><strong>{{ $usuariosActivos }}</strong></div>
    <div class="panel-stat panel-stat--amber"><span>Pendientes</span><strong>{{ $usuariosPendientes }}</strong></div>
    <div class="panel-stat panel-stat--red"><span>Bloqueados</span><strong>{{ $usuariosBloqueados }}</strong></div>
    <div class="panel-stat"><span>Inactivos</span><strong>{{ $usuariosInactivos }}</strong></div>
  </section>

  <section class="card">
    <div class="herr">
      <nav class="panel-tabs" aria-label="Filtrar usuarios">
        @foreach ([['', 'Todos'], ['ACTIVO', 'Activos'], ['PENDIENTE', 'Pendientes'], ['BLOQUEADO', 'Bloqueados'], ['INACTIVO', 'Inactivos']] as [$valor, $texto])
          <a class="{{ request('estatus', '') === $valor ? 'on' : '' }}" href="{{ route('usuarios.index', array_filter(['buscar' => request('buscar'), 'estatus' => $valor])) }}">{{ $texto }}</a>
        @endforeach
      </nav>
      <form class="panel-search" method="GET" action="{{ route('usuarios.index') }}">
        @if(request('estatus'))<input type="hidden" name="estatus" value="{{ request('estatus') }}">@endif
        <x-panel-icono nombre="user"/>
        <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar por nombre, correo o rol">
      </form>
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
            <td>{{ $usuario->created_at ? \Illuminate\Support\Carbon::parse($usuario->created_at)->format('d/m/Y') : '—' }}</td>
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
                  <a class="btn-i" href="{{ route('usuarios.edit', $usuario->id_usuario) }}" title="Editar" aria-label="Editar"><x-panel-icono nombre="panel"/></a>
                @endcan
                @can('permiso', ['usuarios', 'eliminar'])
                  @if((int) $usuario->id_usuario !== (int) auth()->id())
                    <x-panel-confirmar titulo="¿Eliminar este usuario?" texto="Si tiene datos históricos, se desactivará en lugar de borrarlo." accion="{{ route('usuarios.destroy', $usuario->id_usuario) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true">
                      <x-panel-icono nombre="x"/>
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
    <div class="panel-pagination">{{ $usuarios->links() }}</div>
  </section>
</div>
@endsection
