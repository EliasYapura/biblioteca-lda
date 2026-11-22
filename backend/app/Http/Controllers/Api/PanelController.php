<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PrestamoResource;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Services\SolicitudRenovacionService;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/panel — indicadores del personal (docs/api-contrato.md, sección 5).
 *
 * Los mismos números que el panel del mostrador. El panel del socio no tiene endpoint
 * propio: sale de GET /cuenta.
 */
class PanelController extends Controller
{
    /** Préstamos que vencen hoy que se muestran en el panel. */
    public const VENCEN_HOY = 5;

    public function __invoke(SolicitudRenovacionService $solicitudes): JsonResponse
    {
        $vencenHoy = Prestamo::activos()
            ->with(PrestamoController::RELACIONES)
            ->whereDate('fecha_vencimiento', today())
            ->orderBy('fecha_vencimiento')
            ->orderBy('id_prestamo')
            ->limit(self::VENCEN_HOY)
            ->get();

        return response()->json([
            'data' => [
                'socios_activos' => Socio::activos()->count(),
                'libros_activos' => Libro::activos()->count(),
                'prestamos_activos' => Prestamo::activos()->count(),
                'prestamos_vencidos' => Prestamo::vencidos()->count(),
                'solicitudes_pendientes' => $solicitudes->cantidadPendientes(),
                'vencen_hoy' => PrestamoResource::collection($vencenHoy),
            ],
        ]);
    }
}
