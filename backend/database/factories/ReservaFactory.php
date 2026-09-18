<?php

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Socio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reserva>
 */
class ReservaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_socio' => Socio::factory(),
            'id_ejemplar' => Ejemplar::factory()->estado(Ejemplar::ESTADO_RESERVADO),
            'fecha_inicio' => today()->addDay(),
            'fecha_fin' => today()->addDays(3),
        ];
    }
}
