<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario 1: Superadministrador
        $user1 = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin Camara',
                'password' => bcrypt('admin123'),
                'username' => '1111111111111',
                'estado' => 1,
            ]
        );
        $user1->syncRoles('Superadministrador');

        // Usuario 2: Administrador
        $user2 = User::firstOrCreate(
            ['email' => 'admin2@admin.com'],
            [
                'name' => 'Admin2 Camara',
                'password' => bcrypt('admin123'),
                'username' => '2222222222222',
                'estado' => 1,
            ]
        );
        $user2->syncRoles('Administrador');

        // Usuario 3: Operador
        $user3 = User::firstOrCreate(
            ['email' => 'operador@camara.com'],
            [
                'name' => 'Usuario Camara',
                'password' => bcrypt('camara123'),
                'username' => '777777777777',
                'estado' => 1,
            ]
        );
        $user3->syncRoles('Operador');

        // Usuario 4: Consultor (nuevo para pruebas)
        $user4 = User::firstOrCreate(
            ['email' => 'consultor@camara.com'],
            [
                'name' => 'Usuario Consultor',
                'password' => bcrypt('consultor123'),
                'username' => '4444444444444',
                'estado' => 1,
            ]
        );
        $user4->syncRoles('Consultor');
    }
}
