@extends('layouts.panel')
@section('title', 'Gamificación | Juventud Iskali')
@section('content')
@php
  $usuario = auth()->user();
  $tabsDisponibles = [];
  if ($usuario->can('permiso', ['rewards.manage']) || $usuario->can('permiso', ['penalties.manage']) || $usuario->can('permiso', ['camps.manage'])) {
      $tabsDisponibles[] = 'ranking';
  }
  if ($usuario->can('permiso', ['donors.manage']) || $usuario->can('permiso', ['rewards.manage'])) {
      $tabsDisponibles[] = 'niveles';
  }
  if ($usuario->can('permiso', ['rewards.manage'])) {
      $tabsDisponibles[] = 'premios';
  }
  if ($usuario->can('permiso', ['rewards.manage']) || $usuario->can('permiso', ['rewards.deliver'])) {
      $tabsDisponibles[] = 'canjes';
  }
  if ($usuario->can('permiso', ['penalties.manage'])) {
      $tabsDisponibles[] = 'penalizaciones';
  }
  if ($usuario->can('permiso', ['camps.manage'])) {
      $tabsDisponibles[] = 'campamentos';
  }
  if ($usuario->can('permiso', ['reconocimientos', 'ver']) || $usuario->can('permiso', ['gamificacion', 'crear'])) {
      $tabsDisponibles[] = 'diplomas';
  }
  $tabInicial = in_array(request('tab'), $tabsDisponibles, true) ? request('tab') : $tabsDisponibles[0];
