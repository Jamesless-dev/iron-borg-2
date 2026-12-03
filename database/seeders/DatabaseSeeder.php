<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // El orden importa: los miembros necesitan usuarios y planes ya creados
        $this->call([
            UsuarioSeeder::class,
            PlanSeeder::class,
            MiembroSeeder::class,
        ]);
    }
}
