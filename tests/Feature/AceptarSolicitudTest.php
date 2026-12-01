<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * HU-20: El refugio acepta una solicitud y el sistema cierra las demás,
 * cambia el estado de la publicación y crea el registro de adopción.
 *
 * Patrón testeado: Transaction Script (atomicidad de 3 tablas).
 */
it('permite al refugio aceptar una solicitud y cierra las demás', function () {
    Notification::fake();

    // Arrange
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);

    $solicitudAceptar = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    $otraSolicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    // Act
    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitudAceptar));

    // Assert
    $response->assertRedirect(route('refugio.solicitudes.index'));

    expect($solicitudAceptar->fresh()->estado)->toBe('aceptada');
    expect($otraSolicitud->fresh()->estado)->toBe('cerrada');
    expect($publicacion->fresh()->estado)->toBe('adoptada');

    $this->assertDatabaseHas('adopciones', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $solicitudAceptar->adoptante_id,
        'estado_adopcion' => 'activa',
        'estado_mascota' => 'adoptada',
    ]);

    Notification::assertSentTo(
        $solicitudAceptar->adoptante->user,
        SolicitudStatusNotification::class,
        fn ($notification) => $notification->estado === 'aceptada'
            && $notification->solicitudId === $solicitudAceptar->id,
    );
    Notification::assertCount(1);
});

it('no permite aceptar una solicitud de otro refugio', function () {
    // Arrange
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userRefugio->id]);

    $otroRefugio = Refugio::factory()->create();
    $publicacion = Publicacion::factory()->create(['refugio_id' => $otroRefugio->id]);
    $solicitud = Solicitud::factory()->create(['publicacion_id' => $publicacion->id]);

    // Act
    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud));

    // Assert
    $response->assertForbidden();
    expect($solicitud->fresh()->estado)->not->toBe('aceptada');
});

it('no crea una segunda adopción ni duplica la notificación si se acepta dos veces', function () {
    Notification::fake();

    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud))
        ->assertRedirect(route('refugio.solicitudes.index'));

    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud));

    $response->assertRedirect(route('refugio.solicitudes.show', $solicitud));
    $response->assertSessionHas('error');
    expect($solicitud->fresh()->estado)->toBe('aceptada');
    expect($publicacion->fresh()->estado)->toBe('adoptada');
    $this->assertDatabaseCount('adopciones', 1);
    Notification::assertCount(1);
});

it('no acepta otra solicitud si la publicación ya tiene una adopción activa', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'adoptada',
    ]);

    Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado_adopcion' => 'activa',
    ]);

    $otra = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $otra));

    $response->assertRedirect(route('refugio.solicitudes.show', $otra));
    $response->assertSessionHas('error');
    $this->assertDatabaseCount('adopciones', 1);
    expect($otra->fresh()->estado)->toBe('pendiente');
});

it('rechaza aceptar una solicitud cancelada o cerrada', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'activa',
    ]);

    foreach (['cancelada', 'cerrada'] as $estado) {
        $solicitud = Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'estado' => $estado,
        ]);

        $response = $this->actingAs($userRefugio)
            ->patch(route('refugio.solicitudes.aceptar', $solicitud));

        $response->assertRedirect(route('refugio.solicitudes.show', $solicitud));
        $response->assertSessionHas('error');
        expect($solicitud->fresh()->estado)->toBe($estado);
    }

    $this->assertDatabaseCount('adopciones', 0);
});

it('no notifica si la transacción de aceptar falla', function () {
    Notification::fake();

    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    Adopcion::creating(function () {
        throw new RuntimeException('fallo al crear la adopción');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud)))
        ->toThrow(RuntimeException::class);

    Notification::assertNothingSent();
    $this->assertDatabaseCount('adopciones', 0);

    Adopcion::flushEventListeners();
});

it('no notifica si el adoptante fue dado de baja', function () {
    Notification::fake();

    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    $solicitud->adoptante->delete();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud))
        ->assertRedirect(route('refugio.solicitudes.index'));

    Notification::assertNothingSent();
    $this->assertDatabaseCount('adopciones', 1);
});

it('muestra la notificación en la bandeja del adoptante', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.aceptar', $solicitud));

    $this->actingAs($solicitud->adoptante->user)
        ->get(route('adoptante.notificaciones.index'))
        ->assertOk()
        ->assertSee('¡Tu solicitud fue aceptada!');
});
