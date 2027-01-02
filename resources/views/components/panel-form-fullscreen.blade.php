@props([
    'titulo',
    'subtitulo',
    'icono' => null,
    'accion',
    'volver' => null,
    'metodo' => 'POST',
    'guardar' => 'Guardar',
    'enctype' => null,
    'guia' => null,
])
@php
    $modulo = \Illuminate\Support\Str::before((string) request()->route()?->getName(), '.');
    $guiaPersonalizada = $guia;
    $guias = [
        'usuarios' => ['user', 'El rol decide qué puede ver cada quien.'],
        'voluntarios' => ['heart', 'Con su cumpleaños le preparamos su tarjeta.'],
        'donadores' => ['users', 'Con el correo podemos mandarle sus reconocimientos.'],
        'donaciones' => ['gift', 'Anota qué llegó y en qué punto de acopio se recibió.'],
        'beneficiarios' => ['smile', 'Revisamos la CURP para no registrar dos veces a la misma persona.'],
        'entregas' => ['truck', 'Solo puedes entregar lo que ya está verificado y disponible.'],
        'campanas' => ['megaphone', 'Ponle un nombre que se antoje apoyar y define cuánto quieren juntar.'],
        'planning' => ['calendar', 'Arma el calendario: fecha, zona y puntos.'],
        'gamificacion' => ['trophy', 'Los niveles se ganan juntando puntos.'],
    ];
    [$iconoModulo, $guiaModulo] = $guias[$modulo] ?? ['user', 'Llena los datos y dale guardar.'];
    $guia = $guiaPersonalizada ?: $guiaModulo;
    $regreso = route($volver ?: ($modulo !== '' ? $modulo.'.index' : 'dashboard'));
@endphp
<div class="capa capa--full panel-fullscreen" x-data="formularioPanel" x-cloak>
  <div class="pantalla">
    <header class="pantalla__cab">
      <a class="pantalla__volver" href="{{ $regreso }}" @click="salir($event)">‹ Volver</a>
      <span class="pantalla__ico"><x-panel-icono :nombre="$icono ?: $iconoModulo"/></span>
      <div><h2>{{ $titulo }}</h2><small>{{ $subtitulo }}</small></div>
    </header>
    <form method="POST" action="{{ $accion }}" @if($enctype) enctype="{{ $enctype }}" @endif x-ref="form" @input="cambio()" @change="cambio()" @click="revisar()" @submit="enviar($event)">
      @csrf
      @if($metodo !== 'POST') @method($metodo) @endif
      <div class="pantalla__cuerpo">
        <aside class="pantalla__lado">
          <div class="guia">
            <img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt="">
            <p>{{ $guia }}</p>
          </div>
          <div class="llevas" x-show="total > 0">
            <strong aria-live="polite" x-text="llenos === total ? '¡Listo para guardar!' : `Llevas ${llenos} de ${total} datos obligatorios`"></strong>
            <div class="avance"><i :style="`width:${total ? llenos / total * 100 : 0}%`"></i></div>
          </div>
          <nav class="pasos" aria-label="Secciones del formulario" x-show="pasos.length > 1">
            <template x-for="(paso, i) in pasos" :key="i">
              <button type="button" @click.stop="ir(i)"><b x-text="i + 1"></b><span x-text="paso"></span></button>
            </template>
          </nav>
        </aside>
        <section class="pantalla__form">
          {{ $slot }}
        </section>
      </div>
      <footer class="pantalla__pie">
        <a class="btn-s" href="{{ $regreso }}" @click="salir($event)">Cancelar</a>
        <button type="submit" class="btn-p" :disabled="enviando"><span x-text="enviando ? 'Guardando…' : @js($guardar)">{{ $guardar }}</span></button>
      </footer>
    </form>
  </div>
  <div class="capa panel-confirmar__capa" x-show="destino" x-cloak @keydown.escape.window="destino = null">
    <div class="modal" role="dialog" aria-modal="true" aria-label="¿Salir sin guardar?">
      <span class="modal__ico tono-magenta">!</span>
      <h2>¿Salir sin guardar?</h2>
      <p>Se va a perder lo que escribiste.</p>
      <div class="modal__bot">
        <button type="button" class="btn-s" @click="destino = null">Seguir aquí</button>
        <a class="btn-p btn-p--bad" :href="destino">Sí, salir</a>
      </div>
    </div>
  </div>
</div>
