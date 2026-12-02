@extends('emails.layout')

@section('titulo', 'Cumpleaños de hoy')

@section('cuerpo')
  <p style="margin:0 0 16px;">Hoy celebramos a las siguientes personas voluntarias de Juventud Iskali:</p>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="8" border="0" style="border-collapse:collapse;">
    <thead><tr style="background-color:#e8f5f5;color:#2B2B3A;"><th align="left">Nombre</th><th align="left">Sede</th></tr></thead>
    <tbody>
      @foreach ($cumpleaneros as $persona)
        <tr><td style="border-bottom:1px solid #dddddd;">{{ $persona['nombre'] }}</td><td style="border-bottom:1px solid #dddddd;">{{ $persona['sede'] }}</td></tr>
      @endforeach
    </tbody>
  </table>
  <p style="margin:18px 0 0;">Adjuntamos las tarjetas de felicitación para compartirlas con el equipo.</p>
@endsection
