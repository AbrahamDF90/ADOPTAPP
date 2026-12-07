<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('muestra el historial de adopciones en la ficha del adoptante', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id]);
    $adoptante = Adoptante::factory()->create();
    $publicacion = Publicacion::factory()->create(['refugio_id' => $refugio->id, 'estado' => 'activa']);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);

    Adopcion::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado_adopcion' => 'activa',
        'estado_mascota' => 'fallecida',
        'fecha_adopcion' => now()->toDateString(),
    ]);

    $this->actingAs($userRefugio)
        ->get(route('refugio.solicitudes.show', $solicitud))
        ->assertOk()
        ->assertSee('Historial de adopciones')
        ->assertSee('Fallecida');
});
