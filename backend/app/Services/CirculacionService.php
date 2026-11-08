<?php

namespace App\Services;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Circulación de los libros del catálogo: cuántos ejemplares tiene, cuántos están
 * disponibles y, si no queda ninguno, cuándo vence el próximo préstamo.
 *
 * Es información protegida: sale de los préstamos de otros socios, por eso sólo la
 * consultan socios autenticados (ver docs/api-contrato.md, sección 5). Calcula varios
 * libros a la vez con una consulta por dato, sin una consulta por libro.
 */
class CirculacionService
{
    /**
     * @param  array<int, int>  $ids
     * @return array<int, array<string, mixed>> Indexado por id_libro. Omite los libros
     *                                          inexistentes o dados de baja.
     */
    public function deLibros(array $ids, bool $conEjemplares = false): array
    {
        $ids = Libro::activos()->whereIn('id_libro', $ids)->pluck('id_libro')->all();

        if ($ids === []) {
            return [];
        }

        $totales = $this->contarEjemplares($ids, soloDisponibles: false);
        $disponibles = $this->contarEjemplares($ids, soloDisponibles: true);
        $proximas = $this->proximasDevoluciones($ids);
        $detalle = $conEjemplares ? $this->ejemplaresDisponibles($ids) : collect();

        $resultado = [];

        foreach ($ids as $id) {
            $libres = (int) ($disponibles[$id] ?? 0);

            $resultado[$id] = [
                'id_libro' => $id,
                'total_ejemplares' => (int) ($totales[$id] ?? 0),
                'ejemplares_disponibles' => $libres,
                // Sólo tiene sentido anunciar una devolución si no hay ejemplares libres.
                'proxima_devolucion' => $libres === 0 && isset($proximas[$id])
                    ? $proximas[$id]->toIso8601String()
                    : null,
            ];

            if ($conEjemplares) {
                $resultado[$id]['ejemplares'] = $detalle->get($id, collect())
                    ->map(fn (Ejemplar $e) => [
                        'id_ejemplar' => $e->id_ejemplar,
                        'codigo_ejemplar' => $e->codigo_ejemplar,
                    ])
                    ->values()
                    ->all();
            }
        }

        return $resultado;
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function contarEjemplares(array $ids, bool $soloDisponibles): array
    {
        $consulta = $soloDisponibles ? Ejemplar::disponibles() : Ejemplar::activos();

        return $consulta->whereIn('id_libro', $ids)
            ->selectRaw('id_libro, COUNT(*) as cantidad')
            ->groupBy('id_libro')
            ->pluck('cantidad', 'id_libro')
            ->all();
    }

    /**
     * Vencimiento más próximo entre los préstamos activos de cada libro.
     *
     * Se descartan los préstamos ya vencidos: el ejemplar sigue afuera y nadie sabe
     * cuándo vuelve, así que anunciar esa fecha sería prometer algo que ya no se cumplió.
     *
     * @param  array<int, int>  $ids
     * @return array<int, Carbon>
     */
    private function proximasDevoluciones(array $ids): array
    {
        // La columna "estado" existe en las dos tablas: se califica en vez de usar el scope.
        return Prestamo::query()
            ->where('prestamos.estado', Prestamo::ESTADO_ACTIVO)
            ->join('ejemplares', 'ejemplares.id_ejemplar', '=', 'prestamos.id_ejemplar')
            ->whereIn('ejemplares.id_libro', $ids)
            ->where('prestamos.fecha_vencimiento', '>=', now())
            ->selectRaw('ejemplares.id_libro as id_libro, MIN(prestamos.fecha_vencimiento) as proxima')
            ->groupBy('ejemplares.id_libro')
            ->pluck('proxima', 'id_libro')
            ->map(fn ($fecha) => Carbon::parse($fecha))
            ->all();
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Collection<int, Ejemplar>>
     */
    private function ejemplaresDisponibles(array $ids): Collection
    {
        return Ejemplar::disponibles()
            ->whereIn('id_libro', $ids)
            ->orderBy('codigo_ejemplar')
            ->get(['id_ejemplar', 'id_libro', 'codigo_ejemplar'])
            ->groupBy('id_libro');
    }
}
