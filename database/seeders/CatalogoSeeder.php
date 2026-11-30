<?php

namespace Database\Seeders;

use App\Models\Especie;
use App\Models\Raza;
use Illuminate\Database\Seeder;

/**
 * HU-50: catálogo mínimo inicial. Es idempotente para poder correrlo
 * después de la migración de backfill sin duplicar filas.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = [
            'Perro' => ['Mezcla', 'Labrador', 'Caniche', 'Ovejero', 'Pitbull', 'Salchicha'],
            'Gato' => ['Carey', 'Mezcla', 'Siamés', 'Persa', 'Naranja', 'Negro'],
            'Conejo' => ['Mezcla', 'Enano'],
            'Otro' => ['Mezcla'],
        ];

        foreach ($catalogo as $nombreEspecie => $razas) {
            $especie = Especie::updateOrCreate(
                ['nombre' => $nombreEspecie],
                ['activo' => true],
            );

            foreach ($razas as $nombreRaza) {
                Raza::updateOrCreate(
                    ['especie_id' => $especie->id, 'nombre' => $nombreRaza],
                    ['activo' => true],
                );
            }
        }
    }
}
