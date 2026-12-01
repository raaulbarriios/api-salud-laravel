<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/**
 * Rutas del paciente autenticado (requieren token).
 * Cada paciente solo ve y modifica SUS propios datos: el usuario sale del token,
 * nunca de un id de la URL.
 */
class PacienteController extends Controller
{
    use ApiResponse;

    /** GET /api/paciente/datos — ficha médica propia + historial. */
    public function datos(Request $request): JsonResponse
    {
        try {
            $user = $request->user()->load(['historial.medico']);

            return $this->success([
                'paciente' => Arr::only($user->toArray(), [
                    'id', 'name', 'apellidos', 'dni', 'email', 'telefono',
                    'fecha_nacimiento', 'role',
                ]),
                'biometria' => [
                    'peso' => $user->peso,
                    'altura' => $user->altura,
                    'imc' => $user->imc,
                    'alergias' => $user->alergias ?? [],
                ],
                'historial' => $user->historial,
            ], 'Datos médicos del paciente');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al obtener los datos médicos');
        }
    }

    /** GET /api/paciente/historial — solo las entradas del historial propio. */
    public function historial(Request $request): JsonResponse
    {
        try {
            $historial = $request->user()->historial()->with('medico')->get();

            return $this->success([
                'total' => $historial->count(),
                'entradas' => $historial,
            ], 'Historial médico del paciente');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al obtener el historial');
        }
    }

    /** PATCH /api/paciente/biometria — actualizar peso y/o altura. */
    public function actualizarBiometria(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'peso' => 'required_without:altura|nullable|numeric|between:1,400',
                'altura' => 'required_without:peso|nullable|numeric|between:30,250',
            ], [
                'peso.required_without' => 'Debes enviar el peso o la altura.',
                'altura.required_without' => 'Debes enviar la altura o el peso.',
            ]);

            if ($validator->fails()) {
                return $this->error('Datos biométricos no válidos', 422, $validator->errors());
            }

            $user = $request->user();
            $user->fill(array_filter(
                $validator->validated(),
                fn ($v) => $v !== null
            ))->save();

            return $this->success([
                'peso' => $user->peso,
                'altura' => $user->altura,
                'imc' => $user->imc,
            ], 'Datos biométricos actualizados');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al actualizar los datos biométricos');
        }
    }
}
