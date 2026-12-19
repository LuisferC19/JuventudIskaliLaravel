@extends('layouts.landing')
@section('title','Aviso de privacidad | '.$ajustes['sitio_titulo'])
@section('description','Aviso de privacidad de '.$ajustes['sitio_titulo'])
@section('content')
<main class="section"><div class="wrap"><h1>Aviso de privacidad</h1><div class="card" style="padding:2rem"><p style="white-space:pre-line">{!! nl2br(e($texto ?: 'El aviso de privacidad está pendiente de publicación.')) !!}</p></div><p><a class="btn btn--line" href="{{ route('landing') }}">Volver al inicio</a></p></div></main>
@endsection
