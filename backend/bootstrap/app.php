<?php

use App\Exceptions\ReglaNegocioException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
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
