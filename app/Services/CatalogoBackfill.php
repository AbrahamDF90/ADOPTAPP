<?php

namespace App\Services;

use App\Models\Especie;
use App\Models\Raza;

/**
 * Patrón: Service Layer.
 *
 * Traduce los valores libres que tenía `publicaciones` (HU-11) al catálogo
 * de especie/raza de HU-50. Se usa desde la migración de backfill y desde
 * los tests, así la regla de mapeo queda en un solo lugar.
 *
 * El valor `21` que había en la tabla vieja se interpreta como 21 meses
 * (dato legado). El formulario nuevo solo acepta 1-11 meses o 1-10 años,
 * así que al editar esa publicación hay que elegir una edad válida.
 */
class CatalogoBackfill
{
    /**
     * @return array{especie_id: int, raza_id: int, edad_meses: int|null, sexo: string}
     */
    public function mapear(?string $especie, ?string $edad, ?string $sexo): array
    {
        $especieModel = Especie::firstOrCreate(
            ['nombre' => $this->normalizarEspecie($especie)],
            ['activo' => true],
        );

        $raza = Raza::firstOrCreate(
            ['especie_id' => $especieModel->id, 'nombre' => 'Mezcla'],
            ['activo' => true],
        );

        return [
            'especie_id' => $especieModel->id,
            'raza_id' => $raza->id,
            'edad_meses' => $this->edadEnMeses($edad),
            'sexo' => $this->normalizarSexo($sexo),
        ];
    }

    private function normalizarEspecie(?string $especie): string
    {
        return match (mb_strtolower(trim((string) $especie))) {
            'gato', 'gaturro' => 'Gato',
            'perro' => 'Perro',
            'conejo' => 'Conejo',
            default => 'Otro',
        };
    }

    private function normalizarSexo(?string $sexo): string
    {
        return match (mb_strtolower(trim((string) $sexo))) {
            'macho' => 'macho',
            'hembra' => 'hembra',
            default => 'desconocido',
        };
    }

    private function edadEnMeses(?string $edad): ?int
    {
        $edad = trim((string) $edad);

        if ($edad === '') {
            return null;
        }

        if (is_numeric($edad)) {
            $meses = (int) $edad;

            return $meses > 0 ? $meses : null;
        }

        if (preg_match('/(\d+)\s*a(?:ñ|n)os?/iu', $edad, $coincidencia)) {
            return ((int) $coincidencia[1]) * 12;
        }

        if (preg_match('/(\d+)\s*mes(?:es)?/iu', $edad, $coincidencia)) {
            return (int) $coincidencia[1];
        }

        return null;
    }
}
