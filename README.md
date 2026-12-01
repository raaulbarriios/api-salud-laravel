# API Salud Pública (Laravel)

API REST en **Laravel 13** que simula la gestión de datos médicos de un servicio público de salud.
Autenticación **sin sesiones** con tokens propios, middleware de token (401) y de rol (403),
y respuestas JSON unificadas. Todos los endpoints se prueban con **Postman** (carpeta [`postman/`](postman)).

## Puesta en marcha

```bash
git clone https://github.com/raaulbarriios/api-salud-laravel.git
cd api-salud-laravel
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed   # SQLite: database/database.sqlite
php artisan serve                  # http://127.0.0.1:8000
```

Si `database/database.sqlite` no existe, créalo vacío antes de migrar.

## Usuarios de prueba (seeder)

Contraseña de todos: `password`

| Rol | Nombre | Email |
|---|---|---|
| Médico | Laura Gómez Ruiz (Medicina de Familia) | medico@salud.test |
| Médico | Carlos Martín Sanz (Cardiología) | cardiologo@salud.test |
| Paciente | Juan Pérez López | paciente1@salud.test |
| Paciente | María Sánchez Torres | paciente2@salud.test |
| Paciente | Ana Ruiz Castro | paciente3@salud.test |

Cada paciente tiene peso, altura, alergias y entradas de historial.

## Base de datos

| Tabla | Contenido |
|---|---|
| `users` | Datos básicos (nombre, apellidos, DNI, email, teléfono, fecha de nacimiento), `role` (`paciente` / `medico`), `especialidad`, biometría: `peso` (kg), `altura` (cm), `alergias` (JSON) |
| `api_tokens` | Tokens de acceso por usuario. Se guarda el **hash SHA-256** del token, `last_used_at` y `expires_at` (24 h) |
| `historiales_medicos` | Entradas del historial: `paciente_id`, `medico_id`, `fecha`, `motivo`, `diagnostico`, `tratamiento`, `observaciones` |

## Autenticación

1. `POST /api/login` con email y contraseña válidos devuelve un **token único** (60 caracteres).
2. En las rutas privadas el token se envía de cualquiera de estas formas:
   - Cabecera `Authorization: Bearer <token>`
   - Cabecera `X-API-TOKEN: <token>`
   - Parámetro `api_token=<token>` (query o cuerpo)
3. Middlewares (`bootstrap/app.php`):
   - `token.auth` → `App\Http\Middleware\ValidarToken`: sin token o token inválido/caducado → **401**.
   - `rol:medico` → `App\Http\Middleware\ComprobarRol`: usuario sin ese rol → **403**.

## Endpoints (`routes/api.php`)

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/api/register` | Público | Registro (paciente por defecto) y token |
| POST | `/api/login` | Público | Login y token |
| GET | `/api/me` | Token | Usuario del token |
| POST | `/api/logout` | Token | Revoca el token |
| GET | `/api/paciente/datos` | Token | Ficha médica propia: datos, peso, altura, IMC, alergias e historial |
| GET | `/api/paciente/historial` | Token | Historial propio |
| PATCH | `/api/paciente/biometria` | Token | Actualizar peso y/o altura |
| GET | `/api/medico/pacientes` | Token + médico | Listado de pacientes |
| GET | `/api/medico/pacientes/{id}` | Token + médico | Ficha e historial completo de un paciente |
| POST | `/api/medico/pacientes/{id}/historial` | Token + médico | Añadir entrada al historial |
| PATCH | `/api/medico/pacientes/{id}/alergias` | Token + médico | Modificar alergias |

## Formato de respuesta

Todos los controladores y middlewares usan `try/catch` y responden con el trait `App\Traits\ApiResponse`:

```json
{ "success": true, "message": "Login correcto", "data": { "...": "..." } }
```

Errores: `success: false` con 401, 403, 404, 422 (errores de validación en `data`) o 500.
Las rutas inexistentes de `/api` y los métodos no permitidos también devuelven esta estructura.

## Postman

En [`postman/`](postman):

- `API_Salud.postman_collection.json`: 26 peticiones en 4 carpetas (públicos, paciente, médico, errores y logout), cada una con tests.
- `API_Salud.postman_environment.json`: entorno *API Salud - Local* (`base_url = http://127.0.0.1:8000/api`).
- `resultados-newman.txt`: ejecución completa de la colección contra la API.

Uso: **Import** en Postman de los dos JSON → seleccionar el entorno → **Run collection** en orden.
Los logins guardan `token_paciente`, `token_medico` y `paciente_id` en variables de la colección, así que no hay que copiar tokens a mano.

Desde consola:

```bash
php artisan migrate:fresh --seed
npx newman run postman/API_Salud.postman_collection.json -e postman/API_Salud.postman_environment.json
```

> Nota: para poder probar los dos roles, el registro acepta `role` (`paciente` por defecto). En un sistema real los médicos los daría de alta un administrador.
