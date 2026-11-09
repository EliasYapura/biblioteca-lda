<?php

namespace App\Http\Resources;

use App\Models\Ejemplar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * El ejemplar concreto de un préstamo o una reserva del propio socio.
 *
 * @mixin Ejemplar
 */
class EjemplarResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_ejemplar' => $this->id_ejemplar,
            'id_libro' => $this->id_libro,
            'codigo_ejemplar' => $this->codigo_ejemplar,
            'estado' => $this->estado,
        ];
    }
}
