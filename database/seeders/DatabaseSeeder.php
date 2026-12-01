<?php

namespace Database\Seeders;

use App\Models\HistorialMedico;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos de prueba: 2 médicos y 3 pacientes con historial.
 * Contraseña de todos los usuarios de prueba: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Médicos ----------
        $medico = User::create([
            'name' => 'Laura',
            'apellidos' => 'Gómez Ruiz',
            'dni' => '11111111H',
            'email' => 'medico@salud.test',
            'telefono' => '600111111',
            'fecha_nacimiento' => '1980-04-12',
            'password' => 'password',
            'role' => User::ROL_MEDICO,
            'especialidad' => 'Medicina de Familia',
        ]);

        $medico2 = User::create([
            'name' => 'Carlos',
            'apellidos' => 'Martín Sanz',
            'dni' => '22222222J',
            'email' => 'cardiologo@salud.test',
            'telefono' => '600222222',
            'fecha_nacimiento' => '1975-09-30',
            'password' => 'password',
            'role' => User::ROL_MEDICO,
            'especialidad' => 'Cardiología',
        ]);

        // ---------- Pacientes ----------
        $juan = User::create([
            'name' => 'Juan',
            'apellidos' => 'Pérez López',
            'dni' => '33333333P',
            'email' => 'paciente1@salud.test',
            'telefono' => '611333333',
            'fecha_nacimiento' => '1990-02-20',
            'password' => 'password',
            'role' => User::ROL_PACIENTE,
            'peso' => 82.5,
            'altura' => 178,
            'alergias' => ['Penicilina'],
        ]);

        $maria = User::create([
            'name' => 'María',
            'apellidos' => 'Sánchez Torres',
            'dni' => '44444444A',
            'email' => 'paciente2@salud.test',
            'telefono' => '622444444',
            'fecha_nacimiento' => '1985-07-08',
            'password' => 'password',
            'role' => User::ROL_PACIENTE,
            'peso' => 61,
            'altura' => 165,
            'alergias' => ['Polen', 'Frutos secos'],
        ]);

        $ana = User::create([
            'name' => 'Ana',
            'apellidos' => 'Ruiz Castro',
            'dni' => '55555555K',
            'email' => 'paciente3@salud.test',
            'telefono' => '633555555',
            'fecha_nacimiento' => '2001-11-15',
            'password' => 'password',
            'role' => User::ROL_PACIENTE,
            'peso' => 55.3,
            'altura' => 160,
            'alergias' => [],
        ]);

        // ---------- Historial médico ----------
        $entradas = [
            [$juan, $medico, '2026-03-14', 'Fiebre y dolor de garganta', 'Faringoamigdalitis aguda',
                'Azitromicina 500 mg 3 días (alérgico a penicilina). Paracetamol 1 g cada 8 h si fiebre.', 'Revisión si no mejora en 72 h.'],
            [$juan, $medico2, '2026-06-02', 'Revisión por hipertensión', 'Hipertensión arterial grado 1',
                'Enalapril 10 mg cada 24 h. Dieta baja en sal y ejercicio aeróbico.', 'Control de tensión en 3 meses.'],
            [$juan, $medico, '2026-10-21', 'Dolor lumbar', 'Lumbalgia mecánica',
                'Ibuprofeno 600 mg cada 8 h 5 días. Calor local.', null],
            [$maria, $medico, '2026-04-05', 'Rinitis estacional', 'Rinitis alérgica por polen',
                'Cetirizina 10 mg cada 24 h durante la primavera.', 'Evitar zonas con mucho polen.'],
            [$maria, $medico, '2026-09-18', 'Cansancio', 'Anemia ferropénica leve',
                'Sulfato ferroso 80 mg al día 3 meses.', 'Analítica de control en 12 semanas.'],
            [$ana, $medico, '2026-11-02', 'Revisión anual', 'Sin hallazgos patológicos',
                'Ninguno.', 'Paciente sana.'],
        ];

        foreach ($entradas as [$paciente, $doctor, $fecha, $motivo, $diag, $trat, $obs]) {
            HistorialMedico::create([
                'paciente_id' => $paciente->id,
                'medico_id' => $doctor->id,
                'fecha' => $fecha,
                'motivo' => $motivo,
                'diagnostico' => $diag,
                'tratamiento' => $trat,
                'observaciones' => $obs,
            ]);
        }
    }
}
