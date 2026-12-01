<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Esta línea mágica le dice a Laravel que cree las tablas en la BD de prueba
uses(RefreshDatabase::class);

test('un adoptante puede registrarse correctamente con su foto', function () {
    Notification::fake();
    Storage::fake('public');
    $foto = UploadedFile::fake()->image('perfil.jpg');

    $response = $this->post('/register', [
        'name' => 'Test Adoptante',
        'email' => 'test@adoptapp.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'dni' => '99887766',
        'telefono' => '123456789',
        'direccion' => 'Calle Falsa 123',
        'foto' => $foto,
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));

    $this->assertDatabaseHas('users', [
        'email' => 'test@adoptapp.com',
        'role' => 'adoptante',
    ]);

    $this->assertDatabaseHas('adoptantes', [
        'dni' => '99887766',
        'direccion' => 'Calle Falsa 123',
    ]);

    $adoptante = Adoptante::where('dni', '99887766')->first();
    Storage::disk('public')->assertExists($adoptante->foto);

    $user = User::where('email', 'test@adoptapp.com')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('un adoptante no verificado no puede solicitar una adopción', function () {
    $user = User::factory()->unverified()->create(['role' => 'adoptante']);
    Adoptante::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create(['estado' => 'activa']);

    $this->actingAs($user)
        ->post(route('solicitudes.store', $publicacion))
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseCount('solicitudes', 0);
});

test('un adoptante verificado puede solicitar una adopción', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'adoptante']);
    $adoptante = Adoptante::factory()->create(['user_id' => $user->id]);
    $publicacion = Publicacion::factory()->create(['estado' => 'activa']);

    $this->actingAs($user)
        ->post(route('solicitudes.store', $publicacion))
        ->assertRedirect(route('publicaciones.show', $publicacion));

    $this->assertDatabaseHas('solicitudes', [
        'publicacion_id' => $publicacion->id,
        'adoptante_id' => $adoptante->id,
        'estado' => 'pendiente',
    ]);
});
