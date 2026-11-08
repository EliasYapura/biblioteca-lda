<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegistroRequest;
use App\Http\Requests\Api\VerificarRegistroRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\RegistroService;
use Illuminate\Http\JsonResponse;

/**
 * Registro de la cuenta del socio (RF-01). Endpoints públicos con límite de intentos.
 */
class RegistroController extends Controller
{
    public function __construct(private RegistroService $registro) {}

    /**
     * POST /api/v1/registro/verificacion
     *
     * Primer paso: la aplicación lo usa para avisar antes de pedir usuario y contraseña.
     * No deja nada guardado; el registro vuelve a verificar.
     */
    public function verificar(VerificarRegistroRequest $request): JsonResponse
    {
        $this->registro->verificar($request->validated('dni'), $request->validated('correo'));

        return response()->json(['data' => ['habilitado' => true]]);
    }

    /**
     * POST /api/v1/registro
     */
    public function store(RegistroRequest $request): JsonResponse
    {
        $usuario = $this->registro->registrar($request->validated());

        return (new UsuarioResource($usuario))->response()->setStatusCode(201);
    }
}
