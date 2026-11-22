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

            // Una suspensión ya cumplida no debe impedir el pedido.
            $prestamo->socio->regularizarSuspension();

            if ($motivo = $this->motivoNoRenovable($prestamo)) {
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
            // vencer, devolverse o renovarse desde el mostrador, y el socio pudo quedar
            // sancionado o suspendido.
            if ($motivo = $this->motivoDelSocio($solicitud->prestamo)) {
                throw ReglaNegocioException::con($motivo);
            }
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
     * Motivo por el que el socio no puede pedir la renovación de este préstamo, o null.
     *
     * Suma a las reglas del préstamo (una sola renovación, antes del vencimiento) las
     * del socio que fija RF-12: no puede renovar si está suspendido, sancionado o tiene
     * otros préstamos vencidos. La aplicación las muestra antes de pedir, pero quien
     * decide es el servidor: un pedido directo a la API no las puede saltear.
     *
     * Además, se pide una sola vez por préstamo: si la biblioteca la rechazó, no se
     * puede volver a pedir. Sin este límite el socio podría insistir hasta el
     * vencimiento, y el personal tendría que rechazar cada pedido. Si las circunstancias
     * cambian, el personal puede renovarlo igual desde el mostrador.
     *
     * La renovación desde el mostrador (PrestamoService::renovar) conserva la regla del
     * sistema original, que sólo mira el préstamo.
     */
    public function motivoNoRenovable(Prestamo $prestamo): ?string
    {
        return $prestamo->motivoNoRenovable()
            ?? $this->motivoDelSocio($prestamo)
            ?? $this->motivoPorRechazoPrevio($prestamo);
    }

    /**
     * La biblioteca ya rechazó un pedido de renovación de este préstamo.
     *
     * Usa las solicitudes ya cargadas si las hay, para que el portal no haga una
     * consulta por préstamo.
     */
    private function motivoPorRechazoPrevio(Prestamo $prestamo): ?string
    {
        $rechazada = $prestamo->solicitudesRenovacion
            ->contains('estado', SolicitudRenovacion::ESTADO_RECHAZADA);

        return $rechazada
            ? 'La biblioteca ya rechazó la renovación de este préstamo. Se pide una sola vez: para más tiempo, hay que consultar en la biblioteca.'
            : null;
    }

    private function motivoDelSocio(Prestamo $prestamo): ?string
    {
        $socio = $prestamo->socio;

        if ($socio->suspensionVigente()) {
            return 'La cuenta del socio está suspendida hasta el '
                .$socio->suspendido_hasta->format('d/m/Y').'.';
        }
        if ($socio->sancionado) {
            return 'El socio está sancionado y no puede renovar préstamos.';
        }

        $otrosVencidos = $socio->prestamos()->vencidos()
            ->where('id_prestamo', '!=', $prestamo->id_prestamo)
            ->exists();

        return $otrosVencidos ? 'El socio tiene otros préstamos vencidos sin devolver.' : null;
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
