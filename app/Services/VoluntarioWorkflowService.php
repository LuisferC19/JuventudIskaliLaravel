<?php

namespace App\Services;

use App\Models\ActividadInscripcion;
use App\Models\AsistenciaVoluntario;
use App\Models\Voluntario;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

class VoluntarioWorkflowService
{
    private const ACTIVE_ACTIVITY_STATES = ['planeada', 'programada', 'en_curso', 'en_proceso'];

    public function inscribir(int $idVoluntario, int $idActividad): void
    {
        DB::transaction(function () use ($idVoluntario, $idActividad): void {
            $actividad = DB::table('actividades')
                ->where('id_actividad', $idActividad)
                ->lockForUpdate()
                ->first();
            if (! $actividad) {
                throw new DomainException('La actividad no existe.');
            }

            $inicio = Carbon::parse($actividad->fecha_inicio);
            $enCurso = $inicio->lessThanOrEqualTo(now())
                && (! $actividad->fecha_fin || Carbon::parse($actividad->fecha_fin)->greaterThanOrEqualTo(now()));
            if (! in_array($actividad->estado, self::ACTIVE_ACTIVITY_STATES, true)
                || ($inicio->isPast() && ! $enCurso)) {
                throw new DomainException('La actividad no está disponible para inscripciones.');
            }

            $inscripcion = ActividadInscripcion::query()
                ->where('id_actividad', $idActividad)
                ->where('id_voluntario', $idVoluntario)
                ->lockForUpdate()
                ->first();
            if ($inscripcion?->estado === 'inscrito') {
                throw new DomainException('Ya estás inscrito en esta actividad.');
            }

            if ($inscripcion) {
                $inscripcion->forceFill([
                    'estado' => 'inscrito',
                    'fecha_inscripcion' => now(),
                ])->save();
            } else {
                ActividadInscripcion::create([
                    'id_actividad' => $idActividad,
                    'id_voluntario' => $idVoluntario,
                    'estado' => 'inscrito',
                    'fecha_inscripcion' => now(),
                ]);
            }
        });
    }

    public function cancelarInscripcion(int $idVoluntario, int $idActividad): void
    {
        DB::transaction(function () use ($idVoluntario, $idActividad): void {
            $actividad = DB::table('actividades')
                ->where('id_actividad', $idActividad)
                ->lockForUpdate()
                ->first();
            if (! $actividad) {
                throw new DomainException('La actividad no existe.');
            }
            if (Carbon::parse($actividad->fecha_inicio)->lessThanOrEqualTo(now())) {
                throw new DomainException('Ya no puedes cancelar la inscripción porque la actividad comenzó.');
            }

            $inscripcion = ActividadInscripcion::query()
                ->where('id_actividad', $idActividad)
                ->where('id_voluntario', $idVoluntario)
                ->lockForUpdate()
                ->first();
            if (! $inscripcion || $inscripcion->estado !== 'inscrito') {
                throw new DomainException('No tienes una inscripción activa en esta actividad.');
            }

            $asistencia = AsistenciaVoluntario::query()
                ->where('id_actividad', $idActividad)
                ->where('id_voluntario', $idVoluntario)
                ->lockForUpdate()
                ->first();
            if ($asistencia?->presente) {
                throw new DomainException('No puedes cancelar la inscripción porque tu asistencia ya está registrada.');
            }

            $inscripcion->update(['estado' => 'cancelado']);
            $asistencia?->forceFill([
                'token_qr' => null,
                'pin' => null,
                'token_expira_en' => null,
            ])->save();
        });
    }

    public function emitirCredencial(int $idVoluntario, int $idActividad): array
    {
        return DB::transaction(function () use ($idVoluntario, $idActividad): array {
            $actividad = DB::table('actividades')
                ->where('id_actividad', $idActividad)
                ->lockForUpdate()
                ->first();
            if (! $actividad) {
                throw new DomainException('La actividad no existe.');
            }

            $inscrito = DB::table('actividad_inscripciones')
                ->where('id_actividad', $idActividad)
                ->where('id_voluntario', $idVoluntario)
                ->where('estado', 'inscrito')
                ->exists();
            if (! $inscrito) {
                throw new DomainException('Necesitas una inscripción activa para obtener esta credencial.');
            }

            $inicio = Carbon::parse($actividad->fecha_inicio);
            $apertura = (int) config('iskali.credencial.apertura_minutos', 30);
            $expira = $inicio->copy()->addHours((int) config('iskali.credencial.vigencia_horas', 2));
            if (now()->lessThan($inicio->copy()->subMinutes($apertura))) {
                throw new DomainException("Tu credencial se activa {$apertura} minutos antes de la jornada");
            }
            if (now()->greaterThan($expira)) {
                throw new DomainException('La credencial de esta jornada ya venció');
            }

            $asistencia = AsistenciaVoluntario::query()
                ->where('id_actividad', $idActividad)
                ->where('id_voluntario', $idVoluntario)
                ->lockForUpdate()
                ->first();
            if ($asistencia?->presente) {
                throw new DomainException('Tu asistencia a esta jornada ya está registrada.');
            }

            $pin = $this->pinUnico($idActividad, $asistencia?->id_asistencia);
            $token = $asistencia?->token_qr ?: $this->tokenUnico();
            if ($asistencia) {
                $asistencia->forceFill([
                    'metodo' => 'qr',
                    'presente' => false,
                    'token_qr' => $token,
                    'pin' => $pin,
                    'token_expira_en' => $expira,
                ])->save();
            } else {
                $asistencia = AsistenciaVoluntario::create([
                    'id_voluntario' => $idVoluntario,
                    'id_actividad' => $idActividad,
                    'metodo' => 'qr',
                    'presente' => false,
                    'token_qr' => $token,
                    'pin' => $pin,
                    'token_expira_en' => $expira,
                ]);
            }

            return [
                'token' => $token,
                'pin' => $pin,
                'expira_en' => $expira->toIso8601String(),
            ];
        });
    }

