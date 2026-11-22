<?php

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use App\Support\ErroresApi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // API para la aplicación móvil (Etapa 2). Contrato: docs/api-contrato.md.
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // PUENTE TRANSITORIO (AuthController::puente): se autentica con el token en el
        // encabezado Authorization, no con una cookie, así que no hay pedido falsificable
        // desde otro sitio. Con el token CSRF, una página de ingreso vieja (volver atrás
        // después de salir, o abierta más tiempo que la sesión) fallaba con 419.
        $middleware->validateCsrfTokens(except: ['login/puente']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errores esperables, que se le informan al usuario: no van al log.
        $exceptions->dontReport([ReglaNegocioException::class, ApiException::class]);

        // Todo pedido a la API responde JSON, aunque el cliente no envíe "Accept".
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // API: un único formato de error para cualquier excepción. Va primero para
        // que ninguna de las respuestas del sistema web (redirecciones) le gane.
        $exceptions->render(function (Throwable $e, Request $request) {
            return $request->is('api/*') ? ErroresApi::render($e) : null;
        });

        // Violaciones de reglas de negocio: se vuelve al formulario con los motivos.
        $exceptions->render(function (ReglaNegocioException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'errores' => $e->errores()], 422);
            }

            return back()->withInput()->withErrors(['regla' => $e->errores()]);
        });

        // Igual que verificarRol() del legacy: sin permiso se vuelve al inicio con un aviso.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->expectsJson() || ! $request->user()) {
                return null;
            }

            return redirect()->route('dashboard')
                ->with('error', 'No tiene permisos para acceder a esa sección.');
        });
    })->create();
