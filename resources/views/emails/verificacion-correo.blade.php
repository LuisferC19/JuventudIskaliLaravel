@extends('emails.layout')

@section('titulo', 'Confirma tu correo')

@section('cuerpo')
  <p style="margin:0 0 16px;">Hola {{ $nombre }},</p>
  <p style="margin:0 0 22px;">Escribe este código en la pantalla de registro para confirmar tu correo de Juventud Iskali:</p>
  <p style="margin:0 0 22px;text-align:center;font-size:32px;font-weight:900;letter-spacing:8px;color:#057A6F;">{{ $codigo }}</p>
  <p style="margin:0 0 12px;">El código vence en 10 minutos y solo permite 5 intentos.</p>
  <p style="margin:0;">Si no creaste esta cuenta, puedes ignorar este mensaje.</p>
@endsection
