<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListadoPrestamosRequest;
use App\Http\Resources\PrestamoResource;
use App\Http\Resources\SolicitudRenovacionResource;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Services\SolicitudRenovacionService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Préstamos del socio autenticado (RF-11, RF-12).
 *
 * Cada consulta parte de `$socio->prestamos()`, nunca de la tabla completa: un
 * identificador ajeno no se encuentra y responde 404, igual que uno inexistente, sin
 * confirmar que existe.
 */
class PrestamoController extends Controller
{
    /**
     * GET /api/v1/prestamos?estado=activos|historial
     */
    public function index(ListadoPrestamosRequest $request): AnonymousResourceCollection
    {
        $consulta = $this->prestamosDe($request);

        $consulta = $request->estado() === ListadoPrestamosRequest::HISTORIAL
            ? $consulta->where('estado', Prestamo::ESTADO_DEVUELTO)
                ->orderByDesc('fecha_devolucion')->orderByDesc('id_prestamo')
            // Activos, vencidos incluidos: del que vence antes al que vence después.
            : $consulta->activos()->orderBy('fecha_vencimiento')->orderBy('id_prestamo');

        return PrestamoResource::collection(
            $consulta->paginate($request->porPagina())->withQueryString()
        );
    }

    /**
     * GET /api/v1/prestamos/{prestamo}
     */
    public function show(Request $request, int $prestamo): PrestamoResource
    {
        return new PrestamoResource($this->prestamosDe($request)->findOrFail($prestamo));
    }

    /**
     * POST /api/v1/prestamos/{prestamo}/solicitudes-renovacion
     *
     * No renueva: deja la solicitud pendiente hasta que la resuelve el personal.
     */
    public function solicitarRenovacion(
        Request $request,
        int $prestamo,
        SolicitudRenovacionService $solicitudes,
    ): JsonResponse {
        $solicitud = $solicitudes->solicitar($this->prestamosDe($request)->findOrFail($prestamo));

        return (new SolicitudRenovacionResource($solicitud->fresh()))->response()->setStatusCode(201);
    }

    /**
     * @return HasMany<Prestamo, Socio>
     */
    private function prestamosDe(Request $request): HasMany
    {
        return $request->user()->socio->prestamos()->with(['ejemplar.libro', 'ultimaSolicitud']);
    }
}
