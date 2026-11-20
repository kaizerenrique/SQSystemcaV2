<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Persona>
 */
class PersonaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nacionalidad' => 'V',
            'cedula' => fake()->unique()->numerify('########'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'fnacimiento' => fake()->dateTimeBetween('-80 years', '-1 year')->format('Y-m-d'),
            'sexo' => fake()->randomElement(['Femenino', 'Masculino']),
            'user_id' => null,
        ];
    }
}
