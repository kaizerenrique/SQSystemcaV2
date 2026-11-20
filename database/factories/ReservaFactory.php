<?php

namespace Database\Factories;

use App\Models\Laboratorio;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reserva>
 */
class ReservaFactory extends Factory
{
    public function definition(): array
    {
        $cotizadaEn = now();
        $tasa = 36.5;
        $totalUsd = fake()->randomFloat(2, 10, 500);
        $fechaNacimiento = fake()->dateTimeBetween('-80 years', '-1 year')->format('Y-m-d');
        $cedula = fake()->unique()->numerify('########');
        $nombres = fake()->firstName();
        $apellidos = fake()->lastName();

        return [
            'laboratorio_id' => Laboratorio::factory(),
            'user_id' => User::factory(),
            'persona_id' => Persona::factory()->state([
                'nacionalidad' => 'V',
                'cedula' => $cedula,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'fnacimiento' => $fechaNacimiento,
            ]),
            'paciente_nacionalidad' => 'V',
            'paciente_cedula' => $cedula,
            'paciente_nombres' => $nombres,
            'paciente_apellidos' => $apellidos,
            'fecha_preferida' => fake()->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d'),
            'hora_preferida' => fake()->time('H:i:s'),
            'fecha_nacimiento_paciente' => $fechaNacimiento,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'total_usd' => $totalUsd,
            'tasa_bcv' => $tasa,
            'total_bs' => round($totalUsd * $tasa, 2),
            'tasa_observada_en' => $cotizadaEn,
            'cotizacion_aceptada_en' => $cotizadaEn,
            'cotizacion_expira_en' => $cotizadaEn->copy()->addHours(6),
            'prueba_realizada_en' => null,
        ];
    }
}
