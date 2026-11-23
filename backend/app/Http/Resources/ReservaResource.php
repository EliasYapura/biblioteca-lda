<?php

namespace App\Http\Resources;

use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reserva del propio socio, con el libro y el ejemplar reservado.
 *
 * `vencida` es una reserva pendiente cuya fecha de retiro ya pasó (Reserva::estaVencida):
 * no es un estado guardado, se calcula.
 *
 * @mixin Reserva
 */
class ReservaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_reserva' => $this->id_reserva,
            'id_socio' => $this->id_socio,
            'id_ejemplar' => $this->id_ejemplar,
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'estado' => $this->estado,
            'vencida' => $this->estaVencida(),
            'fecha_retiro' => $this->fecha_retiro?->toIso8601String(),
            'fecha_cancelacion' => $this->fecha_cancelacion?->toIso8601String(),
            'motivo_cancelacion' => $this->motivo_cancelacion,
            'fecha_creacion' => $this->fecha_creacion?->toIso8601String(),
            'libro' => new LibroResumenResource($this->ejemplar->libro),
            'ejemplar' => new EjemplarResumenResource($this->ejemplar),
            'socio' => $this->whenLoaded('socio', fn () => new SocioResumenResource($this->socio)),
            // Sólo en el detalle: el préstamo en que se convirtió al retirar el libro.
            'id_prestamo' => $this->whenLoaded('prestamo', fn () => $this->prestamo?->id_prestamo),
        ];
    }
}
