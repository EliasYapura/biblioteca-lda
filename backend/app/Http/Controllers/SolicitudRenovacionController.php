<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Bandeja de solicitudes de renovación para operadores y administradores.
 *
 * Sólo devuelve el diseño: las solicitudes, la aprobación y el rechazo van por la API
 * (Api\SolicitudRenovacionController), desde resources/js/paginas/solicitudes/bandeja.js.
 */
class SolicitudRenovacionController extends Controller
{
    public function index(): View
    {
        return view('solicitudes.index');
    }
}