    public function crearAsignacion(array $datos, int $idUsuarioAsignador): int
    {
        return DB::transaction(function () use ($datos, $idUsuarioAsignador): int {
            $parExiste = DB::table('asignaciones_voluntario')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->where('id_entrega', $datos['id_entrega'])
                ->whereNotIn('estado', ['cancelada', 'rechazada'])
                ->exists();

            if ($parExiste) {
                throw new LogicException('Este voluntario ya tiene una asignación activa para la entrega seleccionada.');
            }

            return (int) DB::table('asignaciones_voluntario')->insertGetId([
                'id_voluntario' => $datos['id_voluntario'],
                'id_entrega' => $datos['id_entrega'],
                'id_usuario_asignador' => $idUsuarioAsignador,
                'fecha_asignacion' => now(),
                'fecha_compromiso' => $datos['fecha_compromiso'],
                'estado' => 'asignada',
                'observaciones_voluntario' => $datos['observaciones_voluntario'] ?? null,
                'fecha_actualizacion' => now(),
            ], 'id_asignacion');
        });
    }

    public function actualizarAsignacion(int $idAsignacion, array $datos): void
    {
        $asignacion = DB::table('asignaciones_voluntario')->where('id_asignacion', $idAsignacion);
        abort_unless($asignacion->exists(), 404);

        $cambios = [
            'estado' => $datos['estado'],
            'fecha_actualizacion' => now(),
        ];
        if (array_key_exists('fecha_compromiso', $datos)) {
            $cambios['fecha_compromiso'] = $datos['fecha_compromiso'];
        }
        if (array_key_exists('observaciones_voluntario', $datos)) {
            $cambios['observaciones_voluntario'] = $datos['observaciones_voluntario'];
        }

        $asignacion->update($cambios);
    }

    public function eliminarAsignacion(int $idAsignacion): void
    {
        abort_unless(DB::table('asignaciones_voluntario')->where('id_asignacion', $idAsignacion)->delete() > 0, 404);
    }

    /**
     * A unique attendance row and opaque token are issued to each active volunteer
     * for the selected activity.
     */
    public function generarTokens(int $idActividad): array
    {
        return DB::transaction(function () use ($idActividad): array {
            $actividad = DB::table('actividades')->where('id_actividad', $idActividad)->first();
            abort_unless($actividad && in_array($actividad->estado, self::ACTIVE_ACTIVITY_STATES, true), 404);

            $voluntarios = Voluntario::query()
                ->where('activo', true)
                ->with('usuario:id_usuario,nombre,apellido')
                ->orderBy('id_voluntario')
                ->get();

            $tokens = [];
            foreach ($voluntarios as $voluntario) {
                $asistencia = AsistenciaVoluntario::query()
                    ->where('id_voluntario', $voluntario->id_voluntario)
                    ->where('id_actividad', $idActividad)
                    ->lockForUpdate()
                    ->first();

                if (! $asistencia) {
                    $asistencia = AsistenciaVoluntario::create([
                        'id_voluntario' => $voluntario->id_voluntario,
                        'id_actividad' => $idActividad,
                        'metodo' => 'qr',
                        'presente' => false,
                        'token_qr' => $this->tokenUnico(),
                    ]);
                } elseif (! $asistencia->token_qr) {
                    $asistencia->token_qr = $this->tokenUnico();
                    $asistencia->save();
                }

                $tokens[] = [
                    'id_voluntario' => $voluntario->id_voluntario,
                    'nombre' => trim(($voluntario->usuario?->nombre ?? '').' '.($voluntario->usuario?->apellido ?? '')),
                    'token' => $asistencia->token_qr,
                ];
            }

            return $tokens;
        });
    }

