@extends('emails.layout')

@section('titulo', '¡Feliz cumpleaños, '.$nombre.'!')

@section('cuerpo')
  <p style="margin:0 0 16px;">Hola {{ $nombre }},</p>
  <p style="margin:0 0 16px;">Hoy celebramos contigo. Gracias por regalar tu tiempo, tus ganas y tu corazón a cada jornada de servicio.</p>
  <p style="margin:0;">Que este nuevo año de vida venga lleno de salud, alegría y muchas sonrisas compartidas. Adjuntamos una tarjeta para celebrar este día especial.</p>
@endsection
