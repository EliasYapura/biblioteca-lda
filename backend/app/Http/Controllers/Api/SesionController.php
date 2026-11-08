<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IngresoRequest;
use App\Http\Resources\SocioResource;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/**
 * Sesiones de la aplicación móvil: cada sesión es un token de Sanctum.
 *
 * Reutiliza las cuentas del sistema web (tabla "usuarios"), pero sólo emite tokens
 * para socios: el personal sigue trabajando desde el sistema web.
 */
class SesionController extends Controller
{
    /**
     * Hash bcrypt de un valor aleatorio que se descartó: no es la contraseña de nadie.
     *
     * Cuando el usuario no existe se verifica igual la contraseña contra este hash,
     * para que la respuesta tarde lo mismo y el tiempo no delate qué cuentas existen.
     */
    private const HASH_SENUELO = '$2y$12$aprbY3k0tEcCFEQuhtAM3.aILgEEgtvknKbqLYCJmvDTK8873H8ie';

    /**
     * POST /api/v1/sesiones
     */
    public function store(IngresoRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $usuario = Usuario::query()
            ->with('socio')
            ->where('nombre_usuario', $datos['nombre_usuario'])
            ->where('activo', true)
            ->first();

        $passwordValida = Hash::check($datos['password'], $usuario->password_hash ?? self::HASH_SENUELO);

        if ($usuario === null || ! $passwordValida) {
            throw ApiException::credencialesInvalidas();
        }

        // Sólo después de validar la contraseña se informa por qué no puede entrar.
        if (! $usuario->esSocio()) {
            throw ApiException::soloSocios();
        }

        // Socio sin ficha vinculada o con la ficha dada de baja.
        if (! $usuario->puedeUsarLaApp()) {
            throw ApiException::cuentaInhabilitada();
        }

        // Un token por dispositivo: volver a ingresar desde el mismo teléfono reemplaza
        // el token anterior en vez de acumularlos.
        $usuario->tokens()->where('name', $datos['dispositivo'])->delete();

        $venceEl = now()->addMinutes(config('sanctum.expiration'));
        $token = $usuario->createToken($datos['dispositivo'], ['*'], $venceEl);

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'tipo' => 'Bearer',
                'vence_el' => $venceEl->toIso8601String(),
                'usuario' => new UsuarioResource($usuario),
                'socio' => new SocioResource($usuario->socio),
            ],
        ], 201);
    }

    /**
     * DELETE /api/v1/sesiones/actual
     *
     * Revoca sólo el token con el que se hizo el pedido: las sesiones de otros
     * dispositivos siguen abiertas.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
