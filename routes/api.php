<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MedicoController;
use App\Http\Controllers\Api\PacienteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Servicio Público de Salud  (prefijo /api)
|--------------------------------------------------------------------------
| token.auth -> App\Http\Middleware\ValidarToken  (401 si falta o no vale)
| rol        -> App\Http\Middleware\ComprobarRol  (403 si el rol no coincide)
*/

// ---------- Públicas ----------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ---------- Privadas (token) ----------
Route::middleware('token.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Paciente: sus propios datos
    Route::prefix('paciente')->group(function () {
        Route::get('/datos', [PacienteController::class, 'datos']);
        Route::get('/historial', [PacienteController::class, 'historial']);
        Route::patch('/biometria', [PacienteController::class, 'actualizarBiometria']);
    });

    // Médico: gestión médica (token + rol médico)
    Route::prefix('medico')->middleware('rol:medico')->group(function () {
        Route::get('/pacientes', [MedicoController::class, 'pacientes']);
        Route::get('/pacientes/{id}', [MedicoController::class, 'fichaPaciente'])->whereNumber('id');
        Route::post('/pacientes/{id}/historial', [MedicoController::class, 'crearEntrada'])->whereNumber('id');
        Route::patch('/pacientes/{id}/alergias', [MedicoController::class, 'actualizarAlergias'])->whereNumber('id');
    });
});
