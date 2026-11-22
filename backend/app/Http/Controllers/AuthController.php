<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Página de ingreso de la interfaz web.
 *
 * El ingreso se hace por la API (POST /api/v1/sesiones), desde el navegador: la página
 * guarda el token en sessionStorage (resources/js/api/sesion.js).
 *
 * PUENTE TRANSITORIO (etapa 3, hito 6): mientras haya páginas que todavía no obtienen sus
 * datos de la API, el navegador abre también la sesión de Laravel con el token recién
 * obtenido (puente) y la cierra al salir (destroy). Se quitan las dos acciones cuando la
 * última página pase a la API.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * POST /login/puente — abre la sesión de Laravel del usuario del token, sin volver a
     * enviar la contraseña.
     */
    public function puente(Request $request): Response
    {
        Auth::guard('web')->login($request->user());
        $request->session()->regenerate();

        return response()->noContent();
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada correctamente.');
    }
}
