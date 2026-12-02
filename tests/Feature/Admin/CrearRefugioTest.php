<?php

use App\Models\Localidad;
use App\Models\Provincia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('marca verificado el email de un refugio creado por el admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $provincia = Provincia::create(['nombre' => 'CABA']);
    $localidad = Localidad::create(['provincia_id' => $provincia->id, 'nombre' => 'Ciudad Autónoma de Buenos Aires']);

    $this->actingAs($admin)
        ->post(route('admin.refugios.store'), [
            'nombre' => 'Refugio Nuevo',
            'email' => 'refugio@adoptapp.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'localidad_id' => $localidad->id,
            'direccion' => 'Calle 1',
            'telefono' => '123456',
        ])
        ->assertRedirect(route('admin.dashboard'));

    $user = User::where('email', 'refugio@adoptapp.com')->firstOrFail();

    expect($user->role)->toBe('refugio');
    expect($user->email_verified_at)->not->toBeNull();
});
