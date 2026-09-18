<?php

namespace Database\Seeders;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Services\PrestamoService;
use Illuminate\Database\Seeder;

/**
 * Préstamos de demostración: activos (registrados con el servicio real),
 * uno vencido y algunos devueltos para el historial.
 */
class PrestamoSeeder extends Seeder
{
    public function run(PrestamoService $prestamos): void
    {
        $socio = fn (string $dni) => Socio::where('dni', $dni)->value('id_socio');
        $ejemplar = fn (string $codigo) => Ejemplar::where('codigo_ejemplar', $codigo)->value('id_ejemplar');

        // Activos, en término.
        $prestamos->registrar($socio('30111222'), $ejemplar('978-3-16-148410-0-001'));
        $prestamos->registrar($socio('30111222'), $ejemplar('978-844-81-0644-7-001'));
        $prestamos->registrar($socio('31222333'), $ejemplar('978-841-20-3064-8-001'));
        $prestamos->registrar($socio('28444555'), $ejemplar('978-607-32-0815-4-001'), Prestamo::TIPO_SALA);

        // Vencido y sin devolver (aparece en el informe "Libros no devueltos").
        $vencido = Ejemplar::where('codigo_ejemplar', '978-847-82-9045-1-001')->firstOrFail();
        Prestamo::create([
            'id_socio' => $socio('32333444'),
            'id_ejemplar' => $vencido->id_ejemplar,
            'tipo' => Prestamo::TIPO_NORMAL,
            'fecha_retiro' => now()->subDays(15),
            'fecha_vencimiento' => now()->subDays(4)->setTime(18, 0),
        ]);
        $vencido->forceFill(['estado' => Ejemplar::ESTADO_PRESTADO])->save();

        // Historial: préstamos ya devueltos.
        foreach ([['33555666', '978-3-16-148410-0-002'], ['34666777', '978-844-81-0644-7-002']] as [$dni, $codigo]) {
            Prestamo::create([
                'id_socio' => $socio($dni),
                'id_ejemplar' => $ejemplar($codigo),
                'tipo' => Prestamo::TIPO_NORMAL,
                'fecha_retiro' => now()->subDays(30),
                'fecha_vencimiento' => now()->subDays(20)->setTime(18, 0),
            ])->forceFill([
                'estado' => Prestamo::ESTADO_DEVUELTO,
                'fecha_devolucion' => now()->subDays(22),
                'observacion_devolucion' => 'Devuelto en buen estado',
            ])->save();
        }
    }
}
