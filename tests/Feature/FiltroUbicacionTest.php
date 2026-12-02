<?php

use App\Models\Especie;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('filtra las publicaciones por provincia y por ciudad', function () {
    $chaco = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $formosa = Provincia::firstOrCreate(['nombre' => 'Formosa']);
    $resistencia = Localidad::firstOrCreate(['provincia_id' => $chaco->id, 'nombre' => 'Resistencia']);
    $formosaCiudad = Localidad::firstOrCreate(['provincia_id' => $formosa->id, 'nombre' => 'Formosa']);

    $gato = Especie::firstOrCreate(['nombre' => 'Gato'], ['activo' => true]);
    $perro = Especie::firstOrCreate(['nombre' => 'Perro'], ['activo' => true]);
    $carey = Raza::firstOrCreate(['especie_id' => $gato->id, 'nombre' => 'Carey'], ['activo' => true]);
    $mezcla = Raza::firstOrCreate(['especie_id' => $perro->id, 'nombre' => 'Mezcla'], ['activo' => true]);

    $refugioChaco = Refugio::factory()->create(['localidad_id' => $resistencia->id]);
    $refugioFormosa = Refugio::factory()->create(['localidad_id' => $formosaCiudad->id]);

    Publicacion::factory()->create(['refugio_id' => $refugioChaco->id, 'raza_id' => $carey->id, 'estado' => 'activa']);
    Publicacion::factory()->create(['refugio_id' => $refugioFormosa->id, 'raza_id' => $mezcla->id, 'estado' => 'activa']);

    $this->get('/?provincia_id='.$chaco->id)
        ->assertOk()
        ->assertSee('Carey')
        ->assertDontSee('Mezcla');

    $this->get('/?localidad_id='.$formosaCiudad->id)
        ->assertOk()
        ->assertSee('Mezcla')
        ->assertDontSee('Carey');
});
