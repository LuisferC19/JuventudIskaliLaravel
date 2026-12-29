<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le dice a MySQL quién está haciendo el cambio, para que la bitácora lo guarde.
 */
class RegistrarUsuarioEnBitacora
{
    public function handle(Request $request, Closure $next): Response
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('SET @iskali_usuario_id = ?', [$request->user()?->getAuthIdentifier()]);
        }

        return $next($request);
    }
}
