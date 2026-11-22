<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListadoEjemplaresRequest;
use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreEjemplarRequest;
use App\Http\Requests\UpdateEjemplarRequest;
use App\Http\Resources\EjemplarResource;
use App\Models\Ejemplar;
use App\Models\Libro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Ejemplares de un libro, para el personal (docs/api-contrato.md, 7.6).
 */
class EjemplarController extends Controller
{
    /**
     * GET /api/v1/libros/{libro}/ejemplares?estado=
     */
    public function index(ListadoEjemplaresRequest $request, Libro $libro): AnonymousResourceCollection
    {
        $ejemplares = $libro->ejemplares()
            ->activos()
            ->when($request->validated('estado'), fn ($q, string $estado) => $q->where('estado', $estado))
            ->orderBy('codigo_ejemplar')
            ->get();

        return EjemplarResource::collection($ejemplares);
    }

    /**
     * POST /api/v1/libros/{libro}/ejemplares
     */
    public function store(StoreEjemplarRequest $request, Libro $libro): JsonResponse
    {
        $ejemplar = $libro->agregarEjemplar($request->validated());

        return (new EjemplarResource($ejemplar->fresh()))->response()->setStatusCode(201);
    }

    /**
     * PATCH /api/v1/ejemplares/{ejemplar} — sólo la observación, como en el mostrador.
     */
    public function update(UpdateEjemplarRequest $request, Ejemplar $ejemplar): EjemplarResource
    {
        $ejemplar->update($request->validated());

        return new EjemplarResource($ejemplar);
    }

    /**
     * DELETE /api/v1/ejemplares/{ejemplar} — baja lógica con el motivo en el cuerpo. 409
     * si está prestado o reservado.
     */
    public function destroy(DarDeBajaRequest $request, Ejemplar $ejemplar): Response
    {
        $ejemplar->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return response()->noContent();
    }
}
