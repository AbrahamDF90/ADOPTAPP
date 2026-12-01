<?php

use App\Models\Especie;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('un refugio puede editar su propia publicacion', function () {
    Storage::fake('public');

    // Arrange: catálogo sembrado por la migración de HU-50
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();
    $refugio = Refugio::factory()->create();
    $user = $refugio->user;
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'macho',
        'tamano' => 'mediano',
        'edad_meses' => 3,
    ]);

    // Act: Intentamos editar
    $response = $this->actingAs($user)->patch(route('refugio.publicaciones.update', $publicacion), [
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'hembra',
        'tamano' => 'grande',
        'edad_unidad' => 'anios',
        'edad_valor' => 2,
        'foto' => UploadedFile::fake()->image('nueva_foto.jpg', 640, 480),
    ]);

    // Assert: Verificamos los cambios
    $response->assertRedirect(route('refugio.dashboard'));
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'hembra',
        'tamano' => 'grande',
        'edad_meses' => 24,
    ]);
});
