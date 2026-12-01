<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('un refugio puede dar de baja su propia publicacion', function () {
    // 1. Arrange
    $user = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id]);

    // 2. Act
    $response = $this->actingAs($user)->delete(route('refugio.publicaciones.destroy', $publicacion), [
        'motivo_baja' => 'La mascota ya fue adoptada por otra vía.',
    ]);

    // 3. Assert
    $response->assertRedirect(route('refugio.dashboard'));

    // Verificamos que se guardó el motivo
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'baja',
        'motivo_baja' => 'La mascota ya fue adoptada por otra vía.',
    ]);

    // Verificamos que se aplicó el SoftDelete
    $this->assertSoftDeleted('publicaciones', ['id' => $publicacion->id]);
});

test('la baja de publicación cierra las solicitudes activas', function () {
    $user = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id]);

    $solicitudes = collect(['pendiente', 'pendiente', 'en_entrevista'])->map(function (string $estado) use ($publicacion) {
        return Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'adoptante_id' => Adoptante::factory()->create()->id,
            'estado' => $estado,
        ]);
    });

    $this->actingAs($user)->delete(route('refugio.publicaciones.destroy', $publicacion), [
        'motivo_baja' => 'La mascota ya fue adoptada por otra vía.',
    ])->assertRedirect(route('refugio.dashboard'));

    foreach ($solicitudes as $solicitud) {
        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'estado' => 'cerrada',
            'motivo_cierre' => 'Publicación dada de baja por el refugio.',
        ]);
    }

    $this->assertSoftDeleted('publicaciones', ['id' => $publicacion->id]);
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'baja',
        'motivo_baja' => 'La mascota ya fue adoptada por otra vía.',
    ]);
});

test('la baja no toca las solicitudes ya canceladas o cerradas', function () {
    $user = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id]);

    $cancelada = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado' => 'cancelada',
        'motivo_cierre' => 'Cancelada por el adoptante.',
    ]);
    $cerrada = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado' => 'cerrada',
        'motivo_cierre' => 'Otra solicitud fue aceptada para esta publicación.',
    ]);

    $this->actingAs($user)->delete(route('refugio.publicaciones.destroy', $publicacion), [
        'motivo_baja' => 'Baja por el refugio.',
    ]);

    $this->assertDatabaseHas('solicitudes', [
        'id' => $cancelada->id,
        'estado' => 'cancelada',
        'motivo_cierre' => 'Cancelada por el adoptante.',
    ]);
    $this->assertDatabaseHas('solicitudes', [
        'id' => $cerrada->id,
        'estado' => 'cerrada',
        'motivo_cierre' => 'Otra solicitud fue aceptada para esta publicación.',
    ]);
});

test('un refugio no puede dar de baja una publicación ajena', function () {
    $user = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $user->id]);

    $otroUser = User::factory()->create(['role' => 'refugio']);
    $otroRefugio = Refugio::factory()->create(['user_id' => $otroUser->id]);
    $publicacionAjena = Publicacion::factory()->create(['refugio_id' => $otroRefugio->id]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacionAjena->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($user)
        ->delete(route('refugio.publicaciones.destroy', $publicacionAjena), [
            'motivo_baja' => 'Intento ajeno.',
        ])
        ->assertForbidden();

    $this->assertNotSoftDeleted('publicaciones', ['id' => $publicacionAjena->id]);
    $this->assertDatabaseHas('solicitudes', ['id' => $solicitud->id, 'estado' => 'pendiente']);
});

test('el adoptante deja de ver la solicitud como pendiente', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id]);

    $userAdoptante = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);
    Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($userRefugio)->delete(route('refugio.publicaciones.destroy', $publicacion), [
        'motivo_baja' => 'Baja por el refugio.',
    ]);

    $this->actingAs($userAdoptante)
        ->get(route('adoptante.dashboard'))
        ->assertOk()
        ->assertDontSee('Pendiente');
});
