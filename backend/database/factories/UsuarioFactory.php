<?php

namespace Database\Factories;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Usuario>
 */
class UsuarioFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nombre_usuario' => fake()->unique()->userName(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'rol' => Usuario::ROL_OPERADOR,
            'id_socio' => null,
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['rol' => Usuario::ROL_ADMINISTRADOR]);
    }

    public function operador(): static
    {
        return $this->state(fn () => ['rol' => Usuario::ROL_OPERADOR]);
    }

    public function socio(?Socio $socio = null): static
    {
        return $this->state(fn () => [
            'rol' => Usuario::ROL_SOCIO,
            'id_socio' => $socio?->id_socio ?? Socio::factory(),
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
