<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 4FN: la ubicación del refugio deja de ser un texto libre y se normaliza en
 * provincias -> localidades. El refugio guarda `localidad_id` (la ciudad), la
 * provincia se deriva por `localidades.provincia_id` y `direccion` conserva la
 * calle. En SQLite (tests) no se puede agregar una FK a una tabla existente,
 * así que se omite; en MariaDB se crea.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provincias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->timestamps();
        });

        Schema::create('localidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provincia_id')->constrained('provincias')->cascadeOnDelete();
            $table->string('nombre');
            $table->timestamps();
            $table->unique(['provincia_id', 'nombre']);
        });

        Schema::table('refugios', function (Blueprint $table) {
            $table->unsignedBigInteger('localidad_id')->nullable()->after('nombre');
            $table->index('localidad_id');
            $table->dropColumn('ubicacion');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('refugios', function (Blueprint $table) {
                $table->foreign('localidad_id')->references('id')->on('localidades')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('refugios', function (Blueprint $table) {
            $table->string('ubicacion')->nullable()->after('nombre');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('refugios', function (Blueprint $table) {
                $table->dropForeign(['localidad_id']);
            });
        }

        Schema::table('refugios', function (Blueprint $table) {
            $table->dropColumn('localidad_id');
        });

        Schema::dropIfExists('localidades');
        Schema::dropIfExists('provincias');
    }
};
