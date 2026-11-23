<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CancelarReservaApiRequest;
use App\Http\Requests\Api\GuardarReservaRequest;
use App\Http\Requests\Api\ListadoReservasRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Reservas, compartidas por el personal y el socio (docs/api-contrato.md, sección 10).
 *
 * Quién puede qué lo decide ReservaPolicy: el personal gestiona cualquier reserva; el
 * socio, las suyas, y una ajena le responde 404. Las reglas de negocio están en
 * ReservaService, el mismo que usa el mostrador.
 */
class ReservaController extends Controller
{
    private const RELACIONES = ['ejemplar.libro', 'socio'];

    public function __construct(private ReservaService $reservas) {}

    /**
     * GET /api/v1/reservas
     */
    public function index(ListadoReservasRequest $request): AnonymousResourceCollection
    {
        $filtros = $request->filtros();
        $cerradas = 'COALESCE(fecha_retiro, fecha_cancelacion, fecha_creacion) DESC';

        $consulta = Reserva::query()
            ->visiblesPara($request->user())
            ->with(self::RELACIONES)
            ->when($filtros['retiro'] ?? null, fn (Builder $q, $dia) => $q->whereDate('fecha_inicio', $dia))
            ->when($filtros['id_socio'] ?? null, fn (Builder $q, $id) => $q->where('id_socio', $id));

        $consulta = match ($request->estado()) {
            // Pendientes, vencidas incluidas: por fecha de retiro.
            ListadoReservasRequest::PENDIENTES => $consulta->pendientes()->orderBy('fecha_inicio'),
            ListadoReservasRequest::VENCIDAS => $consulta->vencidas()->orderBy('fecha_inicio'),
            ListadoReservasRequest::EJECUTADAS => $consulta->where('estado', Reserva::ESTADO_EJECUTADA)->orderByRaw($cerradas),
            ListadoReservasRequest::CANCELADAS => $consulta->where('estado', Reserva::ESTADO_CANCELADA)->orderByRaw($cerradas),
            ListadoReservasRequest::FINALIZADAS => $consulta
                ->whereIn('estado', [Reserva::ESTADO_EJECUTADA, Reserva::ESTADO_CANCELADA])
                ->orderByRaw($cerradas),
            default => $consulta->orderByDesc('fecha_inicio'),
        };

        return ReservaResource::collection(
            $consulta->orderBy('id_reserva')->paginate($request->porPagina())->withQueryString()
        );
    }

    /**
     * POST /api/v1/reservas
     *
     * GuardarReservaRequest resuelve para quién es la reserva y cuándo termina según quién
     * la pide. ReservaService vuelve a verificar todo dentro de una transacción con el
     * socio y el ejemplar bloqueados: disponibilidad, límite de libros, un ejemplar por
     * libro, sanción, suspensión y préstamos vencidos. Un segundo envío de la misma
     * reserva lo rechaza la regla de un ejemplar por libro.
     */
    public function store(GuardarReservaRequest $request): JsonResponse
    {
        $reserva = $this->reservas->crear(
            $request->idSocio(),
            (int) $request->validated('id_ejemplar'),
            $request->inicio(),
            $request->fin(),
        );

        return (new ReservaResource($reserva->fresh(self::RELACIONES)))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.reservas.show', $reserva));
    }

    /**
     * GET /api/v1/reservas/{reserva}
     */
    public function show(Reserva $reserva): ReservaResource
    {
        return new ReservaResource($reserva->load([...self::RELACIONES, 'prestamo']));
    }

    /**
     * POST /api/v1/reservas/{reserva}/cancelacion
     */
    public function cancelacion(CancelarReservaApiRequest $request, Reserva $reserva): ReservaResource
    {
        $this->reservas->cancelar($reserva, $request->motivo());

        return new ReservaResource($reserva->fresh(self::RELACIONES));
    }

    /**
     * POST /api/v1/reservas/{reserva}/ejecucion — el socio retira el libro en el
     * mostrador: la reserva pasa a préstamo. Si en ese momento tiene préstamos vencidos,
     * la reserva se cancela y la respuesta es 409 con el motivo.
     */
    public function ejecucion(Reserva $reserva): JsonResponse
    {
        return PrestamoController::creado($this->reservas->ejecutar($reserva));
    }
}
