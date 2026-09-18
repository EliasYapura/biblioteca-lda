<?php

namespace Database\Seeders;

use App\Models\Ejemplar;
use App\Models\Socio;
use App\Services\ReservaService;
use Illuminate\Database\Seeder;

/**
 * Reservas pendientes de demostración (una para hoy, otra a futuro).
 */
class ReservaSeeder extends Seeder
{
    public function run(ReservaService $reservas): void
    {
        $socio = fn (string $dni) => Socio::where('dni', $dni)->value('id_socio');
        $ejemplar = fn (string $codigo) => Ejemplar::where('codigo_ejemplar', $codigo)->value('id_ejemplar');

        $reservas->crear($socio('35888999'), $ejemplar('978-607-32-0815-4-002'), today(), today()->addDays(5));
        $reservas->crear($socio('27777888'), $ejemplar('978-607-48-1234-5-001'), today()->addDays(2), today()->addDays(9));
    }
}
