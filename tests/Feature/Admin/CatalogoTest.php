<?php

use App\Models\Especie;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * HU-50: catálogos administrados solo por el admin.
 */
it('un admin crea una especie', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->post(route('admin.especies.store'), [
        'nombre' => 'Loro',
    ]);

    $response->assertRedirect(route('admin.especies.index'));
    $this->assertDatabaseHas('especies', ['nombre' => 'Loro', 'activo' => true]);
});

it('no permite repetir el nombre de una especie', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->post(route('admin.especies.store'), [
        'nombre' => 'Gato',
    ]);

    $response->assertSessionHasErrors('nombre');
});

it('un admin crea una raza dentro de una especie', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();

    $response = $this->actingAs($admin)->post(route('admin.razas.store'), [
        'especie_id' => $gato->id,
        'nombre' => 'Bengalí',
    ]);

    $response->assertRedirect(route('admin.razas.index'));
    $this->assertDatabaseHas('razas', [
        'especie_id' => $gato->id,
        'nombre' => 'Bengalí',
        'activo' => true,
    ]);
});

it('no permite repetir una raza dentro de la misma especie pero sí en otra', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $perro = Especie::where('nombre', 'Perro')->firstOrFail();

    // "Carey" ya existe en Gato (seeder de la migración).
    $this->actingAs($admin)
        ->post(route('admin.razas.store'), ['especie_id' => $gato->id, 'nombre' => 'Carey'])
        ->assertSessionHasErrors('nombre');

    // El mismo nombre en otra especie está permitido.
    $this->actingAs($admin)
        ->post(route('admin.razas.store'), ['especie_id' => $perro->id, 'nombre' => 'Carey'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('razas', ['especie_id' => $perro->id, 'nombre' => 'Carey']);
});

it('un admin desactiva una raza', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $response = $this->actingAs($admin)->patch(route('admin.razas.toggle', $carey));

    $response->assertRedirect();
    $this->assertDatabaseHas('razas', ['id' => $carey->id, 'activo' => false]);
});

it('un admin no puede cambiar de especie una raza que está en uso', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $perro = Especie::where('nombre', 'Perro')->firstOrFail();
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    Publicacion::factory()->create([
        'refugio_id' => Refugio::factory(),
        'especie_id' => $gato->id,
        'raza_id' => $carey->id,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.razas.update', $carey), [
        'especie_id' => $perro->id,
        'nombre' => $carey->nombre,
    ]);

    $response->assertSessionHasErrors('especie_id');
    $this->assertDatabaseHas('razas', ['id' => $carey->id, 'especie_id' => $gato->id]);
});

it('bloquea el acceso a los catálogos a refugios y adoptantes', function () {
    $refugio = User::factory()->create(['role' => 'refugio']);
    $adoptante = User::factory()->create(['role' => 'adoptante']);

    $this->actingAs($refugio)->get(route('admin.especies.index'))->assertForbidden();
    $this->actingAs($adoptante)->get(route('admin.razas.index'))->assertForbidden();
});

it('el admin puede ver las pantallas de catálogo', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $gato = Especie::where('nombre', 'Gato')->firstOrFail();
    $carey = Raza::where('especie_id', $gato->id)->where('nombre', 'Carey')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.especies.index'))->assertOk()->assertSee('Gato');
    $this->actingAs($admin)->get(route('admin.especies.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.especies.edit', $gato))->assertOk();
    $this->actingAs($admin)->get(route('admin.razas.index'))->assertOk()->assertSee('Carey');
    $this->actingAs($admin)->get(route('admin.razas.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.razas.edit', $carey))->assertOk();
});
