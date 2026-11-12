<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Support\EstadoCuentaSocio;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();

        if (! $usuario->esPersonal()) {
            $socio = $usuario->socio;

            return view('dashboard.socio', [
                'usuario' => $usuario,
                // El mismo aviso que muestra la aplicación: sanciones, suspensión y
                // préstamos vencidos. Null si el usuario no tiene ficha de socio.
                'estado' => $socio ? EstadoCuentaSocio::de($socio) : null,
            ]);
        }

        return view('dashboard.personal', [
            'totalSocios' => Socio::activos()->count(),
            'totalLibros' => Libro::activos()->count(),
            'prestamosActivos' => Prestamo::activos()->count(),
            'prestamosVencidos' => Prestamo::vencidos()->count(),
            'prestamosHoy' => Prestamo::activos()
                ->with(['socio', 'ejemplar.libro'])
                ->whereDate('fecha_vencimiento', today())
                ->orderBy('fecha_vencimiento')
                ->limit(5)
                ->get(),
        ]);
    }
}
