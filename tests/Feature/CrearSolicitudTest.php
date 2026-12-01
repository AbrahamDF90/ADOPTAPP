<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\NuevaSolicitudRecibida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * HU-39: el cupo de 3 se cuenta dentro de una transacción con la publicación
 * bloqueada. La concurrencia real no se puede simular en SQLite; el test del
 * nivel de transacción demuestra que el conteo/creación corren adentro.
 *
 * @return array{0: User, 1: Publicacion, 2: User, 3: Adoptante}
 */
function escenarioSolicitud(int $activas = 0, string $estado = 'activa'): array
{
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => $estado,
    ]);

    $userAdoptante = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);

    for ($i = 0; $i < $activas; $i++) {
        Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'adoptante_id' => Adoptante::factory()->create()->id,
            'estado' => 'pendiente',
        ]);
    }

    return [$userRefugio, $publicacion, $userAdoptante, $adoptante];
}

it('crea la tercera solicitud y marca la publicación completa', function () {
    [, $publicacion, $userAdoptante] = escenarioSolicitud(2);

    $response = $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion));

    $response->assertRedirect(route('publicaciones.show', $publicacion));
    $response->assertSessionHas('success');
    $this->assertDatabaseCount('solicitudes', 3);
    expect($publicacion->fresh()->estado)->toBe('completa');
});

it('rechaza la cuarta solicitud sin crear nada', function () {
    [, $publicacion, $userAdoptante] = escenarioSolicitud(3, 'completa');

    $response = $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion));

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('solicitudes', 3);
    expect($publicacion->fresh()->estado)->toBe('completa');
});

it('rechaza solicitar una publicación que no está activa', function () {
    foreach (['completa', 'adoptada', 'baja'] as $estado) {
        [, $publicacion, $userAdoptante] = escenarioSolicitud(0, $estado);

        $this->actingAs($userAdoptante)
            ->post(route('solicitudes.store', $publicacion))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('solicitudes', 0);
    }
});

it('rechaza el duplicado del mismo adoptante', function () {
    [, $publicacion, $userAdoptante, $adoptante] = escenarioSolicitud(0);

    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('error');

    $this->assertDatabaseCount('solicitudes', 1);
});

it('notifica al refugio solo cuando la solicitud se crea', function () {
    Notification::fake();
    [$userRefugio, $publicacion, $userAdoptante] = escenarioSolicitud(0);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('success');

    Notification::assertSentTo($userRefugio, NuevaSolicitudRecibida::class);
    Notification::assertCount(1);
});

it('no notifica cuando la solicitud se rechaza', function () {
    Notification::fake();
    [, $publicacion, $userAdoptante] = escenarioSolicitud(3, 'completa');

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('error');

    Notification::assertNothingSent();
});

it('no cambia la publicación si la creación falla', function () {
    [, $publicacion, $userAdoptante] = escenarioSolicitud(2);

    Solicitud::creating(function () {
        throw new RuntimeException('fallo al crear');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion)))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('solicitudes', 2);
    expect($publicacion->fresh()->estado)->toBe('activa');

    Solicitud::flushEventListeners();
});

it('cuenta el cupo dentro de la transacción', function () {
    $nivel = null;
    $publicacion = null;

    Solicitud::creating(function () use (&$nivel) {
        $nivel = DB::transactionLevel();
    });

    [, $publicacion, $userAdoptante] = escenarioSolicitud(0);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('success');

    expect($nivel)->toBeGreaterThan(0);

    Solicitud::flushEventListeners();
});

it('permite volver a solicitar después de cancelar', function () {
    Notification::fake();
    [, $publicacion, $userAdoptante, $adoptante] = escenarioSolicitud(0);

    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'cancelada',
    ]);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertRedirect(route('publicaciones.show', $publicacion));

    $this->assertDatabaseCount('solicitudes', 2);
    $this->assertDatabaseHas('solicitudes', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);
    $this->assertDatabaseHas('solicitudes', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'cancelada',
    ]);
});

it('permite volver a solicitar después de un rechazo', function () {
    Notification::fake();
    [, $publicacion, $userAdoptante, $adoptante] = escenarioSolicitud(0);

    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'rechazada',
        'motivo_cierre' => 'No cumple los requisitos.',
    ]);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertRedirect(route('publicaciones.show', $publicacion));

    $this->assertDatabaseCount('solicitudes', 2);
    $this->assertDatabaseHas('solicitudes', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);
});

it('sigue rechazando si ya hay una solicitud activa', function () {
    [, $publicacion, $userAdoptante, $adoptante] = escenarioSolicitud(0);

    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('error');

    $this->assertDatabaseCount('solicitudes', 1);
});

it('rechaza por cupo aunque la anterior esté cancelada', function () {
    [, $publicacion, $userAdoptante, $adoptante] = escenarioSolicitud(3, 'completa');

    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'cancelada',
    ]);

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('error');

    $this->assertDatabaseCount('solicitudes', 4);
});
