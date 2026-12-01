<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Estructura JSON unificada para todas las respuestas de la API:
 * { "success": bool, "message": string, "data": mixed }
 */
trait ApiResponse
{
    protected function success(mixed $data = null, string $message = 'OK', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    protected function error(string $message, int $code = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /** Error 500 genérico; el detalle técnico solo se muestra con APP_DEBUG=true. */
    protected function serverError(\Throwable $e, string $message = 'Error interno del servidor'): JsonResponse
    {
        report($e);

        return $this->error($message, 500, config('app.debug') ? ['exception' => $e->getMessage()] : null);
    }
}
