@extends('layouts.panel')
@section('title', $premio->nombre.' | Gamificación | Juventud Iskali')
@section('content')
<div class="panel-page gamificacion-page">
  <header class="pagh">
    <div>
      <h1>{{ $premio->nombre }}</h1>
      <p>{{ number_format($premio->costo_puntos) }} puntos · quedan {{ number_format($premio->stock) }}</p>
    </div>
    <a class="btn-s" href="{{ route('gamificacion.index', ['tab' => 'premios']) }}">Volver a premios</a>
  </header>

  <section class="gamificacion-panel">
    @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
    @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
    <article class="card">
      <div class="premio gamificacion-premio">
        <div class="premio__img">
          @if($premio->imagen_url)
            <img src="{{ str_starts_with($premio->imagen_url, 'gamificacion/') ? asset('storage/'.$premio->imagen_url) : asset($premio->imagen_url) }}" alt="{{ $premio->nombre }}">
          @else
            <x-panel-icono nombre="gift"/>
          @endif
        </div>
        <div>
          <p>{{ $premio->descripcion ?: 'Sin descripción.' }}</p>
          <dl class="datos">
            <div><dt>Cuesta</dt><dd>{{ number_format($premio->costo_puntos) }} puntos</dd></div>
            <div><dt>En stock</dt><dd>{{ number_format($premio->stock) }}</dd></div>
            <div><dt>Canjeados</dt><dd>{{ number_format($canjesRegistrados) }}</dd></div>
            <div><dt>Estado</dt><dd><span class="et et--{{ $premio->activo ? 'ok' : 'w' }}">{{ $premio->activo ? 'Disponible' : 'Pausado' }}</span></dd></div>
          </dl>
          <div class="acc-t gamificacion-premio__acciones">
            @if($premio->activo && $premio->stock > 0)
              @can('permiso', ['gamificacion', 'crear'])
                <a class="btn-p" href="{{ route('gamificacion.index', ['tab' => 'canjes', 'id_premio' => $premio->id_premio]) }}">Registrar canje</a>
              @endcan
            @endif
            @can('permiso', ['gamificacion', 'editar'])
              <a class="btn-s" href="{{ route('gamificacion.index', ['tab' => 'canjes', 'stock_premio' => $premio->id_premio]) }}">+ Stock</a>
              <a class="btn-s" href="{{ route('gamificacion.index', ['tab' => 'premios', 'editar_premio' => $premio->id_premio]) }}">Editar</a>
            @endcan
          </div>
        </div>
      </div>
    </article>

    <div class="gamificacion-grid">
      <article class="card">
        <div class="card__cab"><h2>A quién ya le alcanza</h2></div>
        <x-panel-tabla caption="Voluntarios que ya tienen los puntos necesarios">
          <thead><tr><th>Voluntario</th><th>Zona</th><th>Para premios</th></tr></thead>
          <tbody>
            @forelse($voluntariosQueAlcanza as $voluntario)
              <tr>
                <td>{{ $voluntario->nombre }} {{ $voluntario->apellido }}</td>
                <td>{{ str_replace('_', ' ', ucfirst($voluntario->zona_asignada)) }}</td>
                <td>{{ number_format($voluntario->puntos_canjeables) }} puntos</td>
              </tr>
            @empty
              <tr><td colspan="3" class="panel-empty">A nadie todavía.</td></tr>
            @endforelse
          </tbody>
        </x-panel-tabla>
      </article>

      <article class="card">
        <div class="card__cab"><h2>Últimos canjes</h2></div>
        <x-panel-tabla caption="Últimos canjes de este premio">
          <thead><tr><th>Voluntario</th><th>Fecha</th><th>Puntos</th><th>Estado</th></tr></thead>
          <tbody>
            @forelse($canjes as $canje)
              <tr>
                <td>{{ $canje->voluntario_nombre }} {{ $canje->voluntario_apellido }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($canje->fecha_solicitud)->format('d/m/Y H:i') }}</td>
                <td>{{ number_format($canje->puntos_usados) }}</td>
                <td>{{ $canje->estado === 'validado' ? 'Premio validado' : ucfirst($canje->estado) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="panel-empty">Nadie lo ha canjeado.</td></tr>
            @endforelse
          </tbody>
        </x-panel-tabla>
      </article>
    </div>
  </section>
</div>
@endsection
