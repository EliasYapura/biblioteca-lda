<?php

namespace App\Http\Resources;

use App\Models\SolicitudRenovacion;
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
        ];
    }
}
