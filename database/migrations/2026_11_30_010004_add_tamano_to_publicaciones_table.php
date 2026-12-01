<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HU-50: tamaño de la mascota (Pequeño / Mediano / Grande).
     *
     * Queda nullable para las publicaciones viejas que no tienen el dato;
     * el formulario nuevo lo exige y al editar hay que completarlo.
     */
    public function up(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->string('tamano', 20)->nullable()->after('sexo');
        });
    }

    public function down(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->dropColumn('tamano');
        });
    }
};
