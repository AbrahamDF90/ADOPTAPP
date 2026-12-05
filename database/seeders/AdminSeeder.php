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

        $admins = [
            ['name' => 'Admin Turno Mañana', 'email' => 'sixtoservian@gmail.com'],
            ['name' => 'Admin Turno Tarde', 'email' => 'admin2@adoptapp.com'],
            ['name' => 'Admin Turno Noche', 'email' => 'admin3@adoptapp.com'],
        ];

        // updateOrCreate: idempotente, no falla si el admin ya existe.
        foreach ($admins as $admin) {
            User::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => $password,
                    'role' => 'admin',
                ]
            );
        }
    }
}
