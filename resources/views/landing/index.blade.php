@extends('layouts.landing')
@section('title', ($ajustes['sitio_titulo'] ?? 'Juventud Iskali').' | '.$ajustes['sitio_titulo'])
@section('description', $ajustes['sitio_descripcion'])
@php
$ogImage = count($publicaciones) ? ($publicaciones[0]['imagen'] ?? null) : null;
$redesSeo = array_values(array_filter([$ajustes['red_facebook'] ?? null, $ajustes['red_instagram'] ?? null, $ajustes['red_tiktok'] ?? null], fn ($v) => url_segura($v)));
$contactoJsonLd = array_filter([
    'telephone' => ($ajustes['contacto_whatsapp'] ?? null) ? '52'.preg_replace('/\D/', '', $ajustes['contacto_whatsapp']) : null,
    'email' => $ajustes['contacto_correo'] ?: null,
]);
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'NGO',
    'name' => $ajustes['sitio_titulo'],
    'url' => url('/'),
    'description' => $ajustes['sitio_descripcion'],
    'sameAs' => $redesSeo,
];
if (count($contactoJsonLd)) $jsonLd['contactPoint'] = $contactoJsonLd;
@endphp
@section('seo')
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $ajustes['sitio_titulo'] }}">
<meta property="og:description" content="{{ $ajustes['sitio_descripcion'] }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ajustes['sitio_titulo'] }}">
<meta name="twitter:description" content="{{ $ajustes['sitio_descripcion'] }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<script type="application/ld+json">@json($jsonLd)</script>
@endsection
@section('content')
@include('landing.partials.sprite-iconos')
<a class="skip" href="#contenido">Saltar al contenido</a>
<div class="progress" aria-hidden="true"><i></i></div>
@include('landing.partials.header')
@includeWhen($aviso, 'landing.partials.aviso')
<main id="contenido">
@include('landing.partials.hero')
@include('landing.partials.cinta')
@includeWhen(count($cifras), 'landing.partials.cifras')
@include('landing.partials.nosotros')
@includeWhen(count($ejes), 'landing.partials.hacemos')
@includeWhen(count($hitos), 'landing.partials.historia')
@include('landing.partials.actividades')
@include('landing.partials.ayudar')
@include('landing.partials.acopios')
@includeWhen(count($aliados), 'landing.partials.aliados')
@includeWhen(count($redesSeo) || $whatsapp, 'landing.partials.redes')
</main>
@include('landing.partials.dialogo-noticia')
@include('landing.partials.footer')
@if($whatsapp)
<a class="wa" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" aria-label="Escríbenos por WhatsApp"><svg class="i" aria-hidden="true"><use href="#phone"/></svg><span>WhatsApp</span></a>
@endif
<button class="totop" type="button" aria-label="Volver arriba"><svg class="i" aria-hidden="true"><use href="#up"/></svg></button>
@endsection
