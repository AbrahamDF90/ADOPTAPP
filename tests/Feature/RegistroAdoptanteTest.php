<?php

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('un adoptante puede registrarse correctamente con su foto', function () {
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

    $response->assertRedirect(route('dashboard', absolute: false));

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
});

test('un adoptante puede solicitar una adopción', function () {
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
