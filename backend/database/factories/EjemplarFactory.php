<?php

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Libro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ejemplar>
 */
class EjemplarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_libro' => Libro::factory(),
            'codigo_ejemplar' => 'EJ-'.fake()->unique()->numerify('######'),
            'observacion' => 'Buen estado',
        ];
    }

    public function estado(string $estado): static
    {
        return $this->state(fn () => ['estado' => $estado]);
    }

    public function prestado(): static
    {
        return $this->estado(Ejemplar::ESTADO_PRESTADO);
    }
}
