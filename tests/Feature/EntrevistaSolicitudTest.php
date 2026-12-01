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
 * HU-45: agendar/reprogramar entrevista con fecha.
 *
 * @return array{0: User, 1: Refugio, 2: Publicacion, 3: User, 4: Adoptante, 5: Solicitud}
 */
function escenarioEntrevista(string $estado = 'pendiente'): array
{
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'activa',
    ]);

    $userAdoptante = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => $estado,
    ]);

    return [$userRefugio, $refugio, $publicacion, $userAdoptante, $adoptante, $solicitud];
}

it('agenda una entrevista desde pendiente y notifica al adoptante', function () {
    Notification::fake();
    [$userRefugio, , $publicacion, , , $solicitud] = escenarioEntrevista();
    $fecha = now()->addDay()->format('Y-m-d H:i');

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
            'fecha_entrevista' => $fecha,
        ])
        ->assertRedirect(route('refugio.solicitudes.show', $solicitud));

    $solicitud->refresh();

    expect($solicitud->estado)->toBe('en_entrevista');
    expect($solicitud->fecha_entrevista?->format('Y-m-d H:i'))->toBe($fecha);
    expect($publicacion->fresh()->estado)->toBe('activa');

    Notification::assertSentTo(
        $solicitud->adoptante->user,
        SolicitudStatusNotification::class,
        fn ($notification) => $notification->estado === 'en_entrevista'
            && $notification->solicitudId === $solicitud->id,
    );
});

it('reprograma una entrevista existente', function () {
    Notification::fake();
    [$userRefugio, , , , , $solicitud] = escenarioEntrevista('en_entrevista');
    $solicitud->update(['fecha_entrevista' => now()->addDays(2)]);
    $nueva = now()->addDays(3)->format('Y-m-d H:i');

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
            'fecha_entrevista' => $nueva,
        ])
        ->assertRedirect(route('refugio.solicitudes.show', $solicitud));

    expect($solicitud->fresh()->estado)->toBe('en_entrevista');
    expect($solicitud->fresh()->fecha_entrevista?->format('Y-m-d H:i'))->toBe($nueva);
});

it('rechaza una fecha pasada o vacía', function () {
    [$userRefugio, , , , , $solicitud] = escenarioEntrevista();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
            'fecha_entrevista' => now()->subDay()->format('Y-m-d H:i'),
        ])
        ->assertSessionHasErrors('fecha_entrevista');

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [])
        ->assertSessionHasErrors('fecha_entrevista');

    expect($solicitud->fresh()->estado)->toBe('pendiente');
});

it('no agenda una solicitud ya resuelta', function () {
    foreach (['aceptada', 'cancelada'] as $estado) {
        [$userRefugio, , , , , $solicitud] = escenarioEntrevista($estado);

        $this->actingAs($userRefugio)
            ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
                'fecha_entrevista' => now()->addDay()->format('Y-m-d H:i'),
            ])
            ->assertStatus(422);

        expect($solicitud->fresh()->estado)->toBe($estado);
    }
});

it('no permite agendar una solicitud de otro refugio', function () {
    [$userRefugio] = escenarioEntrevista();
    [, , , , , $solicitudAjena] = escenarioEntrevista();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitudAjena), [
            'fecha_entrevista' => now()->addDay()->format('Y-m-d H:i'),
        ])
        ->assertForbidden();

    expect($solicitudAjena->fresh()->estado)->toBe('pendiente');
});

it('muestra la fecha de la entrevista en el panel del adoptante', function () {
    Notification::fake();
    [$userRefugio, , , $userAdoptante, , $solicitud] = escenarioEntrevista();
    $fecha = now()->addDay();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
            'fecha_entrevista' => $fecha->format('Y-m-d H:i'),
        ]);

    $this->actingAs($userAdoptante)
        ->get(route('adoptante.dashboard'))
        ->assertOk()
        ->assertSee($fecha->format('d/m/Y H:i'));
});

it('no cambia el estado de la publicación al agendar', function () {
    Notification::fake();
    [$userRefugio, , $publicacion, , , $solicitud] = escenarioEntrevista();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.solicitudes.entrevista', $solicitud), [
            'fecha_entrevista' => now()->addDay()->format('Y-m-d H:i'),
        ]);

    expect($publicacion->fresh()->estado)->toBe('activa');
});
