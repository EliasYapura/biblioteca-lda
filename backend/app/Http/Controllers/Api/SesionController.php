<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IngresoRequest;
use App\Http\Resources\SocioResource;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/**
 * Sesiones de la API: cada sesión es un token de Sanctum.
 *
 * La aplicación móvil y la interfaz web ingresan por acá, con las mismas cuentas y para
 * los tres roles. Qué puede hacer cada uno no lo decide el ingreso sino el permiso que
 * pide cada endpoint (App\Support\Permiso).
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

        // Sólo después de validar la contraseña se informa por qué no puede entrar: un
        // socio sin ficha o con la ficha dada de baja no tendría ningún permiso.
        if ($usuario->esSocio() && ! $usuario->tieneFichaActiva()) {
            throw ApiException::cuentaInhabilitada();
        }

        $nombre = "{$datos['cliente']}: {$datos['dispositivo']}";

        // En el teléfono, volver a ingresar reemplaza el token anterior de ese dispositivo
        // en vez de acumularlos. En el navegador cada ingreso tiene el suyo: así dos
        // pestañas no se cierran la sesión una a la otra.
        if ($datos['cliente'] === IngresoRequest::CLIENTE_APP) {
            $usuario->tokens()->where('name', $nombre)->delete();
        }

        $venceEl = now()->addMinutes(config("sanctum.vigencia.{$datos['cliente']}"));
        $token = $usuario->createToken($nombre, ['*'], $venceEl);

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'tipo' => 'Bearer',
                ...$this->sesion($usuario, $venceEl),
            ],
        ], 201);
    }

    /**
     * GET /api/v1/sesiones/actual
     *
     * El usuario del token y sus permisos, calculados en este momento. Los clientes lo
     * piden al abrirse con un token guardado y la web, en cada página, para armar el menú.
     */
    public function show(Request $request): JsonResponse
    {
        $usuario = $request->user()->load('socio');

        return response()->json([
            'data' => $this->sesion($usuario, $usuario->currentAccessToken()->expires_at),
        ]);
    }

    /**
     * DELETE /api/v1/sesiones/actual
     *
     * Revoca sólo el token con el que se hizo el pedido: las sesiones de otros
     * dispositivos y pestañas siguen abiertas.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function sesion(Usuario $usuario, ?CarbonInterface $venceEl): array
    {
        return [
            'vence_el' => $venceEl?->toIso8601String(),
            'usuario' => new UsuarioResource($usuario),
            'socio' => $usuario->socio ? new SocioResource($usuario->socio) : null,
            'permisos' => $usuario->permisos(),
        ];
    }
}
