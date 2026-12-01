<?php

use App\Models\Adopcion;
use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * HU-34: la baja es lógica en `users` y `adoptantes`, cancela las solicitudes
 * activas y conserva el historial. El email y el DNI no se liberan.
 */
test('la baja del adoptante conserva el historial y cancela sus solicitudes activas', function () {
    // Arrange
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    $adoptante = Adoptante::factory()->create(['user_id' => $user->id]);

    $publicacionPendiente = Publicacion::factory()->create();
    $publicacionEntrevista = Publicacion::factory()->create();

    $solicitudPendiente = Solicitud::factory()->create([
        'publicacion_id' => $publicacionPendiente->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);
    $solicitudEnEntrevista = Solicitud::factory()->create([
        'publicacion_id' => $publicacionEntrevista->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'en_entrevista',
    ]);
    $adopcion = Adopcion::factory()->create(['adoptante_id' => $adoptante->id]);

    // Act
    $response = $this->actingAs($user)->delete(route('adoptante.perfil.destroy'));

    // Assert: sesión cerrada y redirección
    $response->assertRedirect('/');
    $this->assertGuest();

    // Assert: borrado lógico de las dos tablas, no físico
    $this->assertSoftDeleted('users', ['id' => $user->id]);
    $this->assertSoftDeleted('adoptantes', ['id' => $adoptante->id]);

    // Assert: las solicitudes activas se cancelan con el motivo de la baja
    $this->assertDatabaseHas('solicitudes', [
        'id' => $solicitudPendiente->id,
        'estado' => 'cancelada',
        'motivo_cierre' => 'Cuenta del adoptante dada de baja.',
    ]);
    $this->assertDatabaseHas('solicitudes', [
        'id' => $solicitudEnEntrevista->id,
        'estado' => 'cancelada',
        'motivo_cierre' => 'Cuenta del adoptante dada de baja.',
    ]);

    // Assert: la adopción y el historial siguen existiendo
    $this->assertDatabaseHas('adopciones', ['id' => $adopcion->id]);

    // Assert: hay exactamente una fila para ese email (no se reinsertó)
    $this->assertSame(1, User::withTrashed()->where('email', $user->email)->count());
});

test('una cuenta dada de baja no puede volver a iniciar sesión', function () {
    // Arrange
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    Adoptante::factory()->create(['user_id' => $user->id]);
    $user->delete();

    // Act
    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    // Assert
    $response->assertSessionHasErrors();
    $this->assertGuest();
});

test('la baja no libera el DNI ni el email para un nuevo registro', function () {
    Storage::fake('public');

    // Arrange: un adoptante que se dio de baja
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    $adoptante = Adoptante::factory()->create([
        'user_id' => $user->id,
        'dni' => '11223344',
    ]);

    $this->actingAs($user)->delete(route('adoptante.perfil.destroy'));
    $this->assertGuest();

    $datosBase = [
        'name' => 'Otra Persona',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'telefono' => '123456789',
        'direccion' => 'Calle Falsa 123',
        'foto' => UploadedFile::fake()->image('perfil.jpg'),
    ];

    // Act 1: mismo DNI, email nuevo
    $responseDni = $this->post('/register', array_merge($datosBase, [
        'email' => 'persona-nueva@adoptapp.com',
        'dni' => $adoptante->dni,
    ]));

    // Assert 1: se rechaza por DNI (se evalúa antes del segundo request,
    // porque las respuestas de redirección comparten el store de sesión).
    $responseDni->assertSessionHasErrors('dni');

    // Act 2: mismo email, DNI nuevo
    $responseEmail = $this->post('/register', array_merge($datosBase, [
        'email' => $user->email,
        'dni' => '87654321',
    ]));

    // Assert 2
    $responseEmail->assertSessionHasErrors('email');
    $this->assertDatabaseMissing('adoptantes', [
        'dni' => '87654321',
    ]);
});

test('la baja genérica de Breeze también conserva el perfil y cancela solicitudes', function () {
    $user = User::factory()->create(['role' => 'adoptante', 'password' => 'password']);
    $adoptante = Adoptante::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create();
    $solicitud = Solicitud::factory()->create([
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);

    $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $response->assertRedirect('/');
    $this->assertGuest();
    $this->assertSoftDeleted('users', ['id' => $user->id]);
    $this->assertSoftDeleted('adoptantes', ['id' => $adoptante->id]);
    $this->assertDatabaseHas('solicitudes', [
        'id' => $solicitud->id,
        'estado' => 'cancelada',
        'motivo_cierre' => 'Cuenta del adoptante dada de baja.',
    ]);
});
