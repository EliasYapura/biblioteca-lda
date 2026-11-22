<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListadoPrestamosRequest;
use App\Http\Requests\DevolverPrestamoRequest;
use App\Http\Requests\StorePrestamoRequest;
use App\Http\Resources\PrestamoResource;
use App\Http\Resources\SolicitudRenovacionResource;
use App\Models\Prestamo;
use App\Services\PrestamoService;
use App\Services\SolicitudRenovacionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Préstamos, compartidos por el personal y el socio (docs/api-contrato.md, sección 9).
 *
 * Quién puede qué lo decide PrestamoPolicy, en el middleware de cada ruta: el personal
 * gestiona cualquier préstamo; el socio consulta los suyos y pide su renovación, y un
 * préstamo ajeno le responde 404. Las reglas de negocio están en PrestamoService, el
 * mismo que usa el mostrador.
 */
class PrestamoController extends Controller
{
    /** Lo que necesita PrestamoResource. También lo usa el panel. */
    public const RELACIONES = ['ejemplar.libro', 'ultimaSolicitud', 'socio'];

    public function __construct(private PrestamoService $prestamos) {}

    /**
     * GET /api/v1/prestamos
     */
    public function index(ListadoPrestamosRequest $request): AnonymousResourceCollection
    {
        $filtros = $request->filtros();

        $consulta = Prestamo::query()
            ->visiblesPara($request->user())
            ->with(self::RELACIONES)
            ->when($filtros['vence'] ?? null, fn (Builder $q, $dia) => $q->whereDate('fecha_vencimiento', $dia))
            ->when($filtros['retiro_desde'] ?? null, fn (Builder $q, $dia) => $q->whereDate('fecha_retiro', '>=', $dia))
            ->when($filtros['retiro_hasta'] ?? null, fn (Builder $q, $dia) => $q->whereDate('fecha_retiro', '<=', $dia))
            ->when($filtros['id_socio'] ?? null, fn (Builder $q, $id) => $q->where('id_socio', $id))
            ->when($filtros['socio'] ?? null, fn (Builder $q, $texto) => $q->whereHas('socio', fn ($s) => $s->buscar($texto)))
            ->when($filtros['libro'] ?? null, fn (Builder $q, $texto) => $q->whereHas('ejemplar.libro', fn ($l) => $l->buscar($texto)));

        $consulta = match ($request->estado()) {
            // Sin devolver, vencidos incluidos: del que vence antes al que vence después.
            ListadoPrestamosRequest::ACTIVOS => $consulta->activos()->orderBy('fecha_vencimiento'),
            ListadoPrestamosRequest::VENCIDOS => $consulta->vencidos()->orderBy('fecha_vencimiento'),
            ListadoPrestamosRequest::DEVUELTOS => $consulta->where('estado', Prestamo::ESTADO_DEVUELTO)
                ->orderByDesc('fecha_devolucion'),
            default => $consulta->orderByDesc('fecha_retiro'),
        };

        return PrestamoResource::collection(
            $consulta->orderBy('id_prestamo')->paginate($request->porPagina())->withQueryString()
        );
    }

    /**
     * POST /api/v1/prestamos — registro en el mostrador.
     */
    public function store(StorePrestamoRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $prestamo = $this->prestamos->registrar($datos['id_socio'], $datos['id_ejemplar'], $datos['tipo']);

        return self::creado($prestamo);
    }

    /**
     * GET /api/v1/prestamos/{prestamo}
     */
    public function show(Prestamo $prestamo): PrestamoResource
    {
        return new PrestamoResource($prestamo->load(self::RELACIONES));
    }

    /**
     * POST /api/v1/prestamos/{prestamo}/devolucion
     *
     * Si se devuelve fuera de término, PrestamoService registra la sanción; la respuesta
     * lo informa para que la administración lo avise.
     */
    public function devolucion(DevolverPrestamoRequest $request, Prestamo $prestamo): JsonResponse
    {
        $sancionRegistrada = $this->prestamos->devolver(
            $prestamo,
            $request->validated('observacion'),
            $request->user()->id_usuario,
        );

        return (new PrestamoResource($prestamo->fresh(self::RELACIONES)))
            ->additional(['meta' => ['sancion_registrada' => $sancionRegistrada]])
            ->response();
    }

    /**
     * POST /api/v1/prestamos/{prestamo}/renovacion — renovación en el mostrador, sin
     * solicitud.
     */
    public function renovacion(Prestamo $prestamo): PrestamoResource
    {
        return new PrestamoResource($this->prestamos->renovar($prestamo)->fresh(self::RELACIONES));
    }

    /**
     * POST /api/v1/prestamos/{prestamo}/solicitudes-renovacion
     *
     * No renueva: deja la solicitud pendiente hasta que la resuelve el personal.
     */
    public function solicitarRenovacion(Prestamo $prestamo, SolicitudRenovacionService $solicitudes): JsonResponse
    {
        $solicitud = $solicitudes->solicitar($prestamo);

        return (new SolicitudRenovacionResource($solicitud->fresh()))->response()->setStatusCode(201);
    }

    /**
     * 201 con el préstamo y su dirección. También lo usa el retiro de una reserva, que
     * crea un préstamo.
     */
    public static function creado(Prestamo $prestamo): JsonResponse
    {
        return (new PrestamoResource($prestamo->fresh(self::RELACIONES)))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.prestamos.show', $prestamo));
    }
}
