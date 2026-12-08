<?php

use App\Models\Especie;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('preserva el filtro en los enlaces de paginación', function () {
    $formosa = Provincia::firstOrCreate(['nombre' => 'Formosa']);
    $localidad = Localidad::firstOrCreate(['provincia_id' => $formosa->id, 'nombre' => 'Formosa']);
    $gato = Especie::firstOrCreate(['nombre' => 'Gato'], ['activo' => true]);
    $carey = Raza::firstOrCreate(['especie_id' => $gato->id, 'nombre' => 'Carey'], ['activo' => true]);
    $refugio = Refugio::factory()->create(['localidad_id' => $localidad->id]);

    Publicacion::factory()->count(13)->create(['refugio_id' => $refugio->id, 'raza_id' => $carey->id, 'estado' => 'activa']);

    $this->get('/?especie_id='.$gato->id)
        ->assertOk()
        ->assertSee('especie_id='.$gato->id)
        ->assertSee('page=2');
});
