<?php

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use App\Support\ErroresApi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // API para la aplicación móvil y la interfaz web. Contrato: docs/api-contrato.md.
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Las páginas web no traen datos ni reciben formularios: el ingreso y todas las
        // operaciones van por la API con el token en el encabezado Authorization. Sin
        // sesión no hacen falta su cookie ni el token CSRF, que sólo protege a la cookie
        // (docs/api-contrato.md, 1.4).
        $middleware->web(remove: [
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errores esperables, que se le informan al usuario: no van al log.
        $exceptions->dontReport([ReglaNegocioException::class, ApiException::class]);

        // Todo pedido a la API responde JSON, aunque el cliente no envíe "Accept".
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // API: un único formato de error para cualquier excepción. Las páginas web no
        // ejecutan operaciones, así que no hay otros errores que mostrar.
        $exceptions->render(function (Throwable $e, Request $request) {
            return $request->is('api/*') ? ErroresApi::render($e) : null;
        });
    })->create();
