<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CancelarReservaApiRequest;
use App\Http\Requests\Api\ListadoReservasRequest;
use App\Http\Requests\StoreReservaSocioRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use App\Models\Socio;
use App\Services\ReservaService;
use App\Support\DiasHabiles;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

/**
 * Reservas del socio autenticado (RF-07 a RF-10).
 *
 * Igual que los préstamos, todo parte de `$socio->reservas()`: la reserva de otro socio
 * no existe para quien la pide.
 */
class ReservaController extends Controller
{
    public function __construct(private ReservaService $reservas) {}

    /**
     * GET /api/v1/reservas?estado=pendientes|historial
     */
    public function index(ListadoReservasRequest $request): AnonymousResourceCollection
    {
        $consulta = $this->reservasDe($request);

        $consulta = $request->estado() === ListadoReservasRequest::HISTORIAL
            ? $consulta->whereIn('estado', [Reserva::ESTADO_EJECUTADA, Reserva::ESTADO_CANCELADA])
                ->orderByRaw('COALESCE(fecha_retiro, fecha_cancelacion, fecha_creacion) DESC')
                ->orderByDesc('id_reserva')
            // Pendientes, vencidas incluidas: por fecha de retiro.
            : $consulta->pendientes()->orderBy('fecha_inicio')->orderBy('id_reserva');

        return ReservaResource::collection(
            $consulta->paginate($request->porPagina())->withQueryString()
        );
    }

    /**
     * GET /api/v1/reservas/{reserva}
     */
    public function show(Request $request, int $reserva): ReservaResource
    {
        return new ReservaResource($this->reservasDe($request)->findOrFail($reserva));
    }

    /**
     * POST /api/v1/reservas
     *
     * La aplicación sólo manda el ejemplar y el día de retiro. La fecha de fin la
     * calcula el servidor, como el portal web: 7 días hábiles desde el retiro.
     */
    public function store(StoreReservaSocioRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $inicio = Carbon::parse($datos['fecha_inicio']);

        // ReservaService vuelve a verificar todo dentro de una transacción con el socio
        // y el ejemplar bloqueados: disponibilidad, límite de libros, un ejemplar por
        // libro, sanción, suspensión y préstamos vencidos. Un segundo envío de la misma
        // reserva lo rechaza la regla de un ejemplar por libro.
        $reserva = $this->reservas->crear(
            $request->user()->socio->id_socio,
            $datos['id_ejemplar'],
            $inicio,
            DiasHabiles::calcularFechaVencimiento($inicio)->startOfDay(),
        );

        return (new ReservaResource($reserva->fresh(['ejemplar.libro'])))->response()->setStatusCode(201);
    }

    /**
     * POST /api/v1/reservas/{reserva}/cancelacion
     */
    public function cancelar(CancelarReservaApiRequest $request, int $reserva): ReservaResource
    {
        $propia = $this->reservasDe($request)->findOrFail($reserva);

        $this->reservas->cancelar($propia, $request->motivo());

        return new ReservaResource($propia->fresh(['ejemplar.libro']));
    }

    /**
     * @return HasMany<Reserva, Socio>
     */
    private function reservasDe(Request $request): HasMany
    {
        return $request->user()->socio->reservas()->with('ejemplar.libro');
    }
}
