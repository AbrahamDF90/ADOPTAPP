<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-51: una cuenta dada de baja puede reactivarse desde el login y conserva
 * su historial. Las solicitudes que se cancelaron no se resucitan.
 */
function adoptanteDadoDeBaja(): array
{
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    $adoptante = Adoptante::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create();
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);
    $adopcion = Adopcion::factory()->create(['adoptante_id' => $adoptante->id]);

    test()->actingAs($user)->delete(route('adoptante.perfil.destroy'));
    test()->assertGuest();

    return [$user, $adoptante, $solicitud, $adopcion];
}

it('reactiva una cuenta de adoptante y conserva el historial', function () {
    [$user, $adoptante, $solicitud, $adopcion] = adoptanteDadoDeBaja();

    $response = $this->post(route('reactivar-cuenta.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('adoptante.dashboard'));
    $this->assertAuthenticatedAs($user->fresh());
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    $this->assertNotSoftDeleted('adoptantes', ['id' => $adoptante->id]);
    $this->assertDatabaseHas('solicitudes', [
        'id' => $solicitud->id,
        'estado' => 'cancelada',
    ]);
    $this->assertDatabaseHas('adopciones', ['id' => $adopcion->id]);
});

it('no reactiva con contraseña incorrecta', function () {
    [$user] = adoptanteDadoDeBaja();

    $response = $this->post(route('reactivar-cuenta.store'), [
        'email' => $user->email,
        'password' => 'incorrecta',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertSoftDeleted('users', ['id' => $user->id]);
});

it('no reactiva una cuenta que no está dada de baja', function () {
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    Adoptante::factory()->create(['user_id' => $user->id]);

    $response = $this->post(route('reactivar-cuenta.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

it('muestra la pantalla y el link de reactivación', function () {
    $this->get(route('reactivar-cuenta.create'))
        ->assertOk()
        ->assertSee('Reactivar mi cuenta');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Reactivala');
});
