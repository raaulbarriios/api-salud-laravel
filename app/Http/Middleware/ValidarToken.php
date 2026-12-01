<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege las rutas privadas sin usar sesiones.
 * El token se puede enviar de tres formas:
 *   1) Cabecera  Authorization: Bearer <token>
 *   2) Cabecera  X-API-TOKEN: <token>
 *   3) Parámetro api_token (query string o cuerpo)
 * Si falta o no es válido -> 401 en JSON.
 */
class ValidarToken
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $plano = $request->bearerToken()
                ?? $request->header('X-API-TOKEN')
                ?? $request->input('api_token');

            if (! $plano) {
                return $this->error('No autenticado: falta el token de acceso', 401);
            }

            $token = ApiToken::buscarValido($plano);

            if (! $token || ! $token->user) {
                return $this->error('No autenticado: token inválido o caducado', 401);
            }

            $token->forceFill(['last_used_at' => now()])->save();

            // Usuario autenticado disponible en $request->user() y el token en los atributos
            $request->setUserResolver(fn () => $token->user);
            $request->attributes->set('api_token', $token);
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al validar el token');
        }

        return $next($request);
    }
}
