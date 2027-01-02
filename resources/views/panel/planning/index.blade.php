@extends('layouts.panel')
@section('title','Planning | Juventud Iskali')
@section('content')
<div class="panel-page" x-data="{ tab: 'calendario' }">
  <header class="pagh">
    <div>
      <h1>Planning</h1>
      <p>Arma el calendario y revisa qué actividad sigue.</p>
    </div>
    @can('permiso',['planning','crear'])
      <a class="btn-p" href="{{ route('planning.create') }}"><x-panel-icono nombre="plus" class="ico--s"/><span>Nueva actividad</span></a>
    @endcan
  </header>

  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif

  @php
    $siguiente = $actividades->filter(fn ($a) => \Illuminate\Support\Carbon::parse($a->fecha_inicio)->gte(now()->startOfDay()) && $a->estado === 'planeada')->sortBy('fecha_inicio')->first();
    $diasRestantes = $siguiente ? (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($siguiente->fecha_inicio)->startOfDay(), false) : 0;
    $mesNombre = $fechaCalendario->locale('es')->isoFormat('MMMM YYYY');
    $estadoColor = ['planeada' => 'badge-blue', 'en_curso' => 'badge-amber', 'completada' => 'badge-green', 'cancelada' => 'badge-gray'];
    $actividadesPorDia = $actividades->groupBy(fn ($a) => \Illuminate\Support\Carbon::parse($a->fecha_inicio)->day);
    $diasVacios = $fechaCalendario->dayOfWeekIso - 1;
    $diasMes = $fechaCalendario->daysInMonth;
    $zonasColor = ['san_martin' => '#0aafa0', 'tlaxcala' => '#6c5ce7', 'ambas' => '#f39c12'];
  @endphp

  @if($siguiente)
    <section class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
        <div style="text-align:center;min-width:4rem;">
          <b style="font-size:2rem;font-weight:700;color:var(--acc);">{{ $diasRestantes }}</b>
          <span style="display:block;font-size:.75rem;color:var(--muted);">{{ $diasRestantes === 1 ? 'día' : 'días' }}</span>
        </div>
        <div style="flex:1;min-width:12rem;">
          <small style="color:var(--muted);text-transform:uppercase;font-size:.7rem;font-weight:700;">Lo que sigue</small>
          <h2 style="margin:.2rem 0;font-size:1.1rem;">{{ $siguiente->titulo }}</h2>
          <p style="margin:0;font-size:.85rem;color:var(--muted);">
            {{ \Illuminate\Support\Carbon::parse($siguiente->fecha_inicio)->locale('es')->isoFormat('DD MMM YYYY') }} · {{ \Illuminate\Support\Carbon::parse($siguiente->fecha_inicio)->format('H:i') }} · {{ str_replace('_',' ',ucfirst($siguiente->zona)) }} · +{{ $siguiente->puntos }} puntos
          </p>
        </div>
        @can('permiso',['planning','ver'])
          <a class="btn-s" href="{{ route('planning.index', ['mes' => \Illuminate\Support\Carbon::parse($siguiente->fecha_inicio)->month, 'anio' => \Illuminate\Support\Carbon::parse($siguiente->fecha_inicio)->year]) }}">Ver actividad</a>
        @endcan
      </div>
    </section>
  @endif

  <div class="g" style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:1rem;align-items:start;">
    <div class="card">
      <div class="card__cab" style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap;">
        <h2 style="margin:0;">{{ ucfirst($mesNombre) }}</h2>
        <div style="display:flex;gap:.4rem;">
          <a class="btn-s" href="{{ route('planning.index', ['mes' => $fechaCalendario->copy()->subMonth()->month, 'anio' => $fechaCalendario->copy()->subMonth()->year]) }}" aria-label="Mes anterior">‹</a>
          <a class="btn-s" href="{{ route('planning.index') }}">Hoy</a>
          <a class="btn-s" href="{{ route('planning.index', ['mes' => $fechaCalendario->copy()->addMonth()->month, 'anio' => $fechaCalendario->copy()->addMonth()->year]) }}" aria-label="Mes siguiente">›</a>
        </div>
      </div>
      <div style="padding:1rem;">
        <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;margin-bottom:6px;">
          @foreach (['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $diaNombre)
            <div style="text-align:center;font-size:.7rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;padding:6px 0;">{{ $diaNombre }}</div>
          @endforeach
        </div>
        <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;">
          @for ($i = 0; $i < $diasVacios; $i++)
            <div style="min-height:4rem;border-radius:8px;background:var(--card-2,#f4f4f4);"></div>
          @endfor
          @for ($dia = 1; $dia <= $diasMes; $dia++)
            @php($eventosDia = $actividadesPorDia->get($dia, collect()))
            <div style="min-height:4rem;border-radius:8px;padding:5px;border:1px solid {{ $fechaCalendario->isSameDay(now()) && $dia === now()->day ? 'var(--acc)' : 'var(--border,#e0e0e0)' }};background:var(--card,#fff);">
              <div style="font-size:.7rem;font-weight:600;color:var(--text);margin-bottom:3px;">{{ $dia }}</div>
              @foreach ($eventosDia->take(2) as $evento)
                <div title="{{ $evento->titulo }}" style="font-size:.65rem;color:#fff;background:{{ $zonasColor[$evento->zona] ?? '#888' }};border-radius:4px;padding:1px 4px;margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $evento->titulo }}</div>
              @endforeach
              @if ($eventosDia->count() > 2)
                <div style="font-size:.6rem;color:var(--muted);">+{{ $eventosDia->count() - 2 }} más</div>
              @endif
            </div>
          @endfor
        </div>
        <div style="display:flex;gap:.8rem;margin-top:.8rem;font-size:.7rem;color:var(--muted);flex-wrap:wrap;">
          <span><i style="display:inline-block;width:.7rem;height:.7rem;border-radius:3px;background:#0aafa0;margin-right:.3rem;"></i>San Martín</span>
          <span><i style="display:inline-block;width:.7rem;height:.7rem;border-radius:3px;background:#6c5ce7;margin-right:.3rem;"></i>Tlaxcala</span>
          <span><i style="display:inline-block;width:.7rem;height:.7rem;border-radius:3px;background:#f39c12;margin-right:.3rem;"></i>Ambas</span>
          <small style="margin-left:auto;">Toca un día para agregar algo.</small>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card__cab"><h2>Actividades del mes · {{ $actividades->count() }}</h2></div>
      <div style="padding:1rem;max-height:32rem;overflow:auto;">
        @forelse ($actividades as $actividad)
          <article style="padding:.8rem 0;border-bottom:1px solid var(--border,#e0e0e0);">
            <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:flex-start;flex-wrap:wrap;">
              <strong style="font-size:.85rem;">{{ $actividad->titulo }}</strong>
              <div style="display:flex;gap:.3rem;align-items:center;flex-wrap:wrap;">
                @if((bool)$actividad->publicar_en_web)<span class="badge badge-green">Web</span>@endif
                <span class="badge {{ $estadoColor[$actividad->estado] ?? 'badge-gray' }}">{{ str_replace('_',' ',ucfirst($actividad->estado)) }}</span>
              </div>
            </div>
            <div style="font-size:.75rem;color:var(--muted);margin-top:.3rem;">
              {{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('d/m/Y H:i') }} · {{ str_replace('_',' ',ucfirst($actividad->zona)) }} · {{ $actividad->puntos }} pts · Inscritos: {{ $actividad->inscritos }}
            </div>
            @if ($actividad->descripcion)
              <p style="font-size:.75rem;margin:.4rem 0;color:var(--muted);">{{ $actividad->descripcion }}</p>
            @endif
            <div style="font-size:.75rem;color:var(--muted);">{{ trim(($actividad->responsable_nombre ?? '').' '.($actividad->responsable_apellido ?? '')) }}</div>
            <div style="display:flex;gap:.4rem;margin-top:.5rem;flex-wrap:wrap;">
              @can('permiso',['planning','editar'])
                <a class="btn-s" href="{{ route('planning.edit', $actividad->id_actividad) }}">Editar</a>
              @endcan
              @can('permiso',['planning','eliminar'])
                <form method="POST" action="{{ route('planning.destroy', $actividad->id_actividad) }}" style="display:inline" onsubmit="return confirm('¿Eliminar esta actividad?')">
                  @csrf @method('DELETE')
                  <button class="btn-s btn-s--bad" type="submit">Eliminar</button>
                </form>
              @endcan
            </div>
          </article>
        @empty
          <p style="color:var(--muted);font-size:.85rem;">No hay actividades programadas para este mes.</p>
        @endforelse
      </div>
      @if(method_exists($actividades, 'hasPages') && $actividades->hasPages())
        <x-panel-paginado :paginador="$actividades"/>
      @endif
    </div>
  </div>
</div>
@endsection