@endphp
<div class="panel-page gamificacion-page" x-data="{ tab: @js($tabInicial), tabsDisponibles: @js($tabsDisponibles) }" x-init="const requested = @js(request('tab')); const saved = localStorage.getItem('gamificacion-tab'); if (requested && tabsDisponibles.includes(requested)) tab = requested; else if (tabsDisponibles.includes(saved)) tab = saved">
  <header class="pagh">
    <div>
      <h1>Gamificación</h1>
      <p>Revisa el ranking, crea niveles e insignias y entrega premios.</p>
    </div>
    <div class="gamificacion-header-actions">
      @can('permiso', ['gamificacion', 'editar'])
        <a class="btn-p" x-show="tab === 'ranking'" href="{{ route('gamificacion.ajustes.create') }}"><x-panel-icono nombre="star" class="ico--s"/><span>Ajustar puntos</span></a>
      @endcan
      @can('permiso', ['penalties.manage'])
        <button type="button" class="btn-p" x-show="tab === 'penalizaciones'" onclick="abrirModalPenalizacion()"><x-panel-icono nombre="plus" class="ico--s"/><span>Registrar penalización</span></button>
      @endcan
      @can('permiso', ['camps.manage'])
        <button type="button" class="btn-p" x-show="tab === 'campamentos'" onclick="abrirModalCampamento()"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo campamento</span></button>
      @endcan
      @can('permiso', ['reconocimientos', 'crear'])
        <button type="button" class="btn-p" x-show="tab === 'diplomas'" onclick="abrirModalDiploma()"><x-panel-icono nombre="plus" class="ico--s"/><span>Crear diploma</span></button>
      @endcan
    </div>
  </header>

  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <nav class="gamificacion-tabs" role="tablist" aria-label="Secciones de gamificación">
    @if(in_array('ranking', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'ranking'" @click="tab = 'ranking'; localStorage.setItem('gamificacion-tab', tab)">Ranking</button>@endif
    @if(in_array('niveles', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'niveles'" @click="tab = 'niveles'; localStorage.setItem('gamificacion-tab', tab)">Niveles e insignias</button>@endif
    @if(in_array('premios', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'premios'" @click="tab = 'premios'; localStorage.setItem('gamificacion-tab', tab)">Premios</button>@endif
    @if(in_array('canjes', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'canjes'" @click="tab = 'canjes'; localStorage.setItem('gamificacion-tab', tab)">Canjes</button>@endif
    @if(in_array('penalizaciones', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'penalizaciones'" @click="tab = 'penalizaciones'; localStorage.setItem('gamificacion-tab', tab)">Penalizaciones</button>@endif
    @if(in_array('campamentos', $tabsDisponibles, true))<button type="button" role="tab" :aria-selected="tab === 'campamentos'" @click="tab = 'campamentos'; localStorage.setItem('gamificacion-tab', tab)">Campamentos</button>@endif
    @if(in_array('diplomas', $tabsDisponibles, true))<button id="gamificacion-tab-diplomas" type="button" role="tab" :aria-selected="tab === 'diplomas'" @click="tab = 'diplomas'; localStorage.setItem('gamificacion-tab', tab)">Diplomas</button>@endif
  </nav>

  @if(in_array('ranking', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'ranking'" x-cloak>
    <article class="card">
      <div class="card__cab gamificacion-card-head">
        <h2>Ranking de voluntarios</h2>
        <form class="gamificacion-selector" method="GET" action="{{ route('gamificacion.index') }}">
          <label for="ranking-bolsa">Puntos</label>
          <select id="ranking-bolsa" name="bolsa" onchange="this.form.submit()">
            <option value="b2" @selected($bolsaSeleccionada === 'b2')>Para campamento</option>
            <option value="b1" @selected($bolsaSeleccionada === 'b1')>Para premios</option>
          </select>
        </form>
      </div>
      @if($ranking->isNotEmpty())
        <div class="podio" aria-label="Podio de los tres primeros lugares">
          @foreach([1, 0, 2] as $podioIndex)
            @if($ranking->has($podioIndex))
              <div class="podio__p p{{ $podioIndex + 1 }}">
                <span class="podio__av">{{ mb_strtoupper(mb_substr($ranking[$podioIndex]->nombre, 0, 1).mb_substr($ranking[$podioIndex]->apellido, 0, 1)) }}</span>
                <strong>{{ $ranking[$podioIndex]->nombre }} {{ $ranking[$podioIndex]->apellido }}</strong>
                <small>{{ number_format($bolsaSeleccionada === 'b1' ? $ranking[$podioIndex]->puntos_canjeables : $ranking[$podioIndex]->puntos_campamento) }} puntos</small>
                <div class="podio__base">{{ $podioIndex + 1 }}</div>
              </div>
            @endif
          @endforeach
        </div>
      @else
        <p class="panel-empty">No hay voluntarios activos para mostrar.</p>
      @endif

      <ol class="rank">
        @php
          $maximoRanking = max(1, (int) ($ranking->max($bolsaSeleccionada === 'b1' ? 'puntos_canjeables' : 'puntos_campamento') ?? 0));
        @endphp
        @foreach($ranking as $indice => $voluntario)
          @php
            $puntosRanking = $bolsaSeleccionada === 'b1' ? $voluntario->puntos_canjeables : $voluntario->puntos_campamento;
            $porcentajeRanking = (int) round($puntosRanking / $maximoRanking * 100);
          @endphp
          <li class="gamificacion-rank-row" style="--i:{{ $indice }}">
            <b>{{ $indice + 1 }}</b>
            <div class="rank__n">
              <strong>{{ $voluntario->nombre }} {{ $voluntario->apellido }}</strong>
              <small>{{ str_replace('_', ' ', ucfirst($voluntario->zona_asignada)) }}@if($voluntario->campamento_bloqueado) · sin campamento (faltas)@endif</small>
            </div>
            <div class="prog__b" aria-label="{{ $porcentajeRanking }}% del puntaje líder"><i style="--p:{{ $porcentajeRanking }}%"></i></div>
            <span class="pts">{{ number_format($puntosRanking) }} pts</span>
            <div class="acc-t">
              <button type="button" class="btn-s" @click="$dispatch('toggle-detalle', { id: {{ $voluntario->id_voluntario }} })">Ver detalle</button>
              @can('permiso', ['gamificacion', 'editar'])
                <a class="btn-s" href="{{ route('gamificacion.ajustes.create', ['id_voluntario' => $voluntario->id_voluntario]) }}">Ajustar puntos</a>
              @endcan
              @can('permiso', ['gamificacion', 'crear'])
                <button type="button" class="btn-s" onclick="prepararReconocimientoVoluntario({{ $voluntario->id_voluntario }})">Darle un diploma</button>
              @endcan
            </div>
            <div class="gamificacion-rank-detail" x-data="{ abierto: false }" @toggle-detalle.window="if ($event.detail.id === {{ $voluntario->id_voluntario }}) abierto = !abierto" x-show="abierto" x-cloak>
              <strong>Puntos y asistencia</strong>
              <span>Para premios: {{ number_format($voluntario->puntos_canjeables) }} pts</span>
              <span>Para campamento: {{ number_format($voluntario->puntos_campamento) }} pts</span>
              <span>Faltas injustificadas: {{ $voluntario->faltas_injustificadas }}</span>
              <span>Campamentos disponibles que califica: {{ $voluntario->campamentos_calificados }}</span>
            </div>
          </li>
        @endforeach
      </ol>
    </article>
  </section>
  @endif

  @if(in_array('niveles', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'niveles'" x-cloak>
    <div class="gamificacion-grid">
      <article class="card">
        <div class="card__cab gamificacion-card-head">
          <h2>Niveles</h2>
          @can('permiso', ['gamificacion', 'crear'])
            <a class="btn-p" href="{{ route('gamificacion.niveles.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Crear nivel</span></a>
          @endcan
        </div>
        <div class="niveles">
          @forelse($niveles as $indice => $nivel)
            <article class="ficha nivel" x-data="{ detalle: false }">
              <div class="ficha__img nivel--{{ $indice % 4 }}">
                @if($nivel->imagen_url)
                  <img src="{{ str_starts_with($nivel->imagen_url, 'gamificacion/') ? asset('storage/'.$nivel->imagen_url) : asset($nivel->imagen_url) }}" alt="{{ $nivel->nombre }}" loading="lazy">
                @else
                  <x-panel-icono nombre="trophy"/>
                @endif
              </div>
              <h3>{{ $nivel->nombre }}</h3>
              <p><strong>{{ number_format($nivel->puntos_minimos) }}{{ $nivel->puntos_maximos !== null ? ' a '.number_format($nivel->puntos_maximos) : ' o más' }} puntos</strong></p>
              <div class="ficha__pie">
                <span class="et et--n">Nivel {{ $indice + 1 }}</span>
                <button type="button" class="btn-s" @click="detalle = !detalle" :aria-expanded="detalle">Ver detalle</button>
              </div>
              <div class="gamificacion-ficha-detail" x-show="detalle" x-cloak>
                <p>{{ $nivel->descripcion ?: 'Sin descripción.' }}</p>
                <small>ID #N{{ $nivel->id_nivel }}</small>
              </div>
              <div class="acc-t">
                @can('permiso', ['gamificacion', 'editar'])
                  <a class="btn-s" href="{{ route('gamificacion.niveles.edit', $nivel->id_nivel) }}">Editar</a>
                @endcan
                @can('permiso', ['gamificacion', 'eliminar'])
                  <x-panel-confirmar titulo="¿Eliminar este nivel?" texto="El nivel se eliminará. Los donadores que lo tenían asignado quedarán sin nivel." accion="{{ route('gamificacion.niveles.destroy', $nivel->id_nivel) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
                @endcan
              </div>
            </article>
          @empty
            <p class="panel-empty">No hay niveles configurados.</p>
          @endforelse
        </div>
      </article>

      <article class="card">
        <div class="card__cab gamificacion-card-head">
          <h2>Insignias</h2>
          @can('permiso', ['gamificacion', 'crear'])
            <a class="btn-p" href="{{ route('gamificacion.insignias.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva insignia</span></a>
          @endcan
        </div>
        <div class="gamificacion-insignias">
          @forelse($insignias as $insignia)
            <article class="gamificacion-insignia" x-data="{ detalle: false }">
              <div class="gamificacion-insignia__imagen">
                @if($insignia->imagen_url)
                  <img src="{{ str_starts_with($insignia->imagen_url, 'gamificacion/') ? asset('storage/'.$insignia->imagen_url) : asset($insignia->imagen_url) }}" alt="{{ $insignia->nombre }}" loading="lazy">
                @else
                  <x-panel-icono nombre="award"/>
                @endif
              </div>
              <div class="gamificacion-insignia__contenido">
                <h3>{{ $insignia->nombre }}</h3>
                <p>{{ number_format($insignia->puntos_otorgados) }} pts</p>
                <span class="et et--{{ $insignia->activa ? 'ok' : 'w' }}">{{ $insignia->activa ? 'Disponible' : 'Pausada' }}</span>
                <button type="button" class="btn-s" @click="detalle = !detalle" :aria-expanded="detalle">Ver detalle</button>
                <div class="gamificacion-ficha-detail" x-show="detalle" x-cloak>
                  <p>{{ $insignia->descripcion ?: 'Sin descripción.' }}</p>
                  <small>ID #I{{ $insignia->id_insignia }}</small>
                </div>
                <div class="acc-t">
                  @can('permiso', ['gamificacion', 'editar'])
                    <a class="btn-s" href="{{ route('gamificacion.insignias.edit', $insignia->id_insignia) }}">Editar</a>
                  @endcan
                  @can('permiso', ['gamificacion', 'eliminar'])
                    <x-panel-confirmar titulo="¿Eliminar esta insignia?" texto="La insignia se quitará del catálogo y de los registros que la tengan asignada." accion="{{ route('gamificacion.insignias.destroy', $insignia->id_insignia) }}" metodo="DELETE" boton="Sí, eliminar" peligro="true"><x-panel-icono nombre="trash"/></x-panel-confirmar>
                  @endcan
                </div>
              </div>
            </article>
          @empty
            <p class="panel-empty">No hay insignias registradas.</p>
          @endforelse
        </div>
      </article>
    </div>
    <article class="card">
      <div class="card__cab"><h2>Reconocimientos emitidos</h2></div>
      <p class="gamificacion-resumen">Niveles definidos: <strong>{{ $totalNiveles }}</strong> · Insignias activas: <strong>{{ $insigniasActivas }}</strong> · Reconocimientos emitidos: <strong>{{ $reconocimientosEmitidos }}</strong> · Donadores con nivel: <strong>{{ $donadoresConNivel }}</strong></p>
    </article>
  </section>
  @endif

  @if(in_array('premios', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'premios'" x-cloak>
    <article class="card">
      <div class="card__cab gamificacion-card-head">
        <h2>Catálogo de premios</h2>
        @can('permiso', ['gamificacion', 'crear'])
          <button type="button" class="btn-p" onclick="abrirModalPremio()"><x-panel-icono nombre="plus" class="ico--s"/><span>Nuevo premio</span></button>
        @endcan
      </div>
      <div class="items gamificacion-premios">
        @forelse($premios as $premio)
          <article class="ficha" data-premio-id="{{ $premio->id_premio }}">
            <div class="ficha__img">
              @if($premio->imagen_url)
                <img src="{{ str_starts_with($premio->imagen_url, 'gamificacion/') ? asset('storage/'.$premio->imagen_url) : asset($premio->imagen_url) }}" alt="{{ $premio->nombre }}" loading="lazy">
              @else
                <x-panel-icono nombre="gift"/>
              @endif
            </div>
            <h3>{{ $premio->nombre }}</h3>
            <p><strong>{{ number_format($premio->costo_puntos) }} puntos · quedan {{ number_format($premio->stock) }}</strong></p>
            <div class="ficha__pie">
              @if($premio->stock <= 3)
                <span class="et et--bad">Últimas piezas</span>
              @elseif($premio->activo)
                <span class="et et--ok">Disponible</span>
              @else
                <span class="et et--w">Pausado</span>
              @endif
              <a class="btn-s" href="{{ route('gamificacion.premios.show', $premio->id_premio) }}">Ver premio</a>
            </div>
            <div class="acc-t">
              @can('permiso', ['gamificacion', 'editar'])
                <button type="button" class="btn-s" data-premio-id="{{ $premio->id_premio }}" data-premio="{{ json_encode(['id' => $premio->id_premio, 'nombre' => $premio->nombre, 'descripcion' => $premio->descripcion, 'costo_puntos' => $premio->costo_puntos, 'stock' => $premio->stock, 'activo' => (bool) $premio->activo, 'imagen_url' => $premio->imagen_url]) }}" onclick="editarPremio(this)">Editar</button>
              @endcan
            </div>
          </article>
        @empty
          <div class="panel-empty"><strong>Todavía no hay nada</strong><span>Usa el botón de arriba para agregar lo primero.</span></div>
        @endforelse
      </div>
    </article>
  </section>
  @endif

  @if(in_array('canjes', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'canjes'" x-cloak>
    <article class="card">
      <div class="card__cab"><h2>Stock de premios</h2></div>
      <div class="stock">
        @forelse($premios as $premio)
          @php
            $apartados = $canjes
                ->where('id_premio', $premio->id_premio)
                ->whereIn('estado', ['pendiente', 'validado'])
                ->count();
          @endphp
          <article class="stock__p">
            <strong>{{ $premio->nombre }}</strong>
            <div><span><b>{{ number_format($premio->stock) }}</b> libres</span><span><b>{{ number_format($apartados) }}</b> apartados</span></div>
            @can('permiso', ['gamificacion', 'editar'])
              <button type="button" class="btn-s stock-premio-button" data-stock-premio-id="{{ $premio->id_premio }}" data-stock-premio-nombre="{{ $premio->nombre }}" onclick="abrirModalStock(this)">+ Stock</button>
            @endcan
          </article>
        @empty
          <p class="panel-empty">No hay premios en el catálogo.</p>
        @endforelse
      </div>
    </article>
    <article class="card">
      <div class="card__cab gamificacion-card-head">
        <h2>Canjes</h2>
        @can('permiso', ['gamificacion', 'crear'])
          <button type="button" class="btn-p" onclick="abrirModalCanje()"><x-panel-icono nombre="plus" class="ico--s"/><span>Registrar canje</span></button>
        @endcan
      </div>
      @php
        $conteosCanjes = [
            'todos' => $canjes->count(),
            'pendiente' => $canjes->where('estado', 'pendiente')->count(),
            'validado' => $canjes->where('estado', 'validado')->count(),
            'entregado' => $canjes->where('estado', 'entregado')->count(),
            'cancelado' => $canjes->where('estado', 'cancelado')->count(),
        ];
      @endphp
      <div x-data="{ filtroCanje: '', conteos: @js($conteosCanjes) }">
        <div class="herr gamificacion-filter-row">
          <div class="seg" role="group" aria-label="Filtrar canjes por estado">
            <button type="button" @click="filtroCanje = ''" :aria-pressed="filtroCanje === ''">Todos · {{ $conteosCanjes['todos'] }}</button>
            <button type="button" @click="filtroCanje = 'pendiente'" :aria-pressed="filtroCanje === 'pendiente'">Pendientes · {{ $conteosCanjes['pendiente'] }}</button>
            <button type="button" @click="filtroCanje = 'validado'" :aria-pressed="filtroCanje === 'validado'">Validados · {{ $conteosCanjes['validado'] }}</button>
            <button type="button" @click="filtroCanje = 'entregado'" :aria-pressed="filtroCanje === 'entregado'">Entregados · {{ $conteosCanjes['entregado'] }}</button>
            <button type="button" @click="filtroCanje = 'cancelado'" :aria-pressed="filtroCanje === 'cancelado'">Cancelados · {{ $conteosCanjes['cancelado'] }}</button>
          </div>
        </div>
        <x-panel-tabla caption="Canjes">
          <thead><tr><th>Voluntario</th><th>Premio</th><th>Puntos</th><th>Estado</th><th>Acciones rápidas</th></tr></thead>
          <tbody>
            @foreach($canjes as $canje)
              <tr data-estado="{{ $canje->estado }}" x-show="filtroCanje === '' || filtroCanje === $el.dataset.estado">
                <td><strong>{{ $canje->voluntario_nombre }} {{ $canje->voluntario_apellido }}</strong><small>{{ \Illuminate\Support\Carbon::parse($canje->fecha_solicitud)->locale('es')->translatedFormat('d M Y') }}</small></td>
                <td>{{ $canje->premio_nombre }}</td>
                <td>{{ number_format($canje->puntos_usados) }}</td>
                <td><span class="et et--{{ $canje->estado === 'entregado' ? 'ok' : ($canje->estado === 'pendiente' ? 'w' : ($canje->estado === 'cancelado' ? 'bad' : 'n')) }}">{{ $canje->estado === 'validado' ? 'Premio validado' : ucfirst($canje->estado) }}</span></td>
                <td><div class="acc-t">
                  @if($canje->estado === 'pendiente')
                    @can('permiso', ['gamificacion', 'editar'])
                      <form method="POST" action="{{ route('gamificacion.canjes.validar', $canje->id_canje) }}">@csrf @method('PATCH')<button type="submit" class="btn-s">Validar premio</button></form>
                    @endcan
                  @elseif($canje->estado === 'validado')
                    @can('permiso', ['rewards.deliver'])
                      <form method="POST" action="{{ route('gamificacion.canjes.entregar', $canje->id_canje) }}">@csrf @method('PATCH')<button type="submit" class="btn-s">Entregar</button></form>
                    @endcan
                  @endif
                  @if(in_array($canje->estado, ['pendiente', 'validado'], true))
                    @can('permiso', ['gamificacion', 'editar'])
                      <form method="POST" action="{{ route('gamificacion.canjes.cancelar', $canje->id_canje) }}" onsubmit="return confirm('¿Cancelar el canje y devolver los puntos?')">@csrf @method('PATCH')<button type="submit" class="btn-s btn-s--bad">Cancelar</button></form>
                    @endcan
                  @endif
                </div></td>
              </tr>
            @endforeach
            <tr x-show="conteos[filtroCanje || 'todos'] === 0" x-cloak><td colspan="5" class="panel-empty"><strong>No encontramos nada</strong><br><span>Prueba con otra palabra o filtro.</span></td></tr>
          </tbody>
        </x-panel-tabla>
      </div>
    </article>
  </section>
  @endif

  @can('permiso', ['gamificacion', 'crear'])
    <div id="modal-canje" class="modal gamificacion-modal" style="display:none;">
      <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalGamificacion('modal-canje')" aria-label="Cerrar"></button>
      <div class="modal-content">
        <div class="modal-header"><h2>Registrar canje</h2><button type="button" class="modal-close" onclick="cerrarModalGamificacion('modal-canje')" aria-label="Cerrar">×</button></div>
        <div class="modal-body">
          <form id="form-canje" method="POST" action="{{ route('gamificacion.canjes.store') }}" class="form">
            @csrf
            <input type="hidden" name="formulario" value="canje">
            <x-panel-campo name="id_voluntario" label="Voluntario" type="select" required>
              <option value="">— Selecciona —</option>
              @foreach($bolsas as $bolsa)
                <option value="{{ $bolsa->id_voluntario }}" @selected((string) old('id_voluntario') === (string) $bolsa->id_voluntario)>{{ $bolsa->nombre }} {{ $bolsa->apellido }} ({{ number_format($bolsa->puntos_canjeables) }} pts)</option>
              @endforeach
            </x-panel-campo>
            <x-panel-campo name="id_premio" label="Premio" type="select" required>
              <option value="">— Selecciona —</option>
              @foreach($premios->where('activo', true)->where('stock', '>', 0) as $premio)
                <option value="{{ $premio->id_premio }}" @selected((string) old('id_premio', request('id_premio')) === (string) $premio->id_premio)>{{ $premio->nombre }} ({{ number_format($premio->costo_puntos) }} pts, stock {{ $premio->stock }})</option>
              @endforeach
            </x-panel-campo>
            <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalGamificacion('modal-canje')">Cancelar</button><button type="submit" class="btn-p">Registrar canje</button></div>
          </form>
        </div>
      </div>
    </div>
  @endcan

  @can('permiso', ['gamificacion', 'editar'])
    <div id="modal-stock" class="modal gamificacion-modal" style="display:none;">
      <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalGamificacion('modal-stock')" aria-label="Cerrar"></button>
      <div class="modal-content">
        <div class="modal-header"><div><h2>Agregar stock</h2><p id="subtitulo-modal-stock"></p></div><button type="button" class="modal-close" onclick="cerrarModalGamificacion('modal-stock')" aria-label="Cerrar">×</button></div>
        <div class="modal-body">
          <form id="form-stock" method="POST" class="form">
            @csrf
            <input type="hidden" name="id_premio" value="{{ old('id_premio') }}">
            <input type="hidden" name="formulario" value="stock">
            <x-panel-campo name="cantidad" label="¿Cuántas piezas llegaron?" type="number" required min="1" max="4294967295" step="1" full/>
            <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalGamificacion('modal-stock')">Cancelar</button><button type="submit" class="btn-p">Guardar</button></div>
          </form>
        </div>
      </div>
    </div>
  @endcan

  @if(in_array('penalizaciones', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'penalizaciones'" x-cloak>
    <article class="card">
      <div class="card__cab"><h2>Penalizaciones</h2></div>
      <x-panel-tabla caption="Penalizaciones">
        <thead><tr><th>Voluntario</th><th>Actividad</th><th>Tipo</th><th>Puntos</th><th>Motivo</th><th>Acción</th></tr></thead>
        <tbody>
          @forelse($penalizaciones as $penalizacion)
            <tr>
              <td>{{ $penalizacion->voluntario_nombre }} {{ $penalizacion->voluntario_apellido }}</td>
              <td>{{ $penalizacion->actividad_titulo }}</td>
              <td>{{ $penalizacion->tipo === 'retardo' ? 'Retardo' : 'Inasistencia injustificada' }}</td>
              <td>−{{ number_format($penalizacion->puntos_descontados) }}</td>
              <td>{{ $penalizacion->motivo ?: '—' }}</td>
              <td>
                @unless($penalizacion->anulada)
                  @can('permiso', ['penalties.manage'])
                    <form method="POST" action="{{ route('gamificacion.penalizaciones.anular', $penalizacion->id_penalizacion) }}" onsubmit="return confirm('¿Anular esta penalización y devolver los puntos?')">@csrf @method('PATCH')<button type="submit" class="btn-s btn-s--bad">Anular</button></form>
                  @endcan
                @else
                  —
                @endunless
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="panel-empty">No hay penalizaciones registradas.</td></tr>
          @endforelse
        </tbody>
      </x-panel-tabla>
    </article>
  </section>
  @endif

  @if(in_array('campamentos', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'campamentos'" x-cloak>
    <article class="card">
      <div class="card__cab"><h2>Campamentos</h2></div>
      <x-panel-tabla caption="Campamentos">
        <thead><tr><th>Nombre</th><th>Fechas</th><th>Lugares</th><th>Puntos</th><th>Ya pueden ir</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
          @forelse($campamentos as $campamento)
            <tr>
              <td><strong>{{ $campamento->nombre }}</strong><small>{{ match($campamento->zona) { 'san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas', default => str_replace('_', ' ', ucfirst($campamento->zona)) } }}</small></td>
              <td>{{ \Illuminate\Support\Carbon::parse($campamento->fecha_inicio)->format('d/m/Y') }}<small>{{ $campamento->fecha_fin ? \Illuminate\Support\Carbon::parse($campamento->fecha_fin)->format('d/m/Y') : '—' }}</small></td>
              <td>{{ $campamento->cupo ?? '—' }}</td>
              <td>{{ number_format($campamento->umbral_puntos) }}</td>
              <td>{{ $campamento->total_calificados }}</td>
              <td><span class="et {{ $campamento->estado === 'abierto' ? 'et--ok' : ($campamento->estado === 'cerrado' ? 'et--w' : ($campamento->estado === 'cancelado' ? 'et--bad' : 'et--n')) }}">{{ str_replace('_', ' ', ucfirst($campamento->estado)) }}</span></td>
              <td><div class="acc-t">
                <button type="button" class="btn-s" data-campamento="{{ json_encode(['id' => $campamento->id_campamento, 'nombre' => $campamento->nombre, 'descripcion' => $campamento->descripcion, 'fecha_inicio' => $campamento->fecha_inicio, 'fecha_fin' => $campamento->fecha_fin, 'zona' => $campamento->zona, 'cupo' => $campamento->cupo, 'umbral_puntos' => $campamento->umbral_puntos, 'estado' => $campamento->estado]) }}" data-voluntarios="{{ json_encode($campamento->voluntarios_que_califican) }}" onclick="verCampamento(this)">Ver detalle</button>
                @can('permiso', ['camps.manage'])
                  <button type="button" class="btn-s" data-campamento-id="{{ $campamento->id_campamento }}" data-campamento="{{ json_encode(['id' => $campamento->id_campamento, 'nombre' => $campamento->nombre, 'descripcion' => $campamento->descripcion, 'fecha_inicio' => $campamento->fecha_inicio, 'fecha_fin' => $campamento->fecha_fin, 'zona' => $campamento->zona, 'cupo' => $campamento->cupo, 'umbral_puntos' => $campamento->umbral_puntos, 'estado' => $campamento->estado]) }}" onclick="editarCampamento(this)">Editar</button>
                  <x-panel-confirmar titulo="Eliminar campamento" texto="¿Eliminar este campamento?" :accion="route('gamificacion.campamentos.destroy', $campamento->id_campamento)" metodo="DELETE" boton="Eliminar" peligro aria-label="Eliminar campamento" title="Eliminar campamento"><x-panel-icono nombre="trash" class="ico--s"/></x-panel-confirmar>
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="7" class="panel-empty">No hay campamentos registrados.</td></tr>
          @endforelse
        </tbody>
      </x-panel-tabla>
    </article>
  </section>
  @endif

  @if(in_array('diplomas', $tabsDisponibles, true))
  <section class="gamificacion-panel" role="tabpanel" x-show="tab === 'diplomas'" x-cloak>
    <article class="card">
      <div class="card__cab"><h2>Diplomas entregados</h2></div>
      <x-panel-tabla caption="Diplomas entregados">
        <thead><tr><th>No.</th><th>Para</th><th>Tipo</th><th>Nivel</th><th>Fecha</th><th>PDF</th></tr></thead>
        <tbody>
          @forelse($reconocimientos as $reconocimiento)
            <tr>
              <td><strong>{{ $reconocimiento->folio ?: '—' }}</strong></td>
              <td>{{ $reconocimiento->receptor }}</td>
              <td>{{ str_replace('_', ' ', ucfirst($reconocimiento->tipo)) }}</td>
              <td>{{ $reconocimiento->nivel ?: '—' }}</td>
              <td>{{ \Illuminate\Support\Carbon::parse($reconocimiento->fecha_emision)->format('d/m/Y') }}</td>
              <td>
                @can('permiso', ['reconocimientos', 'ver'])
                  <a class="btn-i" href="{{ route('reconocimientos.pdf', $reconocimiento->id_reconocimiento) }}" target="_blank" rel="noopener" title="Descargar diploma" aria-label="Descargar diploma"><x-panel-icono nombre="download" class="ico--s"/></a>
                @else
                  —
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="panel-empty">No hay reconocimientos emitidos.</td></tr>
          @endforelse
        </tbody>
      </x-panel-tabla>
    </article>
  </section>
  @endif
</div>

@can('permiso', ['gamificacion', 'crear'])
  <div id="modal-reconocer-voluntario" class="modal gamificacion-modal" style="display:none;">
    <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalGamificacion('modal-reconocer-voluntario')" aria-label="Cerrar"></button>
    <div class="modal-content">
      <div class="modal-header"><h2>Reconocer voluntariado</h2><button type="button" class="modal-close" onclick="cerrarModalGamificacion('modal-reconocer-voluntario')" aria-label="Cerrar">×</button></div>
      <div class="modal-body">
        <form method="POST" action="{{ route('reconocimientos.voluntarios.store') }}" class="form">
          @csrf
          <x-panel-campo name="id_voluntario" label="Voluntario" type="select" required>
            @foreach($bolsas as $bolsa)<option value="{{ $bolsa->id_voluntario }}">{{ $bolsa->nombre }} {{ $bolsa->apellido }}</option>@endforeach
          </x-panel-campo>
          <x-panel-campo name="descripcion" label="Descripción" type="textarea" required full maxlength="255" rows="3"/>
          <x-panel-campo name="otorgado_por" label="Otorgado por" type="text" value="{{ config('iskali.institucion.firmas.0.nombre') }}" maxlength="150" full/>
          <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalGamificacion('modal-reconocer-voluntario')">Cancelar</button><button type="submit" class="btn-p">Reconocer</button></div>
        </form>
      </div>
    </div>
  </div>
@endcan

@can('permiso', ['penalties.manage'])
  <div id="modal-penalizacion" class="modal gamificacion-modal" style="display:none;">
    <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalGamificacion('modal-penalizacion')" aria-label="Cerrar"></button>
    <div class="modal-content">
      <div class="modal-header"><h2>Registrar penalización</h2><button type="button" class="modal-close" onclick="cerrarModalGamificacion('modal-penalizacion')" aria-label="Cerrar">×</button></div>
      <div class="modal-body">
        <form id="form-penalizacion" method="POST" action="{{ route('gamificacion.penalizaciones.store') }}" class="form">
          @csrf
          <input type="hidden" name="formulario" value="penalizacion">
          <x-panel-campo name="id_voluntario" label="Voluntario" type="select" required>
            <option value="">— Selecciona —</option>
            @foreach($bolsas as $bolsa)<option value="{{ $bolsa->id_voluntario }}" @selected((string) old('id_voluntario') === (string) $bolsa->id_voluntario)>{{ $bolsa->nombre }} {{ $bolsa->apellido }}</option>@endforeach
          </x-panel-campo>
          <x-panel-campo name="id_actividad" label="Actividad" type="select" required>
            <option value="">— Selecciona —</option>
            @foreach($actividades as $actividad)<option value="{{ $actividad->id_actividad }}" @selected((string) old('id_actividad') === (string) $actividad->id_actividad)>{{ $actividad->titulo }} ({{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('d/m/Y') }})</option>@endforeach
          </x-panel-campo>
          <x-panel-campo name="tipo" label="Tipo" type="select" required>
            <option value="retardo" @selected(old('tipo') === 'retardo')>Retardo</option>
            <option value="inasistencia_injustificada" @selected(old('tipo') === 'inasistencia_injustificada')>Inasistencia injustificada</option>
          </x-panel-campo>
          <x-panel-campo name="motivo" label="Motivo" type="text" maxlength="255"/>
          <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalGamificacion('modal-penalizacion')">Cancelar</button><button type="submit" class="btn-p">Registrar penalización</button></div>
        </form>
      </div>
    </div>
  </div>
@endcan

@can('permiso', ['reconocimientos', 'crear'])
  <div id="modal-diploma" class="modal gamificacion-modal" style="display:none;">
    <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalGamificacion('modal-diploma')" aria-label="Cerrar"></button>
    <div class="modal-content">
      <div class="modal-header"><h2>Crear diploma</h2><button type="button" class="modal-close" onclick="cerrarModalGamificacion('modal-diploma')" aria-label="Cerrar">×</button></div>
      <div class="modal-body">
        <form id="form-diploma" method="POST" action="{{ route('reconocimientos.store') }}" class="form">
          @csrf
          <input type="hidden" name="formulario" value="diploma">
          <x-panel-campo name="id_donador" label="Donador" type="select" required>
            @foreach($donadores as $donador)<option value="{{ $donador->id_donador }}" @selected((string) old('id_donador') === (string) $donador->id_donador)>{{ $donador->nombre ?: 'Donador anónimo' }}</option>@endforeach
          </x-panel-campo>
          <x-panel-campo name="id_campana" label="Campaña" type="select"><option value="">Sin campaña</option>@foreach($campanasDiploma as $campana)<option value="{{ $campana->id_campana }}" @selected((string) old('id_campana') === (string) $campana->id_campana)>{{ $campana->nombre }}</option>@endforeach</x-panel-campo>
          <x-panel-campo name="descripcion" label="Descripción" type="textarea" required full maxlength="255" rows="3"/>
          <x-panel-campo name="otorgado_por" label="Otorgado por" type="text" value="{{ config('iskali.institucion.firmas.0.nombre') }}" maxlength="150" full/>
          <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalGamificacion('modal-diploma')">Cancelar</button><button type="submit" class="btn-p">Crear diploma</button></div>
        </form>
      </div>
    </div>
  </div>
@endcan

@can('permiso', ['gamificacion', 'crear'])
  <div id="modal-premio" class="modal gamificacion-modal" style="display:none;">
    <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalPremio()" aria-label="Cerrar"></button>
    <div class="modal-content">
      <div class="modal-header"><h2 id="titulo-modal-premio">Nuevo premio</h2><button type="button" class="modal-close" onclick="cerrarModalPremio()" aria-label="Cerrar">×</button></div>
      <div class="modal-body">
        <form id="form-premio" method="POST" action="{{ route('gamificacion.premios.store') }}" class="form" enctype="multipart/form-data">
          @csrf
          <input id="metodo-premio" type="hidden" name="_method" value="POST">
          <input type="hidden" name="id_premio" value="{{ old('id_premio') }}">
          <x-panel-campo name="nombre" label="Nombre" type="text" required maxlength="100"/>
          <x-panel-campo name="descripcion" label="Descripción" type="textarea" maxlength="255" rows="3" full/>
          <x-panel-campo name="costo_puntos" label="Costo en puntos" type="number" required min="1" max="100000"/>
          <x-panel-campo name="stock" label="Stock" type="number" required min="0" max="100000"/>
          <div class="panel-field panel-field--switch"><span>Activo</span><label class="panel-switch"><input type="hidden" name="activo" value="0"><input id="premio-activo" type="checkbox" name="activo" value="1" checked><span></span></label></div>
          <x-panel-campo name="imagen_catalogo" label="Imagen de diseno-iskali" type="select" full>
            <option value="">Conservar la imagen actual o no elegir una</option>
            @foreach($imagenesPremios as $imagen)
              <option value="{{ $imagen }}" @selected(old('imagen_catalogo') === $imagen)>{{ ucfirst(str_replace(['premio-', '-'], ['', ' '], pathinfo($imagen, PATHINFO_FILENAME))) }}</option>
            @endforeach
          </x-panel-campo>
          <x-panel-campo name="imagen" label="O subir una imagen" type="file" full accept="image/jpeg,image/png,image/webp" help="PNG, JPG o WebP; máximo 2 MB. Al subir una imagen se usa en lugar de la del catálogo."/>
          <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalPremio()">Cancelar</button><button type="submit" class="btn-p">Guardar premio</button></div>
        </form>
      </div>
    </div>
  </div>
@endcan

@can('permiso', ['camps.manage'])
  <div id="modal-campamento" class="modal gamificacion-modal" style="display:none;">
    <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalCampamento()" aria-label="Cerrar"></button>
    <div class="modal-content">
      <div class="modal-header"><h2 id="titulo-modal-campamento">Nuevo campamento</h2><button type="button" class="modal-close" onclick="cerrarModalCampamento()" aria-label="Cerrar">×</button></div>
      <div class="modal-body">
        <form id="form-campamento" method="POST" action="{{ route('gamificacion.campamentos.store') }}" class="form">
          @csrf
          <input id="metodo-campamento" type="hidden" name="_method" value="POST">
          <input type="hidden" name="id_campamento" value="{{ old('id_campamento') }}">
          <input type="hidden" name="formulario" value="campamento">
          <x-panel-campo name="nombre" label="Nombre" type="text" required maxlength="150" full/>
          <x-panel-campo name="descripcion" label="Descripción" type="textarea" rows="3" full/>
          <x-panel-campo name="fecha_inicio" label="Fecha de inicio" type="date" required/>
          <x-panel-campo name="fecha_fin" label="Fecha de fin" type="date"/>
          <x-panel-campo name="zona" label="Zona" type="select" required><option value="san_martin">San Martín</option><option value="tlaxcala">Tlaxcala</option><option value="ambas">Ambas</option></x-panel-campo>
          <x-panel-campo name="cupo" label="Cupo" type="number" min="1"/>
          <x-panel-campo name="umbral_puntos" label="Umbral de puntos (50 a 200)" type="number" required min="50" max="200" value="{{ $umbralDefecto }}"/>
          <x-panel-campo name="estado" label="Estado" type="select"><option value="abierto">Abierto</option><option value="cerrado">Cerrado</option><option value="cancelado">Cancelado</option></x-panel-campo>
          <div class="gamificacion-modal__actions"><button type="button" class="btn-s" onclick="cerrarModalCampamento()">Cancelar</button><button type="submit" class="btn-p">Guardar campamento</button></div>
        </form>
      </div>
    </div>
  </div>
@endcan

<div id="modal-voluntarios-campamento" class="modal gamificacion-modal" style="display:none;">
  <button type="button" class="gamificacion-modal__velo" onclick="cerrarModalVoluntariosCampamento()" aria-label="Cerrar"></button>
  <div class="modal-content">
    <div class="modal-header"><h2 id="titulo-voluntarios-campamento">Voluntarios que califican</h2><button type="button" class="modal-close" onclick="cerrarModalVoluntariosCampamento()" aria-label="Cerrar">×</button></div>
    <div class="modal-body">
      <x-panel-tabla caption="Voluntarios que califican">
        <thead><tr><th>Voluntario</th><th>Zona</th><th>Para premios</th><th>Para campamento</th></tr></thead>
        <tbody id="lista-voluntarios-campamento"></tbody>
      </x-panel-tabla>
    </div>
  </div>
</div>

@php
  $erroresPremio = $errors->hasAny(['nombre', 'descripcion', 'costo_puntos', 'stock', 'imagen', 'imagen_catalogo', 'activo']);
  $modalCanjeInicial = request()->has('id_premio')
      || $errors->hasAny(['id_voluntario', 'id_premio'])
      || (session()->has('error') && old('formulario', 'canje') === 'canje');
  $modalStockInicial = request()->has('stock_premio') || old('formulario') === 'stock';
  $rutaActualizarPremio = route('gamificacion.premios.update', ['premio' => '__ID__']);
  $rutaAgregarStock = route('gamificacion.premios.stock.store', ['premio' => '__ID__']);
  $rutaActualizarCampamento = route('gamificacion.campamentos.update', ['campamento' => '__ID__']);
@endphp

<script>
function cerrarModalGamificacion(id) {
  document.getElementById(id).style.display = 'none';
}

function abrirModalDiploma() {
  const modal = document.getElementById('modal-diploma');
  if (modal) modal.style.display = 'flex';
}

function prepararReconocimientoVoluntario(idVoluntario) {
  const modal = document.getElementById('modal-reconocer-voluntario');
  if (!modal) return;
  const selector = modal.querySelector('[name="id_voluntario"]');
  selector.value = String(idVoluntario);
  modal.style.display = 'flex';
  document.getElementById('gamificacion-tab-diplomas')?.focus();
}

function abrirModalPenalizacion() {
  const modal = document.getElementById('modal-penalizacion');
  if (modal) modal.style.display = 'flex';
}

const erroresPenalizacion = @json(old('formulario') === 'penalizacion');
if (erroresPenalizacion && document.getElementById('modal-penalizacion')) {
  localStorage.setItem('gamificacion-tab', 'penalizaciones');
  abrirModalPenalizacion();
}

const formularioDiploma = document.getElementById('form-diploma');
const erroresDiploma = @json(old('formulario') === 'diploma');
if (erroresDiploma && formularioDiploma) {
  localStorage.setItem('gamificacion-tab', 'diplomas');
  abrirModalDiploma();
  formularioDiploma.elements.id_donador.value = @json(old('id_donador', ''));
  formularioDiploma.elements.id_campana.value = @json(old('id_campana', ''));
  formularioDiploma.elements.descripcion.value = @json(old('descripcion', ''));
  formularioDiploma.elements.otorgado_por.value = @json(old('otorgado_por', config('iskali.institucion.firmas.0.nombre')));
}

const formularioPremio = document.getElementById('form-premio');
const formularioStock = document.getElementById('form-stock');
const rutaActualizarPremio = @js($rutaActualizarPremio);
const rutaAgregarStock = @js($rutaAgregarStock);

function abrirModalPremio() {
  if (!formularioPremio) return;
  formularioPremio.reset();
  formularioPremio.action = @json(route('gamificacion.premios.store'));
  document.getElementById('metodo-premio').value = 'POST';
  document.getElementById('titulo-modal-premio').textContent = 'Nuevo premio';
  formularioPremio.elements.id_premio.value = '';
  document.getElementById('premio-activo').checked = true;
  document.getElementById('modal-premio').style.display = 'flex';
}

function editarPremio(boton) {
  const premio = JSON.parse(boton.dataset.premio);
  formularioPremio.action = rutaActualizarPremio.replace('__ID__', premio.id);
  document.getElementById('metodo-premio').value = 'PUT';
  document.getElementById('titulo-modal-premio').textContent = 'Editar premio';
  formularioPremio.elements.nombre.value = premio.nombre;
  formularioPremio.elements.descripcion.value = premio.descripcion || '';
  formularioPremio.elements.costo_puntos.value = premio.costo_puntos;
  formularioPremio.elements.stock.value = premio.stock;
  formularioPremio.elements.id_premio.value = premio.id;
  formularioPremio.elements.imagen_catalogo.value = premio.imagen_url || '';
  formularioPremio.elements.imagen.value = '';
  document.getElementById('premio-activo').checked = premio.activo;
  document.getElementById('modal-premio').style.display = 'flex';
}

function cerrarModalPremio() {
  cerrarModalGamificacion('modal-premio');
}

function abrirModalCanje(idPremio = null) {
  const formulario = document.getElementById('form-canje');
  if (!formulario) return;
  formulario.reset();
  if (idPremio !== null) {
    formulario.elements.id_premio.value = String(idPremio);
  }
  document.getElementById('modal-canje').style.display = 'flex';
}

function abrirModalStock(boton) {
  const formulario = document.getElementById('form-stock');
  if (!formulario) return;
  formulario.reset();
  formulario.action = rutaAgregarStock.replace('__ID__', boton.dataset.stockPremioId);
  formulario.elements.id_premio.value = boton.dataset.stockPremioId;
  document.getElementById('subtitulo-modal-stock').textContent = boton.dataset.stockPremioNombre;
  document.getElementById('modal-stock').style.display = 'flex';
}

const edicionPremioSolicitada = @json(request('editar_premio'));
if (edicionPremioSolicitada !== null) {
  const botonEdicion = Array.from(document.querySelectorAll('[data-premio-id]'))
    .find((boton) => boton.matches('button') && boton.dataset.premioId === String(edicionPremioSolicitada));
  if (botonEdicion) editarPremio(botonEdicion);
}

const erroresPremio = @js($erroresPremio);
if (erroresPremio && formularioPremio) {
  const idPremioConError = @json(old('id_premio'));
  const botonEdicion = idPremioConError
    ? Array.from(document.querySelectorAll('button[data-premio-id]')).find((boton) => boton.dataset.premioId === String(idPremioConError))
    : null;
  if (botonEdicion) {
    editarPremio(botonEdicion);
    document.getElementById('metodo-premio').value = 'PUT';
  } else {
    abrirModalPremio();
  }
  formularioPremio.elements.nombre.value = @json(old('nombre', ''));
  formularioPremio.elements.descripcion.value = @json(old('descripcion', ''));
  formularioPremio.elements.costo_puntos.value = @json(old('costo_puntos', ''));
  formularioPremio.elements.stock.value = @json(old('stock', ''));
  formularioPremio.elements.imagen_catalogo.value = @json(old('imagen_catalogo', ''));
  document.getElementById('premio-activo').checked = @json((bool) old('activo', true));
}

const modalCanjeInicial = @js($modalCanjeInicial);
if (modalCanjeInicial && document.getElementById('modal-canje')) {
  abrirModalCanje(@json(old('id_premio', request('id_premio'))));
  const voluntarioCanjeAnterior = @json(old('id_voluntario'));
  if (voluntarioCanjeAnterior) {
    document.getElementById('form-canje').elements.id_voluntario.value = String(voluntarioCanjeAnterior);
  }
}

const modalStockInicial = @js($modalStockInicial);
if (modalStockInicial && document.getElementById('modal-stock')) {
  const idStockSolicitado = @json(old('id_premio', request('stock_premio')));
  const botonStock = Array.from(document.querySelectorAll('.stock-premio-button'))
    .find((boton) => boton.dataset.stockPremioId === String(idStockSolicitado));
  if (botonStock) {
    abrirModalStock(botonStock);
    formularioStock.elements.cantidad.value = @json(old('cantidad', ''));
  }
}

const formularioCampamento = document.getElementById('form-campamento');
const rutaActualizarCampamento = @js($rutaActualizarCampamento);

function abrirModalCampamento() {
  if (!formularioCampamento) return;
  formularioCampamento.reset();
  formularioCampamento.action = @json(route('gamificacion.campamentos.store'));
  document.getElementById('metodo-campamento').value = 'POST';
  document.getElementById('titulo-modal-campamento').textContent = 'Nuevo campamento';
  formularioCampamento.elements.id_campamento.value = '';
  formularioCampamento.elements.umbral_puntos.value = @json($umbralDefecto);
  formularioCampamento.elements.estado.value = 'abierto';
  document.getElementById('modal-campamento').style.display = 'flex';
}

function editarCampamento(boton) {
  const campamento = JSON.parse(boton.dataset.campamento);
  formularioCampamento.action = rutaActualizarCampamento.replace('__ID__', campamento.id);
  document.getElementById('metodo-campamento').value = 'PUT';
  document.getElementById('titulo-modal-campamento').textContent = 'Editar campamento';
  formularioCampamento.elements.id_campamento.value = campamento.id;
  for (const campo of ['nombre', 'descripcion', 'fecha_inicio', 'fecha_fin', 'zona', 'cupo', 'umbral_puntos', 'estado']) {
    formularioCampamento.elements[campo].value = campamento[campo] || '';
  }
  document.getElementById('modal-campamento').style.display = 'flex';
}

const erroresCampamento = @json(old('formulario') === 'campamento');
if (erroresCampamento && formularioCampamento) {
  localStorage.setItem('gamificacion-tab', 'campamentos');
  const idCampamentoConError = @json(old('id_campamento'));
  const botonEdicion = idCampamentoConError
    ? document.querySelector(`[data-campamento-id="${idCampamentoConError}"]`)
    : null;
  if (botonEdicion) {
    editarCampamento(botonEdicion);
  } else {
    abrirModalCampamento();
  }
  formularioCampamento.elements.nombre.value = @json(old('nombre', ''));
  formularioCampamento.elements.descripcion.value = @json(old('descripcion', ''));
  formularioCampamento.elements.fecha_inicio.value = @json(old('fecha_inicio', ''));
  formularioCampamento.elements.fecha_fin.value = @json(old('fecha_fin', ''));
  formularioCampamento.elements.zona.value = @json(old('zona', 'san_martin'));
  formularioCampamento.elements.cupo.value = @json(old('cupo', ''));
  formularioCampamento.elements.umbral_puntos.value = @json(old('umbral_puntos', $umbralDefecto));
  formularioCampamento.elements.estado.value = @json(old('estado', 'abierto'));
}

function cerrarModalCampamento() {
  cerrarModalGamificacion('modal-campamento');
}

function verCampamento(boton) {
  const campamento = JSON.parse(boton.dataset.campamento);
  const voluntarios = JSON.parse(boton.dataset.voluntarios);
  const tabla = document.getElementById('lista-voluntarios-campamento');
  document.getElementById('titulo-voluntarios-campamento').textContent = `Voluntarios que califican: ${campamento.nombre}`;
  tabla.replaceChildren();
  if (voluntarios.length === 0) {
    const fila = tabla.insertRow();
    const celda = fila.insertCell();
    celda.colSpan = 4;
    celda.textContent = 'Ningún voluntario califica para este campamento.';
  } else {
    voluntarios.forEach((voluntario) => {
      const fila = tabla.insertRow();
      const zona = voluntario.zona_asignada || '';
      fila.insertCell().textContent = `${voluntario.nombre} ${voluntario.apellido}`;
      fila.insertCell().textContent = ({ san_martin: 'San Martín', tlaxcala: 'Tlaxcala', ambas: 'Ambas' })[zona] || zona.replaceAll('_', ' ');
      fila.insertCell().textContent = Number(voluntario.puntos_canjeables).toLocaleString();
      fila.insertCell().textContent = Number(voluntario.puntos_campamento).toLocaleString();
    });
  }
  document.getElementById('modal-voluntarios-campamento').style.display = 'flex';
}

function cerrarModalVoluntariosCampamento() {
  cerrarModalGamificacion('modal-voluntarios-campamento');
}
</script>
@endsection
