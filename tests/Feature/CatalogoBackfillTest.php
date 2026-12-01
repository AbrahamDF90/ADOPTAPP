<?php

use App\Models\Especie;
use App\Models\Raza;
use App\Services\CatalogoBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-50: reglas de mapeo de los datos viejos (texto libre) al catálogo.
 */
it('mapea la publicación Gaturro a Gato + Mezcla', function () {
    $datos = app(CatalogoBackfill::class)->mapear('Gaturro', '21', 'Macho');

    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $mezcla = Raza::where('especie_id', $gato->id)->where('nombre', 'Mezcla')->firstOrFail();

    expect($datos['especie_id'])->toBe($gato->id)
        ->and($datos['raza_id'])->toBe($mezcla->id)
        ->and($datos['edad_meses'])->toBe(21)
        ->and($datos['sexo'])->toBe('macho');
});

it('convierte la edad en años a meses y normaliza el sexo', function () {
    $datos = app(CatalogoBackfill::class)->mapear('Perro', '3 años', 'Hembra');

    expect($datos['edad_meses'])->toBe(36)
        ->and($datos['sexo'])->toBe('hembra');
});

it('manda una especie desconocida al catálogo Otro', function () {
    $datos = app(CatalogoBackfill::class)->mapear('Dragón', null, null);

    $otro = Especie::where('nombre', 'Otro')->firstOrFail();

    expect($datos['especie_id'])->toBe($otro->id)
        ->and($datos['edad_meses'])->toBeNull()
        ->and($datos['sexo'])->toBe('desconocido');
});
