@extends('emails.layout')

@section('titulo', 'Configuración de correo verificada')

@section('url_boton', config('app.url'))
@section('texto_boton', 'Visitar Juventud Iskali')

@section('cuerpo')
  <p style="margin:0;">Este es un mensaje de prueba de Juventud Iskali. Si lo recibiste, el correo está funcionando.</p>
  <p style="margin:16px 0 0;color:#6b6b7a;font-size:13px;">Enviado: {{ $fecha }}</p>
@endsection
