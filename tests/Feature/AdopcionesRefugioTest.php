<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-47: panel de adopciones del refugio.
 *
 * @return array{0: User, 1: Refugio, 2: Publicacion, 3: User, 4: Adoptante, 5: Adopcion}
 */
function escenarioAdopcion(string $estadoAdopcion = 'activa', string $estadoMascota = 'adoptada'): array
{
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id]);

    $userAdoptante = User::factory()->create([
        'role' => 'adoptante',
        'name' => 'Adoptante '.fake()->unique()->word(),
    ]);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);
    $adopcion = Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado_adopcion' => $estadoAdopcion,
        'estado_mascota' => $estadoMascota,
        'fecha_adopcion' => now()->toDateString(),
    ]);

    return [$userRefugio, $refugio, $publicacion, $userAdoptante, $adoptante, $adopcion];
}

it('lista solo las adopciones del refugio', function () {
    [$userRefugio, , , , $adoptante] = escenarioAdopcion();
    [, , , , $adoptanteAjeno] = escenarioAdopcion();

    $response = $this->actingAs($userRefugio)->get(route('refugio.adopciones.index'));

    $response->assertOk()
        ->assertSee($adoptante->user->name)
        ->assertDontSee($adoptanteAjeno->user->name);
});

it('muestra el estado vacío sin adopciones', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userRefugio->id]);

    $this->actingAs($userRefugio)
        ->get(route('refugio.adopciones.index'))
        ->assertOk()
        ->assertSee('No hay adopciones registradas');
});

it('cambia el estado de la mascota en una adopción activa', function () {
    [$userRefugio, , , , , $adopcion] = escenarioAdopcion();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.adopciones.estado', $adopcion), [
            'estado_mascota' => 'fallecida',
        ])
        ->assertRedirect();

    expect($adopcion->fresh()->estado_mascota)->toBe('fallecida');
});

it('no cambia el estado de una adopción cancelada', function () {
    [$userRefugio, , , , , $adopcion] = escenarioAdopcion('cancelada');

    $this->actingAs($userRefugio)
        ->patch(route('refugio.adopciones.estado', $adopcion), [
            'estado_mascota' => 'fallecida',
        ])
        ->assertRedirect();

    expect($adopcion->fresh()->estado_mascota)->toBe('adoptada');
});

it('no permite cambiar una adopción de otro refugio', function () {
    [$userRefugio] = escenarioAdopcion();
    [, , , , , $adopcionAjena] = escenarioAdopcion();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.adopciones.estado', $adopcionAjena), [
            'estado_mascota' => 'fallecida',
        ])
        ->assertForbidden();
});

it('bloquea el panel a un adoptante', function () {
    [, , , $userAdoptante] = escenarioAdopcion();

    $this->actingAs($userAdoptante)
        ->get(route('refugio.adopciones.index'))
        ->assertForbidden();
});

it('no rompe si el adoptante fue dado de baja', function () {
    [$userRefugio, , , , $adoptante] = escenarioAdopcion();
    $adoptante->delete();

    $this->actingAs($userRefugio)
        ->get(route('refugio.adopciones.index'))
        ->assertOk()
        ->assertSee('Adoptante no disponible');
});
