<?php

namespace App\Services\Refugios;

use App\Models\Refugio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * HU-09/43/48: alta de refugio por el admin, con email verificado de origen.
 */
class CrearRefugioAction
{
    public function execute(array $data): Refugio
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nombre'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'refugio',
            ]);

            $user->markEmailAsVerified();

            return Refugio::create([
                'user_id' => $user->id,
                'nombre' => $data['nombre'],
                'localidad_id' => $data['localidad_id'],
                'direccion' => $data['direccion'],
                'telefono' => $data['telefono'],
                'activo' => true,
            ]);
        });
    }
}
