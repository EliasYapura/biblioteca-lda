<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListadoSolicitudesRequest;
use App\Http\Requests\ResolverSolicitudRenovacionRequest;
use App\Http\Resources\SolicitudRenovacionResource;
use App\Models\SolicitudRenovacion;
use App\Services\SolicitudRenovacionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Solicitudes de renovación, compartidas por el personal y el socio
 * (docs/api-contrato.md, 9.7 y 9.8): el socio consulta las suyas; el personal las ve
 * todas y las resuelve.
 */
class SolicitudRenovacionController extends Controller
{
    private const RELACIONES = ['prestamo.ejemplar.libro', 'prestamo.socio'];

    public function __construct(private SolicitudRenovacionService $solicitudes) {}

    /**
     * GET /api/v1/solicitudes-renovacion
     *
     * Las pendientes por orden de llegada, como una bandeja; las demás, de la más
     * reciente a la más antigua.
     */
    public function index(ListadoSolicitudesRequest $request): AnonymousResourceCollection
    {
        $estado = $request->estado();

        $solicitudes = SolicitudRenovacion::query()
            ->visiblesPara($request->user())
            ->with(self::RELACIONES)
            ->when($estado !== ListadoSolicitudesRequest::TODAS, fn ($q) => $q->where('estado', $estado))
            ->when(
                $estado === ListadoSolicitudesRequest::PENDIENTE,
                fn ($q) => $q->orderBy('fecha_solicitud')->orderBy('id_solicitud'),
                fn ($q) => $q->orderByDesc('fecha_solicitud')->orderByDesc('id_solicitud'),
            )
            ->paginate($request->porPagina())
            ->withQueryString();

        return SolicitudRenovacionResource::collection($solicitudes);
    }

    /**
     * POST /api/v1/solicitudes-renovacion/{solicitud}/aprobacion
     *
     * Vuelve a verificar las reglas, porque mientras tanto el socio pudo quedar
     * sancionado, y renueva con la misma operación que el mostrador.
     */
    public function aprobacion(ResolverSolicitudRenovacionRequest $request, SolicitudRenovacion $solicitud): SolicitudRenovacionResource
    {
        $this->solicitudes->aprobar($solicitud, $request->user()->id_usuario, $request->validated('motivo'));

        return new SolicitudRenovacionResource($solicitud->fresh(self::RELACIONES));
    }

    /**
     * POST /api/v1/solicitudes-renovacion/{solicitud}/rechazo
     */
    public function rechazo(ResolverSolicitudRenovacionRequest $request, SolicitudRenovacion $solicitud): SolicitudRenovacionResource
    {
        $this->solicitudes->rechazar($solicitud, $request->user()->id_usuario, $request->validated('motivo'));

        return new SolicitudRenovacionResource($solicitud->fresh(self::RELACIONES));
    }
}
