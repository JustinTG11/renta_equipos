<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Empresa> */
class EmpresaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->company(),
            'slug' => fake()->unique()->bothify('empresa-####'),
            'ruc' => fake()->unique()->numerify('99########').'001',
            'direccion' => fake()->address(),
            'lema' => 'Alquiler de equipos',
            'color' => '#0f766e',
        ];
    }
}
