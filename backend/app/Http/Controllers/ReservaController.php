<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas de reservas de la administración web.
 *
 * Sólo devuelven el diseño: los datos y las operaciones (alta, retiro, cancelación) van por
 * la API (Api\ReservaController), desde resources/js/paginas/reservas/. No reciben el
 * modelo sino el número: no consultan la base.
 */
class ReservaController extends Controller
{
    public function index(): View
    {
        return view('reservas.index');
    }

    public function create(): View
    {
        return view('reservas.create');
    }

    public function show(int $reserva): View
    {
        return view('reservas.show', ['idReserva' => $reserva]);
    }
}
