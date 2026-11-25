<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Laboratorio>
 */
class LaboratorioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rif' => fake()->bothify('J-########-#'),
            'nombre' => fake()->company(),
            'direccion' => fake()->address(),
            'horario_atencion' => [
                'lunes_viernes' => ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
                'sabado' => ['activo' => false, 'desde' => null, 'hasta' => null],
                'domingo' => ['activo' => false, 'desde' => null, 'hasta' => null],
            ],
        ];
    }
}
