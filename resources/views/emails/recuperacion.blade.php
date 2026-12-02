@extends('emails.layout')

@section('titulo', 'Restablece tu contraseña')

@section('url_boton', $url)
@section('texto_boton', 'Restablecer contraseña')

@section('cuerpo')
  <p style="margin:0 0 16px;">Hola {{ $nombre }},</p>
  <p style="margin:0 0 22px;">Recibimos una solicitud para restablecer la contraseña de tu cuenta de Juventud Iskali.</p>
  <p style="margin:0 0 12px;">El enlace expira en 60 minutos.</p>
  <p style="margin:0;">Si no solicitaste este cambio, ignora este mensaje.</p>
@endsection
