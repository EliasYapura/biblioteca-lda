<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CirculacionRequest;
use App\Services\CirculacionService;
use Illuminate\Http\JsonResponse;

/**
 * Circulación de los libros: sólo para socios autenticados.
 *
 * Es lo que una tienda protegería como precio: sale de los préstamos de otros socios.
 */
class CirculacionController extends Controller
{
    public function __construct(private CirculacionService $circulacion) {}

    /**
     * GET /api/v1/catalogo/libros/{libro}/circulacion
     *
     * Incluye los ejemplares disponibles, que son los que el socio puede reservar.
     */
    public function show(int $libro): JsonResponse
    {
        $datos = $this->circulacion->deLibros([$libro], conEjemplares: true);

        abort_unless(isset($datos[$libro]), 404);

        return response()->json(['data' => $datos[$libro]]);
    }

    /**
     * GET /api/v1/catalogo/circulacion?libros=1,2,3
     *
     * Para una página entera del catálogo en un solo pedido. Los libros inexistentes o
     * dados de baja se omiten, sin error.
     */
    public function index(CirculacionRequest $request): JsonResponse
    {
        // Objeto y no lista: la aplicación busca cada libro por su id.
        return response()->json(['data' => (object) $this->circulacion->deLibros($request->ids())]);
    }
}
