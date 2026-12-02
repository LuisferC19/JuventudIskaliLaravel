@extends('layouts.portal')
@section('title', 'Actividades | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Participa y suma</p><h1>Próximas jornadas</h1><p>Encuentra una actividad, reserva tu lugar y prepárate para asistir.</p></div>
@endsection
@section('content')
  <section class="tarjeta">
    <form class="filtros-portal" method="GET" action="{{ route('portal.actividades') }}">
      <label>Sede
        <select name="sede">
          <option value="todas" @selected(($filtros['sede'] ?? 'todas') === 'todas')>Todas</option>
          <option value="san_martin" @selected(($filtros['sede'] ?? '') === 'san_martin')>San Martín</option>
          <option value="tlaxcala" @selected(($filtros['sede'] ?? '') === 'tlaxcala')>Tlaxcala</option>
        </select>
      </label>
      <label>Mes
        <select name="mes">
          <option value="">Cualquier mes</option>
          @for ($mes = 1; $mes <= 12; $mes++)
            <option value="{{ $mes }}" @selected((int) ($filtros['mes'] ?? 0) === $mes)>{{ \Illuminate\Support\Carbon::create()->month($mes)->locale('es')->translatedFormat('F') }}</option>
          @endfor
        </select>
      </label>
      <button class="boton boton-secundario" type="submit">Aplicar filtros</button>
    </form>
  </section>
  <div class="portal-grid portal-grid-two">
    @forelse ($actividades as $actividad)
      <article class="tarjeta tarjeta-actividad">
        <div class="fecha-bloque"><strong>{{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('d') }}</strong><span>{{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->locale('es')->translatedFormat('M') }}</span></div>
        <div class="actividad-info">
          <span class="chip">{{ $actividad->zona === 'san_martin' ? 'San Martín' : ($actividad->zona === 'tlaxcala' ? 'Tlaxcala' : 'Ambas sedes') }}</span>
          <h2>{{ $actividad->titulo }}</h2>
          <p>{{ $actividad->descripcion ?: 'Súmate a esta jornada comunitaria.' }}</p>
          <p><strong>Horario:</strong> {{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('H:i') }}@if ($actividad->fecha_fin)–{{ \Illuminate\Support\Carbon::parse($actividad->fecha_fin)->format('H:i') }}@endif</p>
          <p class="puntos-actividad">+{{ $actividad->puntos }} pts</p>
          @if ($actividad->estado_inscripcion === 'inscrito')
            <p class="estado-inscripcion">Ya estás inscrito</p>
          @elseif ($actividad->estado_inscripcion === 'cancelado')
            <p class="estado-inscripcion">Inscripción cancelada</p>
          @else
            <p class="estado-inscripcion">Disponible</p>
          @endif
          <form class="form-inscripcion" method="POST" action="{{ route('portal.inscribir', $actividad->id_actividad) }}"
                data-method="{{ $actividad->estado_inscripcion === 'inscrito' ? 'DELETE' : 'POST' }}"
                data-cancel-url="{{ route('portal.desinscribir', $actividad->id_actividad) }}"
                data-inscribir-url="{{ route('portal.inscribir', $actividad->id_actividad) }}">
            @csrf
            <input type="hidden" name="_method" value="{{ $actividad->estado_inscripcion === 'inscrito' ? 'DELETE' : '' }}">
            <button class="boton {{ $actividad->estado_inscripcion === 'inscrito' ? 'boton-secundario' : 'boton-primario' }}" type="submit">
              {{ $actividad->estado_inscripcion === 'inscrito' ? 'Cancelar inscripción' : 'Inscribirme' }}
            </button>
          </form>
          <a class="boton boton-secundario credencial-actividad" href="{{ route('portal.credencial', $actividad->id_actividad) }}" @if ($actividad->estado_inscripcion !== 'inscrito') hidden @endif>Mi credencial</a>
        </div>
      </article>
    @empty
      <p class="estado-vacio">No hay jornadas futuras con estos filtros. Vuelve pronto para descubrir nuevas actividades.</p>
    @endforelse
  </div>
  <div id="aviso-inscripcion" class="aviso" role="status" hidden></div>
  <script>
    document.querySelectorAll('.form-inscripcion').forEach((form) => form.addEventListener('submit', async (event) => {
      if (!window.fetch) return;
      event.preventDefault();
      const boton = form.querySelector('button');
      const aviso = document.getElementById('aviso-inscripcion');
      const cancelar = form.dataset.method === 'DELETE';
      const action = cancelar ? form.dataset.cancelUrl : form.action;
      const body = new URLSearchParams(new FormData(form));
      try {
        const response = await fetch(action, {
          method: cancelar ? 'DELETE' : 'POST',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
          body
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'No se pudo actualizar tu inscripción.');
        form.dataset.method = cancelar ? 'POST' : 'DELETE';
        form.querySelector('[name="_method"]').value = cancelar ? '' : 'DELETE';
        form.action = cancelar ? form.dataset.inscribirUrl : form.dataset.cancelUrl;
        boton.textContent = cancelar ? 'Inscribirme' : 'Cancelar inscripción';
        boton.classList.toggle('boton-primario', cancelar);
        boton.classList.toggle('boton-secundario', !cancelar);
        form.closest('.actividad-info').querySelector('.estado-inscripcion').textContent = cancelar ? 'Inscripción cancelada' : 'Ya estás inscrito';
        form.closest('.actividad-info').querySelector('.credencial-actividad').hidden = cancelar;
        aviso.textContent = data.message;
        aviso.hidden = false;
      } catch (error) {
        aviso.textContent = error.message;
        aviso.hidden = false;
        aviso.classList.add('aviso-error');
      }
    }));
  </script>
@endsection
