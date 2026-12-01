<?php

use App\Services\CatalogoBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HU-50: agrega especie/raza/edad al catálogo y hace el backfill.
     *
     * En MariaDB deja las columnas NOT NULL y crea la FK compuesta
     * (raza_id, especie_id) -> razas(id, especie_id). SQLite (tests) no
     * permite agregar FKs a una tabla existente, así que ahí se omiten:
     * la validación de pertenencia queda en `PublicacionRequest`.
     */
    public function up(): void
    {
        Schema::table('publicaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('especie_id')->nullable()->after('refugio_id');
            $table->unsignedBigInteger('raza_id')->nullable()->after('especie_id');
            $table->unsignedSmallInteger('edad_meses')->nullable()->after('sexo');
            $table->index(['especie_id', 'estado']);
            $table->index('raza_id');
        });

        $this->sembrarCatalogo();
        $this->backfill();

        if (DB::connection()->getDriverName() !== 'sqlite') {
            Schema::table('publicaciones', function (Blueprint $table) {
                $table->unsignedBigInteger('especie_id')->nullable(false)->change();
                $table->unsignedBigInteger('raza_id')->nullable(false)->change();
                $table->foreign('especie_id')->references('id')->on('especies')->restrictOnDelete();
                $table->foreign(['raza_id', 'especie_id'])
                    ->references(['id', 'especie_id'])
                    ->on('razas')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            Schema::table('publicaciones', function (Blueprint $table) {
                $table->dropForeign(['especie_id']);
                $table->dropForeign(['raza_id', 'especie_id']);
            });
        }

        Schema::table('publicaciones', function (Blueprint $table) {
            $table->dropIndex(['especie_id', 'estado']);
            $table->dropIndex(['raza_id']);
            $table->dropColumn(['especie_id', 'raza_id', 'edad_meses']);
        });
    }

    private function sembrarCatalogo(): void
    {
        $ahora = now();
        $catalogo = [
            'Perro' => ['Mezcla', 'Labrador', 'Caniche', 'Ovejero', 'Pitbull', 'Salchicha'],
            'Gato' => ['Carey', 'Mezcla', 'Siamés', 'Persa', 'Naranja', 'Negro'],
            'Conejo' => ['Mezcla', 'Enano'],
            'Otro' => ['Mezcla'],
        ];

        foreach ($catalogo as $especie => $razas) {
            $especieId = DB::table('especies')->where('nombre', $especie)->value('id');

            if (! $especieId) {
                $especieId = DB::table('especies')->insertGetId([
                    'nombre' => $especie,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            foreach ($razas as $raza) {
                DB::table('razas')->updateOrInsert(
                    ['especie_id' => $especieId, 'nombre' => $raza],
                    ['activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
                );
            }
        }
    }

    private function backfill(): void
    {
        $backfill = app(CatalogoBackfill::class);

        DB::table('publicaciones')->orderBy('id')->each(function (object $publicacion) use ($backfill) {
            $datos = $backfill->mapear(
                $publicacion->especie,
                $publicacion->edad_aproximada,
                $publicacion->sexo,
            );

            DB::table('publicaciones')->where('id', $publicacion->id)->update($datos);
        });
    }
};
