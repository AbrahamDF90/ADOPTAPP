<?php

use App\Models\Especie;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('muestra por defecto las publicaciones de Formosa y filtra por especie y sexo', function () {
    $formosaProv = Provincia::firstOrCreate(['nombre' => 'Formosa']);
    $formosaCiudad = Localidad::firstOrCreate(['provincia_id' => $formosaProv->id, 'nombre' => 'Formosa']);
    $chaco = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $resistencia = Localidad::firstOrCreate(['provincia_id' => $chaco->id, 'nombre' => 'Resistencia']);

    $gato = Especie::firstOrCreate(['nombre' => 'Gato'], ['activo' => true]);
    $perro = Especie::firstOrCreate(['nombre' => 'Perro'], ['activo' => true]);
    $carey = Raza::firstOrCreate(['especie_id' => $gato->id, 'nombre' => 'Carey'], ['activo' => true]);
    $mezcla = Raza::firstOrCreate(['especie_id' => $perro->id, 'nombre' => 'Mezcla'], ['activo' => true]);
    $ovejero = Raza::firstOrCreate(['especie_id' => $perro->id, 'nombre' => 'Ovejero'], ['activo' => true]);

    $refugioFormosa = Refugio::factory()->create(['localidad_id' => $formosaCiudad->id]);
    $refugioChaco = Refugio::factory()->create(['localidad_id' => $resistencia->id]);

    // Formosa: gato hembra + perro macho.
    Publicacion::factory()->create(['refugio_id' => $refugioFormosa->id, 'raza_id' => $carey->id, 'sexo' => 'hembra', 'estado' => 'activa']);
    Publicacion::factory()->create(['refugio_id' => $refugioFormosa->id, 'raza_id' => $mezcla->id, 'sexo' => 'macho', 'estado' => 'activa']);
    // Chaco: no debe aparecer por defecto.
    Publicacion::factory()->create(['refugio_id' => $refugioChaco->id, 'raza_id' => $ovejero->id, 'sexo' => 'macho', 'estado' => 'activa']);

    // Por defecto: solo Formosa.
    $this->get('/')
        ->assertOk()
        ->assertSee('Carey')
        ->assertSee('Mezcla')
        ->assertDontSee('Ovejero');

    // Filtro por especie.
    $this->get('/?especie_id='.$gato->id)
        ->assertOk()
        ->assertSee('Carey')
        ->assertDontSee('Mezcla')
        ->assertDontSee('Ovejero');

    // Filtro por sexo (dentro de Formosa).
    $this->get('/?sexo=macho')
        ->assertOk()
        ->assertSee('Mezcla')
        ->assertDontSee('Carey')
        ->assertDontSee('Ovejero');
});
