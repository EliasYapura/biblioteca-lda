<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Portal del socio (legacy: views/socio/*).
 *
 * Sólo devuelve el diseño: los datos y las operaciones van por la API con el token del
 * socio, desde resources/js/paginas/portal/. Son los mismos endpoints que usa la
 * aplicación, y la API limita todo a la ficha del socio: un socio nunca accede a datos de
 * otro.
 */
class PortalSocioController extends Controller
{
    public function perfil(): View
    {
        return view('portal.perfil');
    }

    public function editPassword(): View
    {
        return view('portal.password');
    }

    public function prestamos(): View
    {
        return view('portal.prestamos');
    }

    public function reservas(): View
    {
        return view('portal.reservas');
    }

    public function createReserva(): View
    {
        return view('portal.nueva-reserva');
    }
}
