<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\User;
use App\Services\BajaAdoptanteService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-51: el admin ve las cuentas dadas de baja con sus adopciones y puede
 * reactivarlas sin perder el historial.
 */
function adoptanteDadoDeBajaConAdopcion(): array
{
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    $adoptante = Adoptante::factory()->create([
        'user_id' => $user->id,
        'alias' => 'Juan Perez',
    ]);
    $publicacion = Publicacion::factory()->create();
    $adopcion = Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
    ]);

    app(BajaAdoptanteService::class)->darDeBaja($user);

    return [$user, $adoptante, $publicacion, $adopcion];
}

it('el admin ve los adoptantes dados de baja y sus adopciones', function () {
    [$user, $adoptante, $publicacion] = adoptanteDadoDeBajaConAdopcion();
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get(route('admin.adoptantes.baja'));

    $response->assertOk();
    $response->assertSee('Juan Perez');
    $response->assertSee($publicacion->especieNombre());
});

it('bloquea el historial de bajas a refugios y adoptantes', function () {
    $refugio = User::factory()->create(['role' => 'refugio']);
    $adoptante = User::factory()->create(['role' => 'adoptante']);

    $this->actingAs($refugio)->get(route('admin.adoptantes.baja'))->assertForbidden();
    $this->actingAs($adoptante)->get(route('admin.adoptantes.baja'))->assertForbidden();
});

it('el admin reactiva una cuenta y el historial queda intacto', function () {
    [$user, $adoptante, , $adopcion] = adoptanteDadoDeBajaConAdopcion();
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->post(route('admin.adoptantes.reactivar', $adoptante->id));

    $response->assertRedirect();
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    $this->assertNotSoftDeleted('adoptantes', ['id' => $adoptante->id]);
    $this->assertDatabaseHas('adopciones', ['id' => $adopcion->id]);

    $this->actingAs($admin)
        ->get(route('admin.adoptantes.baja'))
        ->assertOk()
        ->assertDontSee('Juan Perez');
});

it('muestra el acceso a dados de baja desde el listado de adoptantes', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.adoptantes.index'))
        ->assertOk()
        ->assertSee('Ver dados de baja');
});
