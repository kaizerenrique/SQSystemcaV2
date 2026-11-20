<?php

namespace Database\Factories;

use App\Models\Laboratorio;
use App\Models\MetodoPagoLaboratorio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MetodoPagoLaboratorio>
 */
class MetodoPagoLaboratorioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'laboratorio_id' => Laboratorio::factory(),
            'metodo' => MetodoPagoLaboratorio::METODO_TRANSFERENCIA,
            'titular' => fake()->name(),
            'tipo_identificacion' => 'J',
            'identificacion' => fake()->numerify('##########'),
            'codigo_banco' => fake()->numerify('####'),
            'numero_cuenta' => fake()->numerify('####################'),
            'telefono' => null,
            'activo' => true,
        ];
    }

    public function pagoMovil(): static
    {
        return $this->state(fn (): array => [
            'metodo' => MetodoPagoLaboratorio::METODO_PAGO_MOVIL,
            'numero_cuenta' => null,
            'telefono' => fake()->numerify('04#########'),
        ]);
    }
}
