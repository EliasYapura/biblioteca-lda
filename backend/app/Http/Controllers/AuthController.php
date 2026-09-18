<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Reemplaza el bloque de login/logout de utils/auth.php.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credenciales = $request->validated();

        // Igual que el legacy: solo usuarios activos pueden ingresar.
        $credenciales['activo'] = true;

        if (! Auth::attempt($credenciales)) {
            // Mensaje genérico: no revela si el usuario existe (el legacy sí lo hacía).
            return back()
                ->withErrors(['nombre_usuario' => 'Usuario o contraseña incorrectos, o usuario inactivo.'])
                ->onlyInput('nombre_usuario');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada correctamente.');
    }
}
