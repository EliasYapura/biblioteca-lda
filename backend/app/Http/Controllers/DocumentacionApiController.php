<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Documentación navegable de la API (Swagger UI) y el documento OpenAPI que la alimenta.
 *
 * El documento vive en docs/openapi.yaml, junto al contrato, y se sirve tal cual: no hay
 * una copia que pueda quedar desactualizada. Desde la página se puede ingresar con
 * POST /sesiones, autorizar el token y probar cada endpoint sin pasar por las interfaces.
 */
class DocumentacionApiController extends Controller
{
    public function show(): View
    {
        return view('documentacion-api');
    }

    public function especificacion(): Response
    {
        $ruta = base_path('../docs/openapi.yaml');
        abort_unless(is_file($ruta), 404);

        return response(file_get_contents($ruta), 200, [
            'Content-Type' => 'application/yaml; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
