<?php

use App\Models\Especie;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('pide elegir la zona antes de mostrar publicaciones y filtra por ciudad', function () {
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

    // Primera carga: sin zona elegida, se pide buscar.
    $this->get('/')
        ->assertOk()
        ->assertSee('Buscá las mascotas de tu zona');

    // Ciudad de Chaco.
    $this->get('/?provincia_id='.$chaco->id.'&localidad_id='.$resistencia->id)
        ->assertOk()
        ->assertSee('Carey')
        ->assertDontSee('Mezcla');

    // Ciudad de Formosa.
    $this->get('/?provincia_id='.$formosa->id.'&localidad_id='.$formosaCiudad->id)
        ->assertOk()
        ->assertSee('Mezcla')
        ->assertDontSee('Carey');
});

it('filtra por especie y por sexo dentro de una ciudad', function () {
    $formosa = Provincia::firstOrCreate(['nombre' => 'Formosa']);
    $ciudad = Localidad::firstOrCreate(['provincia_id' => $formosa->id, 'nombre' => 'Formosa']);

    $gato = Especie::firstOrCreate(['nombre' => 'Gato'], ['activo' => true]);
    $perro = Especie::firstOrCreate(['nombre' => 'Perro'], ['activo' => true]);
    $carey = Raza::firstOrCreate(['especie_id' => $gato->id, 'nombre' => 'Carey'], ['activo' => true]);
    $mezcla = Raza::firstOrCreate(['especie_id' => $perro->id, 'nombre' => 'Mezcla'], ['activo' => true]);

    $refugio = Refugio::factory()->create(['localidad_id' => $ciudad->id]);

    Publicacion::factory()->create(['refugio_id' => $refugio->id, 'raza_id' => $carey->id, 'sexo' => 'hembra', 'estado' => 'activa']);
    Publicacion::factory()->create(['refugio_id' => $refugio->id, 'raza_id' => $mezcla->id, 'sexo' => 'macho', 'estado' => 'activa']);

    // Especie Gato.
    $this->get('/?localidad_id='.$ciudad->id.'&especie_id='.$gato->id)
        ->assertOk()
        ->assertSee('Carey')
        ->assertDontSee('Mezcla');

    // Sexo macho.
    $this->get('/?localidad_id='.$ciudad->id.'&sexo=macho')
        ->assertOk()
        ->assertSee('Mezcla')
        ->assertDontSee('Carey');
});
