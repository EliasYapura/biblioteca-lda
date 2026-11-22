<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas de libros de la administración web.
 *
 * Sólo devuelven el diseño: los datos y las operaciones van por la API
 * (Api\LibroController), desde resources/js/paginas/libros/. No reciben el modelo sino el
 * número: no consultan la base.
 */
class LibroController extends Controller
{
    public function index(): View
    {
        return view('libros.index');
    }

    public function create(): View
    {
        return view('libros.create');
    }

    public function show(int $libro): View
    {
        return view('libros.show', ['idLibro' => $libro]);
    }

    public function edit(int $libro): View
    {
        return view('libros.edit', ['idLibro' => $libro]);
    }
}
