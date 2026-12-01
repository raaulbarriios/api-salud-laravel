<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistorialMedico;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Gestión médica (requiere token + rol médico).
 */
class MedicoController extends Controller
{
    use ApiResponse;

    /** Busca un paciente por id; devuelve null si no existe o no es paciente. */
    private function buscarPaciente(int|string $id): ?User
    {
        return User::where('id', $id)->where('role', User::ROL_PACIENTE)->first();
    }

    /** GET /api/medico/pacientes — listado de pacientes. */
    public function pacientes(): JsonResponse
    {
        try {
            $pacientes = User::where('role', User::ROL_PACIENTE)
                ->withCount('historial')
                ->orderBy('apellidos')
                ->get(['id', 'name', 'apellidos', 'dni', 'email', 'fecha_nacimiento', 'peso', 'altura', 'alergias']);

            return $this->success([
                'total' => $pacientes->count(),
                'pacientes' => $pacientes,
            ], 'Listado de pacientes');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al listar los pacientes');
        }
    }

    /** GET /api/medico/pacientes/{id} — ficha + historial completo del paciente. */
    public function fichaPaciente(string $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);

            if (! $paciente) {
                return $this->error('Paciente no encontrado', 404);
            }

            $paciente->load('historial.medico');

            return $this->success([
                'paciente' => $paciente->makeHidden('historial'),
                'historial' => $paciente->historial,
            ], 'Ficha e historial completo del paciente');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al obtener la ficha del paciente');
        }
    }

    /** POST /api/medico/pacientes/{id}/historial — añade una entrada al historial. */
    public function crearEntrada(Request $request, string $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);

            if (! $paciente) {
                return $this->error('Paciente no encontrado', 404);
            }

            $validator = Validator::make($request->all(), [
                'fecha' => 'nullable|date|before_or_equal:today',
                'motivo' => 'nullable|string|max:255',
                'diagnostico' => 'required|string|max:255',
                'tratamiento' => 'required|string|max:2000',
                'observaciones' => 'nullable|string|max:2000',
            ]);

            if ($validator->fails()) {
                return $this->error('Datos de la entrada no válidos', 422, $validator->errors());
            }

            $entrada = HistorialMedico::create([
                ...$validator->validated(),
                'fecha' => $request->input('fecha', now()->toDateString()),
                'paciente_id' => $paciente->id,
                'medico_id' => $request->user()->id,
            ]);

            return $this->success(
                $entrada->load('medico'),
                'Entrada añadida al historial de ' . $paciente->name,
                201
            );
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al añadir la entrada al historial');
        }
    }

    /** PATCH /api/medico/pacientes/{id}/alergias — sustituye la lista de alergias. */
    public function actualizarAlergias(Request $request, string $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);

            if (! $paciente) {
                return $this->error('Paciente no encontrado', 404);
            }

            $validator = Validator::make($request->all(), [
                'alergias' => 'present|array',
                'alergias.*' => 'required|string|max:100|distinct',
            ]);

            if ($validator->fails()) {
                return $this->error('Lista de alergias no válida', 422, $validator->errors());
            }

            $paciente->alergias = array_values($request->input('alergias'));
            $paciente->save();

            return $this->success([
                'paciente_id' => $paciente->id,
                'nombre' => trim($paciente->name . ' ' . $paciente->apellidos),
                'alergias' => $paciente->alergias,
            ], 'Alergias actualizadas');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al actualizar las alergias');
        }
    }
}
