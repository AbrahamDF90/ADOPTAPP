<?php

use App\Models\Adoptante;
use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-35: el panel admin de publicaciones deja de dar 500, permite dar de baja
 * y restaurar, y la restauración recomputa el estado.
 */
it('muestra el listado de publicaciones al admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $activa = Publicacion::factory()->create(['estado' => 'activa']);
    $baja = Publicacion::factory()->create([
        'estado' => 'baja',
        'motivo_baja' => 'Baja administrativa',
    ]);
    $baja->delete();

    $response = $this->actingAs($admin)->get(route('admin.publicaciones.index'));

    $response->assertOk();
    $response->assertSee((string) $activa->id);
    $response->assertSee((string) $baja->id);
    $response->assertSee('Dada de baja');
});

it('bloquea el panel de publicaciones a refugios y adoptantes', function () {
    $refugio = User::factory()->create(['role' => 'refugio']);
    $adoptante = User::factory()->create(['role' => 'adoptante']);

    $this->actingAs($refugio)->get(route('admin.publicaciones.index'))->assertForbidden();
    $this->actingAs($adoptante)->get(route('admin.publicaciones.index'))->assertForbidden();
});

it('da de baja una publicación con motivo, cierra solicitudes y soft delete', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $publicacion = Publicacion::factory()->create(['estado' => 'activa']);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado' => 'pendiente',
    ]);

    $response = $this->actingAs($admin)
        ->delete(route('admin.publicaciones.destroy', $publicacion));

    $response->assertRedirect();
    $this->assertSoftDeleted('publicaciones', ['id' => $publicacion->id]);
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'baja',
        'motivo_baja' => 'Baja administrativa',
    ]);
    $this->assertDatabaseHas('solicitudes', [
        'id' => $solicitud->id,
        'estado' => 'cerrada',
        'motivo_cierre' => 'Publicación dada de baja por el administrador.',
    ]);
});

it('restaura una publicación en baja y la deja activa', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $publicacion = Publicacion::factory()->create([
        'estado' => 'baja',
        'motivo_baja' => 'Baja administrativa',
    ]);
    $publicacion->delete();

    $response = $this->actingAs($admin)
        ->post(route('admin.publicaciones.restore', $publicacion->id));

    $response->assertRedirect();
    $this->assertNotSoftDeleted('publicaciones', ['id' => $publicacion->id]);
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'activa',
        'motivo_baja' => null,
    ]);
});

it('al restaurar una publicación adoptada conserva el estado adoptada', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $publicacion = Publicacion::factory()->create(['estado' => 'adoptada']);
    $publicacion->delete();

    $this->actingAs($admin)
        ->post(route('admin.publicaciones.restore', $publicacion->id))
        ->assertRedirect();

    $this->assertNotSoftDeleted('publicaciones', ['id' => $publicacion->id]);
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'adoptada',
    ]);
});

it('la publicación restaurada vuelve a la galería pública', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $provincia = Provincia::firstOrCreate(['nombre' => 'Chaco']);
    $localidad = Localidad::firstOrCreate(['provincia_id' => $provincia->id, 'nombre' => 'Resistencia']);
    $refugio = Refugio::factory()->create(['localidad_id' => $localidad->id]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'baja',
        'motivo_baja' => 'Baja administrativa',
    ]);
    $publicacion->delete();

    $this->actingAs($admin)
        ->post(route('admin.publicaciones.restore', $publicacion->id))
        ->assertRedirect();

    $this->get('/?localidad_id='.$localidad->id)
        ->assertOk()
        ->assertSee($publicacion->especieNombre());
});
