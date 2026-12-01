<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = ['user_id', 'name', 'token', 'last_used_at', 'expires_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Crea un token nuevo para el usuario.
     * Devuelve el token en claro (solo se conoce en este momento); en la BD queda su hash.
     */
    public static function generarPara(User $user, string $name = 'api', int $horas = 24): string
    {
        $plano = Str::random(60);

        static::create([
            'user_id' => $user->id,
            'name' => $name,
            'token' => hash('sha256', $plano),
            'expires_at' => now()->addHours($horas),
        ]);

        return $plano;
    }

    /** Busca un token válido (existe y no ha caducado) a partir del token en claro. */
    public static function buscarValido(string $plano): ?self
    {
        $token = static::with('user')->where('token', hash('sha256', $plano))->first();

        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            return null;
        }

        return $token;
    }
}
