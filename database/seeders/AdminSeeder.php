<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('admin1234');

        foreach ([
            'admin1@adoptapp.com' => 'Admin Turno Mañana',
            'admin2@adoptapp.com' => 'Admin Turno Tarde',
            'admin3@adoptapp.com' => 'Admin Turno Noche',
        ] as $email => $name) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
            ]);

            // El login redirige a /dashboard, que exige `verified`: los admins
            // se crean ya verificados para no quedar atrapados en la verificación.
            $user->markEmailAsVerified();
        }
    }
}
