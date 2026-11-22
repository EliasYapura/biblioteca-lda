<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarPasswordRequest;
use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Gestión de usuarios del sistema (solo Administrador).
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        $usuarios = Usuario::with('socio')
            ->buscar($buscar)
            ->ordenadosPorRol()
            ->paginate(20)
            ->withQueryString();

        return view('usuarios.index', compact('usuarios', 'buscar'));
    }

    public function create(): View
    {
        return view('usuarios.create', [
            'usuario' => new Usuario(['rol' => Usuario::ROL_OPERADOR]),
            'socios' => $this->sociosSinUsuario(),
        ]);
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        Usuario::create([
            'nombre_usuario' => $datos['nombre_usuario'],
            'password_hash' => Hash::make($datos['password']),
            'rol' => $datos['rol'],
            'id_socio' => $datos['rol'] === Usuario::ROL_SOCIO ? $datos['id_socio'] : null,
        ]);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado exitosamente.');
    }

    public function show(Usuario $usuario): View
    {
        $usuario->load('socio');

        return view('usuarios.show', compact('usuario'));
    }

    public function edit(Usuario $usuario): View
    {
        return view('usuarios.edit', [
            'usuario' => $usuario,
            'socios' => $this->sociosSinUsuario($usuario),
        ]);
    }

    public function update(UpdateUsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $datos = $request->validated();

        if ($usuario->is($request->user()) && $datos['rol'] !== Usuario::ROL_ADMINISTRADOR) {
            return back()->withInput()->with('error', 'Un administrador no puede quitarse a sí mismo ese rol.');
        }

        $seVinculaAOtroSocio = $usuario->esSocio()
            && ($datos['rol'] !== Usuario::ROL_SOCIO || (int) $datos['id_socio'] !== $usuario->id_socio);

        $usuario->update([
            'nombre_usuario' => $datos['nombre_usuario'],
            'rol' => $datos['rol'],
            'id_socio' => $datos['rol'] === Usuario::ROL_SOCIO ? $datos['id_socio'] : null,
        ]);

        // Si deja de ser socio o pasa a otra ficha, las sesiones abiertas en la
        // aplicación no pueden seguir mostrando los datos de la ficha anterior.
        if ($seVinculaAOtroSocio) {
            $usuario->cerrarSesionesDeLaApp();
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado exitosamente.');
    }

    public function editPassword(Usuario $usuario): View
    {
        return view('usuarios.password', compact('usuario'));
    }

    public function updatePassword(CambiarPasswordRequest $request, Usuario $usuario): RedirectResponse
    {
        $usuario->forceFill(['password_hash' => Hash::make($request->validated('password'))])->save();

        // Una contraseña nueva cierra las sesiones de la aplicación abiertas con la anterior.
        $usuario->cerrarSesionesDeLaApp();

        return redirect()->route('usuarios.index')->with('success', "Contraseña de \"{$usuario->nombre_usuario}\" actualizada.");
    }

    public function darDeBaja(Request $request, Usuario $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No es posible dar de baja el usuario con el que se ingresó.');
        }

        $usuario->forceFill(['activo' => false])->save();
        $usuario->cerrarSesionesDeLaApp();

        return redirect()->route('usuarios.index')->with('success', "Usuario \"{$usuario->nombre_usuario}\" dado de baja.");
    }

    public function reactivar(Usuario $usuario): RedirectResponse
    {
        $usuario->forceFill(['activo' => true])->save();

        return redirect()->route('usuarios.index')->with('success', "Usuario \"{$usuario->nombre_usuario}\" reactivado.");
    }

    /**
     * Socios activos sin usuario asignado (más el socio actual del usuario en edición).
     */
    private function sociosSinUsuario(?Usuario $usuario = null): Collection
    {
        return Socio::activos()
            ->where(fn ($q) => $q
                ->whereDoesntHave('usuario')
                ->when($usuario?->id_socio, fn ($q, $id) => $q->orWhere('id_socio', $id)))
            ->orderBy('apellido')
            ->orderBy('nombres')
            ->get();
    }
}
