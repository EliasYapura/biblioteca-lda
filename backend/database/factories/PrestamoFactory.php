<?php

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Support\DiasHabiles;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Prestamo>
 */
class PrestamoFactory extends Factory
{
    public function definition(): array
    {
        $retiro = now();

        return [
            'id_socio' => Socio::factory(),
            'id_ejemplar' => Ejemplar::factory()->prestado(),
            'tipo' => Prestamo::TIPO_NORMAL,
            'fecha_retiro' => $retiro,
            'fecha_vencimiento' => DiasHabiles::calcularFechaVencimiento($retiro),
        ];
    }

    /**
     * Préstamo activo cuya fecha de vencimiento ya pasó.
     */
    public function vencido(): static
    {
        return $this->state(fn () => [
            'fecha_retiro' => now()->subDays(15),
            'fecha_vencimiento' => now()->subDays(2)->setTime(18, 0),
        ]);
    }

    public function devuelto(): static
    {
        return $this->state(fn () => [
            'estado' => Prestamo::ESTADO_DEVUELTO,
            'fecha_devolucion' => now(),
        ]);
    }
}
