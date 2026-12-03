<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $planes = [
            ['nombre' => 'Mensual',    'duracionDias' => 30,  'costo' => 120.00],
            ['nombre' => 'Trimestral', 'duracionDias' => 90,  'costo' => 300.00],
            ['nombre' => 'Semestral',  'duracionDias' => 180, 'costo' => 540.00],
            ['nombre' => 'Anual',      'duracionDias' => 365, 'costo' => 960.00],
        ];

        foreach ($planes as $plan) {
            Plan::firstOrCreate(['nombre' => $plan['nombre']], $plan + ['activo' => true]);
        }
    }
}
