<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Página de ingreso de la interfaz web.
 *
 * El ingreso y el cierre de sesión se hacen por la API (POST y DELETE
 * /api/v1/sesiones), desde el navegador: el token queda en sessionStorage
 * (resources/js/api/sesion.js). El servidor web no guarda ninguna sesión.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }
}
