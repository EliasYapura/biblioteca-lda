<?php

namespace Database\Factories;

use App\Models\Socio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Socio>
 */
class SocioFactory extends Factory
{
    public function definition(): array
    {
        $tipo = fake()->randomElement(['alumno', 'profesor']);

        return [
            'apellido' => fake()->lastName(),
            'nombres' => fake()->firstName(),
            'dni' => (string) fake()->unique()->numberBetween(20000000, 49999999),
            'domicilio' => fake()->streetAddress(),
            'localidad' => 'Caleta Olivia',
            'provincia' => 'Santa Cruz',
            'telefono' => '297'.fake()->numerify('#######'),
            'correo' => fake()->unique()->safeEmail(),
            'tipo' => $tipo,
            'carreras_o_materias' => $tipo === 'alumno' ? 'Ingeniería en Sistemas' : 'Programación',
        ];
    }

    public function sancionado(): static
    {
        return $this->state(fn () => ['sancionado' => true]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
