<?php

namespace App\Support;

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Convierte cualquier error de un pedido a /api en una respuesta con la misma forma:
 *
 *     { "mensaje": "...", "codigo": "...", ...detalle }
 *
 * `codigo` es estable y es lo que la aplicación evalúa; `mensaje` está en español y
 * se puede mostrar tal cual. El contrato completo está en docs/api-contrato.md.
 *
 * Nunca se devuelve la traza ni el mensaje interno de un error inesperado: eso queda
 * en el log del servidor.
 */
class ErroresApi
{
    public static function render(Throwable $e): ?JsonResponse
    {
        // Respuestas armadas a propósito por el framework: se respetan.
        if ($e instanceof HttpResponseException) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => self::respuesta(422, 'validacion',
                'Los datos enviados no son válidos.', ['errores' => $e->errors()]),

            $e instanceof ReglaNegocioException => self::respuesta(409, 'regla_negocio',
                $e->errores()[0] ?? 'La operación no está permitida.', ['motivos' => $e->errores()]),

            $e instanceof ApiException => self::respuesta($e->estado, $e->codigo, $e->getMessage()),

            $e instanceof AuthenticationException => self::respuesta(401, 'no_autenticado',
                'La sesión venció o no es válida. Es necesario ingresar nuevamente.'),

            $e instanceof AccessDeniedHttpException => self::respuesta(403, 'prohibido',
                'La cuenta no tiene permiso para realizar esta operación.'),

            // También el 404 de una política (denyAsNotFound): un recurso ajeno se responde
            // exactamente igual que uno inexistente.
            $e instanceof NotFoundHttpException,
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 404 => self::respuesta(404, 'no_encontrado',
                'El recurso solicitado no existe.'),

            $e instanceof MethodNotAllowedHttpException => self::respuesta(405, 'metodo_no_permitido',
                'El método HTTP no está permitido para esta ruta.', [], $e->getHeaders()),

            $e instanceof TooManyRequestsHttpException => self::respuesta(429, 'demasiados_intentos',
                'Demasiados intentos. Esperar un momento y volver a probar.', [], $e->getHeaders()),

            $e instanceof HttpExceptionInterface => self::respuesta($e->getStatusCode(), 'error_http',
                'No se pudo procesar el pedido.', [], $e->getHeaders()),

            default => self::respuesta(500, 'error_servidor',
                'Ocurrió un error en el servidor. Intentar nuevamente más tarde.'),
        };
    }

    /**
     * @param  array<string, mixed>  $detalle
     * @param  array<string, string>  $encabezados
     */
    private static function respuesta(
        int $estado,
        string $codigo,
        string $mensaje,
        array $detalle = [],
        array $encabezados = [],
    ): JsonResponse {
        return response()->json(
            ['mensaje' => $mensaje, 'codigo' => $codigo, ...$detalle],
            $estado,
            $encabezados,
        );
    }
}
