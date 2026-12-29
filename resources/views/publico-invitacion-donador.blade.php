@extends('layouts.publico-login')
@section('title', 'Tu invitación | Juventud Iskali')
@section('content')
<style>
.hoja{display:grid;place-items:center;min-height:100vh;padding:2rem 1rem;background:#f5f3ff}.hoja>section{width:min(34rem,100%);padding:2rem;border:2px solid #c8efeb;border-radius:28px;background:#fff;box-shadow:0 22px 50px rgba(5,122,111,.22)}.hoja h1{margin:0 0 .5rem}.hoja .campo{margin-bottom:.9rem}.hoja input:not([type=checkbox]){width:100%}@media(max-width:600px){.hoja{padding:1rem}.hoja>section{padding:1.2rem}}
</style>
<main class="hoja">
  <section>
    <h1>Te invitamos a tu cuenta</h1>
    <p class="lead">Gracias por tu donación. Pon tu nombre y una contraseña para ver tu historial y tus agradecimientos.</p>
    @if($errors->any())
      <p class="campo__msg" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('donador.invitacion.aceptar', ['token' => $token]) }}">
      @csrf
      <div class="campo">
        <label for="em">Correo (no se puede cambiar)</label>
        <input id="em" type="email" value="{{ $email }}" readonly>
      </div>
      <div class="campo">
        <label for="nombre">Tu nombre o el de tu grupo o empresa</label>
        <input id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $nombre) }}">
        <p class="ayuda-codigo">Revísalo bien: solo se puede cambiar una vez.</p>
      </div>
      <div class="campo">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Mínimo 8, con mayúscula y número">
      </div>
      <div class="campo">
        <label for="confirmar_password">Repite tu contraseña</label>
        <input id="confirmar_password" name="confirmar_password" type="password" autocomplete="new-password">
      </div>
      <label class="check">
        <input type="checkbox" name="acepto" value="1" required>
        <span>Leí y acepto el <a class="enlace" href="{{ route('aviso.privacidad') }}">aviso de privacidad</a>.</span>
      </label>
      <button class="btn btn--primario" type="submit">Crear mi cuenta</button>
    </form>
    <p class="ayuda-codigo">La invitación vale 7 días.</p>
  </section>
</main>
@endsection
