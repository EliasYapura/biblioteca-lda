<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolverSolicitudRenovacionRequest;
use App\Models\SolicitudRenovacion;
use App\Services\SolicitudRenovacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bandeja de solicitudes de renovación para operadores y administradores.
 *
 * Es el aviso al personal que pide la corrección: las solicitudes del socio quedan
 * acá, con un contador visible en el menú, hasta que alguien las resuelve.
 */
class SolicitudRenovacionController extends Controller
{
    public function __construct(private SolicitudRenovacionService $solicitudes) {}

    public function index(Request $request): View
    {
        $estado = $request->query('estado', SolicitudRenovacion::ESTADO_PENDIENTE);

        $solicitudes = SolicitudRenovacion::query()
            ->with(['socio', 'prestamo.ejemplar.libro', 'usuarioResuelve'])
            ->when(
                $estado === SolicitudRenovacion::ESTADO_PENDIENTE,
                fn ($q) => $q->pendientes()->orderBy('fecha_solicitud'),
                fn ($q) => $q->resueltas()->latest('fecha_resolucion'),
            )
            ->paginate(15)
            ->withQueryString();

        return view('solicitudes.index', [
            'solicitudes' => $solicitudes,
            'estado' => $estado,
            'pendientes' => $this->solicitudes->cantidadPendientes(),
        ]);
    }

    public function aprobar(
        ResolverSolicitudRenovacionRequest $request,
        SolicitudRenovacion $solicitud,
    ): RedirectResponse {
        $this->solicitudes->aprobar(
            $solicitud,
            $request->user()->id_usuario,
            $request->validated()['motivo'] ?? null,
        );

        return redirect()
            ->route('solicitudes.index')
            ->with('success', 'Renovación aprobada. El préstamo quedó renovado.');
    }

    public function rechazar(
        ResolverSolicitudRenovacionRequest $request,
        SolicitudRenovacion $solicitud,
    ): RedirectResponse {
        $this->solicitudes->rechazar(
            $solicitud,
            $request->user()->id_usuario,
            $request->validated()['motivo'],
        );

        return redirect()
            ->route('solicitudes.index')
            ->with('success', 'Solicitud rechazada. El socio verá el motivo en la aplicación.');
    }
}
