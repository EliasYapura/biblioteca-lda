<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SocioResource;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Datos del socio autenticado: perfil y estado de la cuenta (RF-17).
 */
class CuentaController extends Controller
{
    /**
     * GET /api/v1/cuenta
     *
     * La aplicación lo pide al abrirse con un token guardado: si responde 401, el token
     * venció o fue revocado y hay que volver a ingresar.
     */
    public function show(Request $request): JsonResponse
    {
        $usuario = $request->user()->load('socio');

        return response()->json([
            'data' => [
                'usuario' => new UsuarioResource($usuario),
                'socio' => new SocioResource($usuario->socio),
            ],
        ]);
    }
}
