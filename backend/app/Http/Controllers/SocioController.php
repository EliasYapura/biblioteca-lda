<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas de socios de la administración web.
 *
 * Sólo devuelven el diseño: los datos y las operaciones van por la API
 * (Api\SocioController), desde resources/js/paginas/socios/. Por eso no reciben el
 * modelo sino el número: no consultan la base.
 */
class SocioController extends Controller
{
    public function index(): View
    {
        return view('socios.index');
    }

    public function create(): View
    {
        return view('socios.create');
    }

    public function show(int $socio): View
    {
        return view('socios.show', ['idSocio' => $socio]);
    }

    public function edit(int $socio): View
    {
        return view('socios.edit', ['idSocio' => $socio]);
    }
}
