<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a uno o varios roles. Uso en rutas: ->middleware('rol:medico')
 * Si el usuario no tiene el rol -> 403 en JSON.
 * Debe ir DESPUÉS del middleware de token.
 */
class ComprobarRol
{
    use ApiResponse;

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        try {
            $user = $request->user();

            if (! $user) {
                return $this->error('No autenticado', 401);
            }

            if (! in_array($user->role, $roles, true)) {
                return $this->error(
                    'Acceso denegado: esta ruta requiere rol ' . implode(' o ', $roles),
                    403,
                    ['rol_actual' => $user->role]
                );
            }
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al comprobar el rol');
        }

        return $next($request);
    }
}
