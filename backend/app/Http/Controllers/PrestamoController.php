<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas de préstamos de la administración web.
 *
 * Sólo devuelven el diseño: los datos y las operaciones (alta, devolución, renovación) van
 * por la API (Api\PrestamoController), desde resources/js/paginas/prestamos/. No reciben
 * el modelo sino el número: no consultan la base.
 */
class PrestamoController extends Controller
{
    public function index(): View
    {
        return view('prestamos.index');
    }

    public function create(): View
    {
        return view('prestamos.create');
    }

    public function show(int $prestamo): View
    {
        return view('prestamos.show', ['idPrestamo' => $prestamo]);
    }

    /**
     * Pantalla de confirmación de devolución (legacy: prestamos/devolver.php).
     */
    public function devolucion(int $prestamo): View
    {
        return view('prestamos.devolucion', ['idPrestamo' => $prestamo]);
    }
}
