<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarMiPasswordRequest;
use App\Http\Resources\SocioResource;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Cuenta del socio autenticado: perfil, estado de la cuenta (RF-17), contraseña e
 * imágenes del propio DNI (docs/api-contrato.md, 4.6 a 4.8).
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

    /**
     * PUT /api/v1/cuenta/password
     *
     * Cierra las demás sesiones del usuario y conserva la del acceso que hizo el cambio:
     * quien cambia la contraseña no tiene que volver a ingresar.
     */
    public function password(CambiarMiPasswordRequest $request): Response
    {
        $token = $request->user()->currentAccessToken();

        $request->user()->cambiarPassword(
            $request->validated('password'),
            $token instanceof PersonalAccessToken ? $token : null,
        );

        return response()->noContent();
    }

    /**
     * GET /api/v1/cuenta/dni/{lado} — sin caché, igual que la ficha que ve el personal.
     */
    public function dni(Request $request, string $lado): StreamedResponse
    {
        return SocioController::imagenDni($request->user()->socio, $lado);
    }
}
