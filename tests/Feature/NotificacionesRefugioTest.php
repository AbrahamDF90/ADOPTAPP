<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\NuevaSolicitudRecibida;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-42: bandeja de notificaciones del refugio.
 *
 * @return array{0: User, 1: Refugio, 2: Publicacion, 3: User, 4: Adoptante}
 */
function escenarioRefugio(): array
{
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'activa',
    ]);

    $userAdoptante = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $userAdoptante->id]);

    return [$userRefugio, $refugio, $publicacion, $userAdoptante, $adoptante];
}

it('muestra la notificación real de una nueva solicitud', function () {
    [$userRefugio, , $publicacion, $userAdoptante] = escenarioRefugio();

    $this->actingAs($userAdoptante)
        ->post(route('solicitudes.store', $publicacion))
        ->assertSessionHas('success');

    $this->actingAs($userRefugio)
        ->get(route('refugio.notificaciones.index'))
        ->assertOk()
        ->assertSee($userAdoptante->name)
        ->assertSee($publicacion->especieNombre());

    expect($userRefugio->unreadNotifications()->count())->toBe(1);
});

it('muestra ambas notificaciones y el contador de no leídas', function () {
    [$userRefugio, , $publicacion, , $adoptante] = escenarioRefugio();

    foreach (range(1, 2) as $i) {
        $solicitud = Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'adoptante_id' => Adoptante::factory()->create()->id,
            'estado' => 'pendiente',
        ]);
        $userRefugio->notify(new NuevaSolicitudRecibida($solicitud));
    }

    $this->actingAs($userRefugio)
        ->get(route('refugio.notificaciones.index'))
        ->assertOk()
        ->assertSee('No leídas:')
        ->assertSee('2');

    expect($userRefugio->unreadNotifications()->count())->toBe(2);
});

it('marca como leída una notificación propia', function () {
    [$userRefugio, , $publicacion] = escenarioRefugio();
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);
    $userRefugio->notify(new NuevaSolicitudRecibida($solicitud));

    $notificacion = $userRefugio->notifications()->first();

    $this->actingAs($userRefugio)
        ->patch(route('refugio.notificaciones.leer', $notificacion->id))
        ->assertRedirect();

    expect($notificacion->fresh()->read_at)->not->toBeNull();
    expect($userRefugio->unreadNotifications()->count())->toBe(0);
});

it('no puede marcar la notificación de otro refugio', function () {
    [$userA] = escenarioRefugio();
    [, , $publicacionB] = escenarioRefugio();
    $userB = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userB->id]);

    $solicitudB = Solicitud::factory()->create([
        'publicacion_id' => $publicacionB->id,
        'estado' => 'pendiente',
    ]);
    $userB->notify(new NuevaSolicitudRecibida($solicitudB));
    $notificacionB = $userB->notifications()->first();

    $this->actingAs($userA)
        ->patch(route('refugio.notificaciones.leer', $notificacionB->id))
        ->assertNotFound();

    expect($notificacionB->fresh()->read_at)->toBeNull();
});

it('bloquea la bandeja a un adoptante', function () {
    [, , , $userAdoptante] = escenarioRefugio();

    $this->actingAs($userAdoptante)
        ->get(route('refugio.notificaciones.index'))
        ->assertForbidden();
});

it('pagina las notificaciones de a 10', function () {
    [$userRefugio, , $publicacion] = escenarioRefugio();

    foreach (range(1, 11) as $i) {
        $solicitud = Solicitud::factory()->create([
            'publicacion_id' => $publicacion->id,
            'adoptante_id' => Adoptante::factory()->create()->id,
            'estado' => 'pendiente',
        ]);
        $userRefugio->notify(new NuevaSolicitudRecibida($solicitud));
    }

    $this->actingAs($userRefugio)
        ->get(route('refugio.notificaciones.index'))
        ->assertOk()
        ->assertViewHas('notificaciones', fn ($paginador) => $paginador->count() === 10)
        ->assertViewHas('noLeidas', 11);

    $this->actingAs($userRefugio)
        ->get(route('refugio.notificaciones.index', ['page' => 2]))
        ->assertOk()
        ->assertViewHas('notificaciones', fn ($paginador) => $paginador->count() === 1);
});

it('muestra la campana en el panel del refugio', function () {
    [$userRefugio, , $publicacion] = escenarioRefugio();
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'estado' => 'pendiente',
    ]);
    $userRefugio->notify(new NuevaSolicitudRecibida($solicitud));

    $this->actingAs($userRefugio)
        ->get(route('refugio.dashboard'))
        ->assertOk()
        ->assertSee('Notificaciones');
});
