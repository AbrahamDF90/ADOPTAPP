<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * HU-21 / HU-38: al revertir una adopción la publicación se recalcula desde
 * las solicitudes activas. Vuelve a `activa` (visible y con cupo) y las
 * solicitudes cerradas al aceptar no se reabren.
 */
it('permite al refugio revertir una adopción activa y la publicación vuelve a estar disponible', function () {
    Notification::fake();

    // Arrange
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $provincia = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $localidad = Localidad::firstOrCreate(['provincia_id' => $provincia->id, 'nombre' => 'Resistencia']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id, 'localidad_id' => $localidad->id]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'adoptada',
    ]);

    $adoptante = Adoptante::factory()->create();

    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'aceptada',
    ]);

    $adopcion = Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado_adopcion' => 'activa',
        'estado_mascota' => 'adoptada',
    ]);

    $otroAdoptante = Adoptante::factory()->create();
    $cerrada = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $otroAdoptante->id,
        'estado' => 'cerrada',
        'motivo_cierre' => 'Otra solicitud fue aceptada para esta publicación.',
    ]);

    // Act
    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.revertir', $solicitud));

    // Assert
    $response->assertRedirect(route('refugio.solicitudes.index'));

    expect($adopcion->fresh()->estado_adopcion)->toBe('cancelada');
    expect($adopcion->fresh()->motivo_cancelacion)->not->toBeNull();
    expect($publicacion->fresh()->estado)->toBe('activa');
    expect($solicitud->fresh()->estado)->toBe('pendiente');

    // Las solicitudes cerradas al aceptar no se reabren.
    $this->assertDatabaseHas('solicitudes', [
        'id' => $cerrada->id,
        'estado' => 'cerrada',
        'motivo_cierre' => 'Otra solicitud fue aceptada para esta publicación.',
    ]);

    // Vuelve a la galería y al detalle público.
    $this->get('/?localidad_id='.$localidad->id)
        ->assertOk()
        ->assertSee($publicacion->especieNombre());

    $this->get(route('publicaciones.show', $publicacion))
        ->assertOk();

    // Otro adoptante puede volver a solicitar: la publicación está activa.
    $nuevoUser = User::factory()->create(['role' => 'adoptante']);
    $nuevoAdoptante = Adoptante::factory()->create(['user_id' => $nuevoUser->id]);

    $this->actingAs($nuevoUser)
        ->post(route('solicitudes.store', $publicacion))
        ->assertRedirect(route('publicaciones.show', $publicacion));

    $this->assertDatabaseHas('solicitudes', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $nuevoAdoptante->id,
        'estado' => 'pendiente',
    ]);
});

it('no cambia el estado si otra adopción activa sigue vigente', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $provincia = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $localidad = Localidad::firstOrCreate(['provincia_id' => $provincia->id, 'nombre' => 'Resistencia']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id, 'localidad_id' => $localidad->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'adoptada',
    ]);

    $adoptante = Adoptante::factory()->create();
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'aceptada',
    ]);
    $adopcion = Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado_adopcion' => 'activa',
    ]);

    $otroAdoptante = Adoptante::factory()->create();
    Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $otroAdoptante->id,
        'estado_adopcion' => 'activa',
    ]);

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.revertir', $solicitud))
        ->assertRedirect(route('refugio.solicitudes.index'));

    expect($adopcion->fresh()->estado_adopcion)->toBe('cancelada');
    expect($publicacion->fresh()->estado)->toBe('adoptada');
});

it('no permite revertir una adopción de otro refugio', function () {
    // Arrange
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userRefugio->id]);

    $otroRefugio = Refugio::factory()->create();
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $otroRefugio->id,
        'estado' => 'adoptada',
    ]);

    $adoptante = Adoptante::factory()->create();

    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'aceptada',
    ]);

    $adopcion = Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado_adopcion' => 'activa',
    ]);

    // Act
    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.revertir', $solicitud));

    // Assert
    $response->assertForbidden();
    expect($adopcion->fresh()->estado_adopcion)->toBe('activa');
});

it('no permite revertir una solicitud sin adopción activa', function () {
    // Arrange
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $provincia = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $localidad = Localidad::firstOrCreate(['provincia_id' => $provincia->id, 'nombre' => 'Resistencia']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id, 'localidad_id' => $localidad->id]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'completa',
    ]);

    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);

    // Act (no hay adopción activa asociada)
    $response = $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.revertir', $solicitud));

    // Assert
    $response->assertRedirect(route('refugio.solicitudes.show', $solicitud));
    $response->assertSessionHas('error');
    expect($solicitud->fresh()->estado)->toBe('pendiente');
});
