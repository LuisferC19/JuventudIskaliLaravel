<?php

namespace App\Services;

use App\Mail\AvisoCumpleanosDirectivaMail;
use App\Mail\FelicitacionCumpleanosMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CumpleanosService
{
    public function __construct(
        private readonly TarjetaCumpleanosService $tarjetas,
        private readonly NotificacionService $notificaciones
    ) {}

    public function procesar(Carbon $fecha, bool $simular = false): array
    {
        $personas = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.activo', true)
            ->where('u.estatus', 'ACTIVO')
            ->whereNotNull('v.fecha_nacimiento')
            ->whereNotNull('u.email')
            ->where('u.email', '<>', '')
            ->get([
                'v.id_voluntario',
                'v.fecha_nacimiento',
                'v.zona_asignada',
                'u.id_usuario',
                'u.nombre',
                'u.apellido',
                'u.email',
            ])
            ->filter(fn ($persona): bool => $this->cumpleEnFecha($persona->fecha_nacimiento, $fecha))
            ->values();

        $resultado = [
            'felicitados' => 0,
            'omitidos' => 0,
            'fallidos' => 0,
            'personas' => $personas->map(fn ($persona): array => $this->datosPersona($persona))->all(),
        ];

        if ($simular || $personas->isEmpty()) {
            return $resultado;
        }

        $tarjetasDirectiva = [];
        $cumpleanerosDirectiva = [];
        foreach ($personas as $persona) {
            $idVoluntario = (int) $persona->id_voluntario;
            $idUsuario = (int) $persona->id_usuario;
            if ($this->yaNotificado($idVoluntario, $fecha)) {
                $resultado['omitidos']++;

                continue;
            }

            $datos = $this->datosPersona($persona);
            $asunto = '¡Feliz cumpleaños! | Juventud Iskali';
            $mensaje = 'Hoy celebramos contigo. Gracias por regalar tu tiempo, tus ganas y tu corazón a cada jornada de servicio. Que este nuevo año de vida venga lleno de salud, alegría y muchas sonrisas compartidas.';
            $cumpleanerosDirectiva[] = [
                'nombre' => $datos['nombre'],
                'sede' => $datos['sede'],
            ];
            $enviado = false;
            try {
                $pdf = $this->tarjetas->generar($idVoluntario, 'voluntario');
                Mail::to($persona->email)->send(new FelicitacionCumpleanosMail($datos['nombre'], $pdf));
                $enviado = true;
                $resultado['felicitados']++;
            } catch (Throwable $exception) {
                $resultado['fallidos']++;
                Log::error('No se pudo enviar la felicitación de cumpleaños.', [
                    'id_voluntario' => $idVoluntario,
                    'exception' => $exception,
                ]);
            }
            try {
                $tarjetasDirectiva[] = [
                    'id_voluntario' => $idVoluntario,
                    'pdf' => $this->tarjetas->generar($idVoluntario, 'directivo'),
                ];
            } catch (Throwable $exception) {
                $resultado['fallidos']++;
                Log::error('No se pudo generar la tarjeta de cumpleaños para la directiva.', [
                    'id_voluntario' => $idVoluntario,
                    'exception' => $exception,
                ]);
            }

            try {
                DB::table('notificaciones')->insert([
                    'id_usuario' => $idUsuario,
                    'destinatario_email' => $persona->email,
                    'tipo' => 'cumpleanos',
                    'canal' => 'email',
                    'asunto' => $asunto,
                    'mensaje' => $mensaje,
                    'enviado_email' => $enviado,
                    'id_referencia' => $idVoluntario,
                    'fecha_envio' => $fecha->copy()->setTime(now()->hour, now()->minute, now()->second),
                ]);
            } catch (Throwable $exception) {
                Log::error('No se pudo registrar la notificación de cumpleaños.', [
                    'id_voluntario' => $idVoluntario,
                    'enviado_email' => $enviado,
                    'exception' => $exception,
                ]);
            }
        }

        if ($cumpleanerosDirectiva !== []) {
            $directiva = DB::table('usuarios as u')
                ->join('roles as r', 'r.id_rol', '=', 'u.id_rol')
                ->where('u.estatus', 'ACTIVO')
                ->where('r.slug', 'directiva')
                ->get(['u.id_usuario', 'u.email']);
            $emails = $directiva->pluck('email')->filter()->unique()->values()->all();
            $avisoYaEnviado = DB::table('notificaciones')
                ->where('tipo', 'cumpleanos')
                ->where('canal', 'email')
                ->whereNull('id_referencia')
                ->where('asunto', 'Cumpleaños de hoy (Directiva)')
                ->whereDate('fecha_envio', $fecha->toDateString())
                ->exists();
            if ($emails !== [] && ! $avisoYaEnviado) {
                $avisoEnviado = false;
                try {
                    Mail::to($emails)->send(new AvisoCumpleanosDirectivaMail(
                        $cumpleanerosDirectiva,
                        $tarjetasDirectiva
                    ));
                    $avisoEnviado = true;
                } catch (Throwable $exception) {
                    $resultado['fallidos']++;
                    Log::error('No se pudo enviar el aviso de cumpleaños a la directiva.', [
                        'fecha' => $fecha->toDateString(),
                        'exception' => $exception,
                    ]);
                }
                foreach ($directiva as $directivo) {
                    if (! $directivo->email) {
                        continue;
                    }
                    try {
                        DB::table('notificaciones')->insert([
                            'id_usuario' => $directivo->id_usuario,
                            'destinatario_email' => $directivo->email,
                            'tipo' => 'cumpleanos',
                            'canal' => 'email',
                            'asunto' => 'Cumpleaños de hoy (Directiva)',
                            'mensaje' => 'Aviso diario de cumpleaños de personas voluntarias.',
                            'enviado_email' => $avisoEnviado,
                            'id_referencia' => null,
                            'fecha_envio' => $fecha->copy()->setTime(now()->hour, now()->minute, now()->second),
                        ]);
                    } catch (Throwable $exception) {
                        Log::error('No se pudo registrar el aviso de cumpleaños enviado a la directiva.', [
                            'id_usuario' => (int) $directivo->id_usuario,
                            'exception' => $exception,
                        ]);
                    }
                }
            }
            $this->notificaciones->notificarUsuarios(
                $directiva->pluck('id_usuario'),
                'cumpleanos',
                'Cumpleaños de hoy',
                'Hoy cumplen años: '.implode(', ', array_column($cumpleanerosDirectiva, 'nombre')).'.'
            );
        }

        return $resultado;
    }

    private function cumpleEnFecha(string $nacimiento, Carbon $fecha): bool
    {
        $mesDia = Carbon::parse($nacimiento)->format('m-d');
        if ($mesDia === $fecha->format('m-d')) {
            return true;
        }

        return $mesDia === '02-29'
            && $fecha->format('m-d') === '02-28'
            && ! $fecha->isLeapYear();
    }

    private function yaNotificado(int $idVoluntario, Carbon $fecha): bool
    {
        return DB::table('notificaciones')
            ->where('tipo', 'cumpleanos')
            ->where('canal', 'email')
            ->where('id_referencia', $idVoluntario)
            ->whereDate('fecha_envio', $fecha->toDateString())
            ->exists();
    }

    private function datosPersona(object $persona): array
    {
        return [
            'id_voluntario' => (int) $persona->id_voluntario,
            'nombre' => trim($persona->nombre.' '.$persona->apellido),
            'sede' => match ($persona->zona_asignada) {
                'san_martin' => 'SMT',
                'tlaxcala' => 'TLX',
                'ambas' => 'SMT / TLX',
                default => 'Otra sede',
            },
        ];
    }
}
