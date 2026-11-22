<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Página de ejemplares de un libro (legacy: libros/ejemplares.php).
 *
 * Sólo devuelve el diseño: el listado, el alta, la modificación y la baja van por la API
 * (Api\EjemplarController), desde resources/js/paginas/libros/ejemplares.js.
 */
class EjemplarController extends Controller
{
    public function index(int $libro): View
    {
        return view('ejemplares.index', ['idLibro' => $libro]);
    }
}
