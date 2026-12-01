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

        // Admin principal con mail real: queda SIN verificar para poder probar
        // el flujo de verificación por email.
        User::create([
            'name' => 'Admin Turno Mañana',
            'email' => 'sixtoservian@gmail.com',
            'password' => $password,
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Admin Turno Tarde',
            'email' => 'admin2@adoptapp.com',
            'password' => $password,
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Admin Turno Noche',
            'email' => 'admin3@adoptapp.com',
            'password' => $password,
            'role' => 'admin',
        ]);
    }
}
