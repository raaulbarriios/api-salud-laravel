<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/register
     * Registra un usuario nuevo (paciente por defecto) y devuelve su token.
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:100',
                'apellidos' => 'nullable|string|max:150',
                'dni' => 'nullable|string|size:9|unique:users,dni',
                'email' => 'required|email|max:150|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'telefono' => 'nullable|string|max:20',
                'fecha_nacimiento' => 'nullable|date|before:today',
                'role' => 'nullable|in:paciente,medico',
                'especialidad' => 'nullable|required_if:role,medico|string|max:100',
                'peso' => 'nullable|numeric|between:1,400',
                'altura' => 'nullable|numeric|between:30,250',
                'alergias' => 'nullable|array',
                'alergias.*' => 'string|max:100',
            ]);

            if ($validator->fails()) {
                return $this->error('Datos de registro no válidos', 422, $validator->errors());
            }

            $datos = $validator->validated();
            $datos['role'] = $datos['role'] ?? User::ROL_PACIENTE;
            $datos['alergias'] = $datos['alergias'] ?? [];

            [$user, $token] = DB::transaction(function () use ($datos) {
                $user = User::create($datos);

                return [$user, ApiToken::generarPara($user, 'registro')];
            });

            return $this->success([
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Usuario registrado correctamente', 201);
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al registrar el usuario');
        }
    }

    /**
     * POST /api/login
     * Comprueba las credenciales y devuelve un token único nuevo.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if ($validator->fails()) {
                return $this->error('Datos de login no válidos', 422, $validator->errors());
            }

            $user = User::where('email', $request->input('email'))->first();

            if (! $user || ! Hash::check($request->input('password'), $user->password)) {
                return $this->error('Credenciales incorrectas', 401);
            }

            $token = ApiToken::generarPara($user, 'login');

            return $this->success([
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in_hours' => 24,
            ], 'Login correcto');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al iniciar sesión');
        }
    }

    /**
     * GET /api/me  (requiere token)
     * Devuelve el usuario dueño del token.
     */
    public function me(Request $request): JsonResponse
    {
        try {
            return $this->success($request->user(), 'Usuario autenticado');
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }
    }

    /**
     * POST /api/logout  (requiere token)
     * Revoca (borra) el token usado en la petición.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->attributes->get('api_token')?->delete();

            return $this->success(null, 'Sesión cerrada: token revocado');
        } catch (\Throwable $e) {
            return $this->serverError($e, 'Error al cerrar sesión');
        }
    }
}
