<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Libro>
 */
class LibroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => rtrim(fake()->sentence(3), '.'),
            'isbn' => fake()->unique()->isbn13(),
            'autor' => fake()->name(),
            'edicion' => fake()->numberBetween(1, 5).'ra Edición',
            'editorial' => fake()->company(),
            'disciplina' => fake()->randomElement(['Informática', 'Matemática', 'Física', 'Administración']),
            'cantidad_ejemplares' => 0,
        ];
    }
}
