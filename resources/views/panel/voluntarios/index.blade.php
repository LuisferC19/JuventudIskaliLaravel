@extends('layouts.panel')
@section('title','Voluntarios | Juventud Iskali')
@section('content')
<div class="panel-page" x-data="{tab: '{{ request('tab','lista') }}'}">
  <header class="pagh"><div><h1>Voluntarios</h1><p>Suma voluntarios, repárteles tareas y pasa lista.</p></div>
    @can('permiso',['voluntarios','crear'])<a class="btn-p" href="{{ route('voluntarios.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo voluntario</span></a>@endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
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
          <td>{{ str_replace('_',' ',ucfirst($voluntario->zona_asignada)) }}</td>
          <td>{{ str_replace('_',' ',ucfirst($voluntario->disponibilidad)) }}</td>
          <td>{{ $voluntario->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($voluntario->fecha_nacimiento)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td>
          <td><label class="panel-switch"><input type="checkbox" {{ $voluntario->activo ? 'checked' : '' }} disabled><span></span></label></td>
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
    <x-panel-tabla caption="Tareas de voluntarios">
      <thead><tr><th>Voluntario</th><th>Entrega</th><th>Para el día</th><th>Estado</th></tr></thead>
      <tbody>@forelse($asignaciones as $a)<tr><td>{{ $a->voluntario_nombre }} {{ $a->voluntario_apellido }}</td><td>#{{ $a->id_entrega }}</td><td>{{ $a->fecha_compromiso ? \Illuminate\Support\Carbon::parse($a->fecha_compromiso)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</td><td>{{ ucfirst($a->estado) }}</td></tr>@empty<tr><td colspan="4" class="panel-empty">No hay tareas.</td></tr>@endforelse</tbody>
    </x-panel-tabla>
  </section>

  <section class="card" x-show="tab==='asistencia'" x-cloak>
    <div class="card__cab"><h2>Registrar asistencia con PIN</h2></div>
    <form method="POST" action="{{ route('voluntarios.asistencia.pin') }}" class="form">
      @csrf
      <label class="panel-field"><span>Actividad</span><select name="id_actividad" required><option value="">Elige una actividad</option>@foreach($actividades as $actividad)<option value="{{ $actividad->id_actividad }}">{{ $actividad->titulo }}</option>@endforeach</select></label>
      <label class="panel-field"><span>PIN de 6 dígitos</span><input name="pin" inputmode="numeric" maxlength="6" minlength="6" required></label>
      <button class="btn-p" type="submit">Marcar asistencia</button>
    </form>
  </section>
</div>
@endsection
