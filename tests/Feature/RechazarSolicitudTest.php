<?php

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
 * HU-44: rechazo de solicitudes con motivo.
 *
 * @return array{0: User, 1: Refugio, 2: Publicacion, 3: User, 4: Adoptante, 5: Solicitud}
 */
function escenarioRechazo(int $otrasActivas = 0, string $estadoPublicacion = 'activa', string $estadoSolicitud = 'pendiente'): array
{
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => $estadoPublicacion,
    ]);

    $userAdoptante = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => $estadoSolicitud,
    ]);

    for ($i = 0; $i < $otrasActivas; $i++) {
        Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'adoptante_id' => Adoptante::factory()->create()->id,
            'estado' => 'pendiente',
        ]);
    }

    return [$userRefugio, $refugio, $publicacion, $userAdoptante, $adoptante, $solicitud];
}

it('rechaza una solicitud con motivo y notifica al adoptante', function () {
    Notification::fake();
    [$userRefugio, , , , , $solicitud] = escenarioRechazo();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitud), [
            'motivo_cierre' => 'No cumple los requisitos.',
        ])
        ->assertRedirect(route('refugio.solicitudes.index'));

    expect($solicitud->fresh()->estado)->toBe('rechazada');
    expect($solicitud->fresh()->motivo_cierre)->toBe('No cumple los requisitos.');

    Notification::assertSentTo(
        $solicitud->adoptante->user,
        SolicitudStatusNotification::class,
        fn ($notification) => $notification->estado === 'rechazada'
            && $notification->solicitudId === $solicitud->id,
    );
});

it('exige el motivo para rechazar', function () {
    [$userRefugio, , , , , $solicitud] = escenarioRechazo();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitud), [])
        ->assertSessionHasErrors('motivo_cierre');

    expect($solicitud->fresh()->estado)->toBe('pendiente');
});

it('libera cupo y vuelve la publicación a activa', function () {
    Notification::fake();
    [$userRefugio, , $publicacion, , , $solicitud] = escenarioRechazo(2, 'completa');

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitud), [
            'motivo_cierre' => 'No se presentó a la entrevista.',
        ])
        ->assertRedirect(route('refugio.solicitudes.index'));

    expect($solicitud->fresh()->estado)->toBe('rechazada');
    expect($publicacion->fresh()->estado)->toBe('activa');
});

it('no rechaza una solicitud ya resuelta', function () {
    foreach (['aceptada', 'cerrada'] as $estado) {
        [$userRefugio, , , , , $solicitud] = escenarioRechazo(0, 'activa', $estado);

        $this->actingAs($userRefugio)
            ->patch(route('refugio.solicitudes.rechazar', $solicitud), [
                'motivo_cierre' => 'Intento inválido.',
            ])
            ->assertStatus(422);

        expect($solicitud->fresh()->estado)->toBe($estado);
    }
});

it('no permite rechazar una solicitud de otro refugio', function () {
    [$userRefugio] = escenarioRechazo();
    [, , , , , $solicitudAjena] = escenarioRechazo();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitudAjena), [
            'motivo_cierre' => 'Intento ajeno.',
        ])
        ->assertForbidden();

    expect($solicitudAjena->fresh()->estado)->toBe('pendiente');
});

it('muestra el motivo del rechazo en el panel del adoptante', function () {
    Notification::fake();
    [$userRefugio, , , $userAdoptante, , $solicitud] = escenarioRechazo();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitud), [
            'motivo_cierre' => 'La entrevista no se concretó.',
        ]);

    $this->actingAs($userAdoptante)
        ->get(route('adoptante.dashboard'))
        ->assertOk()
        ->assertSee('La entrevista no se concretó.');
});

it('filtra las solicitudes rechazadas en el listado', function () {
    Notification::fake();
    [$userRefugio, , , , , $solicitud] = escenarioRechazo();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.rechazar', $solicitud), [
            'motivo_cierre' => 'Motivo para el filtro.',
        ]);

    $this->actingAs($userRefugio)
        ->get(route('refugio.solicitudes.index', ['estado' => 'rechazada']))
        ->assertOk()
        ->assertSee($solicitud->adoptante->alias ?? $solicitud->adoptante->user->name)
        ->assertSee('Rechazada');
});
