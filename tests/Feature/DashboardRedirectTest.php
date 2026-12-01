<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirige /dashboard al panel del rol', function (string $role, string $ruta) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route($ruta));
})->with([
    ['admin', 'admin.dashboard'],
    ['refugio', 'refugio.dashboard'],
    ['adoptante', 'adoptante.dashboard'],
]);
