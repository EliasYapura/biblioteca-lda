<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Prestamo;
use App\Models\SolicitudRenovacion;
use Illuminate\Support\Facades\DB;

/**
 * Trámite de renovación pedido por el socio.
 *
 * Corrección sobre la Etapa 2: la renovación desde la aplicación móvil dejó de ser
 * automática. El socio pide, la solicitud queda pendiente y recién al aprobarla un
 * operador o administrador se ejecuta la renovación real.
 *
 * La renovación efectiva la sigue haciendo [PrestamoService::renovar], que es la misma
 * operación que usa el mostrador: las reglas de negocio viven en un solo lugar.
 */
class SolicitudRenovacionService
{
    public function __construct(private PrestamoService $prestamos) {}

    /**
     * Registra el pedido del socio.
     *
     * Las reglas se verifican acá sólo para no aceptar un pedido que ya se sabe
     * inviable. La verificación que decide es la de la aprobación, porque entre los dos
     * momentos el préstamo puede haber vencido.
     */
    public function solicitar(Prestamo $prestamo): SolicitudRenovacion
    {
        return DB::transaction(function () use ($prestamo) {
            $prestamo = Prestamo::lockForUpdate()->findOrFail($prestamo->id_prestamo);

            if ($motivo = $prestamo->motivoNoRenovable()) {
                throw ReglaNegocioException::con($motivo);
            }

            $pendiente = SolicitudRenovacion::query()
                ->where('id_prestamo', $prestamo->id_prestamo)
                ->pendientes()
                ->exists();

            if ($pendiente) {
                throw ReglaNegocioException::con(
                    'Ya hay una solicitud de renovación pendiente para este préstamo.'
                );
            }

            return SolicitudRenovacion::create([
                'id_prestamo' => $prestamo->id_prestamo,
                'id_socio' => $prestamo->id_socio,
            ]);
        });
    }

    /**
     * Aprueba la solicitud y renueva el préstamo.
     *
     * El nuevo vencimiento se cuenta desde la aprobación, no desde la solicitud: el
     * plazo empieza a correr cuando la biblioteca efectivamente concede la renovación.
     */
    public function aprobar(SolicitudRenovacion $solicitud, int $idUsuario, ?string $observacion = null): SolicitudRenovacion
    {
        return DB::transaction(function () use ($solicitud, $idUsuario, $observacion) {
            $solicitud = SolicitudRenovacion::lockForUpdate()
                ->findOrFail($solicitud->id_solicitud);

            $this->verificarPendiente($solicitud);

            // Se vuelve a validar: entre la solicitud y la aprobación el préstamo pudo
            // vencer, devolverse o renovarse desde el mostrador.
            $this->prestamos->renovar($solicitud->prestamo);

            $solicitud->forceFill([
                'estado' => SolicitudRenovacion::ESTADO_APROBADA,
                'id_usuario_resuelve' => $idUsuario,
                'fecha_resolucion' => now(),
                'motivo_resolucion' => $observacion,
            ])->save();

            return $solicitud;
        });
    }

    public function rechazar(SolicitudRenovacion $solicitud, int $idUsuario, string $motivo): SolicitudRenovacion
    {
        return DB::transaction(function () use ($solicitud, $idUsuario, $motivo) {
            $solicitud = SolicitudRenovacion::lockForUpdate()
                ->findOrFail($solicitud->id_solicitud);

            $this->verificarPendiente($solicitud);

            $solicitud->forceFill([
                'estado' => SolicitudRenovacion::ESTADO_RECHAZADA,
                'id_usuario_resuelve' => $idUsuario,
                'fecha_resolucion' => now(),
                'motivo_resolucion' => $motivo,
            ])->save();

            return $solicitud;
        });
    }

    /**
     * Cantidad de solicitudes esperando resolución, para el aviso del menú.
     */
    public function cantidadPendientes(): int
    {
        return SolicitudRenovacion::query()->pendientes()->count();
    }

    private function verificarPendiente(SolicitudRenovacion $solicitud): void
    {
        if (! $solicitud->estaPendiente()) {
            throw ReglaNegocioException::con(
                'La solicitud ya fue '.strtolower($solicitud->etiquetaEstado()).'.'
            );
        }
    }
}