    public function validarToken(string $token): bool
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        return DB::transaction(function () use ($token): bool {
            $asistencia = AsistenciaVoluntario::query()->where('token_qr', $token)->lockForUpdate()->first();
            if (! $asistencia) {
                return false;
            }

            if ($asistencia->token_expira_en && $asistencia->token_expira_en->isPast()) {
                throw new DomainException('El código QR venció');
            }

            $actividadActiva = DB::table('actividades')
                ->where('id_actividad', $asistencia->id_actividad)
                ->whereIn('estado', self::ACTIVE_ACTIVITY_STATES)
                ->exists();
            $voluntarioActivo = DB::table('voluntarios')
                ->where('id_voluntario', $asistencia->id_voluntario)
                ->where('activo', true)
                ->exists();

            if (! $actividadActiva || ! $voluntarioActivo) {
                return false;
            }

            if ($asistencia->presente) {
                return false;
            }

            $asistencia->forceFill([
                'presente' => true,
                'metodo' => 'qr',
                'fecha_hora' => now(),
            ])->save();
            app(PuntosService::class)->otorgarPorAsistencia(
                (int) $asistencia->id_voluntario,
                (int) $asistencia->id_actividad,
                auth()->id()
            );

            return true;
        });
    }

    public function registrarAsistenciaManual(int $idVoluntario, int $idActividad): void
    {
        $voluntarioActivo = DB::table('voluntarios')
            ->where('id_voluntario', $idVoluntario)
            ->where('activo', true)
            ->exists();
        $actividadActiva = DB::table('actividades')
            ->where('id_actividad', $idActividad)
            ->whereIn('estado', self::ACTIVE_ACTIVITY_STATES)
            ->exists();

        abort_unless($voluntarioActivo && $actividadActiva, 422, 'El voluntario o la actividad no están disponibles.');

        DB::transaction(function () use ($idVoluntario, $idActividad): void {
            $asistencia = AsistenciaVoluntario::query()
                ->where('id_voluntario', $idVoluntario)
                ->where('id_actividad', $idActividad)
                ->lockForUpdate()
                ->first();

            if ($asistencia) {
                $estabaPresente = (bool) $asistencia->presente;
                $asistencia->forceFill(['presente' => true, 'metodo' => 'manual', 'fecha_hora' => now()])->save();
                if (! $estabaPresente) {
                    app(PuntosService::class)->otorgarPorAsistencia($idVoluntario, $idActividad, auth()->id());
                }

                return;
            }

            AsistenciaVoluntario::create([
                'id_voluntario' => $idVoluntario,
                'id_actividad' => $idActividad,
                'presente' => true,
                'metodo' => 'manual',
                'fecha_hora' => now(),
            ]);
            app(PuntosService::class)->otorgarPorAsistencia($idVoluntario, $idActividad, auth()->id());
        });
    }

    public function validarPin(int $idActividad, string $pin): string
    {
        if (! preg_match('/^\d{6}$/', $pin)) {
            throw new DomainException('El PIN debe contener seis dígitos.');
        }

        return DB::transaction(function () use ($idActividad, $pin): string {
            $asistencia = AsistenciaVoluntario::query()
                ->where('id_actividad', $idActividad)
                ->where('pin', $pin)
                ->lockForUpdate()
                ->first();
            if (! $asistencia) {
                throw new DomainException('El PIN no es válido para esta actividad.');
            }
            if ($asistencia->token_expira_en && $asistencia->token_expira_en->isPast()) {
                throw new DomainException('El PIN de esta credencial ya venció.');
            }
            if ($asistencia->presente) {
                throw new DomainException('La asistencia de este voluntario ya estaba registrada.');
            }

            $actividadActiva = DB::table('actividades')
                ->where('id_actividad', $idActividad)
                ->whereIn('estado', self::ACTIVE_ACTIVITY_STATES)
                ->exists();
            $voluntarioActivo = DB::table('voluntarios')
                ->where('id_voluntario', $asistencia->id_voluntario)
                ->where('activo', true)
                ->exists();
            if (! $actividadActiva || ! $voluntarioActivo) {
                throw new DomainException('El voluntario o la actividad no están disponibles.');
            }

            $asistencia->forceFill([
                'presente' => true,
                'metodo' => $this->metodoParaPin(),
                'fecha_hora' => now(),
            ])->save();
            app(PuntosService::class)->otorgarPorAsistencia(
                (int) $asistencia->id_voluntario,
                $idActividad,
                auth()->id()
            );

            $usuario = DB::table('usuarios as u')
                ->join('voluntarios as v', 'v.id_usuario', '=', 'u.id_usuario')
                ->where('v.id_voluntario', $asistencia->id_voluntario)
                ->first(['u.nombre', 'u.apellido']);

            return trim(($usuario->nombre ?? '').' '.($usuario->apellido ?? ''));
        });
    }

    private function tokenUnico(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (DB::table('asistencia_voluntarios')->where('token_qr', $token)->exists());

        return $token;
    }

    private function pinUnico(int $idActividad, ?int $idAsistencia): string
    {
        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $existe = DB::table('asistencia_voluntarios')
                ->where('id_actividad', $idActividad)
                ->where('pin', $pin)
                ->when($idAsistencia !== null, fn ($query) => $query->where('id_asistencia', '<>', $idAsistencia))
                ->exists();
        } while ($existe);

        return $pin;
    }

    private function metodoParaPin(): string
    {
        $tipo = strtolower(Schema::getColumnType('asistencia_voluntarios', 'metodo', true));

        return str_starts_with($tipo, 'enum(') && ! str_contains($tipo, "'pin'")
            ? 'manual'
            : 'pin';
    }
}
