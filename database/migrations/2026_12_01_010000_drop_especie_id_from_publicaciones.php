<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 4FN: `publicaciones.especie_id` era redundante porque `raza_id` ya
 * determina la especie (raza -> especie). La especie se deriva vía la raza.
 * El `down()` la reconstruye desde `razas.especie_id`.
 *
 * SQLite no permite quitar columnas que participan de una FK compuesta, así
 * que en ese driver se reconstruye la tabla sin `especie_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::create('publicaciones_tmp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('refugio_id')->constrained('refugios')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('raza_id')->constrained('razas')->restrictOnDelete();
                $table->string('foto');
                $table->string('sexo');
                $table->string('tamano', 20)->nullable();
                $table->unsignedSmallInteger('edad_meses')->nullable();
                $table->string('estado')->default('activa');
                $table->text('motivo_baja')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });

            DB::statement('INSERT INTO publicaciones_tmp (id, refugio_id, raza_id, foto, sexo, tamano, edad_meses, estado, motivo_baja, created_at, updated_at, deleted_at)
                SELECT id, refugio_id, raza_id, foto, sexo, tamano, edad_meses, estado, motivo_baja, created_at, updated_at, deleted_at FROM publicaciones');

            Schema::drop('publicaciones');
            Schema::rename('publicaciones_tmp', 'publicaciones');

            return;
        }

        Schema::table('publicaciones', function (Blueprint $table) {
            $table->dropForeign('publicaciones_raza_id_especie_id_foreign');
            $table->dropForeign('publicaciones_especie_id_foreign');
            $table->dropIndex('publicaciones_especie_id_estado_index');
            $table->dropColumn('especie_id');
        });
    }

    public function down(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('especie_id')->nullable()->after('refugio_id');
        });

        DB::statement('UPDATE publicaciones p SET especie_id = (SELECT r.especie_id FROM razas r WHERE r.id = p.raza_id)');

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('publicaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('especie_id')->nullable(false)->change();
            $table->foreign('especie_id')->references('id')->on('especies')->restrictOnDelete();
            $table->foreign(['raza_id', 'especie_id'])->references(['id', 'especie_id'])->on('razas');
            $table->index(['especie_id', 'estado']);
        });
    }
};
