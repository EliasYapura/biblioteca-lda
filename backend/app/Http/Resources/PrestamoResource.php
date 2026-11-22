<?php

namespace App\Http\Resources;

use App\Models\Prestamo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Préstamo del propio socio, con el libro, el ejemplar y la última solicitud de
 * renovación.
 *
 * `vencido` y `dias_retraso` los calcula el servidor con los días hábiles: la
 * aplicación no tiene por qué saber cómo se cuentan.
 *
 * @mixin Prestamo
 */
class PrestamoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_prestamo' => $this->id_prestamo,
            'id_socio' => $this->id_socio,
            'id_ejemplar' => $this->id_ejemplar,
            'id_reserva' => $this->id_reserva,
            'tipo' => $this->tipo,
            'fecha_retiro' => $this->fecha_retiro?->toIso8601String(),
            'fecha_vencimiento' => $this->fecha_vencimiento?->toIso8601String(),
            'fecha_devolucion' => $this->fecha_devolucion?->toIso8601String(),
            'observacion_devolucion' => $this->observacion_devolucion,
            'renovado' => (bool) $this->renovado,
            'estado' => $this->estado,
            'vencido' => $this->estaVencido(),
            'dias_retraso' => $this->diasRetraso(),
            'libro' => new LibroResumenResource($this->ejemplar->libro),
            'ejemplar' => new EjemplarResumenResource($this->ejemplar),
            'socio' => $this->whenLoaded('socio', fn () => new SocioResumenResource($this->socio)),
            'solicitud_renovacion' => $this->ultimaSolicitud
                ? new SolicitudRenovacionResource($this->ultimaSolicitud)
                : null,
        ];
    }
}
