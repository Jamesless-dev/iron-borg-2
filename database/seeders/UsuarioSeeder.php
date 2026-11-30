<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::firstOrCreate(
            ['nombreUsuario' => 'admin'],
            [
                'passwordHash' => Hash::make('admin123'),
                'rol' => 'Administrador',
                'estadoCuenta' => 'Activa',
                'intentosFallidos' => 0,
            ]
        );

        Usuario::firstOrCreate(
            ['nombreUsuario' => 'recepcion'],
            [
                'passwordHash' => Hash::make('recep123'),
                'rol' => 'Recepcionista',
                'estadoCuenta' => 'Activa',
                'intentosFallidos' => 0,
            ]
        );
    }
}