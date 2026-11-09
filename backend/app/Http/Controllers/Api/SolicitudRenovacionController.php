<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListadoRequest;
use App\Http\Resources\SolicitudRenovacionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Solicitudes de renovación del socio autenticado, con su resolución.
 */
class SolicitudRenovacionController extends Controller
{
    /**
     * GET /api/v1/solicitudes-renovacion
     */
    public function index(ListadoRequest $request): AnonymousResourceCollection
    {
        $solicitudes = $request->user()->socio->solicitudesRenovacion()
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('id_solicitud')
            ->paginate($request->porPagina())
            ->withQueryString();

        return SolicitudRenovacionResource::collection($solicitudes);
    }
}
