<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HU-50: elimina las columnas de texto libre una vez migrados los datos.
     *
     * La migración queda separada para que el backfill (010002) pueda leer
     * `especie`, `edad_aproximada` y `sexo` con las columnas todavía presentes.
     * El `down()` reconstruye esas dos columnas desde el catálogo.
     */
    public function up(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->dropColumn(['especie', 'edad_aproximada']);
        });
    }

    public function down(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->string('especie', 255)->nullable();
            $table->string('edad_aproximada', 255)->nullable();
        });

        DB::table('publicaciones')->orderBy('id')->each(function (object $publicacion) {
            $especie = DB::table('especies')->where('id', $publicacion->especie_id)->value('nombre');
            $edad = $publicacion->edad_meses === null
                ? null
                : $this->formatearEdad((int) $publicacion->edad_meses);

            DB::table('publicaciones')->where('id', $publicacion->id)->update([
                'especie' => $especie,
                'edad_aproximada' => $edad,
            ]);
        });
    }

    private function formatearEdad(int $meses): string
    {
        if ($meses < 12) {
            return $meses.' '.($meses === 1 ? 'mes' : 'meses');
        }

        $anios = intdiv($meses, 12);
        $resto = $meses % 12;
        $texto = $anios.' '.($anios === 1 ? 'año' : 'años');

        if ($resto > 0) {
            $texto .= ' y '.$resto.' '.($resto === 1 ? 'mes' : 'meses');
        }

        return $texto;
    }
};
