<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroHistorialRequest;
use App\Models\Prestamo;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Informes (legacy: views/informes/*). La exportación sigue siendo window.print();
 * la generación real de PDF queda para la Etapa 2.
 */
class InformeController extends Controller
{
    private const RELACIONES = ['socio', 'ejemplar.libro'];

    public function index(): View
    {
        return view('informes.index', [
            'vencidos' => Prestamo::vencidos()->count(),
            'vencenHoy' => Prestamo::activos()->whereDate('fecha_vencimiento', today())->count(),
            'reservasHoy' => Reserva::pendientes()->whereDate('fecha_inicio', today())->count(),
            'activos' => Prestamo::activos()->count(),
            'total' => Prestamo::count(),
        ]);
    }

    /**
     * Libros no devueltos: préstamos activos con el vencimiento superado.
     */
    public function prestamosVencidos(): View
    {
        $prestamos = Prestamo::vencidos()
            ->with(self::RELACIONES)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('informes.vencidos', compact('prestamos'));
    }

    /**
     * Préstamos activos que vencen en una fecha (por defecto, hoy).
     */
    public function prestamosPorVencer(Request $request): View
    {
        $fecha = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('fecha'))->startOfDay(), today(), false);

        $prestamos = Prestamo::activos()
            ->with(self::RELACIONES)
            ->whereDate('fecha_vencimiento', $fecha)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('informes.por-vencer', compact('prestamos', 'fecha'));
    }

    /**
     * Reservas pendientes cuyo retiro es hoy.
     */
    public function reservasDelDia(): View
    {
        $reservas = Reserva::pendientes()
            ->with(self::RELACIONES)
            ->whereDate('fecha_inicio', today())
            ->get();

        return view('informes.reservas-dia', compact('reservas'));
    }

    public function historial(FiltroHistorialRequest $request): View
    {
        $filtros = $request->validated();

        $prestamos = Prestamo::with(self::RELACIONES)
            ->when($filtros['fecha_desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha_retiro', '>=', $desde))
            ->when($filtros['fecha_hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha_retiro', '<=', $hasta))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['socio'] ?? null, fn ($q, $socio) => $q->whereHas('socio', fn ($s) => $s->buscar($socio)))
            ->when($filtros['libro'] ?? null, fn ($q, $libro) => $q->whereHas('ejemplar.libro', fn ($l) => $l->buscar($libro)))
            ->orderByDesc('fecha_retiro')
            ->paginate(25)
            ->withQueryString();

        return view('informes.historial', compact('prestamos', 'filtros'));
    }
}
