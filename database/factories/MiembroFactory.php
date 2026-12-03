<?php

namespace Database\Factories;

use App\Models\Miembro;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class MiembroFactory extends Factory
{
    protected $model = Miembro::class;

    public function definition(): array
    {
        $faker = fake('es_PE');

        return [
            'nombre'            => $faker->firstName(),
            'apellido'          => $faker->lastName() . ' ' . $faker->lastName(),
            'dni'               => $faker->unique()->numerify('########'),
            'telefono'          => $faker->numerify('9########'),
            'fechaRegistro'     => $faker->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'idUsuarioRegistra' => Usuario::inRandomOrder()->value('idUsuario'),
        ];
    }
}
