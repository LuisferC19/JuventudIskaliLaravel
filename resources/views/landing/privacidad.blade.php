@extends('layouts.landing')
@section('title','Aviso de privacidad | '.($ajustes['sitio_titulo'] ?: 'Colectivo Juventud Iskali'))
@section('description','Aviso de privacidad de '.($ajustes['sitio_titulo'] ?: 'Colectivo Juventud Iskali'))
@section('content')
@php
    $textoAviso = trim((string) $texto);
    $avisoPendiente = $textoAviso === '' || \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($textoAviso), ['pendiente', 'por redactar']);
@endphp
<main class="privacy-page">
  <section class="privacy-card">
    <h1>Aviso de privacidad</h1>
    <p class="lead whitespace-pre-line">{!! nl2br(e($textoAviso ?: 'El aviso de privacidad está pendiente de publicación.')) !!}</p>
    @if($avisoPendiente)
      <h2>Lo que el texto debe explicar</h2>
      <ul class="privacy-list">
        <li>Qué datos pedimos y para qué.</li>
        <li>Quién puede verlos.</li>
        <li>Cómo se cuidan los datos de menores y las fotos.</li>
        <li>Cómo pedir que se corrijan o borren.</li>
      </ul>
      <p class="muted">Al crear la cuenta se guarda la fecha en que cada persona lo aceptó.</p>
    @endif
    <p><a class="privacy-link" href="{{ route('landing') }}">Volver al inicio</a></p>
  </section>
</main>
@endsection
