<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HU-34: la baja de un adoptante es lógica.
     *
     * Sin `deleted_at` en `users`, `$user->delete()` borra la fila y las FKs
     * en cascada se llevan el perfil, las solicitudes y las adopciones.
     * Con SoftDeletes, el guard de autenticación ignora las cuentas dadas de baja.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
