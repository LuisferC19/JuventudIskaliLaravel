@extends('layouts.panel')
@section('title','Voluntarios | Juventud Iskali')
@section('content')
<div class="panel-page" x-data="{tab: '{{ request('tab','lista') }}'}">
  <header class="pagh"><div><h1>Voluntarios</h1><p>Suma voluntarios, repárteles tareas y pasa lista.</p></div>
    @can('permiso',['voluntarios','crear'])<a class="btn-p" href="{{ route('voluntarios.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo voluntario</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(isset($errors) && $errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <nav class="panel-seg-tabs" aria-label="Secciones de voluntarios">
    <button type="button" :class="{ on: tab === 'lista' }" :aria-pressed="tab === 'lista'" @click="tab='lista'">Lista</button>
    <button type="button" :class="{ on: tab === 'tareas' }" :aria-pressed="tab === 'tareas'" @click="tab='tareas'">Tareas</button>
    <button type="button" :class="{ on: tab === 'asistencia' }" :aria-pressed="tab === 'asistencia'" @click="tab='asistencia'">Asistencia</button>
  </nav>

  <section class="card" x-show="tab==='lista'" x-cloak>
    <div class="card__cab"><h2>Lista de voluntarios</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('voluntarios.index') }}"><input type="hidden" name="tab" value="lista">@if(request('activo'))<input type="hidden" name="activo" value="{{ request('activo') }}">@endif<x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar voluntario…" aria-label="Buscar voluntario"></form>
      <nav class="panel-tabs" aria-label="Filtrar voluntarios">
        <a class="{{ request('activo','') === '' ? 'on' : '' }}" href="{{ route('voluntarios.index', array_filter(['buscar'=>request('buscar'),'activo'=>null,'tab'=>'lista'])) }}">Todos · {{ $voluntarios->total() }}</a>
        <a class="{{ request('activo') === '1' ? 'on' : '' }}" href="{{ route('voluntarios.index', ['buscar'=>request('buscar'),'activo'=>'1','tab'=>'lista']) }}">Activos</a>
        <a class="{{ request('activo') === '0' ? 'on' : '' }}" href="{{ route('voluntarios.index', ['buscar'=>request('buscar'),'activo'=>'0','tab'=>'lista']) }}">Inactivos</a>
      </nav>
    </div>
    <x-panel-tabla caption="Lista de voluntarios">
      <thead><tr><th>Voluntario</th><th>Zona</th><th>Puede</th><th>Cumpleaños</th><th>Activo</th><th>Acciones rápidas</th></tr></thead>
      <tbody>
      @forelse($voluntarios as $voluntario)
        <tr>
          <td><strong>{{ $voluntario->nombre }} {{ $voluntario->apellido }}</strong><small>{{ $voluntario->telefono_contacto ?: 'Sin teléfono' }}</small></td>
          <td>{{ str_replace('San_martin', 'San Martín', str_replace('_',' ',ucfirst($voluntario->zona_asignada))) }}</td>
          <td>{{ str_replace('_',' ',ucfirst($voluntario->disponibilidad)) }}</td>
          <td>{{ $voluntario->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($voluntario->fecha_nacimiento)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
          <td>
            @can('permiso',['voluntarios','editar'])
              <form method="POST" action="{{ route('voluntarios.activo',$voluntario->id_voluntario) }}">@csrf @method('PATCH')<button type="submit" class="panel-switch-btn" role="switch" aria-checked="{{ $voluntario->activo ? 'true' : 'false' }}" aria-label="Activo" title="{{ $voluntario->activo ? 'Desactivar' : 'Activar' }}"><span class="panel-switch"><input type="checkbox" tabindex="-1" @checked($voluntario->activo) style="pointer-events:none"><span></span></span></button></form>
            @else
              <label class="panel-switch"><input type="checkbox" @checked($voluntario->activo) disabled><span></span></label>
            @endcan
          </td>
          <td><div class="acc-t">
            @can('permiso',['voluntarios','ver'])<a class="btn-i" href="{{ route('voluntarios.tarjeta',$voluntario->id_voluntario) }}" target="_blank" title="Tarjeta de cumpleaños"><x-panel-icono nombre="cake"/></a>@endcan
            @can('permiso',['voluntarios','editar'])<a class="btn-i" href="{{ route('voluntarios.edit',$voluntario->id_voluntario) }}" title="Editar"><x-panel-icono nombre="edit"/></a>@endcan
            @can('permiso',['voluntarios','eliminar'])<form method="POST" action="{{ route('voluntarios.destroy',$voluntario->id_voluntario) }}" style="display:inline">@csrf @method('DELETE')<button class="btn-i" type="submit" title="Desactivar"><x-panel-icono nombre="trash"/></button></form>@endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="6" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay voluntarios registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$voluntarios"/>
  </section>

  <section class="card" x-show="tab==='tareas'" x-cloak>
    <div class="card__cab"><h2>Quién hace qué</h2></div>

    <form method="POST" action="{{ route('voluntarios.asignaciones.store') }}" class="form">
      @csrf
      <div class="herr herr--stack">
        <x-panel-campo name="id_voluntario" label="Voluntario" type="select" required>
          <option value="">Selecciona un voluntario</option>
          @foreach($voluntariosParaAsignar as $v)
            <option value="{{ $v->id_voluntario }}">{{ $v->nombre }} {{ $v->apellido }}</option>
          @endforeach
        </x-panel-campo>
        <x-panel-campo name="id_entrega" label="Entrega" type="select" required>
          <option value="">Selecciona una entrega</option>
          @foreach($entregasParaAsignar as $e)
            <option value="{{ $e->id_entrega }}">#{{ $e->id_entrega }} · {{ ucfirst($e->estado) }}</option>
          @endforeach
        </x-panel-campo>
        <x-panel-campo name="fecha_compromiso" label="Fecha de compromiso" type="date" required :value="old('fecha_compromiso')"/>
        <x-panel-campo name="observaciones_voluntario" label="Observaciones" type="textarea" rows="2" :value="old('observaciones_voluntario')"/>
        <button class="btn-p" type="submit">Asignar tarea</button>
      </div>
    </form>

    @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(isset($errors) && $errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

    <x-panel-tabla caption="Tareas de voluntarios">
      <thead><tr><th>Voluntario</th><th>Entrega</th><th>Para el día</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($asignaciones as $a)
        <tr>
          <td>{{ $a->voluntario_nombre }} {{ $a->voluntario_apellido }}</td>
          <td>#{{ $a->id_entrega }}</td>
          <td>{{ $a->fecha_compromiso ? \Illuminate\Support\Carbon::parse($a->fecha_compromiso)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
          <td><span class="et et--{{ $a->estado === 'completada' ? 'ok' : ($a->estado === 'aceptada' ? 'n' : 'w') }}">{{ ucfirst($a->estado) }}</span></td>
          <td><div class="acc-t">
            @if($a->estado === 'asignada')
              <form method="POST" action="{{ route('voluntarios.asignaciones.update', $a->id) }}" style="display:inline">
                @csrf @method('PATCH')
                <input type="hidden" name="estado" value="aceptada">
                <button class="btn-s btn-s--ok" type="submit" title="Aceptar tarea">Aceptar</button>
              </form>
            @endif
            @if(in_array($a->estado, ['asignada','aceptada']))
              <form method="POST" action="{{ route('voluntarios.asignaciones.update', $a->id) }}" style="display:inline">
                @csrf @method('PATCH')
                <input type="hidden" name="estado" value="completada">
                <button class="btn-s btn-s--ok" type="submit" title="Completar tarea">Completar</button>
              </form>
            @endif
            @can('permiso',['voluntarios','eliminar'])
              <form method="POST" action="{{ route('voluntarios.asignaciones.destroy', $a->id) }}" style="display:inline">
                @csrf @method('DELETE')
                <button class="btn-s btn-s--bad" type="submit" title="Eliminar tarea" onclick="return confirm('¿Eliminar esta tarea?')">Eliminar</button>
              </form>
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty">No hay tareas.</td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$asignaciones"/>
  </section>

  <section class="card" x-show="tab==='asistencia'" x-cloak>
    <div class="card__cab"><h2>Asistencia: QR, PIN y quién ya llegó</h2></div>

    <form method="GET" action="{{ route('voluntarios.index') }}" class="form">
      <input type="hidden" name="tab" value="asistencia">
      @if(request('buscar'))<input type="hidden" name="buscar" value="{{ request('buscar') }}">@endif
      @if(request('activo'))<input type="hidden" name="activo" value="{{ request('activo') }}">@endif
      <label class="panel-field"><span>Actividad</span>
        <select name="id_actividad" onchange="this.form.submit()" required>
          <option value="">Elige una actividad</option>
          @foreach($actividades as $actividad)
            <option value="{{ $actividad->id_actividad }}" @selected($actividadSeleccionada == $actividad->id_actividad)>{{ $actividad->titulo }}</option>
          @endforeach
        </select>
      </label>
      <button class="btn-p" type="submit">Ver actividad</button>
    </form>

    @if($actividadSeleccionada)
      <div class="herr herr--stack">
        <form method="POST" action="{{ route('voluntarios.actividades.qr.generar', $actividadSeleccionada) }}" class="form">
          @csrf
          <button class="btn-s" type="submit">Generar QR de la actividad</button>
        </form>

        <form method="POST" action="{{ route('voluntarios.qr.validar') }}" class="form">
          @csrf
          <label class="panel-field"><span>Validar token QR</span><input name="token_qr" type="text" size="64" placeholder="Pega el token QR (64 caracteres)" required></label>
          <button class="btn-p" type="submit">Validar QR</button>
        </form>
      </div>

      <x-panel-tabla caption="Quién ya llegó">
        <thead><tr><th>Voluntario</th><th>Zona</th><th>Llegó</th><th>Método</th></tr></thead>
        <tbody>
        @forelse($asistenciaDetalle as $a)
          <tr>
            <td>{{ $a->nombre }} {{ $a->apellido }}</td>
            <td>{{ str_replace('San_martin', 'San Martín', ucfirst(str_replace('_', ' ', $a->zona_asignada))) }}</td>
            <td><span class="et et--{{ $a->presente ? 'ok' : 'n' }}">{{ $a->presente ? 'Sí' : 'No' }}</span></td>
            <td>{{ $a->metodo ? ucfirst($a->metodo) : '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="4" class="panel-empty">No hay voluntarios para esta actividad.</td></tr>
        @endforelse>
        </tbody>
      </x-panel-tabla>
    @endif

    <div class="panel-form-section">Registrar asistencia con PIN</div>
    <form method="POST" action="{{ route('voluntarios.asistencia.pin') }}" class="form">
      @csrf
      <input type="hidden" name="id_actividad" value="{{ $actividadSeleccionada ?? '' }}">
      <label class="panel-field"><span>PIN de 6 dígitos</span><input name="pin" inputmode="numeric" maxlength="6" minlength="6" required></label>
      <button class="btn-p" type="submit">Marcar asistencia</button>
    </form>
  </section>
</div>
@endsection
