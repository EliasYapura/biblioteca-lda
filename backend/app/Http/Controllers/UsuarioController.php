<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas de gestión de usuarios (sólo Administrador).
 *
 * Sólo devuelven el diseño: los datos y las operaciones van por la API
 * (Api\UsuarioController), desde resources/js/paginas/usuarios/. No reciben el modelo sino
 * el número: no consultan la base.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index');
    }

    public function create(): View
    {
        return view('usuarios.create');
    }

    public function show(int $usuario): View
    {
        return view('usuarios.show', ['idUsuario' => $usuario]);
    }

    public function edit(int $usuario): View
    {
        return view('usuarios.edit', ['idUsuario' => $usuario]);
    }

    public function editPassword(int $usuario): View
    {
        return view('usuarios.password', ['idUsuario' => $usuario]);
    }
}
