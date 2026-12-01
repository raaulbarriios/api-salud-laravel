<?php

use App\Http\Middleware\ComprobarRol;
use App\Http\Middleware\ValidarToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'token.auth' => ValidarToken::class,
            'rol' => ComprobarRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Cualquier error no capturado en /api (404 de ruta, 405, JSON mal formado...)
        // se devuelve también con la estructura unificada success/message/data.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $message = match ($status) {
                404 => 'Ruta no encontrada',
                405 => 'Método HTTP no permitido para esta ruta',
                default => $status === 500 ? 'Error interno del servidor' : ($e->getMessage() ?: 'Error'),
            };

            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => config('app.debug') && $status === 500 ? ['exception' => $e->getMessage()] : null,
            ], $status);
        });
    })->create();
