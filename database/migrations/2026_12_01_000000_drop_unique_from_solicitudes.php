<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HU-46: la unicidad pasa a ser "una solicitud activa por publicación y
 * adoptante", controlada en la aplicación con el lock de HU-39. El unique
 * simple impedía volver a solicitar después de cancelar/rechazar.
 *
 * En MariaDB el unique compuesto también sostiene la FK de publicacion_id;
 * por eso primero se agrega un índice simple y recién después se dropea.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            $table->index('publicacion_id');
            $table->dropUnique('solicitudes_publicacion_id_adoptante_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            // El unique vuelve a cubrir la FK antes de dropear el índice simple.
            $table->unique(['publicacion_id', 'adoptante_id']);
            $table->dropIndex(['publicacion_id']);
        });
    }
};
