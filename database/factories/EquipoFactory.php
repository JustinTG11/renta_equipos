<?php

namespace Database\Factories;

use App\Enums\EstadoEquipo;
use App\Models\Categoria;
use App\Models\Equipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipo> */
class EquipoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'categoria_id' => Categoria::factory(),
            'nombre' => fake()->words(3, true),
            'marca' => fake()->company(),
            'modelo' => fake()->bothify('??-###'),
            'numero_serie' => fake()->unique()->bothify('SN-########'),
            'tarifa_diaria' => 80,
            'monto_deposito' => 500,
            'valor_reposicion' => 2000,
            'estado' => EstadoEquipo::DISPONIBLE,
        ];
    }
}
