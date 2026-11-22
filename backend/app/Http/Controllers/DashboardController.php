<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Página de inicio. La misma para todos los roles y sin datos: los pide el navegador a la
 * API (resources/js/paginas/inicio.js).
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
