<?php

namespace Database\Factories;

use App\Models\Laboratorio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LaboratorioPrueba>
 */
class LaboratorioPruebaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'laboratorio_id' => Laboratorio::factory(),
            'nombre' => fake()->unique()->words(2, true),
            'descripcion' => fake()->optional()->sentence(),
            'precio_usd' => fake()->randomFloat(2, 1, 500),
            'activa' => true,
        ];
    }
}
