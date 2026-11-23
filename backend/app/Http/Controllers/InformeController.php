<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Informes (legacy: views/informes/*). La exportación sigue siendo window.print().
 *
 * Sólo devuelven el diseño: cada informe es un filtro de GET /api/v1/prestamos o
 * /api/v1/reservas (docs/api-contrato.md, sección 13), que pide el navegador desde
 * resources/js/paginas/informes/.
 */
class InformeController extends Controller
{
    public function index(): View
    {
        return view('informes.index');
    }

    /**
     * Libros no devueltos: préstamos activos con el vencimiento superado.
     */
    public function prestamosVencidos(): View
    {
        return view('informes.vencidos');
    }

    /**
     * Préstamos activos que vencen en una fecha (por defecto, hoy).
     */
    public function prestamosPorVencer(): View
    {
        return view('informes.por-vencer');
    }

    /**
     * Reservas pendientes cuyo retiro es hoy.
     */
    public function reservasDelDia(): View
    {
        return view('informes.reservas-dia');
    }

    public function historial(): View
    {
        return view('informes.historial');
    }
}
