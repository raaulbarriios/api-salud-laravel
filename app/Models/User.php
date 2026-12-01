<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROL_PACIENTE = 'paciente';
    public const ROL_MEDICO = 'medico';

    protected $fillable = [
        'name',
        'apellidos',
        'dni',
        'email',
        'telefono',
        'fecha_nacimiento',
        'password',
        'role',
        'especialidad',
        'peso',
        'altura',
        'alergias',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['imc'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'fecha_nacimiento' => 'date:Y-m-d',
            'password' => 'hashed',
            'peso' => 'float',
            'altura' => 'float',
            'alergias' => 'array',
        ];
    }

    /** Tokens de acceso a la API del usuario. */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /** Historial médico (como paciente). */
    public function historial(): HasMany
    {
        return $this->hasMany(HistorialMedico::class, 'paciente_id')->orderByDesc('fecha');
    }

    /** Entradas de historial creadas (como médico). */
    public function entradasRegistradas(): HasMany
    {
        return $this->hasMany(HistorialMedico::class, 'medico_id');
    }

    public function esMedico(): bool
    {
        return $this->role === self::ROL_MEDICO;
    }

    public function esPaciente(): bool
    {
        return $this->role === self::ROL_PACIENTE;
    }

    /** Índice de masa corporal calculado a partir de peso (kg) y altura (cm). */
    public function getImcAttribute(): ?float
    {
        if (! $this->peso || ! $this->altura) {
            return null;
        }

        $metros = $this->altura / 100;

        return round($this->peso / ($metros * $metros), 2);
    }
}
