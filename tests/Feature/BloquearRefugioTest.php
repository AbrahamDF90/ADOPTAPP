<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('un admin puede bloquear un refugio y esto da de baja sus publicaciones', function () {
    // 1. Arrange
    $admin = User::factory()->create(['role' => 'admin']);

    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => true]);

    $publicacion = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'activa',
    ]);

    // 2. Act
    $response = $this->actingAs($admin)->patch(route('admin.refugios.toggle', $refugio));

    // 3. Assert
    $response->assertRedirect();

    // Verificamos que el refugio se bloqueó
    $this->assertDatabaseHas('refugios', [
        'id' => $refugio->id,
        'activo' => false,
    ]);

    // Verificamos que la publicación se dio de baja
    $this->assertDatabaseHas('publicaciones', [
        'id' => $publicacion->id,
        'estado' => 'baja',
        'motivo_baja' => 'Refugio bloqueado por el administrador.',
    ]);
});

test('un refugio bloqueado no puede acceder al panel ni crear publicaciones', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => false]);

    $this->actingAs($userRefugio)->get(route('refugio.dashboard'))->assertForbidden();
    $this->actingAs($userRefugio)->get(route('refugio.publicaciones.create'))->assertForbidden();
});

test('un refugio activo sigue accediendo al panel', function () {
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => true]);

    $this->actingAs($userRefugio)->get(route('refugio.dashboard'))->assertOk();
});

test('un refugio bloqueado no puede iniciar sesión', function () {
    $userRefugio = User::factory()->create([
        'role' => 'refugio',
        'email' => 'bloqueado@adoptapp.com',
        'password' => 'password',
    ]);
    Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => false]);

    $response = $this->post(route('login'), [
        'email' => 'bloqueado@adoptapp.com',
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('un refugio activo puede iniciar sesión', function () {
    $userRefugio = User::factory()->create([
        'role' => 'refugio',
        'email' => 'activo@adoptapp.com',
        'password' => 'password',
    ]);
    Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => true]);

    $this->post(route('login'), [
        'email' => 'activo@adoptapp.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($userRefugio);
});

test('el admin no se ve afectado por el bloqueo', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});

test('desbloquear reactiva solo las publicaciones dadas de baja por el bloqueo', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $userRefugio = User::factory()->create(['role' => 'refugio']);
    $refugio = Refugio::factory()->create(['user_id' => $userRefugio->id, 'activo' => true]);

    $activa = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'activa',
    ]);
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $activa->id,
        'adoptante_id' => Adoptante::factory()->create()->id,
        'estado' => 'pendiente',
    ]);
    $bajaPropia = Publicacion::factory()->create([
        'refugio_id' => $refugio->id,
        'estado' => 'baja',
        'motivo_baja' => 'Falleció.',
    ]);

    // Bloquear.
    $this->actingAs($admin)->patch(route('admin.refugios.toggle', $refugio));
    expect($refugio->fresh()->activo)->toBeFalse();
    expect($activa->fresh()->estado)->toBe('baja');
    expect($activa->fresh()->motivo_baja)->toBe('Refugio bloqueado por el administrador.');
    expect($solicitud->fresh()->estado)->toBe('cerrada');
    expect($bajaPropia->fresh()->estado)->toBe('baja');
    expect($bajaPropia->fresh()->motivo_baja)->toBe('Falleció.');

    // Desbloquear.
    $this->actingAs($admin)->patch(route('admin.refugios.toggle', $refugio));
    expect($refugio->fresh()->activo)->toBeTrue();
    expect($activa->fresh()->estado)->toBe('activa');
    expect($activa->fresh()->motivo_baja)->toBeNull();
    expect($bajaPropia->fresh()->estado)->toBe('baja');
    expect($bajaPropia->fresh()->motivo_baja)->toBe('Falleció.');
});
