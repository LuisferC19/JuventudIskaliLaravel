<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistorialAcceso;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);
        $email = mb_strtolower(trim($datos['email']));
        $usuario = Usuario::with('rol')->where('email', $email)->first();

        if (! $usuario) {
            $this->registrarAccesoFallido($request, null);

            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if ($usuario->estaBloqueado()) {
            return response()->json([
                'message' => 'La cuenta está bloqueada. Contacta a coordinación.',
            ], 423);
        }

        $hash = (string) $usuario->contrasena_hash;
        $esHash = password_get_info($hash)['algoName'] !== 'unknown'
            || str_starts_with($hash, '$2b$');
        $autenticado = $esHash
            ? Hash::check($datos['password'], $usuario->getAuthPassword())
            : hash_equals($hash, $datos['password']);

        if (! $autenticado) {
            $usuario->increment('intentos_fallidos');
            $this->registrarAccesoFallido($request, $usuario);

            if ($usuario->intentos_fallidos >= 5) {
                $usuario->update([
                    'estatus' => Usuario::ESTATUS_BLOQUEADO,
                    'fecha_bloqueo_temporal' => now(),
                ]);
                app(NotificacionService::class)->cuentaBloqueada(
                    (int) $usuario->id_usuario,
                    trim($usuario->nombre.' '.$usuario->apellido),
                    (string) $usuario->email
                );

                return response()->json([
                    'message' => 'La cuenta fue bloqueada por demasiados intentos. Contacta a coordinación.',
                ], 423);
            }

            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if ($usuario->estaPendiente()) {
            return response()->json([
                'message' => 'Tu cuenta está pendiente de aprobación.',
            ], 403);
        }

        if ($usuario->estaInactivo()) {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta a coordinación.',
            ], 403);
        }

        if (! $this->tieneAccesoMovil($usuario)) {
            return response()->json([
                'message' => 'Este perfil no tiene acceso a la aplicación móvil.',
            ], 403);
        }

        if (! $esHash) {
            $usuario->contrasena_hash = Hash::make($datos['password']);
        }

        $usuario->intentos_fallidos = 0;
        $usuario->ultimo_acceso = now();
        $usuario->save();
        $this->registrarAccesoExitoso($request, $usuario, 'login');

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration'));
        $token = $usuario->createToken('iskali-mobile', ['*'], $expiresAt)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->usuarioParaApp($usuario),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user()->loadMissing('rol');

        if (! $this->tieneAccesoMovil($usuario) || ! $usuario->estaActivo()) {
            $usuario->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'La cuenta ya no tiene acceso a la aplicación móvil.',
            ], 401);
        }

        return response()->json([
            'user' => $this->usuarioParaApp($usuario),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $this->registrarAccesoExitoso($request, $usuario, 'logout');
        $usuario->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    private function usuarioParaApp(Usuario $usuario): array
    {
        $role = match ($usuario->rol?->slug) {
            'voluntario' => 'volunteer',
            'coordinador', 'directiva' => 'coordination',
            default => throw ValidationException::withMessages([
                'email' => 'Este perfil no tiene acceso a la aplicación móvil.',
            ]),
        };

        return [
            'id' => (int) $usuario->id_usuario,
            'correo' => (string) $usuario->email,
            'nombre' => trim($usuario->nombre.' '.$usuario->apellido),
            'role' => $role,
            'sede' => $usuario->sede,
        ];
    }

    private function tieneAccesoMovil(Usuario $usuario): bool
    {
        return $usuario->rol?->activo
            && in_array($usuario->rol->slug, ['voluntario', 'coordinador', 'directiva'], true)
            && in_array($usuario->rol->plataforma_acceso, ['WEB_APP', 'APP_WEB'], true);
    }

    private function registrarAccesoFallido(Request $request, ?Usuario $usuario): void
    {
        HistorialAcceso::create([
            'id_usuario' => $usuario?->id_usuario,
            'tipo_accion' => 'fallo_login',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'exitoso' => false,
        ]);
    }

    private function registrarAccesoExitoso(Request $request, Usuario $usuario, string $accion): void
    {
        HistorialAcceso::create([
            'id_usuario' => $usuario->id_usuario,
            'tipo_accion' => $accion,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'exitoso' => true,
        ]);
    }
}
