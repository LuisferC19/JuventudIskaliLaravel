<section id="acopios" class="section acopios">
  <svg class="wave" style="color:var(--teal-dark)" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true"><path d="M0 34C240 4 480 64 720 34s480-30 720 0v30H0z"/></svg>
  <div class="wrap acopios__grid">
    <div data-reveal="left">
      <h2>{!! titulo_resaltado($ajustes['titulo_acopios']) !!}</h2>
      <ul class="cats">
        <li class="cat"><span class="ico ico--sun"><svg class="i" aria-hidden="true"><use href="#store"/></svg></span><div><h4>Alimentos no perecederos</h4><p>Arroz, frijol, enlatados, aceite, leche en polvo.</p></div></li>
        <li class="cat"><span class="ico ico--sun"><svg class="i" aria-hidden="true"><use href="#shirt"/></svg></span><div><h4>Ropa y calzado</h4><p>Prendas limpias y en buen estado para todas las edades.</p></div></li>
        <li class="cat"><span class="ico ico--sun"><svg class="i" aria-hidden="true"><use href="#pill"/></svg></span><div><h4>Medicamentos e higiene</h4><p>Primeros auxilios y medicamentos que no estén caducados.</p></div></li>
        <li class="cat"><span class="ico ico--sun"><svg class="i" aria-hidden="true"><use href="#pencil"/></svg></span><div><h4>Útiles y materiales</h4><p>Material escolar y herramientas para talleres.</p></div></li>
      </ul>
    </div>
    <div class="map" data-reveal="right">
      <div class="chips" data-filter-group role="group" aria-label="Filtrar por región"><button class="chip" type="button" data-filter="all" aria-pressed="true">Todos</button><button class="chip" type="button" data-filter="smt" aria-pressed="false">San Martín Texmelucan</button><button class="chip" type="button" data-filter="tlx" aria-pressed="false">Tlaxcala</button></div>
      <div class="puntos">
        @foreach(['smt'=>'San Martín Texmelucan','tlx'=>'Tlaxcala'] as $clave=>$nombre)
          @foreach($puntos[$clave] as $punto)
            <article class="card punto" data-zona="{{ $clave }}">
              <span class="zona zona--{{ $clave }}">{{ strtoupper($clave) }}</span>
              <h4>{{ $punto['nombre'] }}</h4>
              @if($punto['maps_query'])
                <div class="map__frame"><iframe src="https://maps.google.com/maps?q={{ $punto['maps_query'] }}&amp;output=embed" title="Mapa de {{ $punto['nombre'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
              @endif
              <p class="muted">{{ $punto['direccion'] }}@if($punto['referencia'])<br>{{ $punto['referencia'] }}@endif @if($punto['horario'])<br>{{ $punto['horario'] }}@endif @if($punto['telefono'])<br>Tel. {{ $punto['telefono'] }}@endif @if($punto['insumos'])<br>Insumos prioritarios: {{ $punto['insumos'] }}@endif</p>
              @if($punto['maps_url'])<a class="btn btn--line btn--sm" href="{{ $punto['maps_url'] }}" target="_blank" rel="noopener noreferrer">Cómo llegar</a>@endif
            </article>
          @endforeach
        @endforeach
      </div>
      @if(count($puntos['smt']) + count($puntos['tlx']) === 0)
        <div class="puntos-vacios" role="status"><svg class="i" aria-hidden="true"><use href="#pin"/></svg><p>No hay puntos de acopio publicados.</p></div>
      @elseif(collect($puntos)->flatten(1)->every(fn ($punto) => ! $punto['maps_query']))
        <p class="muted">Las ubicaciones todavía no tienen una dirección precisa para mostrar en el mapa.</p>
      @endif
    </div>
  </div>
</section>
