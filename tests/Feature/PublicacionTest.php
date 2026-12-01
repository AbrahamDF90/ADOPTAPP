<?php

use App\Models\Especie;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * HU-50: alta/edición de publicaciones con catálogo y edad validada.
 */
function datosPublicacion(Especie $especie, Raza $raza, array $override = []): array
{
    return array_merge([
        'especie_id' => $especie->id,
        'raza_id' => $raza->id,
        'sexo' => 'macho',
        'tamano' => 'mediano',
        'edad_unidad' => 'meses',
        'edad_valor' => 3,
        'foto' => UploadedFile::fake()->image('mascota.jpg', 640, 480),
    ], $override);
}

function refugioAutenticado(): array
{
    $user = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $user->id]);

    return [$user, $refugio];
}

it('crea una publicación con tipo, raza y edad en meses', function () {
    Storage::fake('public');
    [$user, $refugio] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $response = $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, ['edad_valor' => 3]),
    );

    $response->assertRedirect(route('refugio.dashboard'));
    $this->assertDatabaseHas('publicaciones', [
        'refugio_id' => $refugio->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'macho',
        'tamano' => 'mediano',
        'edad_meses' => 3,
        'estado' => 'activa',
    ]);
});

it('convierte la edad en años a meses', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $perro = Especie::where('nombre', 'Perro')->firstOrFail();
    $mezcla = Raza::where('especie_id', $perro->id)->where('nombre', 'Mezcla')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($perro, $mezcla, ['edad_unidad' => 'anios', 'edad_valor' => 2]),
    )->assertRedirect(route('refugio.dashboard'));

    $this->assertDatabaseHas('publicaciones', ['edad_meses' => 24]);
});

it('rechaza una raza que no pertenece a la especie elegida', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $perro = Especie::where('nombre', 'Perro')->firstOrFail();
    $carey = Raza::whereHas('especie', fn ($query) => $query->where('nombre', 'Gato'))
        ->where('nombre', 'Carey')
        ->firstOrFail();

    $response = $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($perro, $carey),
    );

    $response->assertSessionHasErrors('raza_id');
    $this->assertDatabaseCount('publicaciones', 0);
});

it('rechaza la edad en meses fuera del rango 1-11', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, ['edad_valor' => 12]),
    )->assertSessionHasErrors('edad_valor');
});

it('rechaza la edad en años fuera del rango 1-10', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, ['edad_unidad' => 'anios', 'edad_valor' => 11]),
    )->assertSessionHasErrors('edad_valor');
});

it('rechaza una edad no numérica', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, ['edad_valor' => 'tres']),
    )->assertSessionHasErrors('edad_valor');
});

it('rechaza una publicación sin tipo o sin raza', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();

    $this->actingAs($user)->post(route('refugio.publicaciones.store'), [
        'sexo' => 'macho',
        'tamano' => 'mediano',
        'edad_unidad' => 'meses',
        'edad_valor' => 3,
        'foto' => UploadedFile::fake()->image('mascota.jpg', 640, 480),
    ])->assertSessionHasErrors(['especie_id', 'raza_id']);
});

it('no ofrece razas desactivadas en el formulario de alta', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();
    $carey->update(['activo' => false]);

    $response = $this->actingAs($user)->get(route('refugio.publicaciones.create'));

    $response->assertOk();
    $response->assertDontSee('Carey');
});

it('la publicación existente conserva la raza aunque esté desactivada', function () {
    [$user, $refugio] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();
    $carey->update(['activo' => false]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
    ]);

    $this->get(route('publicaciones.show', $publicacion))
        ->assertOk()
        ->assertSee('Carey');
});

it('el refugio puede abrir el formulario de edición de su publicación', function () {
    [$user, $refugio] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'hembra',
        'edad_meses' => 24,
    ]);

    $this->actingAs($user)
        ->get(route('refugio.publicaciones.edit', $publicacion))
        ->assertOk()
        ->assertSee('Carey')
        ->assertSee('Años');
});

it('rechaza un archivo que no es una imagen', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ]),
    )->assertSessionHasErrors('foto');
});

it('rechaza un archivo con extensión de imagen pero contenido inválido', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => UploadedFile::fake()->create('malicioso.jpg', 100, 'image/jpeg'),
        ]),
    )->assertSessionHasErrors('foto');
});

it('rechaza más de una foto en el mismo campo', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => [
                UploadedFile::fake()->image('una.jpg'),
                UploadedFile::fake()->image('dos.jpg'),
            ],
        ]),
    )->assertSessionHasErrors('foto');
});

it('rechaza una foto demasiado chica', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => UploadedFile::fake()->image('chica.jpg', 100, 100),
        ]),
    )->assertSessionHasErrors('foto');
});

it('rechaza una foto de más de 10 MB', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => UploadedFile::fake()->image('grande.jpg', 640, 480)->size(11000),
        ]),
    )->assertSessionHasErrors('foto');
});

it('rechaza un tamaño de mascota inválido', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, ['tamano' => 'gigante']),
    )->assertSessionHasErrors('tamano');
});

it('rechaza una publicación sin tamaño', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();
    $datos = datosPublicacion($gato, $carey);
    unset($datos['tamano']);

    $this->actingAs($user)->post(route('refugio.publicaciones.store'), $datos)
        ->assertSessionHasErrors('tamano');
});

it('redimensiona la foto a 1600 px de lado mayor y la guarda como imagen', function () {
    Storage::fake('public');
    [$user] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($user)->post(
        route('refugio.publicaciones.store'),
        datosPublicacion($gato, $carey, [
            'foto' => UploadedFile::fake()->image('grande.jpg', 2000, 1500),
        ]),
    )->assertRedirect(route('refugio.dashboard'));

    $publicacion = Publicacion::latest('id')->firstOrFail();
    $ruta = Storage::disk('public')->path($publicacion->foto);

    Storage::disk('public')->assertExists($publicacion->foto);

    $info = getimagesize($ruta);

    expect($info[0])->toBe(1600)
        ->and($info[1])->toBe(1200)
        ->and(in_array($info['mime'], ['image/webp', 'image/jpeg'], true))->toBeTrue();
});

it('al cambiar la foto elimina la anterior del disco', function () {
    Storage::fake('public');
    [$user, $refugio] = refugioAutenticado();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    Storage::disk('public')->put('publicaciones/vieja.jpg', 'contenido anterior');

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'tamano' => 'mediano',
        'foto' => 'publicaciones/vieja.jpg',
    ]);

    $this->actingAs($user)->patch(route('refugio.publicaciones.update', $publicacion), [
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
        'sexo' => 'hembra',
        'tamano' => 'grande',
        'edad_unidad' => 'anios',
        'edad_valor' => 2,
        'foto' => UploadedFile::fake()->image('nueva.jpg', 800, 600),
    ])->assertRedirect(route('refugio.dashboard'));

    $publicacion->refresh();

    $this->assertStringStartsWith('publicaciones/', $publicacion->foto);
    Storage::disk('public')->assertExists($publicacion->foto);
    Storage::disk('public')->assertMissing('publicaciones/vieja.jpg');
});
