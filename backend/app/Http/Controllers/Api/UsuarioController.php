<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarUsuarioRequest;
use App\Http\Requests\Api\ListadoRequest;
use App\Http\Requests\CambiarPasswordRequest;
use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Usuarios del sistema, sólo para el administrador (docs/api-contrato.md, 11.1).
 *
 * Valida con los mismos Form Requests que el mostrador y aplica las reglas del modelo
 * Usuario: nadie se da de baja ni se quita el rol de administrador a sí mismo, y un
 * cambio de acceso cierra las sesiones abiertas.
 */
class UsuarioController extends Controller
{
    /**
     * GET /api/v1/usuarios?buscar= — incluye los dados de baja.
     */
    public function index(ListadoRequest $request): AnonymousResourceCollection
    {
        $usuarios = Usuario::with('socio')
            ->buscar(trim((string) $request->query('buscar')))
            ->ordenadosPorRol()
            ->orderBy('id_usuario')
            ->paginate($request->porPagina())
            ->withQueryString();

        return UsuarioResource::collection($usuarios);
    }

    /**
     * POST /api/v1/usuarios
     */
    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = Usuario::registrar($request->validated());

        return (new UsuarioResource($usuario->fresh('socio')))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.usuarios.show', $usuario));
    }

    /**
     * GET /api/v1/usuarios/{usuario}
     */
    public function show(Usuario $usuario): UsuarioResource
    {
        return new UsuarioResource($usuario->load('socio'));
    }

    /**
     * PATCH /api/v1/usuarios/{usuario} — 409 si el administrador se quita a sí mismo el rol.
     */
    public function update(ActualizarUsuarioRequest $request, Usuario $usuario): UsuarioResource
    {
        $usuario->modificar($request->validated(), $request->user());

        return new UsuarioResource($usuario->fresh('socio'));
    }

    /**
     * DELETE /api/v1/usuarios/{usuario} — baja lógica y cierre de sus sesiones. 409 sobre
     * el propio usuario o sobre uno ya dado de baja.
     */
    public function destroy(Request $request, Usuario $usuario): Response
    {
        $usuario->darDeBaja($request->user());

        return response()->noContent();
    }

    /**
     * POST /api/v1/usuarios/{usuario}/reactivacion — 409 si ya está activo.
     */
    public function reactivacion(Usuario $usuario): UsuarioResource
    {
        $usuario->reactivar();

        return new UsuarioResource($usuario->fresh('socio'));
    }

    /**
     * PUT /api/v1/usuarios/{usuario}/password — asigna una contraseña nueva y cierra
     * todas las sesiones del usuario.
     */
    public function password(CambiarPasswordRequest $request, Usuario $usuario): Response
    {
        $usuario->cambiarPassword($request->validated('password'));

        return response()->noContent();
    }
}
