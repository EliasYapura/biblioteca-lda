<?php

namespace App\Http\Resources;

use App\Models\SolicitudRenovacion;
use App\Support\Permiso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Solicitud de renovación del propio socio. No informa quién del personal la resolvió.
 *
 * @mixin SolicitudRenovacion
 */
class SolicitudRenovacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_solicitud' => $this->id_solicitud,
            'id_prestamo' => $this->id_prestamo,
            'id_socio' => $this->id_socio,
            'fecha_solicitud' => $this->fecha_solicitud?->toIso8601String(),
            'estado' => $this->estado,
            'fecha_resolucion' => $this->fecha_resolucion?->toIso8601String(),
            'motivo_resolucion' => $this->motivo_resolucion,
            // Quién la resolvió: sólo para el personal, que lo ve en la bandeja.
            'resuelta_por' => $this->when(
                $this->relationLoaded('usuarioResuelve') && $request->user()?->tienePermiso(Permiso::SOLICITUDES_RESOLVER),
                fn () => $this->usuarioResuelve?->nombre_usuario,
            ),
            // Lo que la bandeja del personal necesita para resolver: de qué libro y de quién
            // es el préstamo, y cuándo vence. Sólo si se cargó, para no repetir la solicitud
            // dentro del préstamo que ya la incluye.
            'prestamo' => $this->whenLoaded('prestamo', fn () => [
                'id_prestamo' => $this->prestamo->id_prestamo,
                'fecha_retiro' => $this->prestamo->fecha_retiro?->toIso8601String(),
                'fecha_vencimiento' => $this->prestamo->fecha_vencimiento?->toIso8601String(),
                'renovado' => (bool) $this->prestamo->renovado,
                'estado' => $this->prestamo->estado,
                'vencido' => $this->prestamo->estaVencido(),
                'libro' => new LibroResumenResource($this->prestamo->ejemplar->libro),
                'ejemplar' => new EjemplarResumenResource($this->prestamo->ejemplar),
                'socio' => new SocioResumenResource($this->prestamo->socio),
            ]),
        ];
    }
}
