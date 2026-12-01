<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usuarios del servicio de salud: datos básicos, rol y datos biométricos.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Datos básicos
            $table->string('name');
            $table->string('apellidos')->nullable();
            $table->string('dni', 9)->nullable()->unique();
            $table->string('email')->unique();
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // Rol: paciente o medico
            $table->enum('role', ['paciente', 'medico'])->default('paciente');
            $table->string('especialidad')->nullable(); // solo médicos
            // Datos biométricos
            $table->decimal('peso', 5, 2)->nullable();   // kg
            $table->decimal('altura', 5, 2)->nullable(); // cm
            $table->json('alergias')->nullable();        // lista de alergias
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